import { Head, Link, usePage } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import ConsultationTable from '@/Components/ConsultationTable';

export default function Dashboard({ stats, recentConsultations }) {
    const { auth } = usePage().props;
    const cards = [
        { key: 'total', label: 'Total enquiries', caption: 'Every conversation, in one place', icon: 'pi-comments', tone: 'brand' },
        { key: 'pending', label: 'Awaiting a response', caption: 'Your next opportunity to connect', icon: 'pi-clock', tone: 'amber' },
        { key: 'resolved', label: 'Resolved', caption: 'Conversations brought to a close', icon: 'pi-check-circle', tone: 'teal' },
        { key: 'thisMonth', label: 'This month', caption: 'Fresh conversations this month', icon: 'pi-calendar', tone: 'pink' },
        { key: 'services', label: 'Total services', caption: 'Your published services and drafts', icon: 'pi-briefcase', tone: 'teal' },
    ];
    return <AuthenticatedLayout title="Overview" subtitle={'Welcome back, ' + auth.user.name + '. Here’s what’s happening with your website.'}><Head title="Overview" />
        <div className="overview-intro"><div><span className="workspace-eyebrow">THE CONVERSATIONS THAT MATTER</span><h2>A clearer view.<br /><span className="brand-gradient">A better next move.</span></h2><p>Your website brings people in. This is where you take it forward.</p><Link className="workspace-button" href={route('consultations.index')}>Explore enquiries <i className="pi pi-arrow-right" aria-hidden="true" /></Link></div><div className="overview-art" aria-hidden="true"><div /><div /><div /><span>LOKI<br /><small>CONNECTED POSSIBILITIES</small></span></div></div>
        <section className="stat-grid" aria-label="Website statistics">{cards.map(card => <Link href={route(card.key === 'services' ? 'services.index' : 'consultations.index', card.key === 'pending' || card.key === 'resolved' ? { status: card.key } : {})} className={'stat-card stat-' + card.tone} key={card.key}><div className="stat-top"><span>{card.label}</span><i className={'pi ' + card.icon} aria-hidden="true" /></div><strong>{new Intl.NumberFormat('en-GB').format(stats[card.key])}</strong><div className="stat-bottom"><span>{card.caption}</span><i className="pi pi-arrow-up-right" aria-hidden="true" /></div></Link>)}</section>
        <section className="workspace-panel"><div className="panel-heading"><div><span className="workspace-eyebrow">YOUR INBOX, AT A GLANCE</span><h2>Recent enquiries</h2></div><Link className="workspace-text-link" href={route('consultations.index')}>View all <i className="pi pi-arrow-right" aria-hidden="true" /></Link></div><ConsultationTable consultations={recentConsultations} /></section>
    </AuthenticatedLayout>;
}
