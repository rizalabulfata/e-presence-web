import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) => {
        const pages = import.meta.glob<Record<string, any>>(
            ['./pages/**/*.tsx', './scan/pages/**/*.tsx'],
            { eager: true }
        );
        const page = pages[`./pages/${name}.tsx`] || pages[`./scan/pages/${name}.tsx`];
        return page?.default || page;
    },
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
    progress: {
        color: '#4B5563',
    },
});
