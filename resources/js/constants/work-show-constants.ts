/**
 * @fileoverview Constanes del show de works
 */

import { PostManageTab } from "@/types/custom/work-show-types";
import { ORDER_TEXT, orderOptions } from "@/lib/order";
import { DATA_WORK_INDEX } from "./work-index-constants";

/**
 * Valores de las pestañas: compartidos entre idiomas para que el estado
 * no entre en conflicto al cambiar de idioma. Solo se traducen las etiquetas.
 */
const POST_TABS: PostManageTab[] = ["posts", "comments", "reports"]


export const DATA_WORK_SHOW = {
    es: {
        heads:{
            index: "Publicaciones",
            comments: "Comentarios",
            reports:"Reportes"
        },
        search: { label: "Buscar post", placeholder: "Título o autor del post..." },
        orderBy: {
            title: ORDER_TEXT.es.title,
            types: orderOptions("es", { alpha: "Usuario (A-Z)" }),
        },
        apply: "Aplicar",
        reset: "Restablecer",
        postManage:{
            back:"Volver",
            POST_TABS,
            TAB_LABELS: {
                posts: "Publi.",
                comments: "Comentarios",
                reports: "Reportes",
            } as Record<PostManageTab, string>,
        },
        error:{
            withOutPosts: "No hay publicaciones disponibles"
        },
        sidebar: {
            empty: "Aquí se mostrará el índice del contenido",
            loading: "Cargando índice",
        },
        editor: {
            edit: "Editar",
            save: "Guardar",
            saving: "Guardando…",
            saved: "Publicación guardada",
            unsaved: "Cambios sin guardar",
            leave: "Tienes cambios sin guardar. Si sales, se perderán. ¿Quieres salir?",
            fallback: "Esta publicación aún no tiene versión en este idioma, así que se ha cargado el texto en castellano. Al guardar se creará la nueva versión; la de castellano no cambiará.",
            errors: {
                conflict: "La publicación ha cambiado en otra pestaña o dispositivo. Copia tus cambios y recarga la página antes de guardar.",
                session: "Tu sesión ha caducado. Copia tus cambios, recarga la página e inicia sesión.",
                generic: "No se ha podido guardar. Inténtalo de nuevo.",
            },
        }
    },
    en: {
        heads:{
            index: "Works",
            comments: "Comments",
            reports:"Reports"
        },
        search: { label: "Search post", placeholder: "Post title or author..." },
        orderBy: {
            title: ORDER_TEXT.en.title,
            types: orderOptions("en", { alpha: "User (A-Z)" }),
        },
        apply: "Apply",
        reset: "Reset",
        postManage:{
            back:"Back",
            POST_TABS,
            TAB_LABELS: {
                posts: "Posts",
                comments: "Comments",
                reports: "Reports",
            } as Record<PostManageTab, string>,
        },
        error:{
            withOutPosts: "No posts available"
        },
        sidebar: {
            empty: "The content index will appear here",
            loading: "Loading index",
        },
        editor: {
            edit: "Edit",
            save: "Save",
            saving: "Saving…",
            saved: "Post saved",
            unsaved: "Unsaved changes",
            leave: "You have unsaved changes. If you leave, they will be lost. Do you want to leave?",
            fallback: "This post doesn't have a version in this language yet, so the Spanish text has been loaded. Saving will create the new version; the Spanish one won't change.",
            errors: {
                conflict: "The post has changed in another tab or device. Copy your changes and reload the page before saving.",
                session: "Your session has expired. Copy your changes, reload the page and log in.",
                generic: "It could not be saved. Please try again.",
            },
        }
    },
}


export type DATA_WORK_SHOW_TYPE = typeof DATA_WORK_SHOW.es

