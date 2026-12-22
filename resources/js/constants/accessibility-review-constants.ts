/**
 * @fileoverview Textos del aviso diario de accesibilidad multilenguaje (panel/backoffice/accessibility)
 */

import { AccessibilityItemType } from "@/types/custom/backoffice-types"

export const ACCESSIBILITY_REVIEW_CONSTANTS = {
    es: {
        title: "Accesibilidad multilenguaje",
        subtitle: "Cada día a las 05:00 se revisa qué falta en español o en inglés: título y sinopsis de las obras, descripción de los autores, nombre de las etiquetas y título y contenido de los textos del sitio. El aviso de cada día cierra el anterior.",
        empty: "Todo está en los dos idiomas.",
        pending: "Pendiente",
        resolved: "Revisado",
        closedBy: (name: string | null) => name ? `Revisado por ${name}` : "Cerrado al revisar de nuevo",
        count: (n: number) => n === 1 ? "1 ficha sin traducir" : `${n} fichas sin traducir`,
        resolve: "Marcar como revisado",
        audit: "Revisar ahora",
        auditing: "Revisando…",
        open: "Abrir su formulario (se abre en otra pestaña)",
        missingIn: "Falta en",
        previous: "Avisos anteriores",
        types: { work: "Obra", author: "Autor", tag: "Etiqueta", page: "Texto del sitio" } satisfies Record<AccessibilityItemType, string>,
        fields: { title: "Título", sinopsi: "Sinopsis", description: "Descripción", name: "Nombre", content: "Contenido" } as Record<string, string>,
        locales: { es: "español", en: "inglés" } as Record<string, string>,
    },
    en: {
        title: "Multilingual accessibility",
        subtitle: "Every day at 05:00 the site checks what is missing in Spanish or English: work titles and synopses, author descriptions, tag names, and the title and content of site texts. Each day's notice closes the previous one.",
        empty: "Everything is in both languages.",
        pending: "Pending",
        resolved: "Reviewed",
        closedBy: (name: string | null) => name ? `Reviewed by ${name}` : "Closed by a newer check",
        count: (n: number) => n === 1 ? "1 entry not translated" : `${n} entries not translated`,
        resolve: "Mark as reviewed",
        audit: "Check now",
        auditing: "Checking…",
        open: "Open its form (opens in a new tab)",
        missingIn: "Missing in",
        previous: "Previous notices",
        types: { work: "Work", author: "Author", tag: "Tag", page: "Site text" } satisfies Record<AccessibilityItemType, string>,
        fields: { title: "Title", sinopsi: "Synopsis", description: "Description", name: "Name", content: "Content" } as Record<string, string>,
        locales: { es: "Spanish", en: "English" } as Record<string, string>,
    },
}

export type ACCESSIBILITY_REVIEW_TYPE = typeof ACCESSIBILITY_REVIEW_CONSTANTS.es
