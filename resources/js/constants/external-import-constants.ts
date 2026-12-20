/**
 * @fileoverview Fuentes y textos del diálogo «Buscar en…» (crear obra desde una API externa), es/en.
 * Añadir otra fuente: su valor en ExternalSource (types y PHP), sus medios y sus textos aquí.
 */

import { CATEGORY_VALUE, MEDIUM_BY_CATEGORY } from "@/constants/work-form-constants"
import { ExternalSource } from "@/types/custom/external-import-types"
import { Medium } from "@/types/definitions"

interface SourceRules {
    /** null: la elige el editor */
    category: CATEGORY_VALUE | null
    /** Medios que admite. Con uno solo no hay nada que elegir. null: los de la categoría elegida */
    mediums: readonly Medium[] | null
}

/** Igual que el servidor: AniList::MEDIUMS e ImportVndbWork */
export const SOURCE_RULES: Record<ExternalSource, SourceRules> = {
    hardcover: { category: null, mediums: null },
    anilist: { category: "animemanga", mediums: ["anime", "manga", "novela_ligera", "pelicula"] },
    vndb: { category: "animemanga", mediums: ["novela_visual"] },
}

export const SOURCE_NAMES: Record<ExternalSource, string> = {
    hardcover: "Hardcover",
    anilist: "AniList",
    vndb: "VNDB",
}

/** Medios que puede elegir el editor */
export const mediumsOf = (source: ExternalSource, category: CATEGORY_VALUE): readonly Medium[] =>
    SOURCE_RULES[source].mediums ?? MEDIUM_BY_CATEGORY[category]

interface SourceTexts {
    /** Qué se busca allí: el selector de fuente */
    kind: string
    label: string
    placeholder: string
    idle: string
    /** Notas propias en «Ayuda» */
    help: string[]
}

const SOURCES_ES: Record<ExternalSource, SourceTexts> = {
    hardcover: {
        kind: "Libros",
        label: "Título, autor o ISBN",
        placeholder: "Dune, Frank Herbert, 9780441172719…",
        idle: "Escribe un título, un autor o un ISBN y pulsa Buscar.",
        help: ["Elige la categoría y el medio: Hardcover no siempre los indica."],
    },
    anilist: {
        kind: "Anime y manga",
        label: "Título",
        placeholder: "Fullmetal Alchemist, Your Name…",
        idle: "Escribe el título de un anime, un manga o una novela ligera y pulsa Buscar.",
        help: [
            "El manga y el anime de una historia son dos obras. Puedes juntarlas en una serie desde el taller.",
            "En AniList cada temporada es una ficha. Aquí una obra es el anime entero: importa la primera y corrige después temporadas y episodios.",
        ],
    },
    vndb: {
        kind: "Novelas visuales",
        label: "Título",
        placeholder: "Steins;Gate, Clannad…",
        idle: "Escribe el título de una novela visual y pulsa Buscar.",
        help: ["VNDB escribe los nombres con el apellido delante: «Hayashi Naotaka». Puedes corregirlo en la ficha del autor."],
    },
}

const SOURCES_EN: Record<ExternalSource, SourceTexts> = {
    hardcover: {
        kind: "Books",
        label: "Title, author or ISBN",
        placeholder: "Dune, Frank Herbert, 9780441172719…",
        idle: "Type a title, an author or an ISBN and press Search.",
        help: ["Choose the category and the medium: Hardcover does not always give them."],
    },
    anilist: {
        kind: "Anime and manga",
        label: "Title",
        placeholder: "Fullmetal Alchemist, Your Name…",
        idle: "Type the title of an anime, a manga or a light novel and press Search.",
        help: [
            "The manga and the anime of a story are two works. You can group them in a series from the workshop.",
            "On AniList each season is an entry. Here a work is the whole anime: import the first one, then correct the seasons and episodes.",
        ],
    },
    vndb: {
        kind: "Visual novels",
        label: "Title",
        placeholder: "Steins;Gate, Clannad…",
        idle: "Type the title of a visual novel and press Search.",
        help: ["VNDB writes the family name first: “Hayashi Naotaka”. You can correct it in the author entry."],
    },
}

