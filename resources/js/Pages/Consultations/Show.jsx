import { Head, Link, useForm } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { dateLabel, serviceLabel, StatusBadge } from '@/Components/ConsultationTable';

export default function Show({ consultation }) {
    const statusForm = useForm({ is_resolved: !consultation.is_resolved });
    function updateStatus() {
        statusForm.transform(() => ({ is_resolved: !consultation.is_resolved }));
        statusForm.patch(route('consultations.status', consultation.id), { preserveScroll: true });
    }
    return <AuthenticatedLayout title="Enquiry details" subtitle={'Reference #' + consultation.ref}><Head title={'Enquiry #' + consultation.ref} />
        <Link className="workspace-text-link back-link" href={route('consultations.index')}><i className="pi pi-arrow-left" aria-hidden="true" /> Back to enquiries</Link>
        <div className="consultation-detail-grid"><section className="workspace-panel detail-message"><div className="panel-heading"><div><span className="workspace-eyebrow">{serviceLabel(consultation.service_needed)}</span><h2>{consultation.name}</h2></div><StatusBadge resolved={consultation.is_resolved} /></div><div className="message-body"><span className="workspace-eyebrow">THEIR MESSAGE</span><p>{consultation.message}</p></div></section><aside className="workspace-panel detail-contact"><span className="workspace-eyebrow">CONTACT & DETAILS</span><h2>Keep the conversation going.</h2><dl><dt>Email address</dt><dd><a href={'mailto:' + consultation.email}>{consultation.email}</a></dd><dt>Phone number</dt><dd><a href={'tel:' + consultation.phone_number}>{consultation.phone_number}</a></dd><dt>Received</dt><dd>{dateLabel(consultation.created_at)}</dd><dt>Reference</dt><dd className="reference-value">#{consultation.ref}</dd></dl><button className="workspace-button" disabled={statusForm.processing} onClick={updateStatus}><i className={'pi ' + (statusForm.processing ? 'pi-spinner pi-spin' : consultation.is_resolved ? 'pi-replay' : 'pi-check')} aria-hidden="true" />{statusForm.processing ? 'Saving…' : consultation.is_resolved ? 'Reopen enquiry' : 'Mark as resolved'}</button>{statusForm.errors.is_resolved && <p className="field-error" role="alert">{statusForm.errors.is_resolved}</p>}</aside></div>
    </AuthenticatedLayout>;
}
