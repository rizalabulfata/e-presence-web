import type { IdentifierDriver, DriverScanEvent, DriverStatus } from './types';
import { db } from '../db';

export class FingerprintDriver implements IdentifierDriver {
    readonly name = 'Local Biometric Bridge Driver (USB/Serial)';
    readonly type = 'fingerprint' as const;
    status: DriverStatus = 'idle';

    private socket: WebSocket | null = null;
    private onScanCallback: ((event: DriverScanEvent) => void) | null = null;
    private reconnectTimer: any = null;

    constructor(
        private bridgeUrl: string = 'ws://127.0.0.1:8282'
    ) {}

    async init(): Promise<boolean> {
        this.status = 'connecting';
        return this.connect();
    }

    startListening(onScan: (event: DriverScanEvent) => void): void {
        this.onScanCallback = onScan;
        if (!this.socket || this.socket.readyState !== WebSocket.OPEN) {
            this.connect();
        }
    }

    stopListening(): void {
        this.onScanCallback = null;
        if (this.socket) {
            this.socket.close();
            this.socket = null;
        }
        if (this.reconnectTimer) {
            clearTimeout(this.reconnectTimer);
            this.reconnectTimer = null;
        }
        this.status = 'idle';
    }

    dispose(): void {
        this.stopListening();
    }

    /**
     * Send active template count to bridge for local 1:N cache.
     */
    async syncTemplatesToBridge(): Promise<void> {
        if (!this.socket || this.socket.readyState !== WebSocket.OPEN) return;

        try {
            const templates = await db.identifiers
                .where('type')
                .equals('fingerprint')
                .toArray();

            this.socket.send(JSON.stringify({
                action: 'sync_cache',
                count: templates.length,
                templates: templates.map(t => ({
                    id: t.id,
                    person_id: t.person_id,
                    credential_hash: t.credential_hash,
                })),
            }));
        } catch {
            // Non-blocking
        }
    }

    private connect(): Promise<boolean> {
        return new Promise((resolve) => {
            try {
                this.socket = new WebSocket(this.bridgeUrl);

                this.socket.onopen = () => {
                    this.status = 'ready';
                    this.syncTemplatesToBridge();
                    resolve(true);
                };

                this.socket.onmessage = (event) => {
                    try {
                        const data = JSON.parse(event.data);

                        if (data.event === 'identify_success' && data.credentialHash) {
                            if (this.onScanCallback) {
                                this.onScanCallback({
                                    type: 'fingerprint',
                                    credentialHash: data.credentialHash,
                                    confidence: data.confidence ?? 95,
                                    qualityScore: data.qualityScore ?? 80,
                                });
                            }
                        }
                    } catch {
                        // ignore malformed frame
                    }
                };

                this.socket.onerror = () => {
                    // Graceful fallback: bridge is optional when operator uses RFID (AC-12)
                    this.status = 'disconnected';
                    resolve(false);
                };

                this.socket.onclose = () => {
                    this.status = 'disconnected';
                    // Auto-reconnect every 15 seconds
                    if (!this.reconnectTimer) {
                        this.reconnectTimer = setTimeout(() => {
                            this.reconnectTimer = null;
                            if (this.onScanCallback) {
                                this.connect();
                            }
                        }, 15000);
                    }
                };
            } catch {
                this.status = 'disconnected';
                resolve(false);
            }
        });
    }
}
