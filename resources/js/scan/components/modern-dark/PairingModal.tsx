import React, { useState, useEffect } from 'react';
import { getMeta, setMeta } from '../../db';
import { syncService } from '../../sync-service';
import { useScanI18n } from '../../ScanLocaleContext';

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
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm animate-in fade-in">
            <div className="w-full max-w-md p-6 rounded-3xl bg-slate-900 border border-slate-800 shadow-2xl text-slate-100">
                <div className="flex items-center justify-between pb-4 border-b border-slate-800 mb-5">
                    <div className="flex items-center gap-2.5">
                        <div className="w-8 h-8 rounded-lg bg-indigo-500/20 text-indigo-400 flex items-center justify-center">
                            <svg className="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4" />
                            </svg>
                        </div>
                        <h3 className="text-lg font-bold">{content.pairingModal.title}</h3>
                    </div>
                    <button
                        onClick={onClose}
                        aria-label={content.pairingModal.closeAria}
                        className="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition"
                    >
                        ✕
                    </button>
                </div>

                {lastCardUpdate && (
                    <div className="p-3 mb-4 rounded-xl bg-slate-800/80 border border-slate-700 text-slate-300 text-xs flex items-center justify-between">
                        <span className="font-medium text-slate-400">{content.pairingModal.lastCardUpdate}</span>
                        <span className="font-mono text-indigo-300">{new Date(lastCardUpdate).toLocaleString(locale === 'en' ? 'en-US' : 'id-ID')}</span>
                    </div>
                )}

                {error && (
                    <div className="p-3 mb-4 rounded-xl bg-red-500/10 border border-red-500/20 text-red-300 text-xs">
                        {error}
                    </div>
                )}

                <form onSubmit={handleSubmit} className="space-y-4">
                    <div>
                        <label className="block text-xs font-semibold text-slate-300 mb-1">{content.pairingModal.emailLabel}</label>
                        <input
                            type="email"
                            required
                            value={email}
                            onChange={(e) => setEmail(e.target.value)}
                            placeholder={content.pairingModal.emailPlaceholder}
                            className="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-sm focus:outline-none focus:border-indigo-500 transition"
                        />
                    </div>

                    <div>
                        <label className="block text-xs font-semibold text-slate-300 mb-1">{content.pairingModal.passwordLabel}</label>
                        <input
                            type="password"
                            required
                            value={password}
                            onChange={(e) => setPassword(e.target.value)}
                            placeholder="••••••••"
                            className="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-sm focus:outline-none focus:border-indigo-500 transition"
                        />
                    </div>

                    <div className="grid grid-cols-2 gap-3">
                        <div>
                            <label className="block text-xs font-semibold text-slate-300 mb-1">{content.pairingModal.deviceNameLabel}</label>
                            <input
                                type="text"
                                required
                                value={deviceName}
                                onChange={(e) => setDeviceName(e.target.value)}
                                className="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-sm focus:outline-none focus:border-indigo-500 transition"
                            />
                        </div>
                        <div>
                            <label className="block text-xs font-semibold text-slate-300 mb-1">{content.pairingModal.locationLabel}</label>
                            <input
                                type="text"
                                value={location}
                                onChange={(e) => setLocation(e.target.value)}
                                className="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-sm focus:outline-none focus:border-indigo-500 transition"
                            />
                        </div>
                    </div>

                    <div className="pt-2">
                        <button
                            type="submit"
                            disabled={loading}
                            className="w-full py-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-sm tracking-wide shadow-lg shadow-indigo-600/30 disabled:opacity-50 transition"
                        >
                            {loading ? content.pairingModal.connecting : content.pairingModal.submitBtn}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
