import { router } from '@inertiajs/react';
import { create } from 'zustand';
import { persist } from 'zustand/middleware';
import { setZodLocale } from '@/lib/schema-messages';

export type Lang = "en" | "es"

export interface LangState {
  lang: Lang;
  /** true mientras se recargan las props del servidor en el nuevo idioma */
  switching: boolean;
  /** true durante el cambio y el cooldown posterior: el switch no acepta clics */
  locked: boolean;
  setLang: (lang: Lang) => void;
}

/** Tiempo mínimo entre dos cambios de idioma */
const LANG_COOLDOWN_MS = 1200;

/** Cookie que lee el middleware SetLocale del servidor */
const writeLangCookie = (lang: Lang) => {
  document.cookie = `lang=${lang}; path=/; max-age=31536000; SameSite=Lax`;
};

export const useLangStore = create<LangState>()(
  persist(
    (set, get) => ({
      lang: 'es',
      switching: false,
      locked: false,

      setLang: (lang) => {
        const { lang: current, locked } = get();

        // Mismo idioma (el Switch lo emite al montarse) o cambio en curso / en cooldown
        if (lang === current || locked) return;

        set({ switching: true, locked: true });
        writeLangCookie(lang);

        // Las páginas precargadas (prefetch) están en el idioma anterior: se descartan antes de recargar
        router.flushAll();
        router.reload({
          onSuccess: () => {
            // Textos del cliente y del servidor cambian en el mismo render
            setZodLocale(lang);
            set({ lang });
          },
          onError: () => writeLangCookie(current),
          onCancel: () => writeLangCookie(current),
          onFinish: () => {
            set({ switching: false });
            setTimeout(() => set({ locked: false }), LANG_COOLDOWN_MS);
          },
        });
      },
    }),
    {
      name: 'lang',
      // Solo se persiste el idioma; los flags de carga siempre arrancan en false
      partialize: (state) => ({ lang: state.lang }),
      onRehydrateStorage: () => (state) => {
        if (!state) return;
        writeLangCookie(state.lang);
        setZodLocale(state.lang);
      },
    },
  ),
);
