/**
 * Google Analytics con consentimiento.
 *
 * El script de Google solo se carga si el usuario ha aceptado las cookies de analítica (banner de BlogLayout),
 * y nunca mide las páginas cuya URL lleva un token.
 */
import { router } from '@inertiajs/react';

const GA_ID = 'G-ZFL9WHYM9D';

/** Donde se guardan las preferencias (components/cookie-banner; la misma clave que usaba la librería anterior) */
const CONSENT_KEY = 'cookieConsent';

/** Cuándo respondió: la elección vale 12 meses (política de cookies) y la librería no guarda la fecha */
const CONSENT_DATE_KEY = 'cookieConsentDate';
const CONSENT_MONTHS = 12;

/** BlogLayout vuelve a mostrar el banner al recibirlo */
export const COOKIE_SETTINGS_EVENT = 'cookies:configure';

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

/** ¿Ya respondió al banner? (y no ha caducado: initAnalytics borra lo de hace más de 12 meses) */
export function hasConsent(): boolean {
    try {
        return localStorage.getItem(CONSENT_KEY) !== null;
    } catch {
        return false;
    }
}

/** Lo que eligió en el banner. Sin publicidad: esas claves van siempre a false */
export function readAnalyticsConsent(): boolean {
    return readConsent().analytics_storage === true;
}

/** Al responder al banner: guarda la elección y la aplica al momento */
export function saveConsent(analytics: boolean) {
    const consent: Required<Consent> = { analytics_storage: analytics, ad_storage: false, ad_user_data: false, ad_personalization: false };

    try {
        localStorage.setItem(CONSENT_KEY, JSON.stringify(consent));
        localStorage.setItem(CONSENT_DATE_KEY, new Date().toISOString());
    } catch {
        // Almacenamiento bloqueado: la elección vale solo para esta página
    }
    syncAnalytics();
}

/** «Configurar cookies» del pie: retira el consentimiento al momento y vuelve a preguntar */
export function openCookieSettings() {
    clearConsent();
    syncAnalytics();
    window.dispatchEvent(new Event(COOKIE_SETTINGS_EVENT));
}

function clearConsent() {
    localStorage.removeItem(CONSENT_KEY);
    localStorage.removeItem(CONSENT_DATE_KEY);
}

/** Respuesta de hace más de 12 meses, o sin fecha: se vuelve a preguntar */
function dropExpiredConsent() {
    const limit = new Date();
    limit.setMonth(limit.getMonth() - CONSENT_MONTHS);

    try {
        const date = new Date(localStorage.getItem(CONSENT_DATE_KEY) ?? '');
        if (!(date > limit)) clearConsent();
    } catch {
        // Almacenamiento bloqueado por el navegador: no hay nada guardado
    }
}

export function initAnalytics() {
    dropExpiredConsent();
    syncAnalytics();

    // Se apaga ANTES de que cambie la URL (gtag.js escucha el historial) y se revisa al llegar
    router.on('before', (event) => {
        if (isSensitive(event.detail.visit.url.pathname)) syncAnalytics(event.detail.visit.url.pathname);
    });
    window.addEventListener('popstate', () => syncAnalytics(), { capture: true });
    router.on('navigate', () => syncAnalytics());
}
