'use client';

import { useEffect, useState } from 'react';
import { WhatsAppIcon } from './Icons';
import { useSite, whatsappLink } from '@/lib/site';

export default function FloatingWhatsApp() {
  const site = useSite();
  const [showBubble, setShowBubble] = useState(true);
  const link = whatsappLink(site);

  useEffect(() => {
    const timer = setTimeout(() => setShowBubble(false), 18000);
    return () => clearTimeout(timer);
  }, []);

  return (
    <div className="wa-widget" aria-label="WhatsApp Əlaqə">
      {showBubble && site.texts.waBubble && (
        <a href={link} target="_blank" rel="noopener noreferrer" className="wa-bubble wa-bubble-autohide" id="wa-bubble-link">
          <span>{site.texts.waBubble}</span>
          <div className="wa-bubble-arrow" />
        </a>
      )}
      <a href={link} target="_blank" rel="noopener noreferrer" aria-label="WhatsApp ilə əlaqə" className="wa-btn" id="floating-whatsapp">
        <WhatsAppIcon />
      </a>
    </div>
  );
}
