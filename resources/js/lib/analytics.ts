/**
 * Google Analytics con consentimiento.
 *
 * El script de Google solo se carga si el usuario ha aceptado las cookies de analítica (banner de BlogLayout),
 * y nunca mide las páginas cuya URL lleva un token.
 */
import { router } from '@inertiajs/react';

const GA_ID = 'G-ZFL9WHYM9D';

/** Donde guarda las preferencias @whotechs/react-gdpr-cookie-banner */
const CONSENT_KEY = 'cookieConsent';

/** Rutas con un token de un solo uso en la URL: no se miden ni se envían como referrer */
const SENSITIVE_PATHS = ['/reset-password/', '/verify-email/', '/claims/verify/'];

type Consent = Partial<Record<'analytics_storage' | 'ad_storage' | 'ad_user_data' | 'ad_personalization', boolean>>;

let loaded = false;

const isSensitive = (path: string) => SENSITIVE_PATHS.some((prefix) => path.startsWith(prefix));

const readConsent = (): Consent => {
    try {
        return JSON.parse(localStorage.getItem(CONSENT_KEY) ?? '{}') ?? {};
    } catch {
        return {};
    }
};

/** Referrer sin token: al recargar desde una página sensible, el navegador envía su URL completa */
const safeReferrer = () => {
    try {
        return isSensitive(new URL(document.referrer).pathname) ? window.location.origin : document.referrer;
    } catch {
        return '';
    }
};

function load(consent: Consent) {
    loaded = true;

    window.dataLayer = window.dataLayer || [];
    window.gtag = function () {
        // gtag.js solo procesa el objeto arguments, no un array
        // eslint-disable-next-line prefer-rest-params
        window.dataLayer.push(arguments);
    };

    const state = (granted?: boolean) => (granted ? 'granted' : 'denied');
    window.gtag('consent', 'default', {
        analytics_storage: 'granted',
        ad_storage: state(consent.ad_storage),
        ad_user_data: state(consent.ad_user_data),
        ad_personalization: state(consent.ad_personalization),
    });
    window.gtag('js', new Date());
    window.gtag('config', GA_ID, { page_referrer: safeReferrer() });

    const script = document.createElement('script');
    script.async = true;
    script.src = `https://www.googletagmanager.com/gtag/js?id=${GA_ID}`;
    document.head.appendChild(script);
}

/** Enciende o apaga la medición según el consentimiento y la página. Se llama también al responder al banner. */
export function syncAnalytics(path: string = window.location.pathname) {
    const consent = readConsent();
    const allowed = consent.analytics_storage === true && !isSensitive(path);

    // Interruptor oficial de Google: con true, gtag.js no envía nada aunque ya esté cargado
    (window as unknown as Record<string, unknown>)[`ga-disable-${GA_ID}`] = !allowed;

    if (allowed && !loaded) load(consent);
}

export function initAnalytics() {
    syncAnalytics();

    // Se apaga ANTES de que cambie la URL (gtag.js escucha el historial) y se revisa al llegar
    router.on('before', (event) => {
        if (isSensitive(event.detail.visit.url.pathname)) syncAnalytics(event.detail.visit.url.pathname);
    });
    window.addEventListener('popstate', () => syncAnalytics(), { capture: true });
    router.on('navigate', () => syncAnalytics());
}
