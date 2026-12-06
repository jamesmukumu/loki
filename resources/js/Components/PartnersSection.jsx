const partners = [
    { name: 'Nested Nurturers', logo: 'nested-nurturers.webp', style: 'partner-nested' },
    { name: 'Flora Advocates', logo: 'flora-advocates.png', style: 'partner-flora' },
    { name: 'Malaso Africa Safaris', logo: 'malaso-africa-safaris.png', style: 'partner-malaso' },
    { name: 'Olanka Safaris', logo: 'olanka-safaris.png', style: 'partner-olanka' },
    { name: 'Masai Mara Trips', logo: 'masai-mara-trips.png', style: 'partner-masai' },
];

export default function PartnersSection() {
    return (
        <section className="partners-section" aria-labelledby="partners-heading">
            <div className="partners-copy">
                <p className="partners-eyebrow">OUR PARTNERS</p>
                <h2 id="partners-heading">Great partnerships. <span className="brand-gradient">Shared possibilities.</span></h2>
                <p>Working alongside ambitious businesses to bring thoughtful digital experiences to life.</p>
            </div>
            <div className="partners-carousel" aria-label="Our partners">
                <div className="partners-track">
                    {[0, 1].map((copy) => (
                        <div className="partners-group" key={copy} aria-hidden={copy === 1 ? true : undefined}>
                            {partners.map((partner) => (
                                <div className={`partner-brand ${partner.style}`} key={partner.name}>
                                    <img src={`/images/partners/${partner.logo}`} alt={copy === 0 ? partner.name : ''} width="260" height="140" />
                                </div>
                            ))}
                        </div>
                    ))}
                </div>
            </div>
        </section>
    );
}
