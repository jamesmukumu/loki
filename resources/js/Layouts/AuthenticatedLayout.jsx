import { Link, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import ThemeToggle from '@/Components/ThemeToggle';
import ContactSetupModal from '@/Components/ContactSetupModal';
import UserAvatar from '@/Components/UserAvatar';
import { Tooltip } from 'primereact/tooltip';
import '../../css/workspace.css';

const navigation = [
    { label: 'Overview', name: 'dashboard', icon: 'pi-th-large' },
    { label: 'Enquiries', name: 'consultations.index', icon: 'pi-comments' },
    { label: 'Services', name: 'services.index', icon: 'pi-briefcase' },
    { label: 'Partners', name: 'partners.index', icon: 'pi-building' },
    { label: 'Contacts', name: 'contacts.index', icon: 'pi-address-book' },
    { label: 'Profile', name: 'profile.edit', icon: 'pi-user' },
];

export default function AuthenticatedLayout({ children, title = 'Overview', subtitle, header }) {
    const { props, url } = usePage();
    const { auth, flash } = props;
    const [open, setOpen] = useState(false);
    const [accountOpen, setAccountOpen] = useState(false);
    const [mobile, setMobile] = useState(false);
    const [collapsed, setCollapsed] = useState(false);
    const sidebar = useRef(null);
    const account = useRef(null);
    const iconOnly = collapsed && !mobile;
    useEffect(() => {
        try { setCollapsed(localStorage.getItem('loki-sidebar-collapsed') === 'true'); } catch { /* Keep navigation usable when browser storage is unavailable. */ }
    }, []);
    function toggleSidebar() {
        if (mobile) { setOpen(true); return; }
        const next = !collapsed;
        setCollapsed(next);
        try { localStorage.setItem('loki-sidebar-collapsed', String(next)); } catch { /* The current session still remembers the preference. */ }
    }
    useEffect(() => {
        const media = window.matchMedia('(max-width: 1023px)');
        const update = () => setMobile(media.matches);
        update();
        media.addEventListener('change', update);
        return () => media.removeEventListener('change', update);
    }, []);
    useEffect(() => {
        if (!open || !mobile) return;
        const previousFocus = document.activeElement;
        const previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        const elements = sidebar.current.querySelectorAll('a[href], button');
        elements[0]?.focus();
        function trap(event) {
            if (event.key !== 'Tab') return;
            const first = elements[0];
            const last = elements[elements.length - 1];
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        }
        document.addEventListener('keydown', trap);
        return () => {
            document.body.style.overflow = previousOverflow;
            document.removeEventListener('keydown', trap);
            previousFocus?.focus();
        };
    }, [open, mobile]);
    useEffect(() => {
        function dismiss(event) { if (!account.current?.contains(event.target)) setAccountOpen(false); }
        document.addEventListener('pointerdown', dismiss);
        return () => document.removeEventListener('pointerdown', dismiss);
    }, []);
    useEffect(() => { setOpen(false); setAccountOpen(false); }, [url]);
    useEffect(() => {
        function escape(event) { if (event.key === 'Escape') { setOpen(false); setAccountOpen(false); } }
        document.addEventListener('keydown', escape);
        return () => document.removeEventListener('keydown', escape);
    }, []);
    return <div className={'workspace admin-shell' + (iconOnly ? ' is-collapsed' : '')}>
        <ContactSetupModal show={Boolean(props.contactSetupRequired) && !route().current('contacts.*')} />
        {iconOnly && <Tooltip key={url} target=".sidebar-tooltip-target" position="right" event="both" showDelay={200} className="workspace-sidebar-tooltip" />}
        {open && <button className="sidebar-scrim" aria-label="Close navigation" onClick={() => setOpen(false)} />}
        <aside ref={sidebar} id="admin-navigation" inert={mobile && !open ? '' : undefined} className={'admin-sidebar' + (open ? ' is-open' : '')}>
            <div className="sidebar-brand"><Link href={route('dashboard')} aria-label="Loki workspace"><img src={iconOnly ? '/images/loki-figtree.svg' : '/images/loki-logo-.png'} alt="Loki Technologies" /></Link><button className="workspace-icon-button mobile-only" aria-label="Close navigation" onClick={() => setOpen(false)}><i className="pi pi-times" aria-hidden="true" /></button></div>
            <span className="workspace-eyebrow sidebar-label">YOUR WORKSPACE</span>
            <nav aria-label="Admin navigation">{navigation.map(item => {
                const active = item.name.endsWith('.index') ? route().current(item.name.replace('.index', '.*')) : route().current(item.name);
                return <Link key={item.name} href={route(item.name)} className={'sidebar-link' + (active ? ' is-active' : '') + (iconOnly ? ' sidebar-tooltip-target' : '')} aria-label={item.label} data-pr-tooltip={iconOnly ? item.label : undefined} aria-current={active ? 'page' : undefined}><i className={'pi ' + item.icon} aria-hidden="true" /><span className="sidebar-nav-label">{item.label}</span>{active && <i className="pi pi-angle-right sidebar-arrow" aria-hidden="true" />}</Link>;
            })}</nav>
            <div className="sidebar-bottom"><div className="sidebar-note"><span className="workspace-eyebrow">A LITTLE MOMENTUM</span><p>Great work starts with<br />a conversation.</p><Link href={route('consultations.index')}>View enquiries <i className="pi pi-arrow-up-right" aria-hidden="true" /></Link></div><Link href="/" className={"sidebar-link" + (iconOnly ? " sidebar-tooltip-target" : "")} aria-label="Visit website" data-pr-tooltip={iconOnly ? "Visit website" : undefined}><i className="pi pi-external-link" aria-hidden="true" /><span className="sidebar-nav-label">Visit website</span></Link><div className="sidebar-signature">Loki Technologies <span>© {new Date().getFullYear()}</span></div></div>
        </aside>
        <div className="admin-main">
            <header className="admin-topbar"><div className="topbar-location"><button type="button" className="workspace-icon-button" aria-label={mobile ? "Open navigation" : collapsed ? "Expand sidebar" : "Collapse sidebar"} aria-expanded={mobile ? open : !collapsed} aria-controls="admin-navigation" onClick={toggleSidebar}><i className="pi pi-bars" aria-hidden="true" /></button><span>Workspace</span><i className="pi pi-angle-right" aria-hidden="true" /><strong>{title}</strong></div><div className="topbar-actions"><ThemeToggle /><div className="account-wrap" ref={account}><button className="account-button" aria-expanded={accountOpen} aria-controls="account-menu" onClick={() => setAccountOpen(!accountOpen)}><UserAvatar user={auth.user} className="account-avatar" /><span className="account-name">{auth.user.name}</span><i className="pi pi-angle-down" aria-hidden="true" /></button>{accountOpen && <div className="account-menu" id="account-menu"><Link href={route('profile.edit')}>Your profile</Link><Link href={route('logout')} method="post" as="button">Sign out <i className="pi pi-sign-out" aria-hidden="true" /></Link></div>}</div></div></header>
            <main className="admin-content"><div className="page-heading"><div><span className="workspace-eyebrow">LOKI / WORKSPACE</span>{header || <h1>{title}</h1>}{subtitle && <p>{subtitle}</p>}</div></div>{flash?.success && <div className="workspace-notice" role="status"><i className="pi pi-check-circle" aria-hidden="true" /> {flash.success}</div>}{children}</main>
        </div>
    </div>;
}
