import type { IdentifierDriver, DriverScanEvent, DriverStatus } from './types';
import { RfidDriver } from './rfid-driver';
import { FingerprintDriver } from './fingerprint-driver';
import { FaceDriver } from './face-driver';

export interface CoordinatorDriverStatus {
    rfid: DriverStatus;
    fingerprint: DriverStatus;
    face: DriverStatus;
}

export class MultiDriverCoordinator {
    private rfidDriver: RfidDriver;
    private fingerprintDriver: FingerprintDriver;
    private faceDriver: FaceDriver;

    private onScanCallback: ((event: DriverScanEvent) => void) | null = null;
    private statusListeners: Array<(status: CoordinatorDriverStatus) => void> = [];

    constructor(
        private rfidPepper: string = 'schoolabsen-default-rfid-pepper',
        private bridgeUrl: string = 'ws://127.0.0.1:8282'
    ) {
        this.rfidDriver = new RfidDriver(rfidPepper);
        this.fingerprintDriver = new FingerprintDriver(bridgeUrl);
        this.faceDriver = new FaceDriver();
    }

    /**
     * Initialize all drivers. RFID always succeeds; biometrics degrade gracefully.
     */
    async init(enableBiometrics = true): Promise<void> {
        await this.rfidDriver.init();

        if (enableBiometrics) {
            // Non-blocking initialization of biometric peripherals
            Promise.allSettled([
                this.fingerprintDriver.init(),
                this.faceDriver.init(),
            ]).then(() => {
                this.notifyStatusChanged();
            });
        }

        this.notifyStatusChanged();
    }

    /**
     * Start listening across all drivers.
     */
    startListening(onScan: (event: DriverScanEvent) => void): void {
        this.onScanCallback = onScan;

        const handleScan = (event: DriverScanEvent) => {
            if (this.onScanCallback) {
                this.onScanCallback(event);
            }
        };

        this.rfidDriver.startListening(handleScan);
        this.fingerprintDriver.startListening(handleScan);
        this.faceDriver.startListening(handleScan);

        this.notifyStatusChanged();
    }

    /**
     * Stop all drivers.
     */
    stopListening(): void {
        this.rfidDriver.stopListening();
        this.fingerprintDriver.stopListening();
        this.faceDriver.stopListening();
        this.onScanCallback = null;
        this.notifyStatusChanged();
    }

    /**
     * Get current status of all drivers.
     */
    getStatus(): CoordinatorDriverStatus {
        return {
            rfid: this.rfidDriver.status,
            fingerprint: this.fingerprintDriver.status,
            face: this.faceDriver.status,
        };
    }

    onStatusChange(listener: (status: CoordinatorDriverStatus) => void): () => void {
        this.statusListeners.push(listener);
        listener(this.getStatus());
        return () => {
            this.statusListeners = this.statusListeners.filter(l => l !== listener);
        };
    }

    getFaceDriver(): FaceDriver {
        return this.faceDriver;
    }

    getFingerprintDriver(): FingerprintDriver {
        return this.fingerprintDriver;
    }

    getRfidDriver(): RfidDriver {
        return this.rfidDriver;
    }

    dispose(): void {
        this.stopListening();
        this.rfidDriver.dispose();
        this.fingerprintDriver.dispose();
        this.faceDriver.dispose();
        this.statusListeners = [];
    }

    private notifyStatusChanged(): void {
        const current = this.getStatus();
        this.statusListeners.forEach(listener => {
            try {
                listener(current);
            } catch {
                // ignore
            }
        });
    }
}
