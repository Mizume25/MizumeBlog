/**
 * @fileoverview Tipos del diálogo «Importar CSV» de Crear obra.
 * Respuesta de WorkImportController::preview (CsvWorkImportService::preview).
 */

import { Category, Medium } from "@/types/definitions"

/** Autor o etiqueta de una fila: `existing` si ya está en la web (se reutiliza), null si se creará */
export interface CsvAuthorPreview {
    name: string
    existing: { id: number, slug: string, display_name: string } | null
}

export interface CsvTagPreview {
    name: string
    existing: { id: number, name: string } | null
}

/** Una fila del CSV ya convertida. `row` es su número de línea en el archivo (1 = cabeceras) */
export interface CsvWorkRow {
    row: number
    /** Idioma en el que se guardan título y sinopsis: el de la web al revisar */
    locale: "es" | "en"
    title: string | null
    /** Tal cual si no es válido: entonces sale en `errors` */
    category: Category | string | null
    medium: Medium | string | null
    publish_date: string | null
    /** Solo si la trae: el texto no se enseña en la tabla */
    sinopsi: boolean
    authors: CsvAuthorPreview[]
    tags: CsvTagPreview[]
    /** Obras parecidas que ya existen (hay que confirmarlo al crear) */
    duplicates: string[]
    errors: string[]
}

export interface CsvPreview {
    /** Para confirmar; null si hay errores */
    token: string | null
    valid: boolean
    total: number
    rows: CsvWorkRow[]
    new_authors: string[]
    new_tags: string[]
    has_duplicates: boolean
    /** Error del archivo entero (vacío, ilegible, demasiadas filas…) */
    error: string | null
    limits: { rows: number, separator: string }
}

export type CsvImportStep = "upload" | "preview"
