/**
 * @fileoverview Tipos del diálogo de importación desde una API externa (Hardcover).
 * Respuestas de HardCoverApiController::search / show (ApiImportService::preview).
 */

import { Category, Medium } from "@/types/definitions"

/** Un resultado de «Buscar»: lo justo para elegir */
export interface ExternalSearchResult {
    id: number
    title: string
    authors: string[]
    year: number | null
    cover: string | null
    /** Ficha en la fuente */
    url: string
    /** Ya hay una obra con un título parecido (Work::possibleDuplicates) */
    duplicate: boolean
    /** Este mismo libro ya se importó (ExternalReference); null si no */
    imported: ExternalImported | null
}

/** Obra ya importada de este libro: no se puede volver a añadir */
export interface ExternalImported {
    slug: string
    title: string
    trashed: boolean
}

/** Autor del libro elegido. `existing`: la ficha nuestra que se reutilizará; null = se crea */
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

/** Libro elegido, ya convertido a nuestras fichas. Los textos llegan en inglés, tal cual */
export interface ExternalWorkPreview {
    source: string
    external_id: string
    url: string
    title: string
    sinopsi: string | null
    publish_date: string | null
    /** null: el tipo de la fuente no encaja y lo elige el editor */
    category: Category | null
    medium: Medium | null
    authors: ExternalAuthorPreview[]
    tags: ExternalTagPreview[]
    synonyms: string[]
    cover: string | null
    duplicates: ExternalDuplicate[]
    /** Ya importada: el paso de confirmar solo la enlaza */
    imported: (ExternalImported & { id: number }) | null
    /** La portada se copiará a la mediateca al añadir (HARD_COVER_COPY_COVERS) */
    copy_cover: boolean
    /** Avisos de contenido que ponen los lectores de la fuente. Solo informan: no se guardan */
    content_warnings: string[]
    /** Parece un volumen suelto: se crearía una obra por tomo */
    is_volume: boolean
}

/** Pasos del diálogo: Buscar → Elegir → Confirmar */
export type ExternalImportStep = "search" | "confirm"
