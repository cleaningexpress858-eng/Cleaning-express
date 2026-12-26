'use client';

import { useState, useEffect } from 'react';

// Saytın öz fayllarında olan məktublar. Yeniləri /panel/ vasitəsilə yüklənir;
// siyahı dəyişsə, public/panel/lib.php-dəki DEFAULT_LETTERS da yenilənməlidir.
const DEFAULT_LETTERS = [
  { id: 'accessbank', company: 'AccessBank QSC', person: 'Emil İsmayılov', role: 'Departament Rəhbəri', image: '/assets/images/recommendations/accessbank.jpg' },
  { id: 'azerfloat', company: '"AZERFLOAT" QSC', person: 'Həsənov Emil', role: 'Direktor', image: '/assets/images/recommendations/azerfloat.jpg' },
  { id: 'festlab', company: 'FestLab MMC', person: 'Abdulla Nuriyev', role: 'Direktor', image: '/assets/images/recommendations/festlab.jpg' },
  { id: 'sb-development', company: 'SB Development MMC', person: 'İlya Kapitulskiy', role: 'Baş direktor', image: '/assets/images/recommendations/sb-development.jpg' },
  { id: 'vland-systems', company: 'VLand Systems MMC', person: 'Fərhad Kərimov', role: 'Direktor', image: '/assets/images/recommendations/vland-systems.jpg' }
];

const signature = (letter, separator) => [letter.person, letter.role].filter(Boolean).join(separator);

export default function Recommendations() {
  const [letters, setLetters] = useState(DEFAULT_LETTERS);
  const [openIndex, setOpenIndex] = useState(null);

  useEffect(() => {
    fetch('/panel/letters.php')
      .then((res) => {
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        return res.json();
      })
      .then(({ letters: uploaded, hidden }) => {
        setLetters([...uploaded, ...DEFAULT_LETTERS.filter((l) => !hidden.includes(l.id))]);
      })
      .catch((err) => console.warn('Letters fetch note:', err));
  }, []);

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
      <h2 className="section-title">Tövsiyə Məktubları</h2>
      <p className="section-sub">
        Əməkdaşlıq etdiyimiz aparıcı şirkət və qurumların xidmətlərimiz haqqında rəsmi rəyləri.
      </p>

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
