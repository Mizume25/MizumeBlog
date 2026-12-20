/**
 * @fileoverview Types de las series en el taller (pestaña y formulario)
 */

import type { EntityStatus, Paginated } from "@/types/definitions"
import type { WorkShopContextProps } from "@/types/custom/workshop-types"

/** Universo (con children) o serie suelta de la lista */
export interface SeriesListItem {
    id: number
    name: string
    cover_url: string | null
    /** pending si lo está ella o alguna de sus series */
    status: EntityStatus
    works_count: number
    children: { id: number, name: string, works_count: number }[]
}

/** panel/workshop/series */
export interface WorkShopSeriesProps extends WorkShopContextProps {
    paginated: Paginated<SeriesListItem>
    filters: { search?: string | null }
}

/** Lo que se edita: un universo con sus series o, con universe = null, una serie suelta */
export interface SeriesEditRecord {
    id: number
    name: string
    status: EntityStatus
    universe: { name: string, cover_url: string | null } | null
    series: { id: number, name: string, cover_url: string | null, works: number[] }[]
}
