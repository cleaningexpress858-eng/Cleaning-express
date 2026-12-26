'use client';

import { useState } from 'react';
import { useSite } from '@/lib/site';

export default function Videos() {
  const { videos, texts } = useSite();
  const [playing, setPlaying] = useState(null);

  if (videos.length === 0) return null;

  return (
    <section className="section container" id="videolar">
      <h2 className="section-title">{texts.videosTitle}</h2>
      <p className="section-sub">{texts.videosText}</p>
      <div className="yt-grid">
        {videos.map((video) => (
          <div key={video.id} className="yt-card glass">
            <div className="yt-media">
              {playing === video.id ? (
                <iframe
                  src={`https://www.youtube.com/embed/${video.youtube}?autoplay=1&rel=0`}
                  title={video.title}
                  allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                  allowFullScreen
                />
              ) : (
                <>
                  <img
                    src={video.youtube ? `https://img.youtube.com/vi/${video.youtube}/hqdefault.jpg` : video.image}
                    alt={video.title}
                    loading="lazy"
                  />
                  <div className="yt-backdrop" />
                  <span className="yt-badge">{video.youtube ? '▶ YouTube' : '🎬 Tezliklə YouTube-da'}</span>
                  <button
                    type="button"
                    className="yt-play-btn"
                    onClick={() => video.youtube && setPlaying(video.id)}
                    aria-label={video.youtube ? `${video.title} videosunu izlə` : `${video.title} — Tezliklə`}
                  >
                    <svg viewBox="0 0 68 48" width="58" height="42">
                      <path className="yt-play-bg" d="M66.52 7.74c-.78-2.93-2.49-5.41-5.42-6.19C55.79.13 34 0 34 0S12.21.13 6.9 1.55c-2.93.78-4.63 3.26-5.42 6.19C.06 13.05 0 24 0 24s.06 10.95 1.48 16.26c.78 2.93 2.49 5.41 5.42 6.19C12.21 47.87 34 48 34 48s21.79-.13 27.1-1.55c2.93-.78 4.64-3.26 5.42-6.19C67.94 34.95 68 24 68 24s-.06-10.95-1.48-16.26z" fill="#ff0000" />
                      <path d="M45 24 27 14v20" fill="#ffffff" />
                    </svg>
                  </button>
                </>
              )}
            </div>
            <div className="yt-info">
              <h3>{video.title}</h3>
              <p>{video.subtitle}</p>
            </div>
          </div>
        ))}
      </div>
    </section>
  );
}
