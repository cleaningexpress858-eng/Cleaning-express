'use client';

import { useState } from 'react';
import SiteLayout from '@/components/SiteLayout';
import Calculator from '@/components/Calculator';
import Recommendations from '@/components/Recommendations';
import Videos from '@/components/Videos';
import { WhatsAppIcon } from '@/components/Icons';
import { changeScene, useSite, whatsappLink } from '@/lib/site';

// Başlıqda *ulduzlar* arasındakı sözlər rəngli göstərilir
function Highlighted({ text }) {
  return text.split('*').map((part, i) => (i % 2 ? <span key={i} className="grad">{part}</span> : part));
}

export default function Home() {
  const site = useSite();
  const { services, texts, steps } = site;
  const [selected, setSelected] = useState(null);
  const active = services.find((service) => service.slug === selected) ?? services[0];

  return (
    <SiteLayout>
      <title>{site.seo.home.title}</title>

      <section className="hero container" id="hero">
        <div className="hero-text">
          <h1><Highlighted text={texts.heroTitle} /></h1>
          <p className="lead">{texts.heroText}</p>

          <div className="hero-cta">
            <a className="btn btn-primary" href="#xidmetler" id="cta-services">{texts.heroButton}</a>
            <a className="btn btn-wa" href={whatsappLink(site)} target="_blank" rel="noopener noreferrer" id="cta-whatsapp">
              <WhatsAppIcon />
              WhatsApp
            </a>
          </div>

          <ul className="stats">
            <li><b>{services.length}</b><span>{texts.statServices}</span></li>
            <li><b>{texts.stat2Value}</b><span>{texts.stat2Text}</span></li>
            <li><b>{texts.stat3Value}</b><span>{texts.stat3Text}</span></li>
          </ul>
        </div>
      </section>

      <section className="section container" id="xidmetler">
        <h2 className="section-title">{texts.servicesTitle}</h2>
        <div className="cards">
          {services.map((service) => (
            <a
              key={service.slug}
              className="card glass group cursor-pointer"
              href={`/xidmetler/${service.slug}/`}
              onMouseEnter={() => changeScene(service.scene)}
              id={`card-${service.slug}`}
            >
              <span className="card-icon">{service.icon}</span>
              <h3>{service.title}</h3>
              <p>{service.tagline}</p>
              <span className="card-link">Qiyməti hesabla →</span>
            </a>
          ))}
        </div>
      </section>

      <section className="section container" id="kalkulyator">
        <h2 className="section-title">{texts.calcTitle}</h2>
        <p className="section-sub">{texts.calcText}</p>
        <div className="calc-tabs">
          {services.map((service) => (
            <button
              key={service.slug}
              type="button"
              onClick={() => {
                setSelected(service.slug);
                changeScene(service.scene);
              }}
              className={`calc-tab ${active.slug === service.slug ? 'is-active' : ''}`}
            >
              <span className="calc-tab-icon">{service.icon}</span>
              <span>{service.title}</span>
            </button>
          ))}
        </div>
        <Calculator key={active.slug} service={active} />
      </section>

      <section className="section container" id="nece-isleyir">
        <h2 className="section-title">{texts.stepsTitle}</h2>
        <div className="steps">
          {steps.map((step, i) => (
            <div key={i} className="step glass">
              <b>{i + 1}</b>
              <h3>{step.title}</h3>
              <p>{step.text}</p>
            </div>
          ))}
        </div>
      </section>

      <Videos />
      <Recommendations />
    </SiteLayout>
  );
}
