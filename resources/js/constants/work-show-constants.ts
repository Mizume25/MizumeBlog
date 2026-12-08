/**
 * @fileoverview Constanes del show de works
 */

import { PostManageTab } from "@/types/custom/work-show-types";
import { ORDER_TEXT, orderOptions } from "@/lib/order";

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
            images: "Gestionar imágenes",
            imagesHint: "Ordenar, reemplazar o quitar las imágenes del post (formulario del post)",
            draft: "Aún no está publicado: solo tú puedes verlo. Escribe el contenido aquí y publícalo desde el formulario del post.",
            leave: "Tienes cambios sin guardar. Si sales, se perderán. ¿Quieres salir?",
            /**
             * from: idioma del texto cargado (source.fallback_locale) · to: versión que se edita (source.locale)
             */
            fallback: (from: "es" | "en", to: "es" | "en") => {
                const names = { es: "castellano", en: "inglés" }
                return `Aún no existe la versión en ${names[to]}: se ha cargado el texto en ${names[from]} como base para traducirlo. Al guardar se creará la versión en ${names[to]}; la de ${names[from]} no cambiará.`
            },
            /** Botones ES / EN: qué versión del contenido se edita */
            versions: {
                label: "Versión que editas",
                names: { es: "castellano", en: "inglés" },
                open: (name: string) => `Editar la versión en ${name}`,
                create: (name: string) => `Crear la versión en ${name}`,
            },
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
            images: "Manage images",
            imagesHint: "Reorder, replace or remove the post images (post form)",
            draft: "Not published yet: only you can see it. Write the content here and publish it from the post form.",
            leave: "You have unsaved changes. If you leave, they will be lost. Do you want to leave?",
            /**
             * from: language of the loaded text (source.fallback_locale) · to: version being edited (source.locale)
             */
            fallback: (from: "es" | "en", to: "es" | "en") => {
                const names = { es: "Spanish", en: "English" }
                return `The ${names[to]} version doesn't exist yet: the ${names[from]} text has been loaded as a base to translate it. Saving will create the ${names[to]} version; the ${names[from]} one won't change.`
            },
            /** ES / EN buttons: which content version is edited */
            versions: {
                label: "Version you're editing",
                names: { es: "Spanish", en: "English" },
                open: (name: string) => `Edit the ${name} version`,
                create: (name: string) => `Create the ${name} version`,
            },
            errors: {
                conflict: "The post has changed in another tab or device. Copy your changes and reload the page before saving.",
                session: "Your session has expired. Copy your changes, reload the page and log in.",
                generic: "It could not be saved. Please try again.",
            },
        }
    },
}

export type DATA_WORK_SHOW_TYPE = typeof DATA_WORK_SHOW.es

