export type DriverStatus = 'idle' | 'connecting' | 'ready' | 'scanning' | 'error' | 'disconnected';

export interface DriverScanEvent {
    type: 'rfid_card' | 'fingerprint' | 'face' | 'manual';
    rawCredential?: string;
    credentialHash: string;
    confidence?: number;
    qualityScore?: number;
    metadata?: Record<string, any>;
}

export interface IdentifierDriver {
    readonly name: string;
    readonly type: 'rfid_card' | 'fingerprint' | 'face';
    status: DriverStatus;
    init(): Promise<boolean>;
    startListening(onScan: (event: DriverScanEvent) => void): void;
    stopListening(): void;
    dispose(): void;
}
