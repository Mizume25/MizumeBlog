import type { LANG_TYPES } from "@/components/lang-tabs"
import type { ImportedTexts } from "@/types/definitions"

/**
 * Nota de un campo bloqueado, por idioma, para LangFields (`locked`): { en: 'Texto de Hardcover…' }.
 * Vacío si la ficha no se importó o quien edita es administrador.
 */
export const lockedNotes = (imported: ImportedTexts, field: string, note: (source: string) => string): Partial<Record<LANG_TYPES, string>> =>
    imported
        ? Object.fromEntries(
            imported.fields
                .filter((path) => path.startsWith(`${field}.`))
                .map((path) => [path.slice(field.length + 1), note(imported.source)]),
        )
        : {}
