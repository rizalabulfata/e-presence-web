import React, { useState, useEffect } from 'react';
import { getMeta, setMeta } from '../../db';
import { syncService } from '../../sync-service';
import { useScanI18n } from '../../ScanLocaleContext';
import { ModalShell, Icon, ICON } from './retro';

interface PairingModalProps {
    isOpen: boolean;
    onClose: () => void;
    onPaired: () => void;
}

export function PairingModal({ isOpen, onClose, onPaired }: PairingModalProps) {
    const { locale, content } = useScanI18n();
    const [email, setEmail] = useState('');
    const [password, setPassword] = useState('');
    const [deviceName, setDeviceName] = useState(content.pairingModal.defaultDeviceName);
    const [location, setLocation] = useState(content.pairingModal.defaultLocation);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [lastCardUpdate, setLastCardUpdate] = useState<string | null>(null);

    useEffect(() => {
        if (isOpen) {
            getMeta<string>('last_card_update').then(setLastCardUpdate);
        }
    }, [isOpen]);

    if (!isOpen) return null;

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        setLoading(true);
        setError(null);

        try {
            // Generate or load persistent device UUID from localStorage
            let deviceUuid = localStorage.getItem('schoolabsen_device_uuid');
            if (!deviceUuid) {
                deviceUuid = crypto.randomUUID();
                localStorage.setItem('schoolabsen_device_uuid', deviceUuid);
            }

            const response = await fetch('/api/v1/scanner/pair', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-App-Version': '1.0.0',
                },
                body: JSON.stringify({
                    operator_email: email,
                    operator_password: password,
                    device_uuid: deviceUuid,
                    name: deviceName,
                    location,
                    client_version: '1.0.0',
                }),
            });

            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || content.pairingModal.errorFallback);
            }

            // Save device credentials and school details to local IndexedDB meta
            await setMeta('device_token', data.token);
            await setMeta('device_info', data.device);
            await setMeta('school_info', data.school);
            await setMeta('rfid_pepper', data.school.rfid_pepper);

            // Trigger full roster bootstrap immediately
            await syncService.bootstrapRoster();

            onPaired();
            onClose();
        } catch (err: any) {
            setError(err.message || content.pairingModal.errorSystem);
        } finally {
            setLoading(false);
        }
    };

    return (
        <ModalShell
            title={content.pairingModal.title}
            subtitle={content.pairingModal.subtitle}
            icon={<Icon d={ICON.link} />}
            accent="#7FB3CC"
            maxWidth="max-w-md"
            onClose={onClose}
        >
            {lastCardUpdate && (
                <div className="rt-note flex items-center justify-between gap-3" style={{ borderLeftColor: 'var(--mustard)' }}>
                    <span>{content.pairingModal.lastCardUpdate}</span>
                    <span className="rt-mono">{new Date(lastCardUpdate).toLocaleString(locale === 'en' ? 'en-US' : 'id-ID')}</span>
                </div>
            )}

            {error && (
                <div role="alert" className="rt-note" style={{ background: '#F2C9BE', borderLeftColor: 'var(--brick)' }}>
                    {error}
                </div>
            )}

            <form onSubmit={handleSubmit} className="space-y-4">
                <div>
                    <label htmlFor="pair-email" className="rt-label">{content.pairingModal.emailLabel}</label>
                    <input
                        id="pair-email"
                        type="email"
                        required
                        value={email}
                        onChange={(e) => setEmail(e.target.value)}
                        placeholder={content.pairingModal.emailPlaceholder}
                        className="rt-field"
                    />
                </div>

                <div>
                    <label htmlFor="pair-pass" className="rt-label">{content.pairingModal.passwordLabel}</label>
                    <input
                        id="pair-pass"
                        type="password"
                        required
                        value={password}
                        onChange={(e) => setPassword(e.target.value)}
                        placeholder="••••••••"
                        className="rt-field"
                    />
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label htmlFor="pair-name" className="rt-label">{content.pairingModal.deviceNameLabel}</label>
                        <input
                            id="pair-name"
                            type="text"
                            required
                            value={deviceName}
                            onChange={(e) => setDeviceName(e.target.value)}
                            className="rt-field"
                        />
                    </div>
                    <div>
                        <label htmlFor="pair-loc" className="rt-label">{content.pairingModal.locationLabel}</label>
                        <input
                            id="pair-loc"
                            type="text"
                            value={location}
                            onChange={(e) => setLocation(e.target.value)}
                            className="rt-field"
                        />
                    </div>
                </div>

                <button type="submit" disabled={loading} className="rt-btn rt-b-teal w-full py-3 text-sm">
                    {loading ? content.pairingModal.connecting : content.pairingModal.submitBtn}
                </button>
            </form>
        </ModalShell>
    );
}
