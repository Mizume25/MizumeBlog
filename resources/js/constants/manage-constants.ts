/**
 * @fileoverview Constantes de la página de gestión de tags (panel/workshop/entities/tag/manage)
 */

import { Lang } from "@/store/lang-store";

/** Pestañas del panel lateral: valores fijos, solo se traducen las etiquetas */
export const MANAGE_TABS = ["create", "edit"] as const
export type ManageTab = typeof MANAGE_TABS[number]

/** Ejemplos del campo: van por pestaña de idioma del contenido, no por idioma de la interfaz */
const NAME_PLACEHOLDERS = {
    default: "Isekai",
    es: "Fantasía",
    en: "Fantasy",
}

const es = {
    head: "Gestión de etiquetas",
    routes: {
        workshop: "Taller",
        posts: "Publicaciones",
        manage: "Gestión de etiquetas",
    },
    filter: {
        title: "Buscar etiqueta",
        placeholder: "Buscar etiquetas...",
        apply: "Aplicar",
        reset: "Resetear",
    },
    tabs: {
        create: "Crear",
        edit: "Editar",
    } as Record<ManageTab, string>,
    form: {
        name: {
            label: "Nombre",
            placeholder: NAME_PLACEHOLDERS,
            hint: "Nombre de la etiqueta, entre 2 y 100 caracteres",
        },
        note: "Debes escribirlo al menos en un idioma",
    },
    /** Listado de etiquetas */
    list: {
        empty: "No hay etiquetas disponibles",
    },
    create: {
        submit: "Crear etiqueta",
        processing: "Creando...",
    },
    edit: {
        submit: "Editar etiqueta",
        processing: "Guardando...",
        delete: "Borrar etiqueta",
        confirm: {
            title: "¿Borrar etiqueta?",
            text: "La etiqueta se moverá a la papelera.",
        },
        empty: "No hay ninguna etiqueta seleccionada",
    },
    /** Guía propia de la página: misma estructura que la de works (la pinta WorkGuide) */
    guide: {
        header: "Antes de crear la etiqueta",
        sections: [
            {
                value: "create",
                header: "¿Cómo crear una etiqueta?",
                items: [
                    "Búscala antes de crearla: puede que ya exista, quizá en el otro idioma.",
                    "En la pestaña «Crear», escribe el nombre al menos en un idioma (entre 2 y 100 caracteres).",
                    "Si se escribe igual en ambos idiomas, usa «Por defecto»: rellena los idiomas que dejes vacíos.",
                    "Usa un nombre corto y neutro: la etiqueta describe la obra, no tu opinión.",
                ],
                example: {
                    good_label: "Bien",
                    good: "Fantasía",
                    bad_label: "Evita",
                    bad: "La mejor fantasía",
                },
            },
        ],
    },
    /** Texto del acordeón Ayuda (HelpForms) en esta página */
    help: "Desde aquí puedes buscar, crear y editar etiquetas. Solo es obligatorio el nombre, al menos en un idioma. Si necesitas ayuda con otras entidades o con el manejo de su interfaz, consulta estos enlaces.",
}

// Tipado contra `es`: si falta o sobra una clave en `en`, falla al compilar
const en: typeof es = {
    head: "Manage tags",
    routes: {
        workshop: "Workshop",
        posts: "Posts",
        manage: "Manage tags",
    },
    filter: {
        title: "Search tag",
        placeholder: "Search tags...",
        apply: "Apply",
        reset: "Reset",
    },
    tabs: {
        create: "Create",
        edit: "Edit",
    },
    form: {
        name: {
            label: "Name",
            placeholder: NAME_PLACEHOLDERS,
            hint: "Tag name, between 2 and 100 characters",
        },
        note: "You must fill it in at least one language",
    },
    list: {
        empty: "No tags available",
    },
    create: {
        submit: "Create tag",
        processing: "Creating...",
    },
    edit: {
        submit: "Edit tag",
        processing: "Saving...",
        delete: "Delete tag",
        confirm: {
            title: "Delete tag?",
            text: "The tag will be moved to the trash.",
        },
        empty: "No tag selected",
    },
    guide: {
        header: "Before creating the tag",
        sections: [
            {
                value: "create",
                header: "How do I create a tag?",
                items: [
                    "Search for it before creating it: it may already exist, perhaps in the other language.",
                    "In the “Create” tab, write the name in at least one language (2 to 100 characters).",
                    "If it is written the same in both languages, use “Default”: it fills in any language you leave empty.",
                    "Use a short, neutral name: the tag describes the work, not your opinion.",
                ],
                example: {
                    good_label: "Good",
                    good: "Fantasy",
                    bad_label: "Avoid",
                    bad: "The best fantasy",
                },
            },
        ],
    },
    help: "Here you can search for, create and edit tags. Only the name is required, in at least one language. If you need help with other entities or how to use their interfaces, check these links.",
}

export const MANAGE_CONSTANTS: Record<Lang, typeof es> = { es, en }
export type MANAGE_TYPE = typeof es
