'use client';

import { useSyncExternalStore } from 'react';
import DEFAULTS from '../../public/panel/defaults.json';

// Admin panel hər yadda saxlamada səhifələrə window.SITE yazır (public/panel/publish.php).
// Hidratasiya standart məzmunla başlayır, sonra dərhal panelin məzmununa keçir.
const subscribe = () => () => {};
const current = () => window.SITE ?? DEFAULTS;

export function useSite() {
  return useSyncExternalStore(subscribe, current, () => DEFAULTS);
}

export function useHydrated() {
  return useSyncExternalStore(subscribe, () => true, () => false);
}

// Şablon səhifədə (xidmət, məqalə) mətnləri HTML-ə panel yazır, ona görə
// hidratasiya da birbaşa panelin məzmunu ilə başlamalıdır.
export function usePageItem(list, slug, placeholder) {
  const find = () => current()[list].find((item) => item.slug === slug) ?? placeholder;
  return useSyncExternalStore(subscribe, find, typeof window === 'undefined' ? () => placeholder : find);
}

export function whatsappLink(site, message = site.texts.waMessage) {
  return `https://wa.me/${site.settings.whatsapp}?text=${encodeURIComponent(message)}`;
}

export function phoneLink(site) {
  return `tel:+${site.settings.phone.replace(/\D/g, '').replace(/^0/, '994')}`;
}

export function changeScene(scene) {
  window.dispatchEvent(new CustomEvent('change-scene', { detail: { scene } }));
}
