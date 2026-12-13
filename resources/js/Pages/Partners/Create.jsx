import AuthField from '@/Components/AuthField';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

export default function Create({ partner = null }) {
    const editing = Boolean(partner);
    const title = editing ? 'Edit partner' : 'Create partner';
    const { data, setData, post, transform, processing, errors } = useForm({
        name: partner?.name || '', website_link: partner?.website_link || '',
        contact_email: partner?.contact_email || '', contact_phone: partner?.contact_phone || '', image: null,
    });
    const input = useRef(null);
    const [preview, setPreview] = useState(null);
    useEffect(() => {
        if (!data.image) { setPreview(null); return; }
        const url = URL.createObjectURL(data.image);
        setPreview(url);
        return () => URL.revokeObjectURL(url);
    }, [data.image]);
    function submit(event) {
        event.preventDefault();
        if (processing) return;
        transform(values => editing ? { ...values, _method: 'patch' } : values);
        post(editing ? route('partners.update', partner.id) : route('partners.store'), { forceFormData: true });
    }
    const fields = [
        ['name', 'Partner name', 'text', 255], ['website_link', 'Website link', 'url', 255],
        ['contact_email', 'Contact email (private)', 'email', 255], ['contact_phone', 'Contact phone (private)', 'tel', 40],
    ];
    const imageUrl = preview || partner?.image_url;
    return <AuthenticatedLayout title={title} subtitle="Celebrate the businesses you work with.">
        <Head title={title} />
        <section className="workspace-panel service-panel">
            <header className="panel-heading"><div><span className="workspace-eyebrow">SHARED POSSIBILITIES</span><h2>Partner details</h2><span className="service-draft">{partner?.published ? 'Published' : 'Draft'}</span></div><Link href={route('partners.index')} className="workspace-button">Manage partners</Link></header>
            <form className="service-form" onSubmit={submit} encType="multipart/form-data">
                <fieldset disabled={processing} className="service-fields">
                    <legend className="sr-only">{title}</legend>
                    <div className="service-details">{fields.map(([name, label, type, maxLength]) => <AuthField key={name} id={name} name={name} label={label} type={type} required maxLength={maxLength} value={data[name]} onChange={event => setData(name, event.target.value)} error={errors[name] || (name === 'name' ? errors.slug : undefined)} />)}</div>
                    <div className="service-image-field auth-field">
                        <label htmlFor="partner-image">Partner logo</label>
                        <div className="service-image-preview partner-logo-preview">{imageUrl ? <img src={imageUrl} alt={data.name ? `${data.name} logo preview` : 'Partner logo preview'} /> : <p>Choose a logo to preview it here.</p>}</div>
                        <input ref={input} id="partner-image" name="image" type="file" accept="image/jpeg,image/png,image/webp" required={!editing} onChange={event => setData('image', event.target.files[0] || null)} aria-invalid={Boolean(errors.image)} aria-describedby={errors.image ? 'partner-image-help partner-image-error' : 'partner-image-help'} />
                        <p id="partner-image-help" className="service-help">JPG, PNG or WebP, up to 5 MB. A transparent PNG works well.</p>
                        {errors.image && <p id="partner-image-error" className="field-error" role="alert">{errors.image}</p>}
                        {data.image && <button type="button" className="workspace-text-link" onClick={() => { setData('image', null); input.current.value = ''; }}>Clear selection</button>}
                    </div>
                </fieldset>
                <footer className="service-form-footer"><p className="service-help">{editing ? 'Contact information stays private.' : 'New partners are saved as drafts. Publish when ready.'}</p><div><Link href={route('partners.index')} className="workspace-text-link">Cancel</Link><button type="submit" className="workspace-button" disabled={processing}>{processing ? 'Saving…' : editing ? 'Save changes' : 'Create partner'}</button></div></footer>
            </form>
        </section>
    </AuthenticatedLayout>;
}
