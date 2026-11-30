import React, { useState } from 'react';
import { ModalShell, Icon, ICON } from './cartoon';
import { getPersonRoleLabel, formatIndonesianTime } from '../../scan-content';
import type { PersonRecord } from '../../types';

interface EarlyDepartureModalProps {
    isOpen: boolean;
    person: PersonRecord | null;
    earlyMinutes: number;
    checkoutStart?: string;
    timezone?: string;
    onClose: () => void;
    onSubmit: (reason: string, customNotes?: string) => void;
}

const STUDENT_REASONS = [
    { id: 'sakit', label: '🏥 Sakit / Pulang via UKS' },
    { id: 'izin_keluarga', label: '🏠 Izin Urusan Keluarga' },
    { id: 'dispensasi', label: '🏆 Dispensasi Lomba / Tugas Sekolah' },
    { id: 'mendesak', label: '⚠️ Keperluan Mendesak Lainnya' },
];

const STAFF_REASONS = [
    { id: 'sakit', label: '🏥 Sakit / Izin Kesehatan' },
    { id: 'izin_keluarga', label: '🏠 Izin Urusan Keluarga' },
    { id: 'tugas_luar', label: '💼 Dinas Luar / Rapat Eksternal' },
    { id: 'mendesak', label: '⚠️ Keperluan Mendesak Lainnya' },
];

export function EarlyDepartureModal({
    isOpen,
    person,
    earlyMinutes,
    checkoutStart = '14:00',
    timezone = 'Asia/Jakarta',
    onClose,
    onSubmit,
}: EarlyDepartureModalProps) {
    const isStaffOrTeacher = person?.type === 'teacher' || person?.type === 'staff';
    const reasons = isStaffOrTeacher ? STAFF_REASONS : STUDENT_REASONS;
    const [selectedReason, setSelectedReason] = useState<string>('');
    const [customNotes, setCustomNotes] = useState<string>('');
    const [validationError, setValidationError] = useState<string | null>(null);

    if (!isOpen || !person) return null;

    const isOtherSelected = selectedReason.includes('Keperluan Mendesak Lainnya');

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (!selectedReason) {
            setValidationError('Silakan pilih alasan pulang lebih awal terlebih dahulu.');
            return;
        }
        if (isOtherSelected && !customNotes.trim()) {
            setValidationError('Silakan isi keterangan tambahan untuk alasan ini.');
            return;
        }
        setValidationError(null);
        onSubmit(selectedReason, customNotes.trim() || undefined);
    };

    const idLabel = isStaffOrTeacher ? 'NIP' : 'NIS';

    return (
        <ModalShell
            title="Pulang Lebih Awal Terdeteksi"
            subtitle={`Jam kepulangan resmi belum tiba (${formatIndonesianTime(checkoutStart, undefined, true, timezone)}). Alasan wajib diisi!`}
            icon={<Icon d={ICON.history} />}
            accent="#F59E0B"
            maxWidth="max-w-md"
            lock={true}
            onClose={onClose}
        >
            <div className="space-y-4 text-left">
                {/* Person Card */}
                <div
                    className="p-3 rounded-xl flex items-center justify-between"
                    style={{ background: 'rgba(245, 158, 11, 0.1)', border: '2px solid #F59E0B' }}
                >
                    <div>
                        <div className="font-extrabold text-sm" style={{ color: 'var(--ink)' }}>
                            {person.name}
                        </div>
                        <div className="text-xs font-semibold" style={{ color: 'var(--muted)' }}>
                            {getPersonRoleLabel(person)} • {idLabel}: {person.identifier_number}
                        </div>
                    </div>
                    <div className="text-right">
                        <span className="inline-block px-2 py-1 rounded-full text-xs font-black bg-amber-500 text-white">
                            {earlyMinutes} m Lebih Awal
                        </span>
                    </div>
                </div>

                <form onSubmit={handleSubmit} className="space-y-3">
                    <div>
                        <label className="block text-xs font-black uppercase tracking-wider mb-2" style={{ color: 'var(--ink)' }}>
                            Pilih Alasan Pulang Lebih Awal (Wajib):
                        </label>
                        <div className="space-y-2">
                            {reasons.map((r) => (
                                <label
                                    key={r.id}
                                    className={`flex items-center gap-3 p-2.5 rounded-lg border-2 cursor-pointer transition-all ${
                                        selectedReason === r.label
                                            ? 'border-amber-500 bg-amber-50 font-bold'
                                            : 'border-gray-200 bg-white hover:bg-gray-50'
                                    }`}
                                >
                                    <input
                                        type="radio"
                                        name="early_reason"
                                        value={r.label}
                                        checked={selectedReason === r.label}
                                        onChange={() => {
                                            setSelectedReason(r.label);
                                            setValidationError(null);
                                        }}
                                        className="w-4 h-4 text-amber-500"
                                    />
                                    <span className="text-xs" style={{ color: 'var(--ink)' }}>
                                        {r.label}
                                    </span>
                                </label>
                            ))}
                        </div>
                    </div>

                    <div>
                        <label className="block text-xs font-black uppercase tracking-wider mb-1" style={{ color: 'var(--ink)' }}>
                            Catatan Tambahan {isOtherSelected ? '(Wajib)' : '(Opsional)'}:
                        </label>
                        <input
                            type="text"
                            value={customNotes}
                            onChange={(e) => {
                                setCustomNotes(e.target.value);
                                setValidationError(null);
                            }}
                            placeholder="Contoh: Dijemput orang tua karena demam tinggi"
                            className="w-full px-3 py-2 text-xs rounded-lg border-2 border-gray-300 focus:border-amber-500 focus:outline-none"
                            style={{ color: 'var(--ink)', background: '#fff' }}
                        />
                    </div>

                    {validationError && (
                        <div className="text-xs font-bold text-rose-600 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2">
                            ⚠️ {validationError}
                        </div>
                    )}

                    <div className="pt-2 space-y-2">
                        <button
                            type="submit"
                            className="sc-btn w-full py-3 text-sm text-white font-black bg-amber-500 hover:bg-amber-600 rounded-xl"
                        >
                            Simpan Alasan &amp; Catat Pulang
                        </button>
                        <button
                            type="button"
                            onClick={onClose}
                            className="w-full py-2 text-xs font-extrabold text-rose-600 hover:underline"
                        >
                            Batalkan Tap (Tidak Jadi Pulang)
                        </button>
                    </div>
                </form>
            </div>
        </ModalShell>
    );
}
