import { Head, Link, useForm } from '@inertiajs/react';
import GuestLayout from '@/Layouts/GuestLayout';
import AuthField from '@/Components/AuthField';

export default function Register() {
    const { data, setData, post, processing, errors, reset } = useForm({ name: '', email: '', password: '', password_confirmation: '' });
    function submit(event) {
        event.preventDefault();
        post(route('register'), { onFinish: () => reset('password', 'password_confirmation') });
    }
    return <GuestLayout title="Make yourself at home." subtitle="Create your account and step into your workspace." footer={<>Already have an account? <Link href={route('login')}>Sign in</Link></>}>
        <Head title="Register" />
        <form className="auth-form" onSubmit={submit}>
            <AuthField id="name" label="Name" autoComplete="name" autoFocus required value={data.name} onChange={e => setData('name', e.target.value)} error={errors.name} />
            <AuthField id="email" label="Email address" type="email" autoComplete="username" required value={data.email} onChange={e => setData('email', e.target.value)} error={errors.email} />
            <AuthField id="password" label="Password" type="password" autoComplete="new-password" required value={data.password} onChange={e => setData('password', e.target.value)} error={errors.password} />
            <AuthField id="password_confirmation" label="Confirm password" type="password" autoComplete="new-password" required value={data.password_confirmation} onChange={e => setData('password_confirmation', e.target.value)} error={errors.password_confirmation} />
            <button type="submit" className="site-cta" disabled={processing}>{processing ? 'Creating account…' : 'Create account'}<i className={processing ? 'pi pi-spinner pi-spin' : 'pi pi-arrow-right'} aria-hidden="true" /></button>
        </form>
    </GuestLayout>;
}
