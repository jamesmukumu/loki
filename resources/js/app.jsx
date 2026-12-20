import '../css/app.css';
import 'primereact/resources/themes/lara-light-indigo/theme.css';
import 'primeicons/primeicons.css';

import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { PrimeReactProvider } from 'primereact/api';
import { createRoot, hydrateRoot } from 'react-dom/client';

import AdminNotifications from '@/Components/AdminNotifications';
import ThemeProvider from '@/Components/ThemeProvider';
import { createAppStore } from '@/Store';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.jsx`,
            import.meta.glob('./Pages/**/*.jsx'),
        ),
    setup({ el, App, props }) {
        const { store } = createAppStore(props.initialPage.props.theme?.preference, true);
        const application = (
            <ThemeProvider store={store}>
                <PrimeReactProvider value={{ ripple: true }}>
                    <App {...props} />
                    <AdminNotifications initialPage={props.initialPage} />
                </PrimeReactProvider>
            </ThemeProvider>
        );
        if (el.hasChildNodes()) hydrateRoot(el, application);
        else createRoot(el).render(application);
    },
    progress: {
        color: '#e229d9',
    },
});
