import '../css/app.css';
import '@fontsource/inter/latin-400.css';
import '@fontsource/inter/latin-500.css';
import '@fontsource/inter/latin-600.css';
import '@fontsource/inter/latin-700.css';
import '@fontsource/manrope/latin-600.css';
import '@fontsource/manrope/latin-700.css';
import '@fontsource/manrope/latin-800.css';
import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { ComponentType } from 'react';
import { createRoot } from 'react-dom/client';
import { AnalyticsConsent } from '@/Components/AnalyticsConsent';
import { analyticsId, initializeAnalytics } from '@/lib/analytics';

const pages = import.meta.glob<{ default: ComponentType }>('./Pages/**/*.tsx');

createInertiaApp({
    title: (title) => title?.endsWith(' | Coast Rider') ? title : title ? `${title} | Coast Rider Tour Company Limited` : 'Coast Rider Tour Company Limited',
    resolve: async (name) => (await resolvePageComponent(`./Pages/${name}.tsx`, pages)).default,
    setup({ el, App, props }) {
        if (!el) {
            return;
        }

        initializeAnalytics(props.initialPage);
        createRoot(el).render(<><App {...props} />{analyticsId && <AnalyticsConsent />}</>);
    },
    progress: {
        color: '#00c5e8',
    },
});
