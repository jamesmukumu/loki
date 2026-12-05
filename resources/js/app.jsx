import '../css/app.css';
import 'primereact/resources/themes/lara-light-indigo/theme.css';
import 'primeicons/primeicons.css';

import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { PrimeReactProvider } from 'primereact/api';
import { createRoot, hydrateRoot } from 'react-dom/client';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.jsx`,
            import.meta.glob('./Pages/**/*.jsx'),
        ),
    setup({ el, App, props }) {
        if (import.meta.env.SSR) {
            hydrateRoot(
                el,
                <PrimeReactProvider value={{ ripple: true }}>
                    <App {...props} />
                </PrimeReactProvider>,
            );
            return;
        }

        createRoot(el).render(
            <PrimeReactProvider value={{ ripple: true }}>
                <App {...props} />
            </PrimeReactProvider>,
        );
    },
    progress: {
        color: '#4B5563',
    },
});
