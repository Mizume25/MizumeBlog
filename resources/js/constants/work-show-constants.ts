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
        /** Columna derecha de la cabecera del show: la obra en la comunidad */
        header: {
            community: "Publicaciones",
            posts: "Publicadas",
            readers: "Lectores",
            last: "Última",
            by: "por",
            none: "Aún nadie ha escrito sobre esta obra.",
            authors: { one: "Autor", many: "Autores" },
            cover_credit: "Portada",
            source: (name: string) => `Datos de ${name}`,
            claim: "¿Es tuya esta portada o algo de esta ficha? Reclámalo",
            synonyms: { title: "También conocida como", all: "Ver todos", less: "Ver menos" },
            groups: {
                series: "Serie",
                universe: "Universo",
                current: "Estás aquí",
                all: (n: number) => `Ver las ${n} obras`,
                works: (n: number) => n === 1 ? "1 obra" : `${n} obras`,
            },
            actions: {
                editor: { text: "¿Has leído esta obra? Comparte tu lectura.", link: "Escribir sobre esta obra" },
                own: { text: "Ya tienes una publicación sobre esta obra.", link: "Ver tu publicación" },
                user: { text: "Para publicar lecturas necesitas el rol de editor.", link: "Solicitar ser editor" },
                guest: { text: "Únete a la comunidad para comentar y publicar tus lecturas.", link: "Crear cuenta" },
            },
        },
        /** Botones de solo icono */
        panel: { open: "Abrir panel", expand: "Desplegar panel", collapse: "Plegar panel" },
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
                conflict: "La publicación ha cambiado desde que la abriste. Copia tus cambios y recarga la página antes de guardar.",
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
        header: {
            community: "Posts",
            posts: "Published",
            readers: "Readers",
            last: "Latest",
            by: "by",
            none: "Nobody has written about this work yet.",
            authors: { one: "Author", many: "Authors" },
            cover_credit: "Cover",
            source: (name: string) => `Data from ${name}`,
            claim: "Is this cover or something on this page yours? Claim it",
            synonyms: { title: "Also known as", all: "Show all", less: "Show less" },
            groups: {
                series: "Series",
                universe: "Universe",
                current: "You are here",
                all: (n: number) => `View all ${n} works`,
                works: (n: number) => n === 1 ? "1 work" : `${n} works`,
            },
            actions: {
                editor: { text: "Have you read this work? Share your reading.", link: "Write about this work" },
                own: { text: "You already have a post about this work.", link: "View your post" },
                user: { text: "You need the editor role to publish readings.", link: "Request editor role" },
                guest: { text: "Join the community to comment and publish your readings.", link: "Sign up" },
            },
        },
        /** Botones de solo icono */
        panel: { open: "Open panel", expand: "Expand panel", collapse: "Collapse panel" },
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
                conflict: "The post has changed since you opened it. Copy your changes and reload the page before saving.",
                session: "Your session has expired. Copy your changes, reload the page and log in.",
                generic: "It could not be saved. Please try again.",
            },
        }
    },
}

export type DATA_WORK_SHOW_TYPE = typeof DATA_WORK_SHOW.es

