const services = [
    { title: 'Custom software development', image: '/images/service-software.jpg', alt: 'Software code on a developer’s screen', description: 'Purpose-built systems that simplify complex workflows and help your business work better.' },
    { title: 'Web design and development', image: '/images/service-web.jpg', alt: 'A workspace for designing digital experiences', description: 'Thoughtful websites and web applications that connect your business with the people who matter.' },
    { title: 'Mobile app development', image: '/images/service-mobile.jpg', alt: 'A mobile phone displaying an application', description: 'Intuitive mobile experiences that put your products and services within easy reach.' },
    { title: 'E-commerce platforms', image: '/images/service-commerce.jpg', alt: 'Online shopping on a laptop', description: 'Seamless online stores that make discovering, buying, and managing products feel effortless.' },
];

export default function ServicesSection() {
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
                    <article className="service-card" key={service.title}>
                        <div className="service-image"><img src={service.image} alt={service.alt} loading="lazy" width="800" height="700" /></div>
                        <div className="service-copy"><h3>{service.title}</h3><p>{service.description}</p></div>
                    </article>
                ))}
            </div>
        </section>
    );
}
