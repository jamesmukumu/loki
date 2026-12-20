import { createInertiaApp } from '@inertiajs/react';
import createServer from '@inertiajs/react/server';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { PrimeReactProvider } from 'primereact/api';
import ReactDOMServer from 'react-dom/server';
import { route } from '../../vendor/tightenco/ziggy';

import AdminNotifications from '@/Components/AdminNotifications';
import ThemeProvider from '@/Components/ThemeProvider';
import { createAppStore } from '@/Store';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createServer((page) =>
    createInertiaApp({
        page,
        render: ReactDOMServer.renderToString,
        title: (title) => `${title} - ${appName}`,
        resolve: (name) =>
            resolvePageComponent(
                `./Pages/${name}.jsx`,
                import.meta.glob('./Pages/**/*.jsx'),
            ),
        setup: ({ App, props }) => {
            const { store } = createAppStore(page.props.theme?.preference);
            global.route = (name, params, absolute) =>
                route(name, params, absolute, {
                    ...page.props.ziggy,
                    location: new URL(page.props.ziggy.location),
                });

            return (
                <ThemeProvider store={store}><PrimeReactProvider value={{ ripple: true }}>
                    <App {...props} />
                    <AdminNotifications initialPage={props.initialPage} />
                </PrimeReactProvider></ThemeProvider>
            );
        },
    }),
    Number(process.env.INERTIA_SSR_PORT || 13714),
);
