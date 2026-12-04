import React, { useState } from 'react';
import { ModalShell, Icon, ICON } from './cartoon';
import { formatScanTime, getPersonRoleLabel } from '../../scan-content';
import { useScanI18n } from '../../ScanLocaleContext';
import type { PersonRecord } from '../../types';

interface EarlyDepartureModalProps {
    isOpen: boolean;
    person: PersonRecord | null;
    earlyMinutes: number;
    checkoutStart?: string;
    timezone?: string;
    onClose: () => void;
    onSubmit: (reason: string, customNotes?: string) => Promise<void> | void;
}

export function EarlyDepartureModal({
    isOpen,
    person,
    earlyMinutes,
    checkoutStart = '14:00',
    timezone = 'Asia/Jakarta',
    onClose,
    onSubmit,
}: EarlyDepartureModalProps) {
    const { locale, content } = useScanI18n();
    const isStaffOrTeacher = person?.type === 'teacher' || person?.type === 'staff';
    const reasons = isStaffOrTeacher ? content.earlyModal.staffReasons : content.earlyModal.studentReasons;
    const [selectedReasonId, setSelectedReasonId] = useState<string>('');
    const [customNotes, setCustomNotes] = useState<string>('');
    const [validationError, setValidationError] = useState<string | null>(null);
    const [isSubmitting, setIsSubmitting] = useState(false);

    if (!isOpen || !person) return null;

    const selectedReasonObj = reasons.find((r) => r.id === selectedReasonId);
    const isOtherSelected = selectedReasonId === content.earlyModal.otherReasonId;

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        if (isSubmitting) return;
        if (!selectedReasonObj) {
            setValidationError(content.earlyModal.errNoReason);
            return;
        }
        if (isOtherSelected && !customNotes.trim()) {
            setValidationError(content.earlyModal.errNoOtherNotes);
            return;
        }
        setValidationError(null);
        setIsSubmitting(true);
        try {
            await onSubmit(selectedReasonObj.label, customNotes.trim() || undefined);
        } finally {
            setIsSubmitting(false);
        }
    };

    const idLabel = isStaffOrTeacher ? 'NIP' : 'NIS';

    return (
        <ModalShell
            title={content.earlyModal.title}
            subtitle={content.earlyModal.subtitle(formatScanTime(checkoutStart, undefined, true, timezone, locale))}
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
                            {getPersonRoleLabel(person, locale)} • {idLabel}: {person.identifier_number}
                        </div>
                    </div>
                    <div className="text-right">
                        <span className="inline-block px-2 py-1 rounded-full text-xs font-black bg-amber-500 text-white">
                            {content.earlyModal.earlyBadge(earlyMinutes)}
                        </span>
                    </div>
                </div>

                <form onSubmit={handleSubmit} className="space-y-3">
                    <div>
                        <label className="block text-xs font-black uppercase tracking-wider mb-2" style={{ color: 'var(--ink)' }}>
                            {content.earlyModal.selectReasonLabel}
                        </label>
                        <div className="space-y-2">
                            {reasons.map((r) => (
                                <label
                                    key={r.id}
                                    className={`flex items-center gap-3 p-2.5 rounded-lg border-2 cursor-pointer transition-all ${
                                        selectedReasonId === r.id
                                            ? 'border-amber-500 bg-amber-50 font-bold'
                                            : 'border-gray-200 bg-white hover:bg-gray-50'
                                    }`}
                                >
                                    <input
                                        type="radio"
                                        name="early_reason"
                                        value={r.id}
                                        checked={selectedReasonId === r.id}
                                        onChange={() => {
                                            setSelectedReasonId(r.id);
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
                            {content.earlyModal.otherNotesLabel(isOtherSelected)}
                        </label>
                        <input
                            type="text"
                            value={customNotes}
                            onChange={(e) => {
                                setCustomNotes(e.target.value);
                                setValidationError(null);
                            }}
                            placeholder={content.earlyModal.notesPlaceholder}
                            className="w-full px-3 py-2 text-xs rounded-lg border-2 border-gray-300 focus:border-amber-500 focus:outline-none"
                            style={{ color: 'var(--ink)', background: '#fff' }}
                        />
                    </div>

                    {validationError && (
                        <div className="flex items-center gap-2 text-xs font-bold text-rose-600 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2">
                            <Icon d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" className="w-4 h-4 shrink-0" />
                            <span>{validationError}</span>
                        </div>
                    )}

                    <div className="pt-2 space-y-2">
                        <button
                            type="submit"
                            disabled={isSubmitting || !selectedReasonId}
                            className="sc-btn w-full py-3 text-sm text-white font-black bg-amber-500 hover:bg-amber-600 rounded-xl disabled:opacity-50"
                        >
                            {isSubmitting ? content.earlyModal.submitting : content.earlyModal.submitBtn}
                        </button>
                        <button
                            type="button"
                            onClick={onClose}
                            className="w-full py-2 text-xs font-extrabold text-rose-600 hover:underline"
                        >
                            {content.earlyModal.cancelBtn}
                        </button>
                    </div>
                </form>
            </div>
        </ModalShell>
    );
}
