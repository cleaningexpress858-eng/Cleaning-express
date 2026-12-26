'use client';

import Link from 'next/link';
import SiteLayout from '@/components/SiteLayout';
import Recommendations from '@/components/Recommendations';
import { useSite } from '@/lib/site';

export default function AboutPage() {
  const { texts, reasons, seo } = useSite();

  return (
    <SiteLayout>
      <title>{seo.about.title}</title>

      <section className="hero container service-hero">
        <div className="hero-text text-center max-w-3xl mx-auto">
          <nav className="crumbs justify-center" aria-label="Breadcrumb">
            <Link href="/">Ana səhifə</Link> / <span>Haqqımızda</span>
          </nav>
          <span className="chip">{texts.aboutChip}</span>
          <h1>{texts.aboutTitle}</h1>
          <p className="lead">{texts.aboutText}</p>
        </div>
      </section>

      <section className="section container max-w-4xl mx-auto space-y-8">
        <div className="glass p-8 rounded-2xl border border-white/10 space-y-4">
          <h2 className="text-2xl font-bold text-blue-300">{texts.missionTitle}</h2>
          <p className="text-white/80 leading-relaxed text-base whitespace-pre-line">{texts.missionText}</p>
        </div>

        <div className="glass p-8 rounded-2xl border border-white/10">
          <h2 className="text-2xl font-bold text-blue-300 mb-6">{texts.whyTitle}</h2>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
            {reasons.map((reason, i) => (
              <div key={i} className="flex items-start gap-4">
                <span className="text-3xl p-3 bg-white/10 rounded-xl">{reason.icon}</span>
                <div>
                  <h3 className="text-lg font-semibold text-white">{reason.title}</h3>
                  <p className="text-sm text-white/70 mt-1">{reason.text}</p>
                </div>
              </div>
            ))}
          </div>
        </div>

        <div className="glass p-8 rounded-2xl border border-white/10 text-center">
          <h2 className="text-2xl font-bold text-white mb-3">{texts.aboutCtaTitle}</h2>
          <p className="text-white/70 mb-6 max-w-xl mx-auto">{texts.aboutCtaText}</p>
          <div className="flex flex-wrap justify-center gap-4">
            <Link href="/xidmetler" className="btn btn-primary">Xidmətlərə bax</Link>
            <Link href="/#kalkulyator" className="btn btn-wa">Qiyməti hesabla</Link>
          </div>
        </div>
      </section>

      <Recommendations />
    </SiteLayout>
  );
}
