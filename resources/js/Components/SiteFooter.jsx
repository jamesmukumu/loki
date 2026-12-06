import { Link } from '@inertiajs/react';

const socialLinks = [
    { label: 'Facebook', href: 'https://www.facebook.com/lokitechnologies', icon: 'pi-facebook' },
    { label: 'Instagram', href: 'https://www.instagram.com/lokitechnologies', icon: 'pi-instagram' },
    { label: 'YouTube', href: 'https://www.youtube.com/@lokitechnologies', icon: 'pi-youtube' },
];

export default function SiteFooter() {
    return <footer className="bg-slate-950 px-6 py-14 text-slate-300 lg:px-8"><div className="mx-auto max-w-7xl"><div className="grid gap-10 md:grid-cols-[1.3fr_1fr_1fr_1fr]"><div><Link href="/" aria-label="Loki home"><img src="/images/loki-logo-.png" alt="Loki" className="h-12 w-auto object-contain" /></Link><p className="mt-5 max-w-xs leading-7">Software, apps and websites built with clarity for ambitious teams in Kenya and beyond.</p><div className="mt-6 flex items-center gap-3" aria-label="Social media links">{socialLinks.map((social) => <a key={social.label} href={social.href} target="_blank" rel="noreferrer" aria-label={social.label} title={social.label} className="inline-flex h-10 w-10 items-center justify-center rounded-full border border-white/20 text-lg text-slate-300 transition hover:border-teal-300 hover:text-teal-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-300"><i className={`pi ${social.icon}`} aria-hidden="true" /></a>)}</div></div><FooterGroup title="Services" links={['Custom software', 'Web development', 'Mobile apps', 'Online platforms']} /><FooterGroup title="Explore" links={['What we do', 'Our approach', 'About Loki', 'Contact']} anchors={['#services', '#approach', '#about', '#contact']} /><div><h3 className="font-semibold text-white">Contact</h3><a className="mt-4 block hover:text-teal-300" href="mailto:hello@loki.technology">hello@loki.technology</a><p className="mt-3">Nairobi, Kenya</p></div></div><div className="mt-12 border-t border-white/15 pt-6 text-sm text-slate-400">© {new Date().getFullYear()} Loki Technologies. Innovate with intent.</div></div></footer>;
}

function FooterGroup({ title, links, anchors = [] }) { return <div><h3 className="font-semibold text-white">{title}</h3><div className="mt-4 space-y-3">{links.map((link, index) => <a key={link} href={anchors[index] || '#contact'} className="block hover:text-teal-300">{link}</a>)}</div></div>; }
