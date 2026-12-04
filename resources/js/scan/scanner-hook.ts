import { useEffect, useRef } from 'react';

interface ScannerHookOptions {
    onScan: (scannedValue: string) => void;
    maxIntervalMs?: number; // Maximum ms between keypresses for barcode/RFID wedge (wedge bursts are typically <20ms)
    minCodeLength?: number;
    disabled?: boolean;
}

export function useRfidWedgeScanner({
    onScan,
    maxIntervalMs = 50,
    minCodeLength = 4,
    disabled = false,
}: ScannerHookOptions) {
    const bufferRef = useRef<string>('');
    const lastKeyTimeRef = useRef<number>(0);
    const lastDispatchRef = useRef<{ code: string; time: number }>({ code: '', time: 0 });

    useEffect(() => {
        if (disabled) return;

        const handleKeyDown = (e: KeyboardEvent) => {
            // Ignore keystrokes when typing into input/textarea unless it's the dedicated scanner input
            const target = e.target as HTMLElement | null;
            if (target && (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA')) {
                // allow wedge to operate even inside general inputs or skip if user focused
                if (!target.classList.contains('scanner-input')) {
                    return;
                }
            }

            const now = performance.now();
            const timeDiff = now - lastKeyTimeRef.current;
            lastKeyTimeRef.current = now;

            if (e.key === 'Enter') {
                const scanned = bufferRef.current.trim();
                bufferRef.current = '';

                if (scanned.length >= minCodeLength) {
                    e.preventDefault();
                    // Normalize: uppercase, remove non-alphanumeric separators if standard UID
                    const normalized = scanned.toUpperCase().replace(/[^A-Z0-9]/g, '');
                    const finalCode = normalized.length > 0 ? normalized : scanned;

                    if (
                        lastDispatchRef.current.code === finalCode &&
                        now - lastDispatchRef.current.time < 300
                    ) {
                        return;
                    }
                    lastDispatchRef.current = { code: finalCode, time: now };

                    onScan(finalCode);
                }
                return;
            }

            // If time since last key is too long (human typing speed), reset buffer
            if (timeDiff > maxIntervalMs && bufferRef.current.length > 0) {
                bufferRef.current = '';
            }

            // Only capture printable single characters
            if (e.key.length === 1) {
                bufferRef.current += e.key;
            }
        };

        window.addEventListener('keydown', handleKeyDown);
        return () => window.removeEventListener('keydown', handleKeyDown);
    }, [onScan, maxIntervalMs, minCodeLength, disabled]);
}
