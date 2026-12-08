import { Link } from '@inertiajs/react';
import { useState } from 'react';
import ThemeToggle from '@/Components/ThemeToggle';

const links = [
    { label: 'What we do', href: '#services' },
    { label: 'Our approach', href: '#approach' },
    { label: 'About Loki', href: '#about' },
    { label: 'Contact', href: '#contact' },
];

export default function SiteNavbar() {
    const [isOpen, setIsOpen] = useState(false);
    const closeMenu = () => setIsOpen(false);

    return (
        <header className="site-navbar sticky top-0 z-50 border-b border-slate-200/80 bg-white/90 backdrop-blur-lg">
            <div className="mx-auto flex h-[76px] max-w-7xl items-center justify-between px-6 lg:px-8">
                <Link href="/" aria-label="Loki home" onClick={closeMenu}>
                    <img src="/images/loki-logo-.png" alt="Loki" className="h-10 w-auto object-contain sm:h-11" />
                </Link>
                <nav className="hidden items-center gap-8 lg:flex" aria-label="Primary navigation">
                    {links.map((link) => <a key={link.href} href={link.href} className="text-sm font-medium text-slate-800 transition brand-gradient-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-400 focus-visible:ring-offset-4">{link.label}</a>)}
                </nav>
                <a href="#contact" className="site-cta navbar-cta">Start a conversation</a>
                <ThemeToggle />
                <button type="button" className="inline-flex items-center justify-center rounded-full p-2 text-slate-900 transition hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-400 lg:hidden" aria-label={isOpen ? 'Close navigation menu' : 'Open navigation menu'} aria-expanded={isOpen} onClick={() => setIsOpen((open) => !open)}>
                    <span className="sr-only">{isOpen ? 'Close menu' : 'Open menu'}</span>
                    <i className={`pi ${isOpen ? 'pi-times' : 'pi-bars'} text-2xl`} aria-hidden="true" />
                </button>
            </div>
            {isOpen && <nav className="site-mobile-nav border-t border-slate-200 bg-white px-6 py-4 lg:hidden" aria-label="Mobile navigation"><div className="mx-auto flex max-w-7xl flex-col gap-1">{links.map((link) => <a key={link.href} href={link.href} onClick={closeMenu} className="rounded-lg px-3 py-3 text-base font-medium text-slate-800 hover:bg-slate-50 brand-gradient-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-400">{link.label}</a>)}<a href="#contact" onClick={closeMenu} className="site-cta mt-2">Start a conversation</a></div></nav>}
        </header>
    );
}
