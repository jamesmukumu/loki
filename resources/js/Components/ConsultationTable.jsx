import { Link } from '@inertiajs/react';

const labels = { 'web development': 'Web development', mobile_app_development: 'Mobile app development', erp_system: 'ERP system', cms_system: 'CMS system', pos_system: 'POS system', 'cloud_computing&hosting': 'Cloud computing & hosting', custom_software: 'Custom software' };
export const serviceLabel = value => labels[value] || value;
export const dateLabel = value => new Intl.DateTimeFormat('en-GB', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'Africa/Nairobi' }).format(new Date(value));
export function StatusBadge({ resolved }) { return <span className={'status-badge' + (resolved ? ' is-resolved' : '')}><span />{resolved ? 'Resolved' : 'Pending'}</span>; }

export default function ConsultationTable({ consultations, emptyMessage = 'New website enquiries will appear here.' }) {
    if (!consultations.length) return <div className="workspace-empty"><i className="pi pi-comments" aria-hidden="true" /><h3>No enquiries yet</h3><p>{emptyMessage}</p></div>;
    return <div className="consultation-table-wrap"><table className="consultation-table"><thead><tr><th>Client / reference</th><th>Service</th><th>Received</th><th>Status</th><th><span className="sr-only">Details</span></th></tr></thead><tbody>{consultations.map(item => <tr key={item.id}><td><Link className="client-link" href={route('consultations.show', item.id)}>{item.name}</Link><span className="table-secondary">{item.email}</span><span className="table-reference">#{item.ref}</span></td><td>{serviceLabel(item.service_needed)}</td><td className="table-date">{dateLabel(item.created_at)}</td><td><StatusBadge resolved={item.is_resolved} /></td><td><Link className="table-detail" href={route('consultations.show', item.id)} aria-label={'View enquiry from ' + item.name}><i className="pi pi-arrow-up-right" aria-hidden="true" /></Link></td></tr>)}</tbody></table></div>;
}
