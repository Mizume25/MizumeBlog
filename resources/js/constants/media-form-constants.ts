/**
 * @fileoverview Constantes del formulario de imágenes (panel/workshop/entities/media)
 */

import { Lang } from "@/store/lang-store";

/**
 * Ejemplos de los campos. El nombre y los créditos no se traducen; el texto alternativo va por
 * pestaña de idioma del contenido, no por idioma de la interfaz.
 */
export const MEDIA_PLACEHOLDERS = {
    name: "gato-biblioteca",
    alt: {
        es: "Gato negro dormido sobre una pila de libros junto a una ventana",
        en: "Black cat asleep on a pile of books next to a window",
    },
    artist: "Natsume",
    social: "@natsume / https://…",
}

/**
 * Textos del formulario de imágenes, compartidos por crear y editar.
 * Lo propio de cada página (cabecera, botones) va en MEDIA_PAGES.
 */
const es = {
    routes: {
        workshop: "Taller",
        media: "Mediateca",
    },
    labels: {
        image: "Imagen",
        details: "Datos de la imagen",
        name: "Nombre",
        alt: "Texto alternativo",
        artist: "Artista",
        social: "Red social o web",
    },
    hints: {
        image: "JPG, PNG o WebP, hasta 5 MB.",
        details: "Todo es opcional. Estos datos no se traducen.",
        gallery: "Es de la galería de un post: el texto usa su nombre para mostrarla, así que solo cambia si cambias el archivo.",
        name: "Sirve para buscarla en la mediateca.",
        alt: "Opcional. Describe lo que se ve para quien no pueda ver la imagen.",
        social: "Solo se guarda si indicas el artista. Para que sea un enlace, escribe la URL completa (https://…).",
    },
    submit: {
        processing: "Guardando…",
    },
    /** Guía propia de imágenes: misma estructura que la de works (la pinta WorkGuide) */
    guide: {
        header: "Antes de guardar la imagen",
        sections: [
            {
                value: "duplicates",
                header: "¿Ya existe esta imagen?",
                items: [
                    "Búscala en la mediateca por nombre, artista u obra antes de subirla.",
                ],
            },
            {
                value: "alt",
                header: "Cómo escribir el texto alternativo",
                items: [
                    "Describe lo que se ve en una frase corta.",
                    "No hace falta empezar por «Imagen de»: los lectores de pantalla ya lo indican.",
                ],
                example: {
                    good_label: "Bien",
                    good: "Gato negro dormido sobre una pila de libros junto a una ventana.",
                    bad_label: "Evita",
                    bad: "Imagen de portada 1.",
                },
            },
            {
                value: "credits",
                header: "Créditos del artista",
                items: [
                    "Si sabes quién hizo la imagen, indícalo: se mostrará junto a ella en la mediateca.",
                    "Si puedes, enlaza el perfil o la web oficial del artista.",
                    "Si no sabes quién la hizo, deja los campos vacíos en vez de inventar un nombre.",
                ],
            },
        ],
    },
    /** Texto del acordeón Ayuda (HelpForms) en estas páginas */
    help: "Este formulario sirve para crear y editar imágenes. Al crear, solo es obligatoria la imagen: se asociará al post que la use, y se borra si nadie la usa en 30 días. Las portadas y las fotos de autor se suben desde su ficha. Al editar, puedes dejar la actual o elegir otra para reemplazarla. El resto de los campos es opcional. Si necesitas ayuda con otras entidades o con el manejo de su interfaz, consulta estos enlaces.",
}

// Tipado contra `es`: si falta o sobra una clave en `en`, falla al compilar
const en: typeof es = {
    routes: {
        workshop: "Workshop",
        media: "Media",
    },
    labels: {
        image: "Image",
        details: "Image details",
        name: "Name",
        alt: "Alternative text",
        artist: "Artist",
        social: "Social media or website",
    },
    hints: {
        image: "JPG, PNG or WebP, up to 5 MB.",
        details: "Everything is optional. These details are not translated.",
        gallery: "It belongs to a post gallery: the text uses its name to show it, so it only changes if you change the file.",
        name: "Used to search for it in the media library.",
        alt: "Optional. Describe what can be seen for anyone who can't see the image.",
        social: "Only saved if you enter the artist. To make it a link, enter the full URL (https://…).",
    },
    submit: {
        processing: "Saving…",
    },
    guide: {
        header: "Before saving the image",
        sections: [
            {
                value: "duplicates",
                header: "Does this image already exist?",
                items: [
                    "Search the media library by name, artist or work before uploading it.",
                ],
            },
            {
                value: "alt",
                header: "How to write the alternative text",
                items: [
                    "Describe what can be seen in one short sentence.",
                    "There is no need to start with “Image of”: screen readers already say so.",
                ],
                example: {
                    good_label: "Good",
                    good: "Black cat asleep on a pile of books next to a window.",
                    bad_label: "Avoid",
                    bad: "Image of cover 1.",
                },
            },
            {
                value: "credits",
                header: "Artist credits",
                items: [
                    "If you know who made the image, say so: they will be shown next to it in the media library.",
                    "If you can, link to the artist's official profile or website.",
                    "If you don't know who made it, leave the fields empty instead of making up a name.",
                ],
            },
        ],
    },
    help: "Use this form to create and edit images. When creating, only the image is required: it will belong to the post that uses it, and it is deleted if nobody uses it within 30 days. Covers and author photos are uploaded from their own entry. When editing, you can keep the current one or choose another to replace it. All other fields are optional. If you need help with other entities or how to use their interfaces, check these links.",
}

export const MEDIA_FORM_CONSTANTS: Record<Lang, typeof es> = { es, en }
export type MEDIA_FORM_TYPE = typeof es

/** Textos propios de cada página que usa el formulario: cabecera y botón */
export const MEDIA_PAGES = {
    create: {
        es: { head: "Crear imagen", submit: "Crear imagen" },
        en: { head: "Create image", submit: "Create image" },
    },
    edit: {
        es: { head: "Editar", submit: "Guardar cambios" },
        en: { head: "Edit", submit: "Save changes" },
    },
} as const
