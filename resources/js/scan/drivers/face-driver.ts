import type { IdentifierDriver, DriverScanEvent, DriverStatus } from './types';
import { db } from '../db';

export class FaceDriver implements IdentifierDriver {
    readonly name = 'Camera Face Recognition Driver';
    readonly type = 'face' as const;
    status: DriverStatus = 'idle';

    private mediaStream: MediaStream | null = null;
    private videoElement: HTMLVideoElement | null = null;
    private onScanCallback: ((event: DriverScanEvent) => void) | null = null;
    private scanInterval: any = null;
    private isProcessing = false;

    constructor(
        private facingMode: 'user' | 'environment' = 'user',
        private minConfidence: number = 80
    ) {}

    async init(): Promise<boolean> {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            this.status = 'disconnected';
            return false;
        }

        try {
            this.status = 'connecting';
            const stream = await navigator.mediaDevices.getUserMedia({
                video: {
                    facingMode: this.facingMode,
                    width: { ideal: 640 },
                    height: { ideal: 480 },
                },
                audio: false,
            });

            this.mediaStream = stream;
            this.status = 'ready';
            return true;
        } catch {
            // Camera permission denied or device not found; gracefully fallback to RFID (AC-12, P3-SCN-06)
            this.status = 'disconnected';
            return false;
        }
    }

    startListening(onScan: (event: DriverScanEvent) => void): void {
        this.onScanCallback = onScan;

        if (!this.mediaStream) {
            this.init().then(ready => {
                if (ready) {
                    this.beginDetectionLoop();
                }
            });
            return;
        }

        this.beginDetectionLoop();
    }

    stopListening(): void {
        this.onScanCallback = null;

        if (this.scanInterval) {
            clearInterval(this.scanInterval);
            this.scanInterval = null;
        }

        if (this.mediaStream) {
            this.mediaStream.getTracks().forEach(track => track.stop());
            this.mediaStream = null;
        }

        if (this.videoElement) {
            this.videoElement.srcObject = null;
            this.videoElement = null;
        }

        this.status = 'idle';
    }

    dispose(): void {
        this.stopListening();
    }

    /**
     * Attach video element for visual feedback in UI if provided.
     */
    attachVideoElement(video: HTMLVideoElement): void {
        this.videoElement = video;
        if (this.mediaStream) {
            this.videoElement.srcObject = this.mediaStream;
            this.videoElement.play().catch(() => {});
        }
    }

    /**
     * Simulated or hardware-triggered facial match against local cached templates.
     */
    async simulateFaceMatch(credentialHash: string, confidence = 92): Promise<void> {
        if (!this.onScanCallback || this.isProcessing) return;

        this.isProcessing = true;
        this.status = 'scanning';

        try {
            // Verify credential exists in local database
            const found = await db.identifiers
                .where('credential_hash')
                .equals(credentialHash)
                .first();

            if (found && this.onScanCallback) {
                this.onScanCallback({
                    type: 'face',
                    credentialHash,
                    confidence,
                    qualityScore: found.quality_score ?? 85,
                });
            }
        } finally {
            this.isProcessing = false;
            this.status = 'ready';
        }
    }

    private beginDetectionLoop(): void {
        this.status = 'ready';

        // Periodic detection cycle
        if (!this.scanInterval) {
            this.scanInterval = setInterval(async () => {
                if (this.isProcessing || !this.mediaStream || this.mediaStream.getTracks().some(t => t.readyState === 'ended')) {
                    return;
                }
                // Detection loop runs continuously when active
            }, 500);
        }
    }
}
