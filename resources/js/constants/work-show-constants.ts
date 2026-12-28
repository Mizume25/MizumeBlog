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
            license: (name: string) => `Contiene información de ${name}, disponible bajo la`,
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
                /** Editores y administradores: la ficha de la obra (/works/{work}/edit) */
                edit: "Editar la obra",
                /** Según si la obra ya pertenece a una serie */
                series: { create: "Crear serie", edit: "Editar serie" },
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
            form: "Editar en el formulario",
            images: "Gestionar imágenes",
            imagesHint: "Ordenar, reemplazar o quitar las imágenes del post (formulario del post)",
            draft: "Aún no está publicado: solo tú puedes verlo. Escribe el contenido aquí y publícalo desde el formulario del post.",
            leave: "Tienes cambios sin guardar. Si sales, quedarán como borrador en este navegador. ¿Quieres salir?",
            shorter: "El texto es mucho más corto que el guardado. ¿Quieres guardarlo igualmente?",
            /** Avisos y herramientas de PostEditorPanel */
            panel: {
                download: "Descargar .md",
                copy: "Copiar Markdown",
                copied: "Markdown copiado",
                copyError: "No se ha podido copiar. Descárgalo.",
                retry: "Reintentar",
                close: "Cerrar aviso",
                offline: "Sin conexión. Puedes seguir escribiendo: el texto queda como borrador en este navegador.",
                unstored: "Este navegador no puede guardar borradores. Descarga el texto antes de salir.",
                savedAt: (time: string) => `Guardado a las ${time}`,
                info: {
                    label: "Información",
                    title: "Cómo funciona el editor",
                    items: [
                        "Modos: Lectura enseña el texto como se verá en la web; Preview es el editor visual, con las marcas de Markdown del bloque en el que escribes en tono tenue; Código es el Markdown tal cual.",
                        "Índice: se crea solo a partir de los encabezados. Cada «Sección» (##) abre una sección nueva del post; los subtítulos y apartados se añaden al índice dentro de ella.",
                        "Versiones anteriores: se conservan los 5 últimos textos guardados de cada idioma. Puedes cargar uno en el editor, y no se publica hasta que guardes.",
                        "Idiomas: el texto en castellano y el inglés se guardan por separado, cada uno con sus versiones.",
                    ],
                },
                recovery: {
                    title: (date: string) => `Tienes cambios sin guardar del ${date}`,
                    text: "Se quedaron en este navegador. Elige qué hacer con ellos antes de seguir escribiendo.",
                    recover: "Recuperar",
                    discard: "Descartar",
                    confirm: "¿Seguro que quieres descartar el borrador? No se puede deshacer.",
                },
                conflict: {
                    mine: "Tu texto",
                    saved: "Texto guardado",
                    keep: "Guardar el mío",
                    use: "Quedarme con el guardado",
                    confirm: "Se descartará tu texto. ¿Quieres quedarte con el guardado?",
                },
                history: {
                    title: "Versiones anteriores",
                    loading: "Cargando versiones…",
                    empty: "Aún no hay versiones anteriores.",
                    error: "No se han podido cargar las versiones.",
                    load: "Cargar en el editor",
                    words: (n: number) => n === 1 ? "1 palabra" : `${n} palabras`,
                    confirm: "Se sustituirá el texto del editor, que tiene cambios sin guardar. ¿Quieres continuar?",
                },
            },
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
                conflict: "El contenido ha cambiado desde que lo abriste. Elige con qué texto quedarte.",
                session: "Tu sesión ha caducado. Tu texto queda como borrador en este navegador: recarga la página, inicia sesión y recupéralo.",
                timeout: "El servidor no responde. Comprueba tu conexión y vuelve a intentarlo: no se duplicará.",
                offline: "No hay conexión con el servidor. Tu texto queda como borrador en este navegador.",
                size: "El texto es demasiado grande para guardarlo. Divídelo o quita las imágenes pegadas dentro del texto.",
                generic: "No se ha podido guardar. Tu texto queda como borrador en este navegador.",
            },
        }
    },
    en: {
        heads:{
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
            license: (name: string) => `Contains information from ${name}, made available under the`,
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
                edit: "Edit the work",
                series: { create: "Create series", edit: "Edit series" },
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
            form: "Edit in the form",
            images: "Manage images",
            imagesHint: "Reorder, replace or remove the post images (post form)",
            draft: "Not published yet: only you can see it. Write the content here and publish it from the post form.",
            leave: "You have unsaved changes. If you leave, they will be kept as a draft in this browser. Do you want to leave?",
            shorter: "The text is much shorter than the saved one. Do you want to save it anyway?",
            /** PostEditorPanel notices and tools */
            panel: {
                download: "Download .md",
                copy: "Copy Markdown",
                copied: "Markdown copied",
                copyError: "It could not be copied. Download it instead.",
                retry: "Try again",
                close: "Close notice",
                offline: "You are offline. You can keep writing: the text is kept as a draft in this browser.",
                unstored: "This browser can't keep drafts. Download the text before leaving.",
                savedAt: (time: string) => `Saved at ${time}`,
                info: {
                    label: "Information",
                    title: "How the editor works",
                    items: [
                        "Modes: Reading shows the text as it will look on the site; Preview is the visual editor, with the Markdown marks of the block you are writing in shown faintly; Code is the raw Markdown.",
                        "Index: it is built from the headings. Each “Section” (##) starts a new section of the post; subtitles and headings are added to the index inside it.",
                        "Previous versions: the last 5 saved texts of each language are kept. You can load one into the editor, and it isn't published until you save.",
                        "Languages: the Spanish and English texts are saved separately, each with its own versions.",
                    ],
                },
                recovery: {
                    title: (date: string) => `You have unsaved changes from ${date}`,
                    text: "They were kept in this browser. Choose what to do with them before you keep writing.",
                    recover: "Recover",
                    discard: "Discard",
                    confirm: "Are you sure you want to discard the draft? This can't be undone.",
                },
                conflict: {
                    mine: "Your text",
                    saved: "Saved text",
                    keep: "Save mine",
                    use: "Keep the saved one",
                    confirm: "Your text will be discarded. Do you want to keep the saved one?",
                },
                history: {
                    title: "Previous versions",
                    loading: "Loading versions…",
                    empty: "There are no previous versions yet.",
                    error: "The versions could not be loaded.",
                    load: "Load into the editor",
                    words: (n: number) => n === 1 ? "1 word" : `${n} words`,
                    confirm: "The editor text has unsaved changes and will be replaced. Do you want to continue?",
                },
            },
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
                conflict: "The content has changed since you opened it. Choose which text to keep.",
                session: "Your session has expired. Your text is kept as a draft in this browser: reload the page, log in and recover it.",
                timeout: "The server is not responding. Check your connection and try again: it won't be duplicated.",
                offline: "The server can't be reached. Your text is kept as a draft in this browser.",
                size: "The text is too large to save. Split it or remove the images pasted inside the text.",
                generic: "It could not be saved. Your text is kept as a draft in this browser.",
            },
        }
    },
}

export type DATA_WORK_SHOW_TYPE = typeof DATA_WORK_SHOW.es

