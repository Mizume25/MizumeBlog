export type NAV_VALUES_TYPE = 'todos' | 'literatura' | 'animemanga'

export type MEDIUM_VALUES_TYPE =
    "todos" | "libro" | "poema" | "novela_ligera" | "novela" | "anime" | "manga" | "pelicula" | "novela_visual" | "novela_web"

export type LITERATURA = Exclude<MEDIUM_VALUES_TYPE, "novela_ligera" | "anime" | "manga" | "pelicula" | "novela_visual" | "novela_web">

export type ANIMEMANGA = Exclude<MEDIUM_VALUES_TYPE, "libro" | "poema" | "novela">

/** Valores de Filtrado */
export type CategorySelect = "todos" | "all" | "literatura" | "literature" | "animemanga"

/** Filtros activos devueltos por WorkController (ya validados) */
export interface WorkFilters {
    category?: Exclude<NAV_VALUES_TYPE, 'todos'>
    search?: string
    tags?: (number | string)[]
    medium?: Exclude<MEDIUM_VALUES_TYPE, 'todos'>
    /** Id de una serie o de un universo */
    series?: number | string
    /** Filtro para adultos: solo lo recibe quien puede ver estas obras */
    adult?: AdultFilter
}

/** Valores del filtro para adultos (Work::ADULT_FILTERS) */
export type AdultFilter = "all" | "safe" | "explicit"

export interface AuthorFilter {
    search?: string,
    year?: number,
}

