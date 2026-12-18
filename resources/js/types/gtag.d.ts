/**
 * Google Analytics (gtag.js) en window: lo carga lib/analytics solo con consentimiento.
 * Antes venía con @whotechs/react-gdpr-cookie-banner, ya quitada.
 */
export {};

declare global {
    interface Window {
        dataLayer: unknown[];
        gtag: (...args: unknown[]) => void;
    }
}
