'use client';

import Link from 'next/link';
import SiteLayout from './SiteLayout';
import Calculator from './Calculator';
import { useHydrated, usePageItem, useSite } from '@/lib/site';

// Bu sözlərin yerinə publish.php xidmətin məlumatlarını yazır
const TEMPLATE = {
  title: 'SABLON_BASLIQ',
  icon: 'SABLON_IKON',
  tagline: 'SABLON_QISA',
  description: 'SABLON_TESVIR',
  points: ['SABLON_BEND'],
};

export default function ServicePage({ slug }) {
  const { services, texts } = useSite();
  const service = usePageItem('services', slug, TEMPLATE);
  const hydrated = useHydrated();

  return (
    <SiteLayout scene={hydrated ? service.scene : 'home'}>
      <title>{`${service.title} — qiyməti hesabla | Cleaning Express Service`}</title>

      <section className="hero container service-hero">
        <div className="hero-text">
          <nav className="crumbs" aria-label="Breadcrumb">
            <Link href="/">Ana səhifə</Link> / <Link href="/xidmetler">Xidmətlər</Link> / <span>{service.title}</span>
          </nav>
          <span className="chip">{service.icon} {service.tagline}</span>
          <h1>{service.title}</h1>
          <p className="lead whitespace-pre-line">{service.description}</p>
          <ul className="ticks">
            {service.points.map((point, i) => (
              <li key={i}>{point}</li>
            ))}
          </ul>
          <a className="btn btn-primary" href="#kalkulyator" id="cta-calc">Qiyməti hesabla</a>
        </div>
      </section>

      <section className="section container" id="kalkulyator">
        <h2 className="section-title">{service.title} kalkulyatoru</h2>
        <p className="section-sub">{texts.serviceCalcText}</p>
        {hydrated && <Calculator service={service} />}
      </section>

      <section className="section container">
        <h2 className="section-title">Digər xidmətlər</h2>
        <div className="cards">
          {hydrated && services.filter((other) => other.slug !== slug).map((other) => (
            <a key={other.slug} className="card glass group cursor-pointer" href={`/xidmetler/${other.slug}/`}>
              <span className="card-icon">{other.icon}</span>
              <h3>{other.title}</h3>
              <p>{other.tagline}</p>
              <span className="card-link">Ətraflı və Hesabla →</span>
            </a>
          ))}
        </div>
      </section>
    </SiteLayout>
  );
}
