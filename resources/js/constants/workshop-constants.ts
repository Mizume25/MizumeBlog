/**
 * @fileoverview Constantes del taller (workshop)
 */

import { Lang } from "@/store/lang-store";
import type { PinnedListLabels } from "@/components/pinedlist";
import { WorkShopTab } from "@/types/custom/workshop-types";

/**
 * Valores de las pestañas: compartidos entre idiomas para que el estado
 * no entre en conflicto al cambiar de idioma. Solo se traducen las etiquetas.
 */
export const WORKSHOP_TABS: readonly WorkShopTab[] = ["manage", "posts", "media", "reports", "requests"]

export const WORKSHOP_POST_TABS = ["all", "publish", "pendings", "drafts", "trash"] as const
export type WORKSHOP_POST_TABS_TYPE = typeof WORKSHOP_POST_TABS[number]

/**
 * Orden de la tabla de posts del taller (?order=). Valores fijos, solo se traducen las etiquetas.
 * recent = creación · updated = última edición · title = alfabético · featured = destacados primero
 */
export const WORKSHOP_POST_ORDERS = ["recent", "updated", "title", "featured"] as const
export type WORKSHOP_POST_ORDER_TYPE = typeof WORKSHOP_POST_ORDERS[number]

export const WORKSHOP_POST_ORDER_LABELS: Record<Lang, Record<WORKSHOP_POST_ORDER_TYPE, string>> = {
    es: { recent: "Más recientes", updated: "Última edición", title: "Título (A-Z)", featured: "Destacados primero" },
    en: { recent: "Most recent", updated: "Last edited", title: "Title (A-Z)", featured: "Featured first" },
}

export const DATA_WORKSHOP: Record<Lang, {
    heads: Record<WorkShopTab, string>,
    TAB_LABELS: Record<WorkShopTab, string>,
    filter: {
        search: { title: string, placeholder: string }
        apply: string,
        reset: string,
        WORKSHOP_POST_TABS: readonly WORKSHOP_POST_TABS_TYPE[],
        POST_LABELS: Record<WORKSHOP_POST_TABS_TYPE, string>
    }
}> = {
    es: {
        heads: {
            manage: "Taller · Administrador",
            posts: "Taller · Publicaciones",
            media: "Taller · Mediateca",
            reports: "Taller · Reportes",
            requests: "Taller · Solicitudes",
        },
        TAB_LABELS: {
            manage: "Administrador",
            posts: "Publicaciones",
            media: "Mediateca",
            reports: "Reportes",
            requests: "Solicitudes",
        },
        filter: {
            search: {
                title: "Buscador",
                placeholder: "Buscar por título..."
            },
            apply: "Aplicar",
            reset: "Resetear",
            WORKSHOP_POST_TABS,
            POST_LABELS: {
                all: "Todos",
                publish: "Publicados",
                pendings: "Pendientes",
                drafts: "Borradores",
                trash: "Papelera",
            } as Record<WORKSHOP_POST_TABS_TYPE, string>


        },
    },
    en: {
        heads: {
            manage: "Workshop · Manage",
            posts: "Workshop · Posts",
            media: "Workshop · Media",
            reports: "Workshop · Reports",
            requests: "Workshop · Requests",
        },
        TAB_LABELS: {
            manage: "Manage",
            posts: "Posts",
            media: "Media",
            reports: "Reports",
            requests: "Requests",
        },
        filter: {
            search: {
                title: "Search",
                placeholder: "Search by title..."
            },
             apply: "Apply",
            reset: "Reset",
            WORKSHOP_POST_TABS,
            POST_LABELS: {
                all: "All",
                publish: "Publish",
                pendings: "Pending",
                drafts: "Drafts",
                trash: "Trash",
            } as Record<WORKSHOP_POST_TABS_TYPE, string>
        },
    },
}

export type DATA_WORKSHOP_TYPE = typeof DATA_WORKSHOP.es


/* ───────────── Posts destacados (panel/workshop/posts) ───────────── */

export const DATA_WORKSHOP_FEATURED: Record<Lang, {
    title: string,
    description: string,
    open: string,
    dialog: {
        title: string,
        description: string,
        counter: string,
        loading: string,
        /** Aviso al superar el límite: no se puede aplicar */
        over: (quota: number) => string,
        /** Hay cambios sin aplicar */
        dirty: string,
        apply: string,
        applying: string,
        reset: string,
    },
    list: PinnedListLabels,
}> = {
    es: {
        title: "Posts destacados",
        description: "Los destacados salen primero en la página de su obra. El límite lo pone la administración.",
        open: "Gestionar destacados",
        dialog: {
            title: "Posts destacados",
            description: "Todos tus posts de obras publicados. Elige los que quieras y pulsa «Aplicar cambios».",
            counter: "Destacados",
            loading: "Cargando posts…",
            over: (q) => q === 0
                ? "No tienes destacados disponibles: la administración no te ha asignado ninguno."
                : `Superas tu límite de ${q}. Quita destacados para poder aplicar los cambios.`,
            dirty: "Tienes cambios sin aplicar.",
            apply: "Aplicar cambios",
            applying: "Aplicando…",
            reset: "Resetear",
        },
        list: { pinned: "Destacados", unpinned: "Posts", prev: "Anterior", next: "Siguiente", page: "Página", pin: "Destacar", unpin: "Quitar destacado", search: "Buscar por título u obra", noResults: "Ningún post coincide con la búsqueda", emptyPinned: "Aún no has destacado ningún post", emptyUnpinned: "No hay más posts disponibles" },
    },
    en: {
        title: "Featured posts",
        description: "Featured posts appear first on their work's page. The limit is set by the administration.",
        open: "Manage featured posts",
        dialog: {
            title: "Featured posts",
            description: "All your published posts about works. Choose the ones you want and press “Apply changes”.",
            counter: "Featured",
            loading: "Loading posts…",
            over: (q) => q === 0
                ? "You have no featured slots available: the administration has not assigned you any."
                : `You are over your limit of ${q}. Remove featured posts to apply the changes.`,
            dirty: "You have unapplied changes.",
            apply: "Apply changes",
            applying: "Applying…",
            reset: "Reset",
        },
        list: { pinned: "Featured", unpinned: "Posts", prev: "Previous", next: "Next", page: "Page", pin: "Feature", unpin: "Remove featured", search: "Search by title or work", noResults: "No post matches the search", emptyPinned: "You have not featured any posts yet", emptyUnpinned: "No more posts available" },
    },
}

export type DATA_WORKSHOP_FEATURED_TYPE = typeof DATA_WORKSHOP_FEATURED.es
