import { Head } from '@inertiajs/react';
import MarketingLayout from '@/Layouts/MarketingLayout';
import ServicesSection from '@/Components/ServicesSection';
import ValuesSection from '@/Components/ValuesSection';


export default function Welcome({ services = [], seo }) {
    return (
        <MarketingLayout>
            <Head title={seo.title}>
                <meta head-key="description" name="description" content={seo.description} />
                <meta head-key="robots" name="robots" content="index, follow, max-image-preview:large" />
                <link head-key="canonical" rel="canonical" href={seo.url} />
                <meta head-key="og-locale" property="og:locale" content="en_KE" />
                <meta head-key="og-type" property="og:type" content="website" />
                <meta head-key="og-site-name" property="og:site_name" content="Loki" />
                <meta head-key="og-title" property="og:title" content={seo.title + ' | Loki'} />
                <meta head-key="og-description" property="og:description" content={seo.description} />
                <meta head-key="og-url" property="og:url" content={seo.url} />
                <meta head-key="og-image" property="og:image" content={seo.image} />
                <meta head-key="og-image-width" property="og:image:width" content="1600" />
                <meta head-key="og-image-height" property="og:image:height" content="1068" />
                <meta head-key="og-image-alt" property="og:image:alt" content={seo.image_alt} />
                <meta head-key="twitter-card" name="twitter:card" content="summary_large_image" />
                <meta head-key="twitter-title" name="twitter:title" content={seo.title + ' | Loki'} />
                <meta head-key="twitter-description" name="twitter:description" content={seo.description} />
                <meta head-key="twitter-image" name="twitter:image" content={seo.image} />
                <meta head-key="twitter-image-alt" name="twitter:image:alt" content={seo.image_alt} />
                <script head-key="organization" type="application/ld+json">{JSON.stringify({
                    '@context': 'https://schema.org',
                    '@type': 'Organization',
                    name: 'Loki',
                    url: seo.url,
                    logo: seo.url + 'images/loki-logo-.png',
                    description: seo.description,
                })}</script>
            </Head>
            <section className="loki-hero">
                <div className="loki-hero-inner">
                    <div className="loki-hero-copy">
                        <p className="loki-hero-eyebrow brand-gradient">Loki</p>
                        <h1>We make technology feel <span className="brand-gradient">possible.</span></h1>
                        <p className="loki-hero-description">Loki partners with ambitious businesses to create thoughtful software, websites, and digital products that move people forward.</p>
                        <div className="loki-hero-actions">
                            <a href="#contact" className="site-cta">Start a conversation <i className="pi pi-arrow-up-right" aria-hidden="true" /></a>
                            <a href="#services" className="site-cta">See what we do</a>
                        </div>
                    </div>
                    <div className="loki-hero-art">
                        {/* Photo: Kampus Production / Pexels https://www.pexels.com/photo/8204353/ */}
                        <img className="loki-hero-image rounded-none" src="/images/loki-hero-workspace.jpg" alt={seo.image_alt} width="1600" height="1068" fetchPriority="high" />
                    </div>
                </div>
            </section>

            <section className="impact-section relative overflow-hidden bg-[#f7f9fc] px-6 pb-16 pt-6 sm:min-h-[410px] sm:pb-[88px] lg:px-8">
                <div className="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-[#ed27de] via-[#2dd9e8] to-[#42fca8]" />
                <div className="pointer-events-none absolute -left-24 -top-32 h-64 w-96 rounded-full bg-fuchsia-100/50 blur-3xl" />
                <div className="relative mx-auto max-w-5xl text-center">
                    <p className="font-mono text-[15px] font-semibold uppercase leading-5 text-[#9ca3af]">THE LOKI IMPACT</p>
                    <h2 className="mx-auto mt-4 max-w-[800px] text-[30px] font-medium leading-[1.18] tracking-[-0.03em] text-[#071320] sm:text-[36px]">
                        Your <span className="brand-gradient">software development partner</span> in Kenya
                    </h2>
                    <p className="mx-auto mt-4 max-w-[816px] text-base font-medium leading-5 text-[#626572]">
                        Loki helps ambitious businesses turn their ideas into useful digital products in the most practical ways. We bring together specialist teams, thoughtful design, and software expertise to build lasting partnerships founded on trust. Creating websites, apps, and custom software for real-world outcomes and meaningful business impact.
                    </p>
                    <a href="#about" className="site-cta mt-8">
                        Loki at a glance
                        <i className="pi pi-arrow-down-right" aria-hidden="true" />
                    </a>
                </div>
            </section>

            <ServicesSection services={services} />
            <ValuesSection />
            <section id="approach" className="approach-section bg-slate-950 px-6 py-20 text-white lg:px-8 lg:py-28"><div className="mx-auto grid max-w-7xl gap-10 lg:grid-cols-2 lg:items-end"><p className="max-w-xl text-3xl font-medium leading-tight sm:text-5xl">Clear thinking. Careful craft. Technology that earns its place.</p><p className="max-w-md text-lg leading-8 text-slate-300">We keep the process collaborative and the work grounded in outcomes, so every feature has a reason to exist.</p></div></section>
            <section id="about" className="about-section px-6 py-20 lg:px-8 lg:py-28"><div className="mx-auto max-w-7xl"><p className="max-w-3xl text-3xl font-semibold leading-tight tracking-tight text-slate-950 sm:text-5xl">Built in Nairobi. Open to the world.</p><p className="mt-8 max-w-2xl text-lg leading-8 text-slate-600">Loki is a software company for teams that want to make a meaningful digital leap without losing sight of the people they serve.</p></div></section>
        </MarketingLayout>
    );
}
