'use client';

import Link from 'next/link';
import SiteLayout from '@/components/SiteLayout';
import { useSite } from '@/lib/site';

export default function BlogListPage() {
  const { blogs, texts, seo } = useSite();

  return (
    <SiteLayout>
      <title>{seo.blog.title}</title>

      <section className="hero container service-hero">
        <div className="hero-text text-center max-w-3xl mx-auto">
          <nav className="crumbs justify-center" aria-label="Breadcrumb">
            <Link href="/">Ana səhifə</Link> / <span>Bloq</span>
          </nav>
          <span className="chip">{texts.blogChip}</span>
          <h1>{texts.blogTitle}</h1>
          <p className="lead">{texts.blogText}</p>
        </div>
      </section>

      <section className="section container">
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          {blogs.map((blog) => (
            <article
              key={blog.slug}
              className="card glass flex flex-col justify-between group hover:border-blue-400/80 transition-all duration-300"
            >
              <div>
                <span className="text-xs uppercase tracking-wider text-blue-300 font-semibold mb-2 block">{blog.date}</span>
                <h3 className="text-xl font-bold text-white group-hover:text-blue-300 transition mb-3 leading-snug">{blog.title}</h3>
                <p className="text-white/75 text-sm line-clamp-3 leading-relaxed mb-4">{blog.description}</p>
              </div>
              <div className="pt-4 border-t border-white/10 flex items-center justify-between">
                <span className="text-xs text-white/50">{blog.author}</span>
                <a
                  href={`/bloq/${blog.slug}/`}
                  className="text-sm font-semibold text-blue-300 group-hover:text-white flex items-center gap-1 transition"
                >
                  Oxu →
                </a>
              </div>
            </article>
          ))}
        </div>
      </section>
    </SiteLayout>
  );
}
