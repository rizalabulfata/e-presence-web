import type { IdentifierDriver, DriverScanEvent, DriverStatus } from './types';
import { hashRfidCredential } from '../crypto';

export class RfidDriver implements IdentifierDriver {
    readonly name = 'RFID Keyboard Wedge Driver';
    readonly type = 'rfid_card' as const;
    status: DriverStatus = 'idle';

    private buffer = '';
    private lastKeyTime = 0;
    private listener: ((e: KeyboardEvent) => void) | null = null;
    private onScanCallback: ((event: DriverScanEvent) => void) | null = null;

    constructor(
        private pepper: string = 'schoolabsen-default-rfid-pepper',
        private maxIntervalMs = 50,
        private minCodeLength = 4
    ) {}

    async init(): Promise<boolean> {
        this.status = 'ready';
        return true;
    }

    startListening(onScan: (event: DriverScanEvent) => void): void {
        this.onScanCallback = onScan;
        this.listener = (e: KeyboardEvent) => this.handleKeyDown(e);
        window.addEventListener('keydown', this.listener);
        this.status = 'ready';
    }

    stopListening(): void {
        if (this.listener) {
            window.removeEventListener('keydown', this.listener);
            this.listener = null;
        }
        this.status = 'idle';
    }

    dispose(): void {
        this.stopListening();
    }

    private async handleKeyDown(e: KeyboardEvent): Promise<void> {
        const target = e.target as HTMLElement | null;
        if (target && (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA')) {
            if (!target.classList.contains('scanner-input')) {
                return;
            }
        }

        const now = performance.now();
        const timeDiff = now - this.lastKeyTime;
        this.lastKeyTime = now;

        if (e.key === 'Enter') {
            const scanned = this.buffer.trim();
            this.buffer = '';

            if (scanned.length >= this.minCodeLength) {
                e.preventDefault();
                const normalized = scanned.toUpperCase().replace(/[^A-Z0-9]/g, '');
                const raw = normalized.length > 0 ? normalized : scanned;
                const credentialHash = await hashRfidCredential(raw, this.pepper);

                if (this.onScanCallback) {
                    this.onScanCallback({
                        type: 'rfid_card',
                        rawCredential: raw,
                        credentialHash,
                    });
                }
            }
            return;
        }

        if (timeDiff > this.maxIntervalMs && this.buffer.length > 0) {
            this.buffer = '';
        }

        if (e.key.length === 1) {
            this.buffer += e.key;
        }
    }
}
