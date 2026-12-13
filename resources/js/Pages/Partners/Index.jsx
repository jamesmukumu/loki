import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Modal from '@/Components/Modal';
import { DialogTitle, Description } from '@headlessui/react';
import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';

export default function Index({ partners, filters }) {
    const search = useForm({ search: filters.search || '', status: filters.status || '' });
    const deletion = useForm({});
    const publication = useForm({ published: false });
    const [selected, setSelected] = useState(null);
    const [publishing, setPublishing] = useState(null);
    function publish(partner) {
        if (publication.processing) return;
        setPublishing(partner.id);
        publication.transform(() => ({ published: !partner.published }));
        publication.patch(route('partners.publication', partner.id), { preserveScroll: true, onFinish: () => setPublishing(null) });
    }
    function remove(event) {
        event.preventDefault();
        if (deletion.processing) return;
        deletion.delete(route('partners.destroy', selected.id), { preserveScroll: true, onSuccess: () => setSelected(null) });
    }
    return <AuthenticatedLayout title="Partners" subtitle="Manage the partnerships shown on your website.">
        <Head title="Partners" />
        <section className="workspace-panel">
            <div className="panel-heading"><div><span className="workspace-eyebrow">YOUR NETWORK</span><h2>Partners <span className="count-label">{partners.total}</span></h2></div><Link href={route('partners.create')} className="workspace-button"><i className="pi pi-plus" aria-hidden="true" />Create partner</Link></div>
            <form className="consultation-filters" onSubmit={event => { event.preventDefault(); search.get(route('partners.index'), { preserveState: true, replace: true }); }}>
                <div className="search-field"><label htmlFor="partner-search">Search partners</label><input id="partner-search" value={search.data.search} onChange={event => search.setData('search', event.target.value)} placeholder="Search name or website…" maxLength={255} /></div>
                <div className="filter-select"><label htmlFor="partner-status">Status</label><select id="partner-status" value={search.data.status} onChange={event => search.setData('status', event.target.value)}><option value="">All statuses</option><option value="draft">Draft</option><option value="published">Published</option></select></div>
                <button className="workspace-button" disabled={search.processing}>Apply</button><Link href={route('partners.index')} className="workspace-text-link">Reset</Link>
            </form>
            {search.errors.search && <p className="field-error" role="alert">{search.errors.search}</p>}
            {publication.errors.published && <p className="field-error" role="alert">{publication.errors.published}</p>}
            <div className="consultation-table-wrap"><table className="consultation-table"><thead><tr><th>Partner</th><th>Website</th><th>Contact</th><th>Created by</th><th>Status</th><th>Actions</th></tr></thead><tbody>
                {partners.data.length === 0 ? <tr><td colSpan="6">No partners found. Create a partner to get started.</td></tr> : partners.data.map(partner => <tr key={partner.id}>
                    <td><div className="partner-table-name"><img src={partner.image_url} alt="" width="56" height="40" /><Link href={route('partners.edit', partner.id)}>{partner.name}</Link></div></td>
                    <td><a href={partner.website_link} target="_blank" rel="noopener noreferrer">Visit website <i className="pi pi-external-link" aria-hidden="true" /></a></td>
                    <td><div>{partner.contact_email}</div><div>{partner.contact_phone}</div></td><td>{partner.user?.name || '—'}</td><td>{partner.published ? 'Published' : 'Draft'}</td>
                    <td><div className="service-row-actions"><button type="button" className="workspace-text-link" disabled={publication.processing} onClick={() => publish(partner)} aria-label={`${partner.published ? 'Unpublish' : 'Publish'} ${partner.name}`}>{publishing === partner.id ? 'Saving…' : partner.published ? 'Unpublish' : 'Publish'}</button><Link href={route('partners.edit', partner.id)} aria-label={`Edit ${partner.name}`}>Edit</Link><button type="button" className="service-delete-button" onClick={() => setSelected(partner)} aria-label={`Delete ${partner.name}`}>Delete</button></div></td>
                </tr>)}
            </tbody></table></div>
            <nav className="pagination" aria-label="Partner pages"><span>{partners.total} partners</span><div className="flex flex-wrap gap-3">{partners.links.map((link, index) => {
                const label = index === 0 ? 'Previous' : index === partners.links.length - 1 ? 'Next' : String(link.label);
                return link.url ? <Link key={index} href={link.url} preserveScroll aria-current={link.active ? 'page' : undefined} className="workspace-text-link">{label}</Link> : <span key={index} aria-disabled="true">{label}</span>;
            })}</div></nav>
        </section>
        <Modal show={Boolean(selected)} closeable={!deletion.processing} onClose={() => setSelected(null)} maxWidth="lg"><form onSubmit={remove} className="service-delete-dialog workspace"><DialogTitle as="h2">Delete {selected?.name}?</DialogTitle><Description>The partner and its logo will be removed from your website. This cannot be undone.</Description><div className="service-row-actions"><button type="button" disabled={deletion.processing} className="workspace-text-link" onClick={() => setSelected(null)}>Cancel</button><button type="submit" disabled={deletion.processing} className="workspace-button service-delete-confirm">{deletion.processing ? 'Deleting…' : 'Delete partner'}</button></div></form></Modal>
    </AuthenticatedLayout>;
}
