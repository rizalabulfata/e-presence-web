import React from 'react';
import { useScannerTerminal } from '../useScannerTerminal';
import { PlayfulTheme } from '../themes/PlayfulTheme';
import { ModernDarkTheme } from '../themes/ModernDarkTheme';
import { RetroTheme } from '../themes/RetroTheme';

export interface ScannerProps {
    appName?: string;
    mode?: string;
    deviceStatus?: string;
    theme?: string;
}

export default function Scanner(props: ScannerProps) {
    const terminal = useScannerTerminal(props.appName);

    // Priority:
    // 1. Explicit theme prop passed from backend via Inertia
    // 2. School settings stored in terminal.schoolInfo (offline / synced)
    // 3. Default fallback: 'playful'
    const configuredTheme =
        props.theme ??
        (terminal.schoolInfo?.settings as Record<string, any> | undefined)?.scanner_theme ??
        'playful';

    if (configuredTheme === 'modern_dark') {
        return <ModernDarkTheme terminal={terminal} appName={props.appName} />;
    }

    if (configuredTheme === 'retro') {
        return <RetroTheme terminal={terminal} appName={props.appName} />;
    }

    return <PlayfulTheme terminal={terminal} appName={props.appName} />;
}
