'use client';

import Link from 'next/link';
import SiteLayout from '@/components/SiteLayout';
import { useSite } from '@/lib/site';

export default function ServicesPage() {
  const { services, texts, seo } = useSite();

  return (
    <SiteLayout>
      <title>{seo.services.title}</title>

      <section className="hero container service-hero">
        <div className="hero-text">
          <nav className="crumbs" aria-label="Breadcrumb">
            <Link href="/">Ana səhifə</Link> / <span>Xidmətlər</span>
          </nav>
          <span className="chip">{texts.servicesChip}</span>
          <h1>{texts.servicesPageTitle}</h1>
          <p className="lead">{texts.servicesPageText}</p>
        </div>
      </section>

      <section className="section container">
        <div className="cards">
          {services.map((service) => (
            <a
              key={service.slug}
              className="card glass group cursor-pointer"
              href={`/xidmetler/${service.slug}/`}
              id={`card-${service.slug}`}
            >
              <span className="card-icon">{service.icon}</span>
              <h3>{service.title}</h3>
              <p>{service.tagline}</p>
              <ul className="text-xs text-white/70 space-y-1 my-3 text-left">
                {service.points.slice(0, 3).map((point, i) => (
                  <li key={i}>✓ {point}</li>
                ))}
              </ul>
              <span className="card-link">Qiyməti hesabla →</span>
            </a>
          ))}
        </div>
      </section>
    </SiteLayout>
  );
}
