export default function ServicesSection({ services = [] }) {
    return (
        <section id="services" className="services-section">
            <div className="services-grid">
                <div className="services-intro">
                    <p className="section-eyebrow">WHAT WE BUILD</p>
                    <div className="section-rule" />
                    <h2>The power of<br />thoughtful<br />technology</h2>
                    <p>Software that makes a difference, across your business, your team, and the people you serve.</p>
                    <a href="#contact" className="site-cta services-cta">Explore your next project <i className="pi pi-arrow-down-right" aria-hidden="true" /></a>
                </div>
                {services.map((service) => (
                    <article className="service-card" key={service.id}>
                        <div className="service-image"><img src={service.image_url} alt={service.name} loading="lazy" width="800" height="700" /></div>
                        <div className="service-copy"><h3>{service.name}</h3><p>{service.description}</p></div>
                    </article>
                ))}
            </div>
        </section>
    );
}
