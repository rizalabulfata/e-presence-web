import React, { useState } from 'react';
import { getMeta, setMeta } from '../../db';
import { usePinKeyboard } from '../../usePinKeyboard';
import { useScanI18n } from '../../ScanLocaleContext';
import { ModalShell, Icon, ICON, RoboAbsen } from './retro';

interface OperatorPinModalProps {
    isOpen: boolean;
    isLockScreen?: boolean;
    onClose?: () => void;
    onSuccess: () => void;
    title?: string;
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

    const keyClass = 'rt-btn rt-b-paper h-14 text-2xl flex items-center justify-center';

    return (
        <ModalShell
            title={isLockScreen ? content.pinModal.lockTitle : title ?? content.pinModal.defaultTitle}
            subtitle={isLockScreen ? content.pinModal.lockSubtitle : content.pinModal.defaultSubtitle}
            icon={<Icon d={ICON.lock} />}
            accent="var(--mustard)"
            maxWidth="max-w-sm"
            lock={isLockScreen}
            onClose={isLockScreen ? undefined : onClose}
        >
            {isLockScreen && (
                <div className="flex justify-center -mt-1">
                    <RoboAbsen mood="sleep" className="w-24 h-24" />
                </div>
            )}

            {/* LED readout: amber lamps light up as digits are entered */}
            <div
                key={shake}
                className={`mx-auto flex items-center justify-center gap-3 px-4 py-3 w-fit ${shake > 0 ? 'rt-shake' : ''}`}
                style={{
                    background: 'var(--dark)',
                    border: '2px solid #120C07',
                    borderRadius: 8,
                    boxShadow: 'inset 0 3px 8px rgba(0,0,0,.6), 0 2px 0 rgba(58,42,31,.4)',
                }}
                role="img"
                aria-label={content.pinModal.digitsEntered(pin.length)}
            >
                {[0, 1, 2, 3, 4, 5].map((index) => (
                    <span
                        key={index}
                        className="rt-lamp"
                        style={
                            {
                                '--l': index < pin.length ? '#FFC53D' : '#4A3A2C',
                                width: 16,
                                height: 16,
                                boxShadow: index < pin.length ? '0 0 10px #FFC53D, 0 0 0 2px #120C07' : '0 0 0 2px #120C07',
                            } as React.CSSProperties
                        }
                    />
                ))}
            </div>

            <div className="min-h-[1.25rem] text-center">
                {error && (
                    <span role="alert" className="text-xs font-extrabold italic" style={{ color: 'var(--brick)' }}>
                        {error}
                    </span>
                )}
            </div>

            {/* Numeric Keypad */}
            <div className="grid grid-cols-3 gap-3 max-w-[270px] mx-auto pb-1">
                {['1', '2', '3', '4', '5', '6', '7', '8', '9'].map((digit) => (
                    <button key={digit} type="button" onClick={() => handleDigit(digit)} className={`${keyClass} rt-display`}>
                        {digit}
                    </button>
                ))}
                <button type="button" onClick={handleClear} className="rt-btn rt-b-mustard h-14 text-[11px] flex items-center justify-center">
                    {content.pinModal.clear}
                </button>
                <button type="button" onClick={() => handleDigit('0')} className={`${keyClass} rt-display`}>
                    0
                </button>
                <button
                    type="button"
                    onClick={handleBackspace}
                    aria-label={content.pinModal.backspaceAria}
                    className="rt-btn rt-b-orange h-14 flex items-center justify-center"
                >
                    <Icon d={ICON.backspace} />
                </button>
            </div>

            <div className="space-y-2 pt-1">
                <button
                    type="button"
                    onClick={handleSubmit}
                    disabled={pin.length < 4}
                    className="rt-btn rt-b-teal w-full py-3 text-sm"
                >
                    {content.pinModal.confirm}
                </button>

                {!isLockScreen && onClose && (
                    <button type="button" onClick={onClose} className="w-full py-2 text-xs font-bold italic underline rt-muted">
                        {content.pinModal.cancel}
                    </button>
                )}
            </div>
        </ModalShell>
    );
}
