import React from 'react';
import { useScannerTerminal } from '../useScannerTerminal';
import { SCAN_CONTENT, SCAN_MODE_OPTIONS } from '../scan-content';
import { PlayfulTheme } from '../themes/PlayfulTheme';
import { ModernDarkTheme } from '../themes/ModernDarkTheme';
import { RetroTheme } from '../themes/RetroTheme';

export interface ScannerProps {
    appName?: string;
    mode?: string;
    deviceStatus?: string;
    theme?: string;
    timezone?: string;
    schoolName?: string;
}

export default function Scanner(props: ScannerProps) {
    const terminal = useScannerTerminal(props.schoolName ?? props.appName, props.timezone);

    // Priority:
    // 1. Explicit theme prop passed from backend via Inertia
    // 2. School settings stored in terminal.schoolInfo (offline / synced)
    // 3. Default fallback: 'playful'
    const configuredTheme =
        props.theme ??
        (terminal.schoolInfo?.settings as Record<string, any> | undefined)?.scanner_theme ??
        'playful';

    const sharedProps = {
        terminal,
        appName: props.appName,
        content: SCAN_CONTENT,
        modeOptions: SCAN_MODE_OPTIONS,
    };

    if (configuredTheme === 'modern_dark') {
        return <ModernDarkTheme {...sharedProps} />;
    }

    if (configuredTheme === 'retro') {
        return <RetroTheme {...sharedProps} />;
    }

    return <PlayfulTheme {...sharedProps} />;
}
