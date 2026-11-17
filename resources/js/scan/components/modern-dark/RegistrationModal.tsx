import React, { useState, useEffect } from 'react';
import { getMeta } from '../../db';
import { syncService } from '../../sync-service';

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
                throw new Error(data.message || 'Login operator gagal.');
            }

            sessionStorage.setItem('kiosk_operator_token', data.token);
            setOperatorToken(data.token);
            setOperatorPassword('');
        } catch (err: any) {
            setError(err.message || 'Gagal masuk sebagai operator.');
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
                throw new Error(data.message || 'Gagal mencari calon pemilik kartu.');
            }

            setCandidates(data.candidates || []);
        } catch (err: any) {
            setError(err.message || 'Terjadi kesalahan saat mencari nama/NIS.');
        } finally {
            setIsSearching(false);
        }
    };

    // Handle Card Assignment
    const handleAssign = async () => {
        if (!selectedCandidate) {
            setError('Pilih siswa atau staf terlebih dahulu.');
            return;
        }

        if (!rawUid.trim()) {
            setError('UID Kartu RFID wajib diisi atau ditap.');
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
                throw new Error(data.message || 'Gagal menugaskan kartu.');
            }

            setSuccessMessage(`Berhasil! Kartu terdaftar untuk ${selectedCandidate.name}.`);

            // Trigger sync to pull newest identifier snapshot into IndexedDB
            try {
                await syncService.pullSync();
            } catch (syncErr) {
                console.warn('Sync after assign notice:', syncErr);
            }

            setTimeout(() => {
                onSuccess();
                onClose();
            }, 1200);
        } catch (err: any) {
            setError(err.message || 'Gagal mendaftarkan kartu RFID.');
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
                            <span>💳</span> Pendaftaran Kartu RFID Kiosk
                        </h3>
                        <p className="text-xs text-slate-400 mt-0.5">Mode pendaftaran langsung operator di scanner.</p>
                    </div>
                    <button
                        onClick={onClose}
                        className="w-8 h-8 rounded-full bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white flex items-center justify-center transition"
                    >
                        ✕
                    </button>
                </div>

                {/* Offline Warning (CRD-22) */}
                {!isOnline && (
                    <div className="p-4 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-amber-200 text-sm space-y-2">
                        <div className="font-bold flex items-center gap-2">
                            <span>⚠️</span> Perangkat Sedang Offline
                        </div>
                        <p className="text-xs text-amber-300/90 leading-relaxed">
                            Pendaftaran kartu baru secara instan memerlukan koneksi internet aktif ke server.
                            Kartu yang baru saja ditap telah disimpan ke antrean offline ('Unassigned Queue')
                            dan dapat dihubungkan nanti melalui Panel Admin.
                        </p>
                        <button
                            onClick={onClose}
                            className="mt-2 w-full py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs transition"
                        >
                            Tutup & Simpan di Antrean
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
                                    Masukkan kredensial akun operator untuk mengotorisasi pendaftaran kartu baru.
                                </div>
                                <div className="space-y-3">
                                    <div>
                                        <label className="block text-xs font-medium text-slate-300 mb-1">Email Operator</label>
                                        <input
                                            type="email"
                                            value={operatorEmail}
                                            onChange={(e) => setOperatorEmail(e.target.value)}
                                            required
                                            placeholder="operator@sekolah.sch.id"
                                            className="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500"
                                        />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-slate-300 mb-1">Kata Sandi</label>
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
                                    {isAuthenticating ? 'Memverifikasi...' : 'Masuk sebagai Operator'}
                                </button>
                            </form>
                        ) : (
                            /* Step 2: Search Person & Confirm Assign */
                            <div className="space-y-5">
                                {/* Search Candidate */}
                                <div>
                                    <label className="block text-xs font-semibold text-slate-300 mb-1">
                                        1. Cari Calon Pemilik (Nama / NIS / NIP)
                                    </label>
                                    <div className="relative">
                                        <input
                                            type="text"
                                            value={searchQuery}
                                            onChange={(e) => handleSearch(e.target.value)}
                                            placeholder="Ketik minimal 2 karakter..."
                                            className="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500"
                                        />
                                        {isSearching && (
                                            <span className="absolute right-3 top-2.5 text-xs text-slate-400">Mencari...</span>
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
                                                            {c.type === 'student' ? 'Siswa' : 'Staf'} • {c.class_name ?? '-'} • {c.identifier_number ?? 'Tanpa NIS'}
                                                        </div>
                                                    </div>
                                                    {c.has_active_card && (
                                                        <span className="px-2 py-0.5 rounded text-[10px] bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                                            Ada Kartu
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
                                                    {selectedCandidate.type === 'student' ? 'Siswa' : 'Staf'} • {selectedCandidate.class_name ?? '-'} • {selectedCandidate.identifier_number ?? '-'}
                                                </div>
                                            </div>
                                            <button
                                                type="button"
                                                onClick={() => setSelectedCandidate(null)}
                                                className="text-xs text-indigo-300 hover:text-white underline"
                                            >
                                                Ganti
                                            </button>
                                        </div>
                                    )}
                                </div>

                                {/* Step 2: Card UID Input */}
                                <div>
                                    <label className="block text-xs font-semibold text-slate-300 mb-1">
                                        2. UID Kartu RFID (Otomatis dari Tap atau Manual)
                                    </label>
                                    <input
                                        type="text"
                                        value={rawUid}
                                        onChange={(e) => setRawUid(e.target.value)}
                                        placeholder="cth. 04A1B2C3D4"
                                        className="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-sm font-mono text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500"
                                    />
                                </div>

                                {/* Optional Card Number Label */}
                                <div>
                                    <label className="block text-xs font-semibold text-slate-300 mb-1">
                                        3. Nomor / Label Tercetak pada Kartu (Opsional)
                                    </label>
                                    <input
                                        type="text"
                                        value={cardNumber}
                                        onChange={(e) => setCardNumber(e.target.value)}
                                        placeholder="cth. CRD-2026-001"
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
                                        Batal
                                    </button>
                                    <button
                                        type="button"
                                        disabled={isSubmitting || !selectedCandidate || !rawUid.trim()}
                                        onClick={handleAssign}
                                        className="flex-1 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs transition disabled:opacity-50"
                                    >
                                        {isSubmitting ? 'Mendaftarkan...' : 'Konfirmasi & Daftarkan'}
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