export const EXTERNAL_IMPORT_CONSTANTS = {
    es: {
        open: "Buscar obra",
        open_hint: (names: string) => `Rellena la obra, sus autores y etiquetas con los datos de ${names}.`,
        title: "Añadir obra desde otro servicio",
        close: "Cerrar",
        service_terms: "Cómo usamos los servicios externos",
        source: "Qué buscas",
        sources: SOURCES_ES,
        search: {
            submit: "Buscar",
            loading: "Buscando…",
            empty: "No hemos encontrado nada con esa búsqueda.",
            results: "Resultados",
            choose: "Elegir",
            choosing: "Cargando…",
            duplicate: "Puede que ya exista",
            imported: "Ya está en MizumeBlog",
            no_author: "Autor desconocido",
            view_source: (name: string) => `Ver en ${name}`,
        },
        confirm: {
            back: "Volver a los resultados",
            work: "Obra",
            title: "Título (en)",
            title_es: "Título (es)",
            abbreviation: "Abreviatura",
            none: "Ninguno",
            none_abbreviation: "Ninguna",
            date: "Fecha de publicación",
            no_date: "Sin fecha completa",
            sinopsi: "Sinopsis (en)",
            no_sinopsi: "Sin sinopsis: podrás escribirla después.",
            category: "Categoría",
            medium: "Medio",
            links: "Enlaces",
            authors: "Autores",
            no_authors: "Sin autores: añádelos después en la edición de la obra.",
            tags: "Etiquetas",
            no_tags: "Sin géneros: añade las etiquetas después en la edición de la obra.",
            new: "Nuevo",
            new_tag: "Nueva",
            existing: "Ya existe",
            duplicates: "Ya hay obras con un título parecido:",
            in_trash: "(en la papelera)",
            no_cover: "La portada no se copia: podrás subir una en la edición de la obra.",
            copy_cover: (name: string) => `La portada se guardará en la mediateca, con el crédito de ${name}. Quedará sin moderar junto con la obra.`,
            link_cover: (name: string) => `La portada se verá desde ${name}, sin copiarla. Si subes una, se verá la tuya.`,
            missing_cover: "Sin portada: podrás subir una en la edición de la obra.",
            source: (name: string) => `Datos de ${name}`,
            volume: "Esto parece un volumen suelto. En MizumeBlog una obra es la serie entera: si es manga o novela ligera, mejor crea la serie a mano.",
            synonyms: "Títulos alternativos",
            imported: "Esta obra ya se añadió:",
            imported_trashed: "Esta obra ya se añadió y está en la papelera. Un administrador puede restaurarla desde su ticket:",
            warnings: "Avisos de contenido",
            help: "Ayuda",
            notes: [
                "Los textos se guardan en inglés, tal como llegan. Después podrás escribir la sinopsis en español.",
                "El título en español y la abreviatura son opcionales y salen de los títulos alternativos. La abreviatura, siempre la inglesa.",
                "Los avisos de contenido los ponen los lectores del servicio. No se guardan: ayudan a decidir si la obra es para adultos.",
            ],
            submit: "Añadir obra",
            processing: "Añadiendo…",
        },
        errors: {
            generic: "No se ha podido completar la petición. Inténtalo de nuevo.",
            throttled: "Has hecho muchas búsquedas seguidas. Espera un minuto.",
        },
    },
    en: {
        open: "Search for a work",
        open_hint: (names: string) => `Fill in the work, its authors and tags with data from ${names}.`,
        title: "Add a work from another service",
        close: "Close",
        service_terms: "How we use external services",
        source: "What are you looking for",
        sources: SOURCES_EN,
        search: {
            submit: "Search",
            loading: "Searching…",
            empty: "We could not find anything for that search.",
            results: "Results",
            choose: "Choose",
            choosing: "Loading…",
            duplicate: "May already exist",
            imported: "Already on MizumeBlog",
            no_author: "Unknown author",
            view_source: (name: string) => `View on ${name}`,
        },
        confirm: {
            back: "Back to results",
            work: "Work",
            title: "Title (en)",
            title_es: "Title (es)",
            abbreviation: "Abbreviation",
            none: "None",
            none_abbreviation: "None",
            date: "Publish date",
            no_date: "No full date",
            sinopsi: "Synopsis (en)",
            no_sinopsi: "No synopsis: you can write one afterwards.",
            category: "Category",
            medium: "Medium",
            links: "Links",
            authors: "Authors",
            no_authors: "No authors: add them afterwards when editing the work.",
            tags: "Tags",
            no_tags: "No genres: add the tags afterwards when editing the work.",
            new: "New",
            new_tag: "New",
            existing: "Already exists",
            duplicates: "There are works with a similar title:",
            in_trash: "(in the trash)",
            no_cover: "The cover is not copied: you can upload one when editing the work.",
            copy_cover: (name: string) => `The cover will be saved to the media library, credited to ${name}. It stays unmoderated along with the work.`,
            link_cover: (name: string) => `The cover will be shown from ${name}, without copying it. If you upload one, yours is shown.`,
            missing_cover: "No cover: you can upload one when editing the work.",
            source: (name: string) => `Data from ${name}`,
            volume: "This looks like a single volume. On MizumeBlog a work is the whole series: if it is manga or a light novel, better create the series by hand.",
            synonyms: "Alternative titles",
            imported: "This work was already added:",
            imported_trashed: "This work was already added and is in the trash. An administrator can restore it from its ticket:",
            warnings: "Content warnings",
            help: "Help",
            notes: [
                "Texts are saved in English, exactly as they come. You can write the Spanish synopsis afterwards.",
                "The Spanish title and the abbreviation are optional and come from the alternative titles. The abbreviation is always the English one.",
                "Content warnings are added by readers of the service. They are not saved: they help you decide whether the work is for adults.",
            ],
            submit: "Add work",
            processing: "Adding…",
        },
        errors: {
            generic: "The request could not be completed. Please try again.",
            throttled: "You have searched too many times in a row. Wait a minute.",
        },
    },
}
