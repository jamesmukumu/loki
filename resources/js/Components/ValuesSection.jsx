import { useEffect, useState } from 'react';

const values = [
    { title: 'Craft', description: 'We bring care and technical depth to every detail, building software that is clear, reliable, and a pleasure to use.' },
    { title: 'Partnership', description: 'We listen, share ideas openly, and work alongside your team. The best work starts with trust and a shared understanding of what matters.' },
    { title: 'Innovation', description: 'We stay curious and explore better ways to solve real problems, turning fresh thinking into practical tools for your business.' },
    { title: 'Growth', description: 'We build for the long term, creating a strong foundation that can grow with your ambitions and deliver lasting value.' },
];

export default function ValuesSection() {
    const [active, setActive] = useState(0);
    const [paused, setPaused] = useState(false);
    const [reducedMotion, setReducedMotion] = useState(false);

    useEffect(() => {
        const media = window.matchMedia('(prefers-reduced-motion: reduce)');
        const update = () => setReducedMotion(media.matches);
        update();
        media.addEventListener('change', update);
        return () => media.removeEventListener('change', update);
    }, []);

    useEffect(() => {
        if (paused || reducedMotion) return;
        const timer = window.setInterval(() => {
            if (!document.hidden) setActive((current) => (current + 1) % values.length);
        }, 4000);
        return () => window.clearInterval(timer);
    }, [paused, reducedMotion]);

    return (
        <section id="values" className="values-section">
            <div className="values-inner">
                <div className="values-copy">
                    <p className="section-eyebrow">WHAT DRIVES US</p>
                    <div className="section-rule" />
                    <h2>The value engine</h2>
                    <p>Great technology starts with strong values. These are the principles that guide how we think, build, and work with you.</p>
                    <div className="value-description" id="value-description"><h3>{values[active].title}</h3><p>{values[active].description}</p></div>
                    <button type="button" className="values-pause" onClick={() => setPaused((current) => !current)} aria-pressed={paused}>{paused ? 'Resume animation' : 'Pause animation'}</button>
                </div>
                <div className="values-engine" aria-label="Our values">
                    <svg className="engine-art" viewBox="0 0 460 460" aria-hidden="true">
                        <defs>
                            <linearGradient id="value-gradient" x1="0" y1="0" x2="1" y2="1"><stop stopColor="#00e5ce" /><stop offset=".5" stopColor="#4eaacb" /><stop offset="1" stopColor="#c42cda" /></linearGradient>
                        </defs>
                        {values.map((value, index) => (
                            <polygon key={value.title} points="230,22 385,86 285,186 175,186 75,86" transform={`rotate(${index * 90} 230 230)`} className={`engine-segment ${active === index ? 'is-active' : ''}`} />
                        ))}
                        <path className="engine-seams" d="M80 80L380 380M380 80L80 380" />
                        <g className="engine-trace" style={{ transform: `rotate(${active * 90}deg)` }}><path d="M61 105L77 68L230 5L383 68L399 105" /></g>
                        <polygon className="engine-hub-border" points="194,142 266,142 318,194 318,266 266,318 194,318 142,266 142,194" />
                        <polygon className="engine-hub" points="199,156 261,156 304,199 304,261 261,304 199,304 156,261 156,199" />
                    </svg>
                    <img className="engine-logo" src="/images/loki-figtree.svg" alt="Loki" />
                    {values.map((value, index) => <button key={value.title} type="button" className={`engine-label engine-label-${index} ${active === index ? 'is-active' : ''}`} onClick={() => setActive(index)} aria-pressed={active === index} aria-describedby="value-description">{value.title}</button>)}
                </div>
            </div>
        </section>
    );
}
