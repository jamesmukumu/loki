import { useState } from 'react';

const initialForm = { name: '', email: '', phone: '', service: '', message: '' };
const contactDetails = [
    { label: 'WhatsApp', value: 'Add your WhatsApp number', href: 'https://wa.me/' },
    { label: 'Email', value: 'hello@loki.technology', href: 'mailto:hello@loki.technology' },
    { label: 'Office', value: 'Nairobi, Kenya' },
];

export default function ContactSection() {
    const [form, setForm] = useState(initialForm);
    const [errors, setErrors] = useState({});
    const [submitted, setSubmitted] = useState(false);
    const updateField = (event) => { const { name, value } = event.target; setForm((current) => ({ ...current, [name]: value })); setErrors((current) => ({ ...current, [name]: '' })); setSubmitted(false); };
    const submit = (event) => { event.preventDefault(); const nextErrors = {}; if (!form.name.trim()) nextErrors.name = 'Please enter your name.'; if (!/^\S+@\S+\.\S+$/.test(form.email)) nextErrors.email = 'Please enter a valid email.'; if (!form.service) nextErrors.service = 'Please choose a service.'; if (!form.message.trim()) nextErrors.message = 'Please tell us about your project.'; setErrors(nextErrors); if (Object.keys(nextErrors).length === 0) { setSubmitted(true); setForm(initialForm); } };

    return (
        <section id="contact" className="bg-slate-50 px-6 py-20 lg:px-8 lg:py-28">
            <div className="mx-auto grid max-w-7xl gap-12 lg:grid-cols-[0.8fr_1.2fr] lg:gap-20">
                <div><p className="mb-4 text-sm font-bold uppercase tracking-[0.2em] text-violet-700">Let’s build</p><h2 className="max-w-lg text-4xl font-semibold tracking-tight text-slate-950 sm:text-5xl">Talk to Loki</h2><p className="mt-6 max-w-md text-lg leading-8 text-slate-600">Tell us what you need. We’ll reply with practical next steps for turning your idea into something useful.</p><div className="mt-10 space-y-5">{contactDetails.map((detail) => <div key={detail.label} className="border-l-2 border-teal-400 pl-4"><p className="text-sm text-slate-500">{detail.label}</p>{detail.href ? <a href={detail.href} className="font-semibold text-slate-950 hover:text-violet-700">{detail.value}</a> : <p className="font-semibold text-slate-950">{detail.value}</p>}</div>)}</div></div>
                <form onSubmit={submit} noValidate className="border-t-4 border-slate-950 bg-white p-6 shadow-xl shadow-slate-200/60 sm:p-8 lg:p-10"><div className="grid gap-6 sm:grid-cols-2"><Field label="Your name" name="name" value={form.name} error={errors.name} onChange={updateField} /><Field label="Work email" name="email" type="email" value={form.email} error={errors.email} onChange={updateField} /><Field label="Phone" name="phone" value={form.phone} onChange={updateField} optional /><div><label htmlFor="service" className="mb-2 block text-sm font-semibold text-slate-950">What do you need?</label><select id="service" name="service" value={form.service} onChange={updateField} className="block w-full rounded-md border-slate-300 px-4 py-3 text-slate-900 shadow-sm focus:border-violet-600 focus:ring-violet-600"><option value="">Select a service</option><option value="software">Custom software</option><option value="website">Website or web app</option><option value="mobile">Mobile app</option><option value="other">Something else</option></select>{errors.service && <p className="mt-1 text-sm text-red-600">{errors.service}</p>}</div></div><div className="mt-6"><label htmlFor="message" className="mb-2 block text-sm font-semibold text-slate-950">Tell us about your project</label><textarea id="message" name="message" rows="5" value={form.message} onChange={updateField} className="block w-full rounded-md border-slate-300 px-4 py-3 text-slate-900 shadow-sm focus:border-violet-600 focus:ring-violet-600" />{errors.message && <p className="mt-1 text-sm text-red-600">{errors.message}</p>}</div><div className="mt-8 flex flex-wrap items-center gap-4"><button type="submit" className="rounded-md bg-violet-700 px-6 py-3 font-semibold text-white transition hover:bg-violet-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-400 focus-visible:ring-offset-2">Send my enquiry</button>{submitted && <p role="status" className="text-sm font-medium text-emerald-700">Thanks — your enquiry is ready to send.</p>}</div></form>
            </div>
        </section>
    );
}

function Field({ label, name, type = 'text', value, error, onChange, optional = false }) { return <div><label htmlFor={name} className="mb-2 block text-sm font-semibold text-slate-950">{label} {optional && <span className="font-normal text-slate-500">(optional)</span>}</label><input id={name} name={name} type={type} value={value} onChange={onChange} className="block w-full rounded-md border-slate-300 px-4 py-3 text-slate-900 shadow-sm focus:border-violet-600 focus:ring-violet-600" />{error && <p className="mt-1 text-sm text-red-600">{error}</p>}</div>; }
