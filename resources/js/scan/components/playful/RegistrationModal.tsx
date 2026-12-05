import React, { useState, useEffect, useRef } from 'react';
import { getMeta } from '../../db';
import { syncService } from '../../sync-service';
import { useScanI18n } from '../../ScanLocaleContext';
import { ModalShell, Icon, ICON } from './cartoon';

interface RegistrationModalProps {
    isOpen: boolean;
    initialRawUid?: string | null;
    onClose: () => void;
    onSuccess: () => void;
}

interface Candidate {
    id: number;
    name: string;
    identifier_number: string | null;
    type: 'student' | 'teacher' | 'staff';
    class_name: string | null;
    has_active_card: boolean;
    active_card_number: string | null;
}

function StepLabel({ n, htmlFor, children }: { n: number; htmlFor?: string; children: React.ReactNode }) {
    return (
        <label htmlFor={htmlFor} className="sc-label flex items-center gap-2">
            <span
                className="inline-flex w-5 h-5 rounded-full items-center justify-center text-[11px] font-black shrink-0"
                style={{ background: 'var(--sun)', border: '2px solid var(--ink)' }}
            >
                {n}
            </span>
            <span>{children}</span>
        </label>
    );
}

export function RegistrationModal({
    isOpen,
    initialRawUid,
    onClose,
    onSuccess,
}: RegistrationModalProps) {
    const { content } = useScanI18n();
    const isOnline = typeof navigator !== 'undefined' ? navigator.onLine : true;

    // Operator Authentication State
    const [operatorToken, setOperatorToken] = useState<string | null>(null);
    const [operatorEmail, setOperatorEmail] = useState('');
    const [operatorPassword, setOperatorPassword] = useState('');
    const [isAuthenticating, setIsAuthenticating] = useState(false);

    // Search and Candidate State
    const [searchQuery, setSearchQuery] = useState('');
    const [isSearching, setIsSearching] = useState(false);
    const [candidates, setCandidates] = useState<Candidate[]>([]);
    const [selectedCandidate, setSelectedCandidate] = useState<Candidate | null>(null);

    // Card Details
    const [rawUid, setRawUid] = useState(initialRawUid ?? '');
    const [cardNumber, setCardNumber] = useState('');

    // Submission State
    const [isSubmitting, setIsSubmitting] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [successMessage, setSuccessMessage] = useState<string | null>(null);

    // Debounce + stale-response guard for candidate search
    const searchTimerRef = useRef<ReturnType<typeof setTimeout> | null>(null);
    const searchSeqRef = useRef(0);

    useEffect(() => {
        if (isOpen) {
            setRawUid(initialRawUid ?? '');
            setError(null);
            setSuccessMessage(null);
            const cachedToken = sessionStorage.getItem('kiosk_operator_token');
            if (cachedToken) {
                setOperatorToken(cachedToken);
            }
        }
    }, [isOpen, initialRawUid]);

    useEffect(() => {
        return () => {
            if (searchTimerRef.current) clearTimeout(searchTimerRef.current);
        };
    }, []);

    if (!isOpen) return null;

    // Handle Operator Login
    const handleOperatorLogin = async (e: React.FormEvent) => {
        e.preventDefault();
        setIsAuthenticating(true);
        setError(null);

        try {
            const res = await fetch('/api/v1/operator/login', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                body: JSON.stringify({
                    email: operatorEmail,
                    password: operatorPassword,
                }),
            });

            const data = await res.json();
            if (!res.ok) {
                throw new Error(data.message || content.registrationModal.loginFail);
            }

            sessionStorage.setItem('kiosk_operator_token', data.token);
            setOperatorToken(data.token);
            setOperatorPassword('');
        } catch (err: any) {
            setError(err.message || content.registrationModal.loginFail);
        } finally {
            setIsAuthenticating(false);
        }
    };

    const runSearch = async (queryText: string) => {
        const seq = ++searchSeqRef.current;
        setIsSearching(true);
        setError(null);

        try {
            const deviceToken = await getMeta<string>('device_token');
            const res = await fetch(`/api/v1/scanner/registration/candidates?q=${encodeURIComponent(queryText)}`, {
                headers: {
                    Accept: 'application/json',
                    'X-Device-Token': deviceToken || '',
                    'X-Operator-Token': operatorToken || '',
                    Authorization: `Bearer ${operatorToken}`,
                },
            });

            const data = await res.json();
            if (!res.ok) {
                throw new Error(data.message || content.registrationModal.errSearchFail);
            }

            if (seq === searchSeqRef.current) setCandidates(data.candidates || []);
        } catch (err: any) {
            if (seq === searchSeqRef.current) setError(err.message || content.registrationModal.errSearchSystem);
        } finally {
            if (seq === searchSeqRef.current) setIsSearching(false);
        }
    };

    // Handle Candidate Search (debounced 250ms; older responses are ignored)
    const handleSearch = (queryText: string) => {
        setSearchQuery(queryText);
        if (searchTimerRef.current) clearTimeout(searchTimerRef.current);

        if (queryText.trim().length < 2) {
            searchSeqRef.current++;
            setCandidates([]);
            setIsSearching(false);
            return;
        }

        searchTimerRef.current = setTimeout(() => runSearch(queryText), 250);
    };

    // Handle Card Assignment
    const handleAssign = async () => {
        if (!selectedCandidate) {
            setError(content.registrationModal.errSelectPerson);
            return;
        }

        if (!rawUid.trim()) {
            setError(content.registrationModal.errUidRequired);
            return;
        }

        setIsSubmitting(true);
        setError(null);

        try {
            const deviceToken = await getMeta<string>('device_token');
            const res = await fetch('/api/v1/scanner/registration/assign', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-Device-Token': deviceToken || '',
                    'X-Operator-Token': operatorToken || '',
                    Authorization: `Bearer ${operatorToken}`,
                },
                body: JSON.stringify({
                    person_id: selectedCandidate.id,
                    raw_uid: rawUid.trim(),
                    card_number: cardNumber.trim() || null,
                    client_request_id: crypto.randomUUID(),
                }),
            });

            const data = await res.json();
            if (!res.ok) {
                throw new Error(data.message || content.registrationModal.errAssignFail);
            }

            setSuccessMessage(content.registrationModal.successRegistered(selectedCandidate.name));

            // Trigger sync to pull newest identifier snapshot into IndexedDB
            try {
                await syncService.syncDeltas();
            } catch (syncErr) {
                console.warn('Sync after assign notice:', syncErr);
            }

            setTimeout(() => {
                onSuccess();
                onClose();
            }, 1200);
        } catch (err: any) {
            setError(err.message || content.registrationModal.errAssignSystem);
        } finally {
            setIsSubmitting(false);
        }
    };

    return (
        <ModalShell
            title={content.registrationModal.title}
            subtitle={content.registrationModal.subtitle}
            icon={<Icon d={ICON.card} />}
            accent="var(--mint)"
            onClose={onClose}
        >
            {/* Offline Warning (CRD-22) */}
            {!isOnline && (
                <div className="sc-alert space-y-2" style={{ background: 'var(--sun)' }}>
                    <div className="text-sm font-black">{content.registrationModal.offlineTitle}</div>
                    <p className="text-xs font-bold leading-relaxed">{content.registrationModal.offlineDesc}</p>
                    <button
                        type="button"
                        onClick={onClose}
                        className="sc-btn w-full py-2 text-xs bg-white"
                    >
                        {content.registrationModal.offlineCloseBtn}
                    </button>
                </div>
            )}

            {/* Online Flow */}
            {isOnline && (
                <>
                    {error && (
                        <div role="alert" className="sc-alert" style={{ background: '#FFD0DE' }}>
                            {error}
                        </div>
                    )}

                    {successMessage && (
                        <div role="status" className="sc-alert" style={{ background: '#B8F5D3' }}>
                            {successMessage}
                        </div>
                    )}

                    {/* Step 1: Operator Authentication if not authenticated */}
                    {!operatorToken ? (
                        <form onSubmit={handleOperatorLogin} className="space-y-4">
                            <p className="text-xs font-bold" style={{ color: 'var(--muted)' }}>
                                {content.registrationModal.authPrompt}
                            </p>
                            <div>
                                <label htmlFor="reg-email" className="sc-label">{content.registrationModal.emailLabel}</label>
                                <input
                                    id="reg-email"
                                    type="email"
                                    value={operatorEmail}
                                    onChange={(e) => setOperatorEmail(e.target.value)}
                                    required
                                    placeholder={content.registrationModal.emailPlaceholder}
                                    className="sc-field"
                                />
                            </div>
                            <div>
                                <label htmlFor="reg-pass" className="sc-label">{content.registrationModal.passwordLabel}</label>
                                <input
                                    id="reg-pass"
                                    type="password"
                                    value={operatorPassword}
                                    onChange={(e) => setOperatorPassword(e.target.value)}
                                    required
                                    placeholder="••••••••"
                                    className="sc-field"
                                />
                            </div>
                            <button
                                type="submit"
                                disabled={isAuthenticating}
                                className="sc-btn w-full py-2.5 text-sm text-white"
                                style={{ background: 'var(--grape)' }}
                            >
                                {isAuthenticating ? content.registrationModal.authenticating : content.registrationModal.loginBtn}
                            </button>
                        </form>
                    ) : (
                        /* Step 2: Search Person & Confirm Assign */
                        <div className="space-y-5">
                            <div>
                                <StepLabel n={1} htmlFor="reg-search">{content.registrationModal.searchStep}</StepLabel>
                                <div className="relative">
                                    <input
                                        id="reg-search"
                                        type="text"
                                        value={searchQuery}
                                        onChange={(e) => handleSearch(e.target.value)}
                                        placeholder={content.registrationModal.searchPlaceholder}
                                        autoComplete="off"
                                        className="sc-field"
                                    />
                                    {isSearching && (
                                        <span className="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-extrabold" style={{ color: 'var(--muted)' }}>
                                            {content.registrationModal.searching}
                                        </span>
                                    )}
                                </div>

                                {/* Candidates Results */}
                                {candidates.length > 0 && !selectedCandidate && (
                                    <ul
                                        className="mt-2 max-h-48 overflow-y-auto rounded-2xl bg-white"
                                        style={{ border: '3px solid var(--ink)' }}
                                    >
                                        {candidates.map((c, i) => (
                                            <li key={c.id} style={i > 0 ? { borderTop: '2px dashed rgba(31,22,51,.25)' } : undefined}>
                                                <button
                                                    type="button"
                                                    onClick={() => setSelectedCandidate(c)}
                                                    className="w-full text-left p-3 hover:bg-[#FFF4DC] transition-colors flex items-center justify-between gap-2 text-xs"
                                                >
                                                    <div className="min-w-0">
                                                        <div className="font-black text-sm">{c.name}</div>
                                                        <div className="font-bold" style={{ color: 'var(--muted)' }}>
                                                            {c.type === 'student' ? content.registrationModal.studentLabel : content.registrationModal.staffLabel} • {c.class_name ?? '-'} • {c.identifier_number ?? content.registrationModal.noNis}
                                                        </div>
                                                    </div>
                                                    {c.has_active_card && (
                                                        <span
                                                            className="px-2 py-0.5 rounded-full text-[10px] font-extrabold shrink-0"
                                                            style={{ background: 'var(--sun)', border: '2px solid var(--ink)' }}
                                                        >
                                                            {content.registrationModal.hasCardBadge}
                                                        </span>
                                                    )}
                                                </button>
                                            </li>
                                        ))}
                                    </ul>
                                )}

                                {/* Selected Candidate Display */}
                                {selectedCandidate && (
                                    <div
                                        className="mt-2 p-3 rounded-2xl flex items-center justify-between gap-3"
                                        style={{ background: '#E4DDFF', border: '3px solid var(--ink)', boxShadow: '3px 3px 0 var(--ink)' }}
                                    >
                                        <div className="min-w-0">
                                            <div className="font-black text-sm">{selectedCandidate.name}</div>
                                            <div className="text-xs font-bold" style={{ color: 'var(--muted)' }}>
                                                {selectedCandidate.type === 'student' ? content.registrationModal.studentLabel : content.registrationModal.staffLabel} • {selectedCandidate.class_name ?? '-'} • {selectedCandidate.identifier_number ?? '-'}
                                            </div>
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() => setSelectedCandidate(null)}
                                            className="sc-btn px-3 py-1 text-xs bg-white shrink-0"
                                            style={{ minHeight: 36 }}
                                        >
                                            {content.registrationModal.changeBtn}
                                        </button>
                                    </div>
                                )}
                            </div>

                            <div>
                                <StepLabel n={2} htmlFor="reg-uid">{content.registrationModal.uidStep}</StepLabel>
                                <input
                                    id="reg-uid"
                                    type="text"
                                    value={rawUid}
                                    onChange={(e) => setRawUid(e.target.value)}
                                    placeholder={content.registrationModal.uidPlaceholder}
                                    autoComplete="off"
                                    spellCheck={false}
                                    className="sc-field font-mono"
                                />
                            </div>

                            <div>
                                <StepLabel n={3} htmlFor="reg-num">{content.registrationModal.cardNumStep}</StepLabel>
                                <input
                                    id="reg-num"
                                    type="text"
                                    value={cardNumber}
                                    onChange={(e) => setCardNumber(e.target.value)}
                                    placeholder={content.registrationModal.cardNumPlaceholder}
                                    autoComplete="off"
                                    className="sc-field font-mono"
                                />
                            </div>

                            <div className="pt-1 flex items-center gap-3">
                                <button type="button" onClick={onClose} className="sc-btn flex-1 py-2.5 text-sm bg-white">
                                    {content.registrationModal.cancelBtn}
                                </button>
                                <button
                                    type="button"
                                    disabled={isSubmitting || !selectedCandidate || !rawUid.trim()}
                                    onClick={handleAssign}
                                    className="sc-btn flex-1 py-2.5 text-sm"
                                    style={{ background: 'var(--mint)' }}
                                >
                                    {isSubmitting ? content.registrationModal.submittingBtn : content.registrationModal.submitBtn}
                                </button>
                            </div>
                        </div>
                    )}
                </>
            )}
        </ModalShell>
    );
}
