import { useEffect, useRef } from 'react';

interface UsePinKeyboardOptions {
    isOpen: boolean;
    isLockScreen: boolean;
    pinLength: number;
    onDigit: (digit: string) => void;
    onBackspace: () => void;
    onClear: () => void;
    onSubmit: () => void;
    onClose?: () => void;
}

/**
 * Enables physical keyboard number keys (0-9), Backspace, Delete, Enter, and Escape
 * on desktop/computer when the Operator PIN modal or lock screen is active.
 */
export function usePinKeyboard({
    isOpen,
    isLockScreen,
    pinLength,
    onDigit,
    onBackspace,
    onClear,
    onSubmit,
    onClose,
}: UsePinKeyboardOptions): void {
    const handlersRef = useRef({
        onDigit,
        onBackspace,
        onClear,
        onSubmit,
        onClose,
        pinLength,
    });
    handlersRef.current = {
        onDigit,
        onBackspace,
        onClear,
        onSubmit,
        onClose,
        pinLength,
    };

    useEffect(() => {
        if (!isOpen) return;

        const handleKeyDown = (e: KeyboardEvent) => {
            if (e.ctrlKey || e.metaKey || e.altKey) return;

            if (e.key >= '0' && e.key <= '9') {
                e.preventDefault();
                handlersRef.current.onDigit(e.key);
                return;
            }

            if (e.key === 'Backspace') {
                e.preventDefault();
                handlersRef.current.onBackspace();
                return;
            }

            if (e.key === 'Delete') {
                e.preventDefault();
                handlersRef.current.onClear();
                return;
            }

            if (e.key === 'Enter') {
                e.preventDefault();
                if (handlersRef.current.pinLength >= 4) {
                    handlersRef.current.onSubmit();
                }
                return;
            }

            if (e.key === 'Escape' && !isLockScreen && handlersRef.current.onClose) {
                e.preventDefault();
                handlersRef.current.onClose();
            }
        };

        window.addEventListener('keydown', handleKeyDown);
        return () => window.removeEventListener('keydown', handleKeyDown);
    }, [isOpen, isLockScreen]);
}
