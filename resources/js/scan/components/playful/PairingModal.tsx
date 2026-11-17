import React, { useState, useEffect } from 'react';
import { getMeta, setMeta } from '../../db';
import { syncService } from '../../sync-service';
import { ModalShell, Icon, ICON } from './cartoon';

interface PairingModalProps {
    isOpen: boolean;
    onClose: () => void;
    onPaired: () => void;
}

export function PairingModal({ isOpen, onClose, onPaired }: PairingModalProps) {
    const [email, setEmail] = useState('');
    const [password, setPassword] = useState('');
    const [deviceName, setDeviceName] = useState('Kiosk Gerbang Utama');
    const [location, setLocation] = useState('Gerbang Utama');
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
                throw new Error(data.message || 'Gagal memasangkan perangkat.');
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
            setError(err.message || 'Terjadi kesalahan sistem saat pairing.');
        } finally {
            setLoading(false);
        }
    };

    return (
        <ModalShell
            title="Pasangkan Terminal Kiosk"
            subtitle="Hubungkan perangkat ini ke akun sekolah"
            icon={<Icon d={ICON.link} />}
            accent="var(--sky)"
            maxWidth="max-w-md"
            onClose={onClose}
        >
            {lastCardUpdate && (
                <div className="sc-alert flex items-center justify-between gap-3" style={{ background: 'var(--cream)' }}>
                    <span>Pembaruan Kartu Terakhir:</span>
                    <span className="font-mono">{new Date(lastCardUpdate).toLocaleString('id-ID')}</span>
                </div>
            )}

            {error && (
                <div role="alert" className="sc-alert" style={{ background: '#FFD0DE' }}>
                    {error}
                </div>
            )}

            <form onSubmit={handleSubmit} className="space-y-4">
                <div>
                    <label htmlFor="pair-email" className="sc-label">Email Operator / Admin</label>
                    <input
                        id="pair-email"
                        type="email"
                        required
                        value={email}
                        onChange={(e) => setEmail(e.target.value)}
                        placeholder="operator@sekolah.sch.id"
                        className="sc-field"
                    />
                </div>

                <div>
                    <label htmlFor="pair-pass" className="sc-label">Kata Sandi Operator</label>
                    <input
                        id="pair-pass"
                        type="password"
                        required
                        value={password}
                        onChange={(e) => setPassword(e.target.value)}
                        placeholder="••••••••"
                        className="sc-field"
                    />
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label htmlFor="pair-name" className="sc-label">Nama Perangkat</label>
                        <input
                            id="pair-name"
                            type="text"
                            required
                            value={deviceName}
                            onChange={(e) => setDeviceName(e.target.value)}
                            className="sc-field"
                        />
                    </div>
                    <div>
                        <label htmlFor="pair-loc" className="sc-label">Lokasi Kiosk</label>
                        <input
                            id="pair-loc"
                            type="text"
                            value={location}
                            onChange={(e) => setLocation(e.target.value)}
                            className="sc-field"
                        />
                    </div>
                </div>

                <button
                    type="submit"
                    disabled={loading}
                    className="sc-btn w-full py-3 text-sm text-white"
                    style={{ background: 'var(--grape)' }}
                >
                    {loading ? 'Menghubungkan...' : 'Pasangkan & Unduh Data Roster'}
                </button>
            </form>
        </ModalShell>
    );
}
