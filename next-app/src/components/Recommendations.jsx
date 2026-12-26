'use client';

import { useState, useEffect } from 'react';
import { useSite } from '@/lib/site';

const signature = (letter, separator) => [letter.person, letter.role].filter(Boolean).join(separator);

export default function Recommendations() {
  const { letters, texts } = useSite();
  const [openIndex, setOpenIndex] = useState(null);

  const count = letters.length;
  const current = openIndex !== null ? letters[openIndex] : null;

  useEffect(() => {
    if (openIndex === null) return;
    const onKey = (e) => {
      if (e.key === 'Escape') setOpenIndex(null);
      if (e.key === 'ArrowRight') setOpenIndex((i) => (i + 1) % count);
      if (e.key === 'ArrowLeft') setOpenIndex((i) => (i - 1 + count) % count);
    };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [openIndex, count]);

  if (count === 0) return null;

  return (
    <section className="section container" id="tovsiye-mektublari">
      <h2 className="section-title">{texts.lettersTitle}</h2>
      <p className="section-sub">{texts.lettersText}</p>

      <div className="rec-grid">
        {letters.map((letter, index) => (
          <button
            key={letter.id}
            type="button"
            className="rec-card glass"
            onClick={() => setOpenIndex(index)}
            aria-label={`${letter.company} tövsiyə məktubuna bax`}
          >
            <div className="rec-thumb">
              <img src={letter.image} alt={`${letter.company} — Tövsiyə məktubu`} loading="lazy" />
              <div className="rec-overlay">
                <span className="rec-zoom-badge">🔍 Böyüt</span>
              </div>
            </div>
            <div className="rec-meta">
              <h3>{letter.company}</h3>
              <p>{signature(letter, ' • ')}</p>
            </div>
          </button>
        ))}
      </div>

      {current && (
        <div
          className="rec-lightbox"
          onClick={() => setOpenIndex(null)}
          role="dialog"
          aria-modal="true"
          aria-label={`${current.company} tövsiyə məktubu`}
        >
          <div className="rec-lightbox-inner" onClick={(e) => e.stopPropagation()}>
            <button type="button" className="rec-close" onClick={() => setOpenIndex(null)} aria-label="Bağla">✕</button>
            {count > 1 && (
              <button type="button" className="rec-nav rec-prev" onClick={() => setOpenIndex((i) => (i - 1 + count) % count)} aria-label="Əvvəlki">‹</button>
            )}
            <div className="rec-lightbox-body">
              <img src={current.image} alt={`${current.company} — Tövsiyə məktubu`} />
              <div className="rec-lightbox-caption">
                <strong>{current.company}</strong>
                <span>{signature(current, ' — ')}</span>
              </div>
            </div>
            {count > 1 && (
              <button type="button" className="rec-nav rec-next" onClick={() => setOpenIndex((i) => (i + 1) % count)} aria-label="Növbəti">›</button>
            )}
          </div>
        </div>
      )}
    </section>
  );
}
