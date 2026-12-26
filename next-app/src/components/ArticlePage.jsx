'use client';

import Link from 'next/link';
import SiteLayout from './SiteLayout';
import { useHydrated, usePageItem, useSite, whatsappLink } from '@/lib/site';

// Bu sözlərin yerinə publish.php məqalənin məlumatlarını yazır.
// Mətnin özü yalnız HTML-də olur, ona görə SABLON_METN heç vaxt dəyişmir.
const TEMPLATE = { title: 'SABLON_BASLIQ', date: 'SABLON_TARIX', author: 'SABLON_MUELLIF' };
const BODY = { __html: 'SABLON_METN' };

export default function ArticlePage({ slug }) {
  const site = useSite();
  const { blogs, texts } = site;
  const article = usePageItem('blogs', slug, TEMPLATE);
  const hydrated = useHydrated();
  const others = hydrated ? blogs.filter((blog) => blog.slug !== slug).slice(0, 3) : [];

  return (
    <SiteLayout>
      <title>{`${article.title} — Cleaning Express Service`}</title>

      <section className="hero container service-hero">
        <div className="hero-text text-center max-w-3xl mx-auto">
          <nav className="crumbs justify-center" aria-label="Breadcrumb">
            <Link href="/">Ana səhifə</Link> / <Link href="/bloq">Bloq</Link> / <span>Məqalə</span>
          </nav>
          <div className="flex items-center justify-center gap-3 text-xs text-white/60 mb-2">
            <span>📅 {article.date}</span>
            <span>•</span>
            <span>✍️ {article.author}</span>
          </div>
          <h1 className="text-3xl md:text-4xl font-extrabold">{article.title}</h1>
        </div>
      </section>

      <article className="section container max-w-4xl mx-auto">
        <div className="glass p-8 md:p-12 rounded-3xl border border-white/10 space-y-6 text-white/90 leading-relaxed text-base md:text-lg">
          <div
            className="prose prose-invert max-w-none space-y-4 article-body"
            suppressHydrationWarning
            dangerouslySetInnerHTML={BODY}
          />
          <div className="mt-12 p-6 rounded-2xl bg-blue-600/30 border border-blue-400/40 text-center">
            <h3 className="text-xl font-bold text-white mb-2">{texts.blogCtaTitle}</h3>
            <p className="text-white/80 text-sm mb-4">{texts.blogCtaText}</p>
            <div className="flex flex-wrap justify-center gap-3">
              <Link href="/xidmetler" className="btn btn-primary text-sm py-2 px-5">Xidmətlər və Qiymətlər</Link>
              <a href={whatsappLink(site)} target="_blank" rel="noopener noreferrer" className="btn btn-wa text-sm py-2 px-5">
                WhatsApp ilə Sifariş
              </a>
            </div>
          </div>
        </div>

        {others.length > 0 && (
          <div className="mt-16">
            <h2 className="section-title text-2xl">Digər maraqlı məqalələr</h2>
            <div className="grid grid-cols-1 md:grid-cols-3 gap-6 mt-6">
              {others.map((blog) => (
                <a key={blog.slug} href={`/bloq/${blog.slug}/`} className="card glass p-6 block hover:border-blue-400/80 transition">
                  <span className="text-xs text-blue-300 font-medium block mb-2">{blog.date}</span>
                  <h4 className="font-bold text-white text-base line-clamp-2 mb-2">{blog.title}</h4>
                  <p className="text-xs text-white/70 line-clamp-2">{blog.description}</p>
                </a>
              ))}
            </div>
          </div>
        )}
      </article>
    </SiteLayout>
  );
}
