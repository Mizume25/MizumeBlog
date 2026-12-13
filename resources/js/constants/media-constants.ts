/**
 * @fileoverview Constantes de la mediateca
 */

/** Valores del filtro de tipo: coinciden con las colecciones de Spatie, por eso no se traducen */
export const MEDIA_TYPE_VALUES = ["all", "cover", "profile", "gallery", "library"] as const

export type MediaTypeValue = (typeof MEDIA_TYPE_VALUES)[number]

/**
 * Meta Objeto aglomerado
 */
export const DATA_MEDIA = {
    es: {
        filter: {
            search_name: {
                label: "Nombre de imagen",
                placeholder: "Buscar por nombre...",
            },
            search_artist: {
                label: "Artista",
                placeholder: "Buscar por artista...",
            },
            work: {
                label: "Obra",
                placeholder: "Selecciona una obra",
            },
            type: "Tipo",
            apply: "Aplicar",
            reset: "Resetear",
            add: "Agregar imagen",
        },
        TYPE_LABELS: {
            all: "todos",
            cover: "portada",
            profile: "autor",
            gallery: "galería",
            library: "sin usar",
        } as Record<MediaTypeValue, string>,
        card: {
            credit: "Arte de",
            edit: "Editar",
            delete: "Borrar",
            confirm: {
                title: "¿Borrar esta imagen?",
                text: "Se borra el archivo para siempre. Si es de la galería de un post, también se quita de su texto.",
            },
        },
        err: {
            withOutMedia: "No hay imágenes disponibles",
        },
    },
    en: {
        filter: {
            search_name: {
                label: "Image name",
                placeholder: "Search by name...",
            },
            search_artist: {
                label: "Artist",
                placeholder: "Search by artist...",
            },
            work: {
                label: "Work",
                placeholder: "Select a work",
            },
            type: "Type",
            apply: "Apply",
            reset: "Reset",
            add: "Add image",
        },
        TYPE_LABELS: {
            all: "all",
            cover: "cover",
            profile: "author",
            gallery: "gallery",
            library: "unused",
        } as Record<MediaTypeValue, string>,
        card: {
            credit: "Art by",
            edit: "Edit",
            delete: "Delete",
            confirm: {
                title: "Delete this image?",
                text: "The file is deleted for good. If it belongs to a post gallery, it is also removed from its text.",
            },
        },
        err: {
            withOutMedia: "No images available",
        },
    },
}

export type DATA_MEDIA_TYPE = (typeof DATA_MEDIA)["es"]

export type MediaType = "cover" | "profile" | "gallery" | "library"

export type MediaFilter = {
    type: MediaType | null,
    search_name: string | null,
    search_artist: string  | null,
    work: string | null,
}