import React, { useState } from 'react';
import { getMeta, setMeta } from '../../db';
import { usePinKeyboard } from '../../usePinKeyboard';
import { useScanI18n } from '../../ScanLocaleContext';
import { ModalShell, Icon, ICON } from './cartoon';

interface OperatorPinModalProps {
    isOpen: boolean;
    isLockScreen?: boolean;
    onClose?: () => void;
    onSuccess: () => void;
    title?: string;
}

function SleepyCard() {
    return (
        <svg viewBox="0 0 120 90" className="w-28 h-20 mx-auto" aria-hidden="true">
            <rect x="22" y="22" width="68" height="52" rx="14" fill="#FFD23F" stroke="#1F1633" strokeWidth="4" />
            <rect x="30" y="30" width="13" height="10" rx="3" fill="#fff" stroke="#1F1633" strokeWidth="2.5" />
            <g fill="none" stroke="#1F1633" strokeWidth="4" strokeLinecap="round">
                <path d="M38 52 q6 6 12 0" />
                <path d="M62 52 q6 6 12 0" />
                <path d="M50 62 q6 4 12 0" />
            </g>
            <circle cx="34" cy="60" r="4" fill="#FF6B9D" opacity=".55" />
            <circle cx="78" cy="60" r="4" fill="#FF6B9D" opacity=".55" />
            <g className="sc-float" fontWeight="900" fill="#1F1633">
                <text x="94" y="30" fontSize="16">Z</text>
                <text x="104" y="16" fontSize="11">z</text>
            </g>
        </svg>
    );
}

export function OperatorPinModal({
    isOpen,
    isLockScreen = false,
    onClose,
    onSuccess,
    title,
}: OperatorPinModalProps) {
    const { content } = useScanI18n();
    const [pin, setPin] = useState('');
    const [error, setError] = useState<string | null>(null);
    const [shake, setShake] = useState(0);

    const handleDigit = (digit: string) => {
        if (pin.length < 6) {
            setPin((prev) => prev + digit);
            setError(null);
        }
    };

    const handleBackspace = () => {
        setPin((prev) => prev.slice(0, -1));
        setError(null);
    };

    const handleClear = () => {
        setPin('');
        setError(null);
    };

    const handleSubmit = async () => {
        if (pin.length < 4) {
            setError(content.pinModal.minDigitsError);
            setShake((s) => s + 1);
            return;
        }

        const storedPin = await getMeta<string>('operator_pin');

        if (!storedPin) {
            // First time setup
            await setMeta('operator_pin', pin);
            setPin('');
            onSuccess();
            return;
        }

        if (storedPin === pin) {
            setPin('');
            setError(null);
            onSuccess();
        } else {
            setError(content.pinModal.wrongPinError);
            setShake((s) => s + 1);
            setPin('');
        }
    };

    usePinKeyboard({
        isOpen,
        isLockScreen,
        pinLength: pin.length,
        onDigit: handleDigit,
        onBackspace: handleBackspace,
        onClear: handleClear,
        onSubmit: handleSubmit,
        onClose,
    });

    if (!isOpen) return null;

    const keyClass = 'sc-btn h-14 text-xl bg-white flex items-center justify-center';

    return (
        <ModalShell
            title={isLockScreen ? content.pinModal.lockTitle : title ?? content.pinModal.defaultTitle}
            subtitle={isLockScreen ? content.pinModal.lockSubtitle : content.pinModal.defaultSubtitle}
            icon={<Icon d={ICON.lock} />}
            accent="var(--grape)"
            maxWidth="max-w-sm"
            lock={isLockScreen}
            onClose={isLockScreen ? undefined : onClose}
        >
            {isLockScreen && <SleepyCard />}

            {/* PIN Display Dots */}
            <div
                key={shake}
                className={`flex items-center justify-center gap-3 py-1 ${shake > 0 ? 'sc-shake' : ''}`}
                aria-label={content.pinModal.digitsEntered(pin.length)}
            >
                {[0, 1, 2, 3, 4, 5].map((index) => (
                    <div
                        key={index}
                        className="w-4 h-4 rounded-full transition-transform"
                        style={{
                            background: index < pin.length ? 'var(--grape)' : '#fff',
                            border: '3px solid var(--ink)',
                            transform: index < pin.length ? 'scale(1.2)' : 'scale(1)',
                        }}
                    />
                ))}
            </div>

            <div className="min-h-[1.25rem] text-center">
                {error && (
                    <span role="alert" className="text-xs font-black" style={{ color: '#C21858' }}>
                        {error}
                    </span>
                )}
            </div>

            {/* Numeric Keypad */}
            <div className="grid grid-cols-3 gap-3 max-w-[270px] mx-auto pb-1">
                {['1', '2', '3', '4', '5', '6', '7', '8', '9'].map((digit) => (
                    <button key={digit} type="button" onClick={() => handleDigit(digit)} className={keyClass}>
                        {digit}
                    </button>
                ))}
                <button
                    type="button"
                    onClick={handleClear}
                    className="sc-btn h-14 text-xs flex items-center justify-center"
                    style={{ background: 'var(--cream)' }}
                >
                    {content.pinModal.clear}
                </button>
                <button type="button" onClick={() => handleDigit('0')} className={keyClass}>
                    0
                </button>
                <button
                    type="button"
                    onClick={handleBackspace}
                    aria-label={content.pinModal.backspaceAria}
                    className="sc-btn h-14 flex items-center justify-center"
                    style={{ background: 'var(--sun)' }}
                >
                    <Icon d={ICON.backspace} />
                </button>
            </div>

            <div className="space-y-2 pt-1">
                <button
                    type="button"
                    onClick={handleSubmit}
                    disabled={pin.length < 4}
                    className="sc-btn w-full py-3 text-sm text-white"
                    style={{ background: 'var(--grape)' }}
                >
                    {content.pinModal.confirm}
                </button>

                {!isLockScreen && onClose && (
                    <button type="button" onClick={onClose} className="w-full py-2 text-xs font-extrabold underline" style={{ color: 'var(--muted)' }}>
                        {content.pinModal.cancel}
                    </button>
                )}
            </div>
        </ModalShell>
    );
}
