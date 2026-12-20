import { router } from '@inertiajs/react';
import { Toast } from 'primereact/toast';
import { useEffect, useRef } from 'react';

function isAdminPage({ component, props }) {
    return Boolean(props.auth?.user) &&
        /^(Dashboard$|Contacts\/|Consultations\/|Partners\/|Profile\/|Services\/)/.test(component);
}

export default function AdminNotifications({ initialPage }) {
    const toast = useRef(null);
    const active = useRef(isAdminPage(initialPage));

    useEffect(() => {
        function show(severity, summary, detail) {
            toast.current?.show({ severity, summary, detail, life: severity === 'error' ? 7000 : 4500 });
        }

        function showSuccess(page) {
            if (!isAdminPage(page)) return;

            const message = page.props.flash?.success ||
                (page.component === 'Profile/Edit' && page.props.status === 'verification-link-sent'
                    ? 'A new verification link has been sent to your email address.'
                    : null);

            if (message) show('success', 'Success', message);
        }

        showSuccess(initialPage);

        const unsubscribe = [
            router.on('navigate', ({ detail: { page } }) => {
                active.current = isAdminPage(page);
                if (!active.current) toast.current?.clear();
            }),
            // A successful response, unlike history navigation, can carry new feedback.
            router.on('success', ({ detail: { page } }) => showSuccess(page)),
            router.on('error', ({ detail: { errors } }) => {
                if (!active.current) return;

                const actionError = errors.contact || errors.is_resolved || errors.is_published ||
                    errors.published || errors.profile_photo;

                show('error', 'Action unsuccessful', actionError || 'Check the highlighted fields and try again.');
            }),
            router.on('invalid', ({ detail: { response } }) => {
                const method = response.config?.method?.toLowerCase();
                if (!active.current || !['post', 'put', 'patch', 'delete'].includes(method)) return;

                if (response.status === 413) {
                    show('error', 'Upload too large', 'Choose a smaller file and try again.');
                    return false;
                }

                if (response.status >= 500) {
                    show('error', 'Something went wrong', 'The server could not confirm this action. Check the current state before trying again.');
                    return false;
                }
            }),
        ];

        return () => unsubscribe.forEach(removeListener => removeListener());
    }, [initialPage]);

    return <Toast ref={toast} position="top-right" baseZIndex={2000} style={{ maxWidth: 'calc(100vw - 2rem)', fontFamily: 'Figtree, sans-serif' }} />;
}
