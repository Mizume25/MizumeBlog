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

/** Páginas de una obra: su dirección lleva el nombre de la obra. Se apagan al salir hacia ellas hasta saber si es para adultos */
const WORK_PATH = /^\/works\/[^/]+/;

let loaded = false;

/** Último permiso comunicado a gtag.js, para avisarle solo cuando cambia */
let granted = false;

/**
 * La página abierta es de una obra para adultos (o la de contenido no disponible): no se mide.
 * La dirección lleva el nombre de la obra. Se sabe por las props de la página (navigate).
 */
let adultPage = false;

const isSensitive = (path: string) => adultPage || SENSITIVE_PATHS.some((prefix) => path.startsWith(prefix));

type PageLike = { component?: string, props?: { work?: { is_adult?: boolean } } };

const isAdultPage = (page?: PageLike) => page?.component === 'age-restricted' || page?.props?.work?.is_adult === true;

/** Página de la primera carga: Inertia la deja en el HTML */
const initialPage = (): PageLike | undefined => {
    try {
        const element = document.getElementById('app');
        const json = element?.dataset.page ?? document.querySelector('script[data-page]')?.textContent;
        return json ? JSON.parse(json) : undefined;
    } catch {
        return undefined;
    }
};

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
    granted = true;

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

/**
 * Borra las cookies de Google Analytics (_ga y _ga_<ID>): sin permiso no pueden quedarse.
 * Google las guarda en el dominio principal (.mizumeblog.es), y solo se borran indicando el mismo dominio.
 */
function clearAnalyticsCookies() {
    const names = document.cookie
        .split(';')
        .map((cookie) => cookie.split('=')[0].trim())
        .filter((name) => name === '_ga' || name.startsWith('_ga_'));
    if (names.length === 0) return;

    const parts = window.location.hostname.split('.');
    const domains = ['', ...parts.map((_, i) => `; domain=.${parts.slice(i).join('.')}`)];

    names.forEach((name) => domains.forEach((domain) => {
        document.cookie = `${name}=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/${domain}`;
    }));
}

/** Enciende o apaga la medición según el consentimiento y la página. Se llama también al responder al banner. */
export function syncAnalytics(path: string = window.location.pathname) {
    const consent = readConsent();
    const accepted = consent.analytics_storage === true;
    const allowed = accepted && !isSensitive(path);

    // Interruptor oficial de Google: con true, gtag.js no envía nada aunque ya esté cargado
    (window as unknown as Record<string, unknown>)[`ga-disable-${GA_ID}`] = !allowed;

    if (allowed && !loaded) load(consent);

    // Ya cargado y cambia de opinión: que gtag.js deje de usar (o vuelva a usar) sus cookies
    if (loaded && accepted !== granted) {
        granted = accepted;
        window.gtag('consent', 'update', { analytics_storage: accepted ? 'granted' : 'denied' });
    }

    // Rechazado, retirado, caducado o sin responder. En una página que no se mide pero con permiso, se conservan
    if (!accepted) clearAnalyticsCookies();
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
    adultPage = isAdultPage(initialPage());
    syncAnalytics();

    // Se apaga ANTES de que cambie la URL (gtag.js escucha el historial) y se revisa al llegar
    router.on('before', (event) => {
        const path = event.detail.visit.url.pathname;

        // Hacia la página de una obra: apagado hasta saber si es para adultos (navigate)
        if (WORK_PATH.test(path)) adultPage = true;

        if (isSensitive(path)) syncAnalytics(path);
    });
    window.addEventListener('popstate', () => syncAnalytics(), { capture: true });
    router.on('navigate', (event) => {
        const blocked = adultPage;
        adultPage = isAdultPage(event.detail.page as PageLike);
        syncAnalytics();

        // Era una obra normal: la visita no se midió mientras estaba apagado, se envía ahora
        if (blocked && !adultPage && loaded && readAnalyticsConsent() && !isSensitive(window.location.pathname)) {
            window.gtag('event', 'page_view', { page_location: window.location.href, page_title: document.title });
        }
    });
}
