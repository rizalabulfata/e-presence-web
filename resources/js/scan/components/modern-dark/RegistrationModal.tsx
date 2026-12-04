import React, { useState, useEffect } from 'react';
import { getMeta } from '../../db';
import { syncService } from '../../sync-service';
import { useScanI18n } from '../../ScanLocaleContext';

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

    // Handle Candidate Search
    const handleSearch = async (queryText: string) => {
        setSearchQuery(queryText);
        if (queryText.trim().length < 2) {
            setCandidates([]);
            return;
        }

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

            setCandidates(data.candidates || []);
        } catch (err: any) {
            setError(err.message || content.registrationModal.errSearchSystem);
        } finally {
            setIsSearching(false);
        }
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
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-md animate-in fade-in duration-200">
            <div className="w-full max-w-lg bg-slate-900 border border-slate-800 rounded-3xl shadow-2xl p-6 md:p-8 space-y-6 max-h-[90vh] overflow-y-auto">
                {/* Header */}
                <div className="flex items-center justify-between border-b border-slate-800 pb-4">
                    <div>
                        <h3 className="text-xl font-bold text-white flex items-center gap-2">
                            <svg className="w-5 h-5 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="2">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                            </svg>
                            <span>{content.registrationModal.title}</span>
                        </h3>
                        <p className="text-xs text-slate-400 mt-0.5">{content.registrationModal.subtitle}</p>
                    </div>
                    <button
                        onClick={onClose}
                        aria-label={content.pairingModal.closeAria}
                        className="w-8 h-8 rounded-full bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white flex items-center justify-center transition"
                    >
                        ✕
                    </button>
                </div>

                {/* Offline Warning (CRD-22) */}
                {!isOnline && (
                    <div className="p-4 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-amber-200 text-sm space-y-2">
                        <div className="font-bold flex items-center gap-2">
                            <svg className="w-4 h-4 text-amber-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="2">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <span>{content.registrationModal.offlineTitle}</span>
                        </div>
                        <p className="text-xs text-amber-300/90 leading-relaxed">
                            {content.registrationModal.offlineDesc}
                        </p>
                        <button
                            onClick={onClose}
                            className="mt-2 w-full py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs transition"
                        >
                            {content.registrationModal.offlineCloseBtn}
                        </button>
                    </div>
                )}

                {/* Online Flow */}
                {isOnline && (
                    <>
                        {/* Error Alert */}
                        {error && (
                            <div className="p-3 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs font-medium">
                                {error}
                            </div>
                        )}

                        {/* Success Alert */}
                        {successMessage && (
                            <div className="p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-xs font-medium">
                                {successMessage}
                            </div>
                        )}

                        {/* Step 1: Operator Authentication if not authenticated */}
                        {!operatorToken ? (
                            <form onSubmit={handleOperatorLogin} className="space-y-4">
                                <div className="text-xs text-slate-400">
                                    {content.registrationModal.authPrompt}
                                </div>
                                <div className="space-y-3">
                                    <div>
                                        <label className="block text-xs font-medium text-slate-300 mb-1">{content.registrationModal.emailLabel}</label>
                                        <input
                                            type="email"
                                            value={operatorEmail}
                                            onChange={(e) => setOperatorEmail(e.target.value)}
                                            required
                                            placeholder={content.registrationModal.emailPlaceholder}
                                            className="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500"
                                        />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-slate-300 mb-1">{content.registrationModal.passwordLabel}</label>
                                        <input
                                            type="password"
                                            value={operatorPassword}
                                            onChange={(e) => setOperatorPassword(e.target.value)}
                                            required
                                            placeholder="••••••••"
                                            className="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500"
                                        />
                                    </div>
                                </div>
                                <button
                                    type="submit"
                                    disabled={isAuthenticating}
                                    className="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs transition disabled:opacity-50"
                                >
                                    {isAuthenticating ? content.registrationModal.authenticating : content.registrationModal.loginBtn}
                                </button>
                            </form>
                        ) : (
                            /* Step 2: Search Person & Confirm Assign */
                            <div className="space-y-5">
                                {/* Search Candidate */}
                                <div>
                                    <label className="block text-xs font-semibold text-slate-300 mb-1">
                                        1. {content.registrationModal.searchStep}
                                    </label>
                                    <div className="relative">
                                        <input
                                            type="text"
                                            value={searchQuery}
                                            onChange={(e) => handleSearch(e.target.value)}
                                            placeholder={content.registrationModal.searchPlaceholder}
                                            className="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500"
                                        />
                                        {isSearching && (
                                            <span className="absolute right-3 top-2.5 text-xs text-slate-400">{content.registrationModal.searching}</span>
                                        )}
                                    </div>

                                    {/* Candidates Results */}
                                    {candidates.length > 0 && !selectedCandidate && (
                                        <div className="mt-2 max-h-48 overflow-y-auto divide-y divide-slate-800 rounded-xl bg-slate-950/60 border border-slate-800">
                                            {candidates.map((c) => (
                                                <button
                                                    key={c.id}
                                                    type="button"
                                                    onClick={() => setSelectedCandidate(c)}
                                                    className="w-full text-left p-2.5 hover:bg-slate-800/80 transition flex items-center justify-between text-xs"
                                                >
                                                    <div>
                                                        <div className="font-semibold text-white">{c.name}</div>
                                                        <div className="text-slate-400">
                                                            {c.type === 'student' ? content.registrationModal.studentLabel : content.registrationModal.staffLabel} • {c.class_name ?? '-'} • {c.identifier_number ?? content.registrationModal.noNis}
                                                        </div>
                                                    </div>
                                                    {c.has_active_card && (
                                                        <span className="px-2 py-0.5 rounded text-[10px] bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                                            {content.registrationModal.hasCardBadge}
                                                        </span>
                                                    )}
                                                </button>
                                            ))}
                                        </div>
                                    )}

                                    {/* Selected Candidate Display */}
                                    {selectedCandidate && (
                                        <div className="mt-2 p-3 rounded-xl bg-indigo-950/40 border border-indigo-500/40 flex items-center justify-between">
                                            <div>
                                                <div className="font-bold text-sm text-white">{selectedCandidate.name}</div>
                                                <div className="text-xs text-indigo-300">
                                                    {selectedCandidate.type === 'student' ? content.registrationModal.studentLabel : content.registrationModal.staffLabel} • {selectedCandidate.class_name ?? '-'} • {selectedCandidate.identifier_number ?? '-'}
                                                </div>
                                            </div>
                                            <button
                                                type="button"
                                                onClick={() => setSelectedCandidate(null)}
                                                className="text-xs text-indigo-300 hover:text-white underline"
                                            >
                                                {content.registrationModal.changeBtn}
                                            </button>
                                        </div>
                                    )}
                                </div>

                                {/* Step 2: Card UID Input */}
                                <div>
                                    <label className="block text-xs font-semibold text-slate-300 mb-1">
                                        2. {content.registrationModal.uidStep}
                                    </label>
                                    <input
                                        type="text"
                                        value={rawUid}
                                        onChange={(e) => setRawUid(e.target.value)}
                                        placeholder={content.registrationModal.uidPlaceholder}
                                        className="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-sm font-mono text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500"
                                    />
                                </div>

                                {/* Optional Card Number Label */}
                                <div>
                                    <label className="block text-xs font-semibold text-slate-300 mb-1">
                                        3. {content.registrationModal.cardNumStep}
                                    </label>
                                    <input
                                        type="text"
                                        value={cardNumber}
                                        onChange={(e) => setCardNumber(e.target.value)}
                                        placeholder={content.registrationModal.cardNumPlaceholder}
                                        className="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-sm font-mono text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500"
                                    />
                                </div>

                                {/* Action Buttons */}
                                <div className="pt-2 flex items-center gap-3">
                                    <button
                                        type="button"
                                        onClick={onClose}
                                        className="flex-1 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs transition"
                                    >
                                        {content.registrationModal.cancelBtn}
                                    </button>
                                    <button
                                        type="button"
                                        disabled={isSubmitting || !selectedCandidate || !rawUid.trim()}
                                        onClick={handleAssign}
                                        className="flex-1 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs transition disabled:opacity-50"
                                    >
                                        {isSubmitting ? content.registrationModal.submittingBtn : content.registrationModal.submitBtn}
                                    </button>
                                </div>
                            </div>
                        )}
                    </>
                )}
            </div>
        </div>
    );
}
