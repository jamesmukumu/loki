import { router, useForm, usePage } from '@inertiajs/react';
import { Toast } from 'primereact/toast';
import { useEffect, useRef } from 'react';
import { validateEnquiry, validateEnquiryField } from '@/Support/enquiryValidation';
import SocialIcon from '@/Components/SocialIcon';

const initialForm = { name: '', email: '', phone_number: '', service_needed: '', message: '' };
const inputClass = 'block w-full rounded-md border-slate-300 px-4 py-3 text-slate-900 shadow-sm focus:border-violet-600 focus:ring-violet-600';

export default function ContactSection() {
    const { enquiryServices = [], contactDetails: contact } = usePage().props;
    const contactDetails = contact ? [
        { label: 'Phone', value: contact.primary_phone_number, href: `tel:${contact.primary_phone_number.replace(/[^+0-9]/g, '')}` },
        ...(contact.secondary_phone_number ? [{ label: 'Secondary phone', value: contact.secondary_phone_number, href: `tel:${contact.secondary_phone_number.replace(/[^+0-9]/g, '')}` }] : []),
        { label: 'Email', value: contact.email, href: `mailto:${contact.email}` },
        { label: 'Office', value: contact.office_location },
    ] : [];
    const { data, setData, post, errors, setError, clearErrors, processing, reset } = useForm(initialForm);
    const toast = useRef(null);
    const formElement = useRef(null);
    const touched = useRef(new Set());
    const submitting = useRef(false);

    const showError = (detail) => {
        toast.current?.show({ severity: 'error', summary: 'Enquiry not sent', detail, life: 6000 });
    };

    useEffect(() => {
        const handleFailure = (event) => {
            if (!submitting.current) return;
            event.preventDefault();
            showError('We couldn’t send your enquiry. Your details are still here — please try again.');
        };
        const removeInvalidListener = router.on('invalid', handleFailure);
        const removeExceptionListener = router.on('exception', handleFailure);
        return () => {
            removeInvalidListener();
            removeExceptionListener();
        };
    }, []);

    const validateField = (name, value) => {
        const error = validateEnquiryField(name, value, enquiryServices);
        if (error) setError(name, error);
        else clearErrors(name);
    };

    const updateField = ({ target: { name, value } }) => {
        setData(name, value);
        if (touched.current.has(name) || errors[name]) validateField(name, value);
    };

    const blurField = ({ target: { name, value } }) => {
        touched.current.add(name);
        validateField(name, value);
    };

    const submit = (event) => {
        event.preventDefault();
        if (processing || submitting.current) return;
        const validationErrors = validateEnquiry(data, enquiryServices);
        touched.current = new Set(Object.keys(initialForm));
        clearErrors();

        if (Object.keys(validationErrors).length) {
            setError(validationErrors);
            showError('Please check the highlighted fields.');
            formElement.current?.elements.namedItem(Object.keys(validationErrors)[0])?.focus();
            return;
        }

        submitting.current = true;
        post(route('enquiries.store'), {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                clearErrors();
                touched.current.clear();
                toast.current?.show({
                    severity: 'success',
                    summary: 'Enquiry received',
                    detail: 'Thanks for reaching out. We’ll get back to you with practical next steps.',
                    life: 6000,
                });
            },
            onError: (serverErrors) => {
                showError('Please check the highlighted fields and try again.');
                formElement.current?.elements.namedItem(Object.keys(serverErrors)[0])?.focus();
            },
            onFinish: () => { submitting.current = false; },
        });
    };

    const fieldProps = (name) => ({
        name,
        value: data[name],
        error: errors[name],
        onChange: updateField,
        onBlur: blurField,
    });

    return (
        <section id="contact" className="contact-section bg-slate-50 px-6 py-20 lg:px-8 lg:py-28">
            <Toast ref={toast} position="top-right" style={{ maxWidth: 'calc(100vw - 2rem)', fontFamily: 'Figtree, sans-serif' }} />
            <div className="mx-auto grid max-w-7xl gap-12 lg:grid-cols-[0.8fr_1.2fr] lg:gap-20">
                <div>
                    <p className="mb-4 text-sm font-bold uppercase tracking-[0.2em] brand-gradient">Let’s build</p>
                    <h2 className="max-w-lg text-4xl font-semibold tracking-tight text-slate-950 sm:text-5xl">Talk to Loki</h2>
                    <p className="mt-6 max-w-md text-lg leading-8 text-slate-600">Tell us what you need. We’ll reply with practical next steps for turning your idea into something useful.</p>
                    {contact?.social_media_accounts?.length > 0 && <div className="mt-8 flex flex-wrap gap-3" aria-label="Social media links">{contact.social_media_accounts.map((social, index) => <a key={index} href={social.link} target="_blank" rel="noopener noreferrer" aria-label={social.name} title={social.name} className="inline-flex h-11 w-11 items-center justify-center rounded-full border border-slate-300 text-slate-700 hover:border-violet-600 hover:text-violet-600 focus-visible:outline focus-visible:outline-2 focus-visible:outline-violet-600"><SocialIcon name={social.icon} /></a>)}</div>}
                    <div className="mt-10 space-y-5">
                        {contactDetails.map((detail) => (
                            <div key={detail.label} className="border-l-2 border-teal-400 pl-4">
                                <p className="text-sm text-slate-500">{detail.label}</p>
                                {detail.href
                                    ? <a href={detail.href} className="font-semibold text-slate-950 brand-gradient-hover">{detail.value}</a>
                                    : <p className="font-semibold text-slate-950">{detail.value}</p>}
                            </div>
                        ))}
                    </div>
                </div>
                <form ref={formElement} onSubmit={submit} noValidate aria-busy={processing} className="contact-form border-t-4 border-slate-950 bg-white p-6 shadow-xl shadow-slate-200/60 sm:p-8 lg:p-10">
                    <div className="grid gap-6 sm:grid-cols-2">
                        <Field label="Your name" {...fieldProps('name')} />
                        <Field label="Work email" type="email" {...fieldProps('email')} />
                        <Field label="Phone" type="tel" {...fieldProps('phone_number')} />
                        <div>
                            <label htmlFor="service_needed" className="mb-2 block text-sm font-semibold text-slate-950">What do you need?</label>
                            <select
                                id="service_needed" name="service_needed" required
                                value={data.service_needed} onChange={updateField} onBlur={blurField}
                                aria-invalid={Boolean(errors.service_needed)}
                                aria-describedby={errors.service_needed ? 'service_needed-error' : undefined}
                                className={inputClass}
                            >
                                <option value="">Select a service</option>
                                {enquiryServices.map((service) => <option key={service.value} value={service.value}>{service.label}</option>)}
                            </select>
                            <FieldError name="service_needed" error={errors.service_needed} />
                        </div>
                    </div>
                    <div className="mt-6">
                        <label htmlFor="message" className="mb-2 block text-sm font-semibold text-slate-950">Tell us about your project</label>
                        <textarea
                            id="message" name="message" rows="5" required maxLength={10000}
                            value={data.message} onChange={updateField} onBlur={blurField}
                            aria-invalid={Boolean(errors.message)}
                            aria-describedby={errors.message ? 'message-error' : undefined}
                            className={inputClass}
                        />
                        <FieldError name="message" error={errors.message} />
                    </div>
                    <div className="mt-8">
                        <button type="submit" disabled={processing} className="site-cta disabled:cursor-wait disabled:opacity-60">
                            {processing ? 'Sending…' : 'Send my enquiry'}
                        </button>
                    </div>
                </form>
            </div>
        </section>
    );
}

function Field({ label, name, type = 'text', value, error, onChange, onBlur }) {
    return (
        <div>
            <label htmlFor={name} className="mb-2 block text-sm font-semibold text-slate-950">{label}</label>
            <input
                id={name} name={name} type={type} required maxLength={255}
                value={value} onChange={onChange} onBlur={onBlur}
                aria-invalid={Boolean(error)} aria-describedby={error ? `${name}-error` : undefined}
                className={inputClass}
            />
            <FieldError name={name} error={error} />
        </div>
    );
}

function FieldError({ name, error }) {
    return error ? <p id={`${name}-error`} role="status" className="mt-1 text-sm text-red-600">{error}</p> : null;
}
