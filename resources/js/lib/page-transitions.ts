/**
 * @fileoverview Transición al pasar de una página a otra: la que se va sale y la nueva entra.
 *
 * Usa la View Transitions API del navegador a través de Inertia (`viewTransition`); si no existe, la página
 * cambia sin más. Los movimientos están en app.css, «Transición entre páginas»; aquí, cuándo hay y de qué tipo.
 *
 * El botón Atrás del navegador no anima: Inertia no lo permite.
 */
import type { VisitOptions } from '@inertiajs/core';

/**
 * Zonas cuyo layout sigue montado al moverse por dentro: solo cambia su contenido, que ya entra con <PageEnter>.
 * Animar además la página entera lo haría dos veces.
 */
const SECTIONS = [/^\/works\/[^/]+/, /^\/panel\/workshop/, /^\/panel\/backoffice/];

const sameSection = (from: string, to: string) => SECTIONS.some((section) => {
    const match = from.match(section)?.[0];
    return match !== undefined && match === to.match(section)?.[0];
});

/** Hay una transición en marcha: lo que entra no necesita su propia animación */
export const isPageTransition = () =>
    typeof document !== 'undefined' && document.documentElement.dataset.pageTransition !== undefined;

/** La portada de esa obra que se ve ahora en la página, para llevarla hasta su ficha */
const visibleCover = (path: string): HTMLElement | undefined => {
    const slug = path.match(/^\/works\/([^/]+)$/)?.[1];
    if (!slug) return undefined;

    return [...document.querySelectorAll<HTMLElement>(`[data-cover="${CSS.escape(decodeURIComponent(slug))}"]`)].find((cover) => {
        const { top, bottom, left, right } = cover.getBoundingClientRect();
        return bottom > 0 && top < window.innerHeight && right > 0 && left < window.innerWidth;
    });
};

/**
 * Se marca <html> mientras dura: los nombres de app.css solo existen entonces, así que fuera de la transición
 * no cambian cómo se apilan la cabecera, el menú ni los desplegables.
 */
const start = (path: string) => (transition: ViewTransition) => {
    const root = document.documentElement;
    const cover = visibleCover(path);

    root.dataset.pageTransition = cover ? 'cover' : 'page';
    if (cover) cover.style.viewTransitionName = 'work-cover';

    // Clics seguidos: la transición anterior termina antes de que empiece la nueva, y no debe borrar su marca
    const id = String(performance.now());
    root.dataset.pageTransitionId = id;

    void transition.finished.catch(() => undefined).then(() => {
        if (cover) cover.style.viewTransitionName = '';
        if (root.dataset.pageTransitionId !== id) return;

        delete root.dataset.pageTransition;
        delete root.dataset.pageTransitionId;
    });
};

/**
 * Para `defaults.visitOptions` de Inertia: una sola regla para todos los enlaces.
 * Solo anima al cambiar de página. Filtros, paginación, idioma, recargas parciales y guardados, no.
 */
export const pageTransitionOptions = (href: string, options: VisitOptions): VisitOptions => {
    const from = window.location.pathname;
    const to = new URL(href, window.location.href).pathname;

    const changesPage = (options.method ?? 'get') === 'get'
        && !options.only?.length
        && !options.except?.length
        && from !== to
        && !sameSection(from, to);

    if (!changesPage || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return {};

    return { viewTransition: start(to) };
};
