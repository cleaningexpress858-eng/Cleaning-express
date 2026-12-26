'use client';

import { useEffect, useState } from 'react';
import Link from 'next/link';
import { usePathname } from 'next/navigation';
import { PhoneIcon, SocialLinks } from './Icons';
import { phoneLink, useSite, whatsappLink } from '@/lib/site';

export default function Header() {
  const site = useSite();
  const pathname = usePathname();
  const [open, setOpen] = useState(false);
  const [showServices, setShowServices] = useState(true);
  const { settings, services } = site;
  const close = () => setOpen(false);
  const active = (section) => (section === '/' ? pathname === '/' : pathname.startsWith(section)) ? 'is-active' : '';

  useEffect(() => {
    document.body.style.overflow = open ? 'hidden' : '';
    return () => {
      document.body.style.overflow = '';
    };
  }, [open]);

  return (
    <>
      <header className="site-header" id="site-header">
        <div className="container header-inner">
          <Link className="brand" href="/" onClick={close} aria-label="Cleaning Express Service - Ana səhifə">
            <img src={settings.logo} alt="Cleaning Express Service loqosu" width={168} height={112} className="brand-logo" />
          </Link>

          <nav className="nav desktop-nav" id="main-nav" aria-label="Əsas menyu">
            <Link href="/" className={active('/')}>Ana səhifə</Link>
            <Link href="/haqqimizda" className={active('/haqqimizda')}>Haqqımızda</Link>
            <div className="nav-drop">
              <Link href="/xidmetler" className={active('/xidmetler')}>Xidmətlər ▾</Link>
              <div className="nav-menu">
                {services.map((service) => (
                  <a key={service.slug} href={`/xidmetler/${service.slug}/`}>
                    {service.icon} {service.title}
                  </a>
                ))}
              </div>
            </div>
            <Link href="/bloq" className={active('/bloq')}>Bloq</Link>
            <Link href="/#elaqe">Əlaqə</Link>
          </nav>

          <div className="header-actions">
            <a className="header-phone" href={phoneLink(site)} id="header-phone">
              <PhoneIcon />
              <span>{settings.phone}</span>
            </a>
            <SocialLinks settings={settings} />
            <button
              type="button"
              className={`burger ${open ? 'open is-open' : ''}`}
              id="burger"
              aria-label={open ? 'Menyunu bağla' : 'Menyunu aç'}
              aria-expanded={open}
              onClick={() => setOpen(!open)}
            >
              <span /><span /><span />
            </button>
          </div>
        </div>
      </header>

      <div
        id="mobile-menu-backdrop"
        className={`mobile-menu-backdrop ${open ? 'is-open' : ''}`}
        onClick={close}
        aria-hidden={!open}
      >
        <nav
          id="mobile-menu-drawer"
          className={`mobile-menu-drawer ${open ? 'is-open' : ''}`}
          onClick={(e) => e.stopPropagation()}
          aria-label="Mobil menyu"
        >
          <div className="mobile-menu-links">
            <Link href="/" onClick={close} className={`mobile-nav-item ${active('/')}`}>🏠 Ana səhifə</Link>
            <Link href="/haqqimizda" onClick={close} className={`mobile-nav-item ${active('/haqqimizda')}`}>✨ Haqqımızda</Link>
            <div className="mobile-nav-group">
              <div className="mobile-nav-group-header">
                <Link href="/xidmetler" onClick={close} className={`mobile-nav-item flex-1 ${active('/xidmetler')}`}>
                  🧹 Xidmətlər (Kateqoriyalar)
                </Link>
                <button
                  type="button"
                  className="mobile-group-toggle"
                  onClick={() => setShowServices(!showServices)}
                  aria-label="Xidmət kateqoriyalarını göstər/gizlət"
                >
                  {showServices ? '▴' : '▾'}
                </button>
              </div>
              {showServices && (
                <div className="mobile-sublinks">
                  {services.map((service) => (
                    <a
                      key={service.slug}
                      href={`/xidmetler/${service.slug}/`}
                      onClick={close}
                      className={`mobile-sublink ${active(`/xidmetler/${service.slug}/`)}`}
                    >
                      <span>{service.icon}</span>
                      <span>{service.title}</span>
                    </a>
                  ))}
                </div>
              )}
            </div>
            <Link href="/bloq" onClick={close} className={`mobile-nav-item ${active('/bloq')}`}>📰 Bloq</Link>
            <Link href="/#kalkulyator" onClick={close} className="mobile-nav-item">🧮 Onlayn Qiymət Kalkulyatoru</Link>
            <Link href="/#tovsiye-mektublari" onClick={close} className="mobile-nav-item">📄 Tövsiyə Məktubları</Link>
            <Link href="/#elaqe" onClick={close} className="mobile-nav-item">📞 Əlaqə</Link>
          </div>
          <div className="mobile-menu-footer">
            <a className="btn btn-primary btn-block" href={phoneLink(site)} onClick={close}>
              📞 Zəng et: {settings.phone}
            </a>
            <a className="btn btn-wa btn-block" href={whatsappLink(site)} target="_blank" rel="noopener noreferrer" onClick={close}>
              💬 WhatsApp ilə yaz
            </a>
          </div>
        </nav>
      </div>
    </>
  );
}
