import React from 'react';
import { useScannerTerminal } from '../useScannerTerminal';
import { getScanContent, getScanModeOptions } from '../scan-content';
import { ScanLocaleProvider } from '../ScanLocaleContext';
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
    locale?: string;
}

export default function Scanner(props: ScannerProps) {
    const terminal = useScannerTerminal(props.schoolName ?? props.appName, props.timezone, props.locale);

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
        content: getScanContent(terminal.locale),
        modeOptions: getScanModeOptions(terminal.locale),
    };

    const themeElement =
        configuredTheme === 'modern_dark' ? (
            <ModernDarkTheme {...sharedProps} />
        ) : configuredTheme === 'retro' ? (
            <RetroTheme {...sharedProps} />
        ) : (
            <PlayfulTheme {...sharedProps} />
        );

    return (
        <ScanLocaleProvider locale={terminal.locale} switchLocale={terminal.switchLocale}>
            {themeElement}
        </ScanLocaleProvider>
    );
}
