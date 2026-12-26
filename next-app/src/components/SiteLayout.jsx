'use client';

import { useEffect } from 'react';
import Header from './Header';
import Footer from './Footer';
import SceneBackground from './SceneBackground';
import FloatingWhatsApp from './FloatingWhatsApp';

export default function SiteLayout({ children, scene = 'home' }) {
  useEffect(() => {
    // Panelin yazdığı səhifədə mətnlər yenilənənə qədər gizlədilir (globals.css)
    document.documentElement.classList.remove('site-loading');
  }, []);

  return (
    <>
      <SceneBackground scene={scene} />
      <Header />
      <main className="flex-1 relative z-10">{children}</main>
      <Footer />
      <FloatingWhatsApp />
    </>
  );
}
