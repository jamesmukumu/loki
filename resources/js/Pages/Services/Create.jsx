import AuthField from '@/Components/AuthField';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

export default function Create({ service = null }) {
    const editing = Boolean(service);
    const title = editing ? 'Edit service' : 'Create service';
    const { data, setData, post, transform, processing, progress, errors, reset } = useForm({ name: service?.name || '', description: service?.description || '', image: null });
    const input = useRef(null);
    const [preview, setPreview] = useState(null);

    useEffect(() => {
        if (!data.image) { setPreview(null); return; }
        const url = URL.createObjectURL(data.image);
        setPreview(url);
        return () => URL.revokeObjectURL(url);
    }, [data.image]);

    function removeImage() {
        setData('image', null);
        if (input.current) input.current.value = '';
        input.current?.focus();
    }

    function submit(event) {
        event.preventDefault();
        transform(values => editing ? { ...values, _method: 'patch' } : values);
        post(editing ? route('services.update', service.id) : route('services.store'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                if (!editing) reset();
                if (input.current) input.current.value = '';
            },
        });
    }

    return <AuthenticatedLayout title={title} subtitle={editing ? 'Keep your service details fresh and clear.' : 'Turn what you do best into your next service.'}>
        <Head title={title} />
        <section className="workspace-panel service-panel">
            <header className="panel-heading"><div><span className="workspace-eyebrow">YOUR EXPERTISE</span><h2>Service details</h2><span className="service-draft">{service?.is_published ? 'Published' : 'Draft'}</span></div><Link href={route('services.index')} className="workspace-button"><i className="pi pi-list" aria-hidden="true" />Manage services</Link></header>
            <form onSubmit={submit} className="service-form" encType="multipart/form-data">
                <fieldset disabled={processing} className="service-fields">
                    <legend className="sr-only">Create a service</legend>
                    <div className="service-details">
                        <AuthField id="service-name" name="name" label="Service name" value={data.name} onChange={event => setData('name', event.target.value)} maxLength={255} required placeholder="e.g. Web design and development" error={errors.name || errors.service_slug} />
                        <div className="auth-field">
                            <label htmlFor="service-description">Description</label>
                            <textarea id="service-description" name="description" value={data.description} onChange={event => setData('description', event.target.value)} rows={9} maxLength={500} required placeholder="Describe what this service offers and how it helps your clients…" aria-invalid={Boolean(errors.description)} aria-describedby={'service-description-help' + (errors.description ? ' service-description-error' : '')} />
                            <p id="service-description-help" className="service-help">{data.description.length} / 500 characters</p>
                            {errors.description && <p id="service-description-error" className="field-error" role="alert">{errors.description}</p>}
                        </div>
                    </div>
                    <div className="service-image-field auth-field">
                        <label htmlFor="service-image">Service image</label>
                        <div className="service-image-preview">{preview || service?.image_url ? <img src={preview || service.image_url} alt="Service image preview" /> : <div><i className="pi pi-image" aria-hidden="true" /><p>A first impression of your service</p></div>}</div>
                        <input ref={input} id="service-image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required={!editing} onChange={event => setData('image', event.target.files?.[0] || null)} aria-invalid={Boolean(errors.image)} aria-describedby={'service-image-help' + (errors.image ? ' service-image-error' : '')} />
                        {data.image && <button type="button" className="workspace-text-link" onClick={removeImage}><i className="pi pi-times" aria-hidden="true" />Remove image</button>}
                        <p id="service-image-help" className="service-help">Choose a JPG, PNG or WebP image, up to 5 MB.{editing && ' Leave empty to keep the current image.'}</p>
                        {errors.image && <p id="service-image-error" className="field-error" role="alert">{errors.image}</p>}
                    </div>
                </fieldset>
                {processing && progress && <div className="photo-progress" role="status"><progress max="100" value={progress.percentage} aria-label="Service image upload progress" /><span>{progress.percentage}% uploaded</span></div>}
                <footer className="service-form-footer"><p className="service-help">{editing ? 'Update the details of your service.' : 'Your service will be saved as a draft.'}</p><div><Link href={route('services.index')} className="workspace-text-link">Cancel</Link><button type="submit" className="workspace-button" disabled={processing}><i className={processing ? 'pi pi-spinner pi-spin' : editing ? 'pi pi-check' : 'pi pi-plus'} aria-hidden="true" />{processing ? 'Saving…' : editing ? 'Save changes' : 'Create service'}</button></div></footer>
            </form>
        </section>
    </AuthenticatedLayout>;
}
