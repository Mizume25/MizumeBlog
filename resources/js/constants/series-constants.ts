/**
 * @fileoverview Series y universos: pestaña del taller (panel/workshop/series) y formulario (entities/series)
 */

import type { WorksPickerText } from "@/core/desktop/forms/works-picker"
import type { Lang } from "@/store/lang-store"

const es = {
    routes: { workshop: "Taller", series: "Series" },
    index: {
        search: "Buscar por nombre…",
        apply: "Aplicar",
        reset: "Resetear",
        create: "Crear serie o universo",
        empty: "Aún no hay series.",
        noResults: "Ninguna serie coincide con la búsqueda",
        universe: "Universo",
        series: "Serie",
        works: (n: number) => n === 1 ? "1 obra" : `${n} obras`,
        edit: "Editar",
        pagination: { prev: "Anterior", next: "Siguiente", page: "Página" },
    },
    form: {
        universe: "Universo",
        universeName: "Nombre del universo (opcional)",
        series: "Serie",
        name: "Nombre de la serie",
        cover: "Carátula",
        coverHint: "Opcional",
        coverClear: "Deshacer el cambio de carátula",
        works: "Obras",
        add: "Añadir otra serie",
        addExisting: "Añadir una serie que ya existe",
        remove: "Quitar del universo",
        processing: "Guardando…",
    },
    existing: { placeholder: "Elegir serie…", search: "Buscar por nombre…", empty: "No hay series sueltas con ese nombre", clear: "Quitar" },
    picker: {
        title: "Obras de la serie",
        description: "Elige las obras que forman parte de la serie. Si una ya está en otra serie, pasará a esta.",
        close: "Listo",
        edit: "Editar",
        add: "Añadir",
        empty: "Aún no has elegido obras",
        search: "Buscar por título o abreviatura…",
        no_results: "Ninguna obra coincide con la búsqueda",
        no_works: "Todavía no hay obras",
        selected: "seleccionadas",
        remove: "Quitar",
        clear: "Limpiar",
        inSeries: (name: string) => `En «${name}»`,
    } satisfies WorksPickerText,
    help: "Una serie agrupa obras relacionadas: la novela visual, el manga y el anime de una misma historia. Solo es obligatorio su nombre.",
    notes: [
        "Universo: déjalo vacío para crear una sola serie. Si lo rellenas («Nasuverso»), podrás añadir varias series dentro («Fate», «Tsukihime»).",
        "Obras: cada una está en una sola serie. También puedes elegir la serie desde el formulario de la obra.",
        "Temporadas y volúmenes: no son obras aparte, no hace falta añadirlos.",
        "Quitar del universo: la serie no se borra, queda suelta con sus obras.",
        "Vaciar el nombre del universo: el universo se borra y queda su serie. Solo se puede si contiene una.",
        "Carátula: opcional, en jpg, png o webp de hasta 5 MB.",
    ],
}

// Tipado contra `es`: si falta o sobra una clave en `en`, falla al compilar
const en: typeof es = {
    routes: { workshop: "Workshop", series: "Series" },
    index: {
        search: "Search by name…",
        apply: "Apply",
        reset: "Reset",
        create: "Create series or universe",
        empty: "No series yet.",
        noResults: "No series matches the search",
        universe: "Universe",
        series: "Series",
        works: (n) => n === 1 ? "1 work" : `${n} works`,
        edit: "Edit",
        pagination: { prev: "Previous", next: "Next", page: "Page" },
    },
    form: {
        universe: "Universe",
        universeName: "Universe name (optional)",
        series: "Series",
        name: "Series name",
        cover: "Cover",
        coverHint: "Optional",
        coverClear: "Undo the cover change",
        works: "Works",
        add: "Add another series",
        addExisting: "Add an existing series",
        remove: "Remove from the universe",
        processing: "Saving…",
    },
    existing: { placeholder: "Choose a series…", search: "Search by name…", empty: "No ungrouped series with that name", clear: "Remove" },
    picker: {
        title: "Works in the series",
        description: "Choose the works that belong to the series. If one is already in another series, it will move to this one.",
        close: "Done",
        edit: "Edit",
        add: "Add",
        empty: "You haven't chosen any works yet",
        search: "Search by title or abbreviation…",
        no_results: "No works match your search",
        no_works: "There are no works yet",
        selected: "selected",
        remove: "Remove",
        clear: "Clear",
        inSeries: (name) => `In “${name}”`,
    },
    help: "A series groups related works: the visual novel, the manga and the anime of one story. Only its name is required.",
    notes: [
        "Universe: leave it empty to create a single series. If you fill it in (“Nasuverse”), you can add several series inside (“Fate”, “Tsukihime”).",
        "Works: each one belongs to a single series. You can also choose the series from the work form.",
        "Seasons and volumes: they are not separate works, there is no need to add them.",
        "Remove from the universe: the series is not deleted, it stays on its own with its works.",
        "Clearing the universe name: the universe is deleted and its series remains. Only possible if it contains one.",
        "Cover: optional, jpg, png or webp up to 5 MB.",
    ],
}

export const DATA_SERIES: Record<Lang, typeof es> = { es, en }
export type DATA_SERIES_TYPE = typeof es

/** Textos propios de crear y de editar */
export const SERIES_PAGES = {
    create: {
        es: { head: "Crear serie o universo", submit: "Crear" },
        en: { head: "Create series or universe", submit: "Create" },
    },
    edit: {
        es: { head: "Editar", submit: "Guardar cambios", delete: "Borrar", confirm: { title: "¿Borrar?", text: "Lo que contiene no se borra: las obras y las series quedan sin agrupar." } },
        en: { head: "Edit", submit: "Save changes", delete: "Delete", confirm: { title: "Delete?", text: "What it contains is not deleted: works and series are just left ungrouped." } },
    },
}
