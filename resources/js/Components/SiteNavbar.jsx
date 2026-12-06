import { Link } from '@inertiajs/react';
import { useState } from 'react';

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
        <header className="sticky top-0 z-50 border-b border-slate-200/80 bg-white/90 backdrop-blur-lg">
            <div className="mx-auto flex h-[76px] max-w-7xl items-center justify-between px-6 lg:px-8">
                <Link href="/" aria-label="Loki home" onClick={closeMenu}>
                    <img src="/images/loki-logo-.png" alt="Loki" className="h-10 w-auto object-contain sm:h-11" />
                </Link>
                <nav className="hidden items-center gap-8 lg:flex" aria-label="Primary navigation">
                    {links.map((link) => <a key={link.href} href={link.href} className="text-sm font-medium text-slate-800 transition hover:text-violet-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-400 focus-visible:ring-offset-4">{link.label}</a>)}
                </nav>
                <a href="#contact" className="hidden rounded-full bg-slate-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-violet-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-400 focus-visible:ring-offset-2 lg:inline-flex">Start a conversation</a>
                <button type="button" className="inline-flex items-center justify-center rounded-lg p-2 text-slate-900 transition hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-400 lg:hidden" aria-label={isOpen ? 'Close navigation menu' : 'Open navigation menu'} aria-expanded={isOpen} onClick={() => setIsOpen((open) => !open)}>
                    <span className="sr-only">{isOpen ? 'Close menu' : 'Open menu'}</span>
                    <svg className="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" aria-hidden="true">{isOpen ? <path strokeLinecap="round" strokeLinejoin="round" d="M6 6l12 12M18 6L6 18" /> : <path strokeLinecap="round" strokeLinejoin="round" d="M4 7h16M4 12h16M4 17h16" />}</svg>
                </button>
            </div>
            {isOpen && <nav className="border-t border-slate-200 bg-white px-6 py-4 lg:hidden" aria-label="Mobile navigation"><div className="mx-auto flex max-w-7xl flex-col gap-1">{links.map((link) => <a key={link.href} href={link.href} onClick={closeMenu} className="rounded-lg px-3 py-3 text-base font-medium text-slate-800 hover:bg-slate-50 hover:text-violet-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-400">{link.label}</a>)}<a href="#contact" onClick={closeMenu} className="mt-2 rounded-full bg-slate-950 px-5 py-3 text-center text-sm font-semibold text-white hover:bg-violet-700">Start a conversation</a></div></nav>}
        </header>
    );
}
