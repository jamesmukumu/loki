import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Modal from '@/Components/Modal';
import { dateLabel } from '@/Components/ConsultationTable';
import { DialogTitle } from '@headlessui/react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

export default function Index({ services, filters }) {
    const search = useForm({ search: filters.search || '', status: filters.status || '' });
    const deletion = useForm({});
    const [selected, setSelected] = useState(null);
    const [publishing, setPublishing] = useState(null);

    function setPublication(service) {
        setPublishing(service.id);
        router.patch(route('services.publication', service.id), { is_published: !service.is_published }, {
            preserveScroll: true,
            onFinish: () => setPublishing(null),
        });
    }

    function remove(event) {
        event.preventDefault();
        deletion.delete(route('services.destroy', selected.id), {
            preserveScroll: true,
            onSuccess: () => setSelected(null),
        });
    }

    return <AuthenticatedLayout title="Services" subtitle="Your expertise, all in one place. Keep every service up to date.">
        <Head title="Services" />
        <section className="workspace-panel">
            <div className="panel-heading"><div><span className="workspace-eyebrow">WHAT YOU OFFER</span><h2>Services <span className="count-label">{services.total}</span></h2></div><Link href={route('services.create')} className="workspace-button"><i className="pi pi-plus" aria-hidden="true" />Create service</Link></div>
            <form className="consultation-filters" onSubmit={event => { event.preventDefault(); search.get(route('services.index'), { preserveState: true, replace: true }); }}>
                <div className="search-field"><label className="sr-only" htmlFor="service-search">Search services</label><i className="pi pi-search" aria-hidden="true" /><input id="service-search" placeholder="Search name or description…" value={search.data.search} onChange={event => search.setData('search', event.target.value)} maxLength={255} /></div>
                <label className="filter-select"><span className="sr-only">Status</span><select value={search.data.status} onChange={event => search.setData('status', event.target.value)}><option value="">All statuses</option><option value="draft">Draft</option><option value="published">Published</option></select></label>
                <button className="workspace-button" disabled={search.processing}>{search.processing ? 'Searching…' : 'Apply'}</button><Link href={route('services.index')} className="workspace-text-link">Reset</Link>
                {Object.values(search.errors).map(error => <p className="field-error" key={error}>{error}</p>)}
            </form>
            {services.data.length ? <div className="consultation-table-wrap"><table className="consultation-table"><thead><tr><th>Service</th><th>Description</th><th>Created by</th><th>Created</th><th>Status</th><th><span className="sr-only">Actions</span></th></tr></thead><tbody>{services.data.map(service => <tr key={service.id}>
                <td><Link className="client-link" href={route('services.edit', service.id)}>{service.name}</Link><span className="table-reference">{service.service_slug}</span></td>
                <td><p className="service-table-description">{service.description}</p></td><td>{service.user?.name || 'Unknown creator'}</td><td className="table-date">{dateLabel(service.created_at)}</td>
                <td><span className={'status-badge' + (service.is_published ? ' is-resolved' : '')}><span />{service.is_published ? 'Published' : 'Draft'}</span></td>
                <td><div className="service-row-actions"><button type="button" className="table-detail" disabled={publishing !== null} onClick={() => setPublication(service)} aria-label={(service.is_published ? 'Unpublish ' : 'Publish ') + service.name} title={service.is_published ? 'Unpublish service' : 'Publish service'}><i className={publishing === service.id ? 'pi pi-spinner pi-spin' : service.is_published ? 'pi pi-eye-slash' : 'pi pi-eye'} aria-hidden="true" /></button><Link className="table-detail" href={route('services.edit', service.id)} aria-label={'Edit ' + service.name} title="Edit service"><i className="pi pi-pencil" aria-hidden="true" /></Link><button type="button" className="table-detail service-delete-button" onClick={() => { deletion.clearErrors(); setSelected(service); }} aria-label={'Delete ' + service.name} title="Delete service"><i className="pi pi-trash" aria-hidden="true" /></button></div></td>
            </tr>)}</tbody></table></div> : <div className="workspace-empty"><i className="pi pi-briefcase" aria-hidden="true" /><h3>No services found</h3><p>{filters.search || filters.status ? 'Try another search or reset the filters.' : 'Create your first service to get started.'}</p></div>}
            {services.total > 0 && <div className="pagination"><span>Showing {services.from}–{services.to} of {services.total}</span><nav aria-label="Service pages">{services.links.map((link, index) => { const label = index === 0 ? 'Previous' : index === services.links.length - 1 ? 'Next' : link.label === '&hellip;' ? '…' : link.label; return link.url ? <Link key={index} href={link.url} preserveScroll aria-current={link.active ? 'page' : undefined} className={link.active ? 'is-active' : ''}>{label}</Link> : <span key={index} aria-disabled="true">{label}</span>; })}</nav></div>}
        </section>
        <Modal show={Boolean(selected)} maxWidth="md" closeable={!deletion.processing} onClose={() => setSelected(null)}>
            <form className="workspace service-delete-dialog" onSubmit={remove}>
                <span className="workspace-eyebrow">MANAGE SERVICES</span><DialogTitle as="h2">Delete service?</DialogTitle><p>“{selected?.name}” and its image will be permanently deleted.</p>
                {Object.values(deletion.errors).map(error => <p className="field-error" key={error} role="alert">{error}</p>)}
                <div className="service-row-actions"><button type="button" className="workspace-text-link" disabled={deletion.processing} onClick={() => setSelected(null)}>Cancel</button><button type="submit" className="workspace-button service-delete-confirm" disabled={deletion.processing}>{deletion.processing ? 'Deleting…' : 'Delete service'}</button></div>
            </form>
        </Modal>
    </AuthenticatedLayout>;
}
