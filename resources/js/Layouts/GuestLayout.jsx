import { Head, Link } from '@inertiajs/react';
import ThemeToggle from '@/Components/ThemeToggle';
import '../../css/workspace.css';

export default function GuestLayout({ children, title = 'Your Loki workspace', subtitle = 'Good ideas deserve a great place to start.', footer }) {
    return <main className="workspace auth-page">
        <Head><meta head-key="robots" name="robots" content="noindex, nofollow" /></Head>
        <aside className="auth-visual">
            <img className="auth-image" src="/images/auth-infrastructure.svg" alt="" />
            <Link href="/" className="auth-brand" aria-label="Loki home"><img src="/images/loki-figtree.svg" alt="Loki" /></Link>
        </aside>
        <section className="auth-content" aria-label="Account access">
            <div className="auth-top"><Link href="/" className="auth-mobile-brand"><img src="/images/loki-logo-.png" alt="Loki" /></Link><ThemeToggle /></div>
            <div className="auth-card"><header><h1>{title}</h1>{subtitle && <p>{subtitle}</p>}</header>{children}{footer && <div className="auth-footer">{footer}</div>}</div>
            <Link className="auth-home" href="/"><i className="pi pi-arrow-left" aria-hidden="true" /> Back to website</Link>
        </section>
    </main>;
}
