import AuthField from '@/Components/AuthField';
import SocialIcon from '@/Components/SocialIcon';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';

export default function Edit({ contact, socialIcons }) {
    const { data, setData, post, patch, processing, errors } = useForm({
        primary_phone_number: contact?.primary_phone_number || '',
        secondary_phone_number: contact?.secondary_phone_number || '',
        email: contact?.email || '',
        office_location: contact?.office_location || '',
        social_media_accounts: contact?.social_media_accounts || [],
    });
    function submit(event) {
        event.preventDefault();
        if (processing) return;
        (contact ? patch : post)(route(contact ? 'contacts.update' : 'contacts.store'), { preserveScroll: true });
    }
    function updateSocial(index, field, value) {
        setData('social_media_accounts', data.social_media_accounts.map((social, position) => position === index ? { ...social, [field]: value } : social));
    }
    const fields = [
        ['primary_phone_number', 'Primary phone number', 'tel', '+254712345678', true],
        ['secondary_phone_number', 'Secondary phone number (optional)', 'tel', '+254712345678', false],
        ['email', 'Email address', 'email', 'hello@company.com', true],
        ['office_location', 'Office location', 'text', 'Building, street, city', true],
    ];
    return <AuthenticatedLayout title="Contacts" subtitle="Give your clients a clear way to reach you.">
        <Head title="Contact details" />
        <section className="workspace-panel">
            <header className="panel-heading"><div><span className="workspace-eyebrow">LET’S CONNECT</span><h2>{contact ? 'Update contact details' : 'Set up contact details'}</h2></div></header>
            <form onSubmit={submit} className="contact-admin-form">
                {errors.contact && <p className="field-error" role="alert">{errors.contact}</p>}
                <fieldset disabled={processing} className="contact-admin-fields">
                    <legend className="sr-only">Company contact details</legend>
                    <div className="grid gap-6 sm:grid-cols-2">{fields.map(([name, label, type, placeholder, required]) => <AuthField key={name} id={name} label={label} type={type} placeholder={placeholder} required={required} maxLength={type === 'tel' ? 40 : 255} value={data[name]} onChange={event => setData(name, event.target.value)} error={errors[name]} />)}</div>
                    <section className="contact-social-section" aria-labelledby="social-heading">
                        <div className="flex flex-wrap items-center justify-between gap-4"><div><h3 id="social-heading">Social media accounts</h3><p className="service-help">Choose an icon and add the full link to your profile.</p></div><button type="button" className="workspace-button" disabled={data.social_media_accounts.length >= 20} onClick={() => setData('social_media_accounts', [...data.social_media_accounts, { name: '', link: '', icon: 'website' }])}><i className="pi pi-plus" aria-hidden="true" />Add account</button></div>
                        {errors.social_media_accounts && <p className="field-error" role="alert">{errors.social_media_accounts}</p>}
                        {data.social_media_accounts.length === 0 && <p className="contact-social-empty">No social accounts yet. You can add them now or come back later.</p>}
                        <div className="grid gap-4">{data.social_media_accounts.map((social, index) => <fieldset key={index} className="contact-social-card">
                            <legend>Account {index + 1}</legend>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <AuthField id={`social-name-${index}`} label="Name" required maxLength={80} value={social.name} error={errors[`social_media_accounts.${index}.name`]} onChange={event => updateSocial(index, 'name', event.target.value)} />
                                <div className="auth-field"><label htmlFor={`social-icon-${index}`}>Icon</label><div className="flex items-center gap-3"><SocialIcon name={social.icon} /><select id={`social-icon-${index}`} value={social.icon} onChange={event => updateSocial(index, 'icon', event.target.value)} aria-invalid={Boolean(errors[`social_media_accounts.${index}.icon`])} aria-describedby={errors[`social_media_accounts.${index}.icon`] ? `social-icon-error-${index}` : undefined}>{socialIcons.map(icon => <option key={icon} value={icon}>{icon === 'x' ? 'X' : icon[0].toUpperCase() + icon.slice(1)}</option>)}</select></div>{errors[`social_media_accounts.${index}.icon`] && <p id={`social-icon-error-${index}`} className="field-error">{errors[`social_media_accounts.${index}.icon`]}</p>}</div>
                                <div className="sm:col-span-2"><AuthField id={`social-link-${index}`} label="Profile link" type="url" required maxLength={2048} placeholder="https://…" value={social.link} error={errors[`social_media_accounts.${index}.link`]} onChange={event => updateSocial(index, 'link', event.target.value)} /></div>
                            </div>
                            <button type="button" className="workspace-text-link" aria-label={`Remove social account ${index + 1}`} onClick={() => setData('social_media_accounts', data.social_media_accounts.filter((_, position) => position !== index))}>Remove account</button>
                        </fieldset>)}</div>
                    </section>
                    <footer className="flex flex-wrap items-center justify-between gap-4"><p className="service-help">Your saved details appear on the website immediately.</p><button className="workspace-button" type="submit" disabled={processing}>{processing ? 'Saving…' : contact ? 'Save changes' : 'Create contact details'}</button></footer>
                </fieldset>
            </form>
        </section>
    </AuthenticatedLayout>;
}
