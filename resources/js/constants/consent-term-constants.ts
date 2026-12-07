/**
 * @fileoverview Constantes de los términos y condiciones de uso (consent_terms)
 */

import { Lang } from "@/store/lang-store";
import { ConsentContext } from "@/types/definitions";

export const CONSENT_CONTEXTS: readonly ConsentContext[] = ["post_create", "entity_contribution"]

export const CONSENT_TERM_CONSTANTS = {
    es: {
        labels: {
            context: "Formulario",
            body: "Texto",
            position: "Posición",
            active: "Activo",
        },
        placeholders: {
            body: "Responsabilidad. Lo que publicas es tuyo y respondes de ello...",
            position: "0",
        },
        hints: {
            body: "Si empieza por una frase corta acabada en punto, se pinta en negrita como título.",
            position: "Orden dentro de su formulario: el 0 va primero.",
            active: "Solo los términos activos se piden en los formularios.",
            context: "Cambiar un término de contribución vuelve a pedírselo a todos los usuarios.",
        },
        note: "Obligatorio al menos en un idioma.",
        CONTEXT_LABELS: {
            post_create: "Crear post",
            entity_contribution: "Contribución (obra, autor, tag, imagen)",
        } as Record<ConsentContext, string>,
        submit: {
            create: "Crear",
            edit: "Guardar",
            processing: "Guardando...",
        },
        delete: {
            label: "Borrar",
            title: "¿Borrar término?",
            text: "El término dejará de pedirse en los formularios. Esta acción no se puede deshacer.",
        },
        routes: {
            backoffice: "Backoffice",
            accessibility: "Accesibilidad web",
        },
    },
    en: {
        labels: {
            context: "Form",
            body: "Text",
            position: "Position",
            active: "Active",
        },
        placeholders: {
            body: "Responsibility. What you publish is yours and you answer for it...",
            position: "0",
        },
        hints: {
            body: "If it starts with a short sentence ending in a full stop, it is shown in bold as a heading.",
            position: "Order within its form: 0 goes first.",
            active: "Only active terms are asked for in the forms.",
            context: "Changing a contribution term asks every user to accept it again.",
        },
        note: "Required in at least one language.",
        CONTEXT_LABELS: {
            post_create: "Create post",
            entity_contribution: "Contribution (work, author, tag, image)",
        } as Record<ConsentContext, string>,
        submit: {
            create: "Create",
            edit: "Save",
            processing: "Saving...",
        },
        delete: {
            label: "Delete",
            title: "Delete term?",
            text: "The term will no longer be asked for in the forms. This action cannot be undone.",
        },
        routes: {
            backoffice: "Backoffice",
            accessibility: "Web accessibility",
        },
    },
} satisfies Record<Lang, unknown>

export type CONSENT_TERM_TYPE = typeof CONSENT_TERM_CONSTANTS.es

/** Cabecera de cada página */
export const CONSENT_TERM_PAGES = {
    create: {
        es: { head: "Nuevo término" },
        en: { head: "New term" },
    },
    edit: {
        es: { head: "Editar término" },
        en: { head: "Edit term" },
    },
}
