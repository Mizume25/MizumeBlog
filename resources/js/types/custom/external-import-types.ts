/**
 * @fileoverview Tipos del diálogo de importación desde una API externa (Hardcover, AniList, VNDB).
 * Respuestas de ExternalWorkController::results / preview: las mismas claves en todas.
 */

import { Category, Medium, WorkDetails, WorkLink } from "@/types/definitions"

/** Igual que App\Enums\ExternalSource. También es el prefijo de sus rutas: panel.{fuente}.search */
export type ExternalSource = "hardcover" | "anilist" | "vndb"

/** Número, salvo en VNDB: «v2002» */
export type ExternalId = number | string

/** Un resultado de «Buscar»: lo justo para elegir */
export interface ExternalSearchResult {
    id: ExternalId
    title: string
    authors: string[]
    year: number | null
    cover: string | null
    /** Ficha en la fuente */
    url: string
    /** Solo AniList: el manga y el anime de una historia suelen tener el mismo título */
    medium?: Medium
    /** Ya hay una obra con un título parecido (Work::possibleDuplicates) */
    duplicate: boolean
    /** Esta misma obra ya se importó (ExternalReference); null si no */
    imported: ExternalImported | null
}

/** Obra ya importada: no se puede volver a añadir */
export interface ExternalImported {
    slug: string
    title: string
    trashed: boolean
}

/** Autor de la obra elegida. `existing`: la ficha nuestra que se reutilizará; null = se crea */
export interface ExternalAuthorPreview {
    external_id: string
    name: string
    birth_year: number | null
    description: string | null
    existing: { id: number, slug: string, display_name: string } | null
}

export interface ExternalTagPreview {
    name: string
    existing: { id: number, name: string } | null
}

export interface ExternalDuplicate {
    id: number
    slug: string
    title: string
    trashed: boolean
}

/** Obra elegida, ya convertida a nuestras fichas. Los textos llegan en inglés, tal cual */
export interface ExternalWorkPreview {
    source: string
    external_id: string
    url: string
    title: string
    /** El oficial, si la fuente lo tiene (VNDB) */
    title_es: string | null
    sinopsi: string | null
    publish_date: string | null
    /** null: el tipo de la fuente no encaja y lo elige el editor */
    category: Category | null
    medium: Medium | null
    authors: ExternalAuthorPreview[]
    tags: ExternalTagPreview[]
    synonyms: string[]
    /** Los de su medio. PHP manda [] si no hay ninguno */
    details: WorkDetails
    links: WorkLink[]
    cover: string | null
    duplicates: ExternalDuplicate[]
    /** Ya importada: el paso de confirmar solo la enlaza */
    imported: (ExternalImported & { id: number }) | null
    /** La portada se copiará a la mediateca al añadir (HARD_COVER_COPY_COVERS, VNDB_COPY_COVERS) */
    copy_cover: boolean
    /** La portada se verá desde el servidor de la fuente (ANILIST_LINK_COVERS) */
    link_cover: boolean
    /** Avisos de contenido que ponen los lectores de la fuente. Solo informan: no se guardan */
    content_warnings: string[]
    /** Parece un volumen suelto: se crearía una obra por tomo */
    is_volume: boolean
}

/** Pasos del diálogo: Buscar → Elegir → Confirmar */
export type ExternalImportStep = "search" | "confirm"
