/**
 * @fileoverview Constantes del diálogo de imágenes del editor de posts
 */

import { Lang } from "@/store/lang-store";

/** Pestañas del diálogo: valores fijos, solo se traducen las etiquetas */
export const POST_MEDIA_TABS = ["library", "upload", "drive"] as const
export type PostMediaTab = (typeof POST_MEDIA_TABS)[number]

const es = {
    title: "Añadir imagen",
    close: "Cerrar",
    tabs: {
        library: "Mediateca",
        upload: "Subir imagen",
        drive: "Google Drive",
    } as Record<PostMediaTab, string>,
    library: {
        loading: "Cargando imágenes…",
        error: "No se han podido cargar las imágenes.",
        retry: "Reintentar",
        alt: "Texto alternativo",
        alt_placeholder: "Describe la imagen (opcional)",
        empty: "Elige una imagen",
        insert: "Insertar",
    },
    upload: {
        head: "Subir una imagen tuya",
        submit: "Subir e insertar",
        error: "No se ha podido subir la imagen. Inténtalo de nuevo.",
    },
}

// Tipado contra `es`: si falta o sobra una clave en `en`, falla al compilar
const en: typeof es = {
    title: "Add image",
    close: "Close",
    tabs: {
        library: "Media library",
        upload: "Upload image",
        drive: "Google Drive",
    },
    library: {
        loading: "Loading images…",
        error: "The images could not be loaded.",
        retry: "Try again",
        alt: "Alternative text",
        alt_placeholder: "Describe the image (optional)",
        empty: "Choose an image",
        insert: "Insert",
    },
    upload: {
        head: "Upload your own image",
        submit: "Upload and insert",
        error: "The image could not be uploaded. Please try again.",
    },
}

export const POST_MEDIA_CONSTANTS: Record<Lang, typeof es> = { es, en }
export type POST_MEDIA_TYPE = typeof es
