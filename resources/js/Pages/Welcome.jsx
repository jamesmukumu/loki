import { Head } from '@inertiajs/react';
import MarketingLayout from '@/Layouts/MarketingLayout';
import ServicesSection from '@/Components/ServicesSection';
import ValuesSection from '@/Components/ValuesSection';


export default function Welcome() {
    return (
        <MarketingLayout>
            <Head title="Technology with intent" />
            <section className="relative overflow-hidden bg-slate-50 px-6 py-24 lg:px-8 lg:py-36">
                <div className="pointer-events-none absolute -right-24 -top-32 h-96 w-96 rounded-full bg-violet-200/50 blur-3xl" />
                <div className="pointer-events-none absolute bottom-0 left-1/3 h-72 w-72 rounded-full bg-teal-200/40 blur-3xl" />
                <div className="relative mx-auto max-w-7xl">
                    <p className="mb-6 text-sm font-bold uppercase tracking-[0.25em] text-violet-700">Loki Technologies · Nairobi</p>
                    <h1 className="max-w-4xl text-5xl font-semibold leading-[1.05] tracking-tight text-slate-950 sm:text-7xl">We make technology feel <span className="text-violet-700">possible.</span></h1>
                    <p className="mt-8 max-w-2xl text-xl leading-8 text-slate-600">Loki partners with ambitious businesses to create thoughtful software, websites, and digital products that move people forward.</p>
                    <div className="mt-10 flex flex-wrap gap-4">
                        <a href="#contact" className="rounded-full bg-slate-950 px-6 py-3 font-semibold text-white hover:bg-violet-700">Start a conversation</a>
                        <a href="#services" className="rounded-full border border-slate-300 bg-white px-6 py-3 font-semibold text-slate-900 hover:border-violet-400 hover:text-violet-700">See what we do</a>
                    </div>
                </div>
            </section>

            <section className="relative overflow-hidden bg-[#f7f9fc] px-6 pb-16 pt-6 sm:min-h-[410px] sm:pb-[88px] lg:px-8">
                <div className="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-[#ed27de] via-[#2dd9e8] to-[#42fca8]" />
                <div className="pointer-events-none absolute -left-24 -top-32 h-64 w-96 rounded-full bg-fuchsia-100/50 blur-3xl" />
                <div className="relative mx-auto max-w-5xl text-center">
                    <p className="font-mono text-[15px] font-semibold uppercase leading-5 text-[#9ca3af]">THE LOKI IMPACT</p>
                    <h2 className="mx-auto mt-4 max-w-[800px] text-[30px] font-medium leading-[1.18] tracking-[-0.03em] text-[#071320] sm:text-[36px]">
                        The <span className="bg-gradient-to-r from-[#e229d9] via-[#8c73dc] to-[#00daca] bg-clip-text text-transparent">Kenya&apos;s leading builder</span> of professional{' '}
                        <br className="hidden sm:block" />technologies
                    </h2>
                    <p className="mx-auto mt-4 max-w-[816px] text-base font-medium leading-5 text-[#626572]">
                        Loki helps ambitious businesses turn their ideas into useful digital products in the most practical ways. We bring together specialist teams, thoughtful design, and software expertise to build lasting partnerships founded on trust. Creating websites, apps, and custom software for real-world outcomes and meaningful business impact.
                    </p>
                    <a href="#about" className="mx-auto mt-8 inline-flex min-h-[52px] min-w-[233px] items-center justify-between gap-6 bg-[#e2e4e8] px-5 font-mono text-sm font-normal uppercase text-[#202020] transition hover:bg-[#d5d8de] focus:outline-none focus-visible:ring-2 focus-visible:ring-violet-500 focus-visible:ring-offset-2">
                        Loki at a glance
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1" aria-hidden="true"><path d="M5 5l14 14M5 19h14V5" /></svg>
                    </a>
                </div>
            </section>

            <ServicesSection />
            <ValuesSection />
            <section id="approach" className="bg-slate-950 px-6 py-20 text-white lg:px-8 lg:py-28"><div className="mx-auto grid max-w-7xl gap-10 lg:grid-cols-2 lg:items-end"><p className="max-w-xl text-3xl font-medium leading-tight sm:text-5xl">Clear thinking. Careful craft. Technology that earns its place.</p><p className="max-w-md text-lg leading-8 text-slate-300">We keep the process collaborative and the work grounded in outcomes, so every feature has a reason to exist.</p></div></section>
            <section id="about" className="px-6 py-20 lg:px-8 lg:py-28"><div className="mx-auto max-w-7xl"><p className="max-w-3xl text-3xl font-semibold leading-tight tracking-tight text-slate-950 sm:text-5xl">Built in Nairobi. Open to the world.</p><p className="mt-8 max-w-2xl text-lg leading-8 text-slate-600">Loki is a software company for teams that want to make a meaningful digital leap without losing sight of the people they serve.</p></div></section>
        </MarketingLayout>
    );
}
