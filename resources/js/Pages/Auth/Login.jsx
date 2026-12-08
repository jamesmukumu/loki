import { Head, Link, useForm } from '@inertiajs/react';
import GuestLayout from '@/Layouts/GuestLayout';
import AuthField from '@/Components/AuthField';

export default function Login({ status, canResetPassword }) {
    const { data, setData, post, processing, errors, reset } = useForm({ email: '', password: '', remember: false });
    function submit(event) {
        event.preventDefault();
        post(route('login'), { onFinish: () => reset('password') });
    }
    return <GuestLayout title="Welcome back." subtitle="Sign in to keep good things moving." footer={<>New to the workspace? <Link href={route('register')}>Create an account</Link></>}>
        <Head title="Log in" />
        {status && <p className="workspace-notice" role="status">{status}</p>}
        <form className="auth-form" onSubmit={submit}>
            <AuthField id="email" label="Email address" type="email" autoComplete="username" autoFocus required value={data.email} onChange={e => setData('email', e.target.value)} error={errors.email} />
            <AuthField id="password" label="Password" type="password" autoComplete="current-password" required value={data.password} onChange={e => setData('password', e.target.value)} error={errors.password} />
            <div className="auth-options"><label><input type="checkbox" checked={data.remember} onChange={e => setData('remember', e.target.checked)} /> Remember me</label>{canResetPassword && <Link href={route('password.request')}>Forgot password?</Link>}</div>
            <button type="submit" className="site-cta" disabled={processing}>{processing ? 'Signing in…' : 'Sign in'}<i className={processing ? 'pi pi-spinner pi-spin' : 'pi pi-arrow-right'} aria-hidden="true" /></button>
        </form>
    </GuestLayout>;
}
