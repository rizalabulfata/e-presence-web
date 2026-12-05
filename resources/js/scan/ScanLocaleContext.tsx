import React, { createContext, useContext } from 'react';
import { getScanContent, getScanModeOptions, type ScanContent, type ScanLocale, type ScanModeOption } from './scan-content';

interface ScanLocaleContextValue {
    locale: ScanLocale;
    content: ScanContent;
    modeOptions: ScanModeOption[];
    switchLocale: (next: ScanLocale) => Promise<void> | void;
}

const ScanLocaleContext = createContext<ScanLocaleContextValue>({
    locale: 'id',
    content: getScanContent('id'),
    modeOptions: getScanModeOptions('id'),
    switchLocale: () => {},
});

export function ScanLocaleProvider({
    locale,
    switchLocale,
    children,
}: {
    locale: ScanLocale;
    switchLocale: (next: ScanLocale) => Promise<void> | void;
    children: React.ReactNode;
}) {
    const value: ScanLocaleContextValue = {
        locale,
        content: getScanContent(locale),
        modeOptions: getScanModeOptions(locale),
        switchLocale,
    };

    return <ScanLocaleContext.Provider value={value}>{children}</ScanLocaleContext.Provider>;
}

export function useScanI18n(): ScanLocaleContextValue {
    return useContext(ScanLocaleContext);
}
