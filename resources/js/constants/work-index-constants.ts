/**
 * @fileoverview Constantes de works
 */

import { MEDIUM_VALUES_TYPE, NAV_VALUES_TYPE } from "@/types/custom/work-index-types"

import { ORDER_TEXT, orderOptions } from "@/lib/order"

/**
 * Valores de filtrado: coinciden con los enums del backend (WorkCategory / WorkMedium),
 * por eso no se traducen. Solo se traducen las etiquetas.
 */
const NAV_VALUES: NAV_VALUES_TYPE[] = ['todos', 'literatura', 'animemanga']
const SELECT_VALUES: MEDIUM_VALUES_TYPE[] = ["todos", "libro", "poema", "novela_ligera", "novela", "anime", "manga", "pelicula", "novela_visual"]
const LITERATURA_VALUES: MEDIUM_VALUES_TYPE[] = ["todos", "libro", "poema", "novela"]
const ANIMEMANGA_VALUES: MEDIUM_VALUES_TYPE[] = ["todos", "novela_ligera", "anime", "manga", "pelicula", "novela_visual"]

/**
 * Meta Objeto aglomerado
 */

export const DATA_WORK_INDEX = {
    es: {
        head:"Obras",
        main_title: "Opciones de Filtrados",
        NAV_VALUES,
        SELECT_VALUES,
        LITERATURA_VALUES,
        ANIMEMANGA_VALUES,
        NAV_LABELS: {
            todos: "todos",
            literatura: "literatura",
            animemanga: "animemanga",
        } as Record<NAV_VALUES_TYPE, string>,
        MEDIUM_LABELS: {
            todos: "todos",
            libro: "libro",
            poema: "poesía",
            novela_ligera: "novela ligera",
            novela: "novela",
            anime: "anime",
            manga: "manga",
            pelicula: "película",
            novela_visual: "novela visual",
        } as Record<MEDIUM_VALUES_TYPE, string>,
        filter: {
            tag: "Tags",
            category: "Categorías",
            orderBy: {
                title: ORDER_TEXT.es.title,
                types: orderOptions("es"),
            },
            medium: "Medio",
            search: {
                label: "Buscador",
                placeholder: "Buscar Obras..."
            },
            apply: "Aplicar",
            reset: "Resetear",
            selectTag: "Tags Seleccionados",
            series: { label: "Serie o universo", universe: "Universo", placeholder: "Todas", search: "Buscar por nombre…", empty: "Ninguna serie con ese nombre", clear: "Quitar el filtro de serie" },
        },
        values: {
            category: "todos",
            tags: []
        },
        err:{
            withOutWorks: "No hay obras disponibles",
            withOutTags: "No hay etiquetas disponibles"
        }
    },
    en: {
        head:"Works",
        main_title: "Filter Options",
        NAV_VALUES,
        SELECT_VALUES,
        LITERATURA_VALUES,
        ANIMEMANGA_VALUES,
        NAV_LABELS: {
            todos: "all",
            literatura: "literature",
            animemanga: "animemanga",
        } as Record<NAV_VALUES_TYPE, string>,
        MEDIUM_LABELS: {
            todos: "all",
            libro: "book",
            poema: "poetry",
            novela_ligera: "light novel",
            novela: "novel",
            anime: "anime",
            manga: "manga",
            pelicula: "movie",
            novela_visual: "visual novel",
        } as Record<MEDIUM_VALUES_TYPE, string>,
        filter: {
            tag: "Tags",
            category: "Category",
            orderBy: {
                title: ORDER_TEXT.en.title,
                types: orderOptions("en"),
            },
            medium: "Medium",
            search: {
                label: "Search",
                placeholder: "Search Works..."
            },
            apply: "Apply",
            reset: "Reset",
            selectTag: "Select Tags",
            series: { label: "Series or universe", universe: "Universe", placeholder: "All", search: "Search by name…", empty: "No series with that name", clear: "Remove the series filter" },
        },
        values: {
            category: "todos",
            tags: []
        },
        err:{
            withOutWorks: "No works available",
            withOutTags: "No tags available"
        }

    }
}

export type DATA_WORK_INDEX_TYPE = typeof DATA_WORK_INDEX.es

