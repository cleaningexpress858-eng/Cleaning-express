'use client';

import Link from 'next/link';
import { PhoneIcon, SocialLinks, WhatsAppIcon } from './Icons';
import { phoneLink, useSite, whatsappLink } from '@/lib/site';

export default function Footer() {
  const site = useSite();
  const { settings, services, texts } = site;

  return (
    <footer className="site-footer" id="elaqe">
      <div className="container footer-grid">
        <div>
          <Link href="/" aria-label="Cleaning Express Service">
            <img src={settings.logo} alt="Cleaning Express Service loqosu" className="footer-logo" width={168} height={112} loading="lazy" />
          </Link>
          <p className="muted">{texts.footerText}</p>
          {settings.address && (
            <p className="text-xs text-white/60 mt-3 flex items-center gap-1.5">
              <span>📍</span> {settings.address}
            </p>
          )}
        </div>

        <div>
          <h3>Xidmətlər</h3>
          <ul>
            {services.map((service) => (
              <li key={service.slug}>
                <a href={`/xidmetler/${service.slug}/`}>{service.title}</a>
              </li>
            ))}
          </ul>
        </div>

        <div>
          <h3>Əlaqə</h3>
          <a className="footer-phone" href={phoneLink(site)} id="footer-phone">
            <PhoneIcon />
            <span>{settings.phone}</span>
          </a>
          <a className="btn btn-wa" href={whatsappLink(site)} target="_blank" rel="noopener noreferrer" id="footer-whatsapp">
            <WhatsAppIcon />
            <span>WhatsApp ilə yaz</span>
          </a>
          <div className="social-row">
            <SocialLinks settings={settings} />
          </div>
        </div>
      </div>
      <div className="container footer-sub">
        <p>{texts.copyright}</p>
      </div>
    </footer>
  );
}
