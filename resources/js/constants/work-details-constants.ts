/**
 * @fileoverview Detalles de una obra según su medio y sus enlaces: campos, textos y cómo se enseñan.
 * Los usan el formulario (WorkDetailsFields, WorkLinksField) y la ficha pública (WorkFacts).
 */

import { Lang } from "@/store/lang-store"
import { Medium, MediumState, WorkDetailField, WorkDetails } from "@/types/definitions"

/** Igual que WorkDetails::fields() (PHP) */
export const DETAILS_BY_MEDIUM: Record<Medium, readonly WorkDetailField[]> = {
    anime: ["seasons", "episodes", "studio", "state"],
    manga: ["volumes", "chapters", "state"],
    novela_ligera: ["volumes", "state"],
    novela_visual: ["duration", "developer", "state"],
    novela_web: ["chapters", "state"],
    pelicula: ["duration", "studio"],
    libro: ["pages"],
    novela: ["pages"],
    poema: ["pages"],
}

export const MEDIUM_STATES = ["ongoing", "onhiatus", "completed", "cancelled"] as const

/** Los demás son números */
export const TEXT_DETAILS: readonly WorkDetailField[] = ["studio", "developer"]

/** Igual que WorkLink::MAX, LABEL_MAX y URL_MAX (PHP) */
export const WORK_LINKS = { max: 5, label: 60, url: 500 } as const

const es = {
    fields: {
        seasons: "Temporadas",
        episodes: "Episodios",
        studio: "Estudio",
        volumes: "Volúmenes",
        chapters: "Capítulos",
        developer: "Desarrolladora",
        duration: "Duración",
        pages: "Páginas",
        state: "Estado",
    } as Record<WorkDetailField, string>,
    states: { ongoing: "En curso", onhiatus: "En pausa", completed: "Terminada", cancelled: "Cancelada" } as Record<MediumState, string>,
    /** Unidad de la duración, también en la etiqueta del campo */
    duration: { pelicula: "min", novela_visual: "h" } as Partial<Record<Medium, string>>,
    form: {
        details: "Detalles",
        links: "Enlaces",
        no_state: "Sin indicar",
        add: "Añadir",
        remove: "Quitar el enlace",
        label: "Nombre del enlace",
        url: "Dirección del enlace",
        notes: [
            "Detalles: opcionales, y cambian con el medio. Al cambiar de medio, los que no le tocan se borran al guardar.",
            "Enlaces: opcionales, hasta 5. Solo Wikipedia y páginas oficiales de la obra, con https. No enlaces páginas de descarga ni tu perfil.",
        ],
    },
    show: { title: "Detalles de la obra", links: "Más información" },
}

const en: typeof es = {
    fields: {
        seasons: "Seasons",
        episodes: "Episodes",
        studio: "Studio",
        volumes: "Volumes",
        chapters: "Chapters",
        developer: "Developer",
        duration: "Length",
        pages: "Pages",
        state: "Status",
    },
    states: { ongoing: "Ongoing", onhiatus: "On hiatus", completed: "Completed", cancelled: "Cancelled" },
    duration: { pelicula: "min", novela_visual: "h" },
    form: {
        details: "Details",
        links: "Links",
        no_state: "Not specified",
        add: "Add",
        remove: "Remove link",
        label: "Link name",
        url: "Link address",
        notes: [
            "Details: optional, and they change with the medium. When you change the medium, the ones that don't apply are removed on saving.",
            "Links: optional, up to 5. Only Wikipedia and official pages of the work, with https. Don't link to download sites or your own profile.",
        ],
    },
    show: { title: "Work details", links: "More information" },
}

export const WORK_DETAILS = { es, en } satisfies Record<Lang, typeof es>

/** Nombre de un campo en el formulario: la duración lleva su unidad */
export const detailLabel = (field: WorkDetailField, medium: Medium, lang: Lang) => {
    const unit = field === "duration" ? WORK_DETAILS[lang].duration[medium] : undefined
    return unit ? `${WORK_DETAILS[lang].fields[field]} (${unit})` : WORK_DETAILS[lang].fields[field]
}

/** Detalles con valor, listos para enseñar: [{ field, label: "Duración", value: "125 min" }] */
export const detailRows = (details: WorkDetails | null | undefined, medium: Medium, lang: Lang) => {
    const T = WORK_DETAILS[lang]

    return DETAILS_BY_MEDIUM[medium].flatMap((field) => {
        const value = details?.[field]
        if (value === undefined || value === null || value === "") return []

        const text = field === "state"
            ? T.states[value as MediumState]
            : typeof value === "number"
                ? `${value.toLocaleString(lang)}${field === "duration" && T.duration[medium] ? ` ${T.duration[medium]}` : ""}`
                : String(value)

        return text ? [{ field, label: T.fields[field], value: text }] : []
    })
}
