import AuthField from '@/Components/AuthField';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';

export default function ForgotPassword({ status }) {
    const { data, setData, post, processing, errors } = useForm({ email: '' });

    function submit(event) {
        event.preventDefault();
        post(route('password.email'));
    }

    return <GuestLayout title="Forgot your password?" subtitle={null}>
        <Head title="Forgot Password" />
        {status && <p className="workspace-notice" role="status">{status}</p>}
        <form className="auth-form" onSubmit={submit}>
            <AuthField id="email" label="Email address" type="email" autoComplete="email" autoFocus required value={data.email} onChange={event => setData('email', event.target.value)} error={errors.email} />
            <button type="submit" className="site-cta" disabled={processing}>{processing ? 'Requesting link…' : 'Send reset link'}<i className={processing ? 'pi pi-spinner pi-spin' : 'pi pi-arrow-right'} aria-hidden="true" /></button>
            <Link className="workspace-text-link" href={route('login')}>Back to sign in</Link>
        </form>
    </GuestLayout>;
}
