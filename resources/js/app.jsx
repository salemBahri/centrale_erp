import '../css/app.css';
import './fonts';
import './bootstrap';

import { I18nProvider } from '@/i18n/I18nProvider';
import { loadDictionary } from '@/i18n/dictionaries';
import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.jsx`,
            import.meta.glob('./Pages/**/*.jsx'),
        ),
    setup({ el, App, props }) {
        // On a 404 no middleware ran: fall back to what the server wrote in <html>.
        const {
            locale = document.documentElement.lang,
            direction = document.documentElement.dir || 'ltr',
        } = props.initialPage.props;

        loadDictionary(locale).then((dictionary) => {
            createRoot(el).render(
                <I18nProvider
                    initialLocale={locale}
                    initialDirection={direction}
                    initialDictionary={dictionary}
                >
                    <App {...props} />
                </I18nProvider>,
            );
        });
    },
    progress: {
        color: '#4B5563',
    },
});
