import React, { useState } from 'react';
import { getMeta, setMeta } from '../../db';
import { usePinKeyboard } from '../../usePinKeyboard';
import { useScanI18n } from '../../ScanLocaleContext';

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
    const [isSettingNewPin, setIsSettingNewPin] = useState(false);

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

    return (
        <div className={`fixed inset-0 z-50 flex items-center justify-center p-4 ${isLockScreen ? 'bg-slate-900/90 backdrop-blur-xl' : 'bg-slate-900/70 backdrop-blur-xs'}`}>
            <div className="bg-white w-full max-w-sm rounded-3xl p-6 shadow-2xl border border-slate-100 space-y-6 text-center animate-in fade-in zoom-in-95 duration-200">
                <div className="space-y-1">
                    <div className="w-12 h-12 bg-indigo-50 text-indigo-600 rounded-2xl mx-auto flex items-center justify-center">
                        <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    </div>
                    <h2 className="text-lg font-bold text-slate-800">{isLockScreen ? content.pinModal.lockTitle : title ?? content.pinModal.defaultTitle}</h2>
                    <p className="text-xs text-slate-500">
                        {isLockScreen ? content.pinModal.lockSubtitle : content.pinModal.defaultSubtitle}
                    </p>
                </div>

                {/* PIN Display Dots */}
                <div className="flex items-center justify-center space-x-3 py-2">
                    {[0, 1, 2, 3, 4, 5].map((index) => (
                        <div
                            key={index}
                            className={`w-3.5 h-3.5 rounded-full transition-all ${index < pin.length ? 'bg-indigo-600 scale-110' : 'bg-slate-200'}`}
                        />
                    ))}
                </div>

                {error && <div className="text-xs text-rose-600 font-semibold">{error}</div>}

                {/* Numeric Keypad */}
                <div className="grid grid-cols-3 gap-2.5 max-w-[260px] mx-auto">
                    {['1', '2', '3', '4', '5', '6', '7', '8', '9'].map((digit) => (
                        <button
                            key={digit}
                            type="button"
                            onClick={() => handleDigit(digit)}
                            className="h-14 rounded-2xl bg-slate-50 hover:bg-slate-100 active:bg-indigo-50 active:text-indigo-600 text-lg font-bold text-slate-800 transition-colors shadow-xs"
                        >
                            {digit}
                        </button>
                    ))}
                    <button
                        type="button"
                        onClick={handleClear}
                        className="h-14 rounded-2xl bg-slate-50 hover:bg-slate-100 text-xs font-semibold text-slate-400"
                    >
                        {content.pinModal.clear}
                    </button>
                    <button
                        type="button"
                        onClick={() => handleDigit('0')}
                        className="h-14 rounded-2xl bg-slate-50 hover:bg-slate-100 text-lg font-bold text-slate-800"
                    >
                        0
                    </button>
                    <button
                        type="button"
                        onClick={handleBackspace}
                        aria-label={content.pinModal.backspaceAria}
                        className="h-14 rounded-2xl bg-slate-50 hover:bg-slate-100 text-slate-600 flex items-center justify-center"
                    >
                        <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2M3 12l6.414 6.414a2 2 0 001.414.586H19a2 2 0 002-2V7a2 2 0 00-2-2h-8.172a2 2 0 00-1.414.586L3 12z"/></svg>
                    </button>
                </div>

                <div className="space-y-2 pt-2">
                    <button
                        type="button"
                        onClick={handleSubmit}
                        disabled={pin.length < 4}
                        className="w-full py-3.5 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white font-semibold rounded-2xl text-sm shadow-md shadow-indigo-200 transition-all"
                    >
                        {content.pinModal.confirm}
                    </button>

                    {!isLockScreen && onClose && (
                        <button
                            type="button"
                            onClick={onClose}
                            className="w-full py-2.5 text-xs font-medium text-slate-400 hover:text-slate-600"
                        >
                            {content.pinModal.cancel}
                        </button>
                    )}
                </div>
            </div>
        </div>
    );
}
