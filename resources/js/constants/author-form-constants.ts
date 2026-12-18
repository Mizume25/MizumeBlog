/**
 * @fileoverview Constantes del formulario de autores (panel/workshop/entities/author)
 */

import { Lang } from "@/store/lang-store";

/**
 * Ejemplos de los campos (Natsume Sōseki). El nombre no se traduce; la descripción va por
 * pestaña de idioma del contenido, no por idioma de la interfaz.
 */
export const AUTHOR_PLACEHOLDERS = {
    name: "Kinnosuke",
    last_name: "Natsume",
    pseudonym: "Natsume Sōseki",
    birth_year: "1867",
    description: {
        es: "Novelista japonés de la era Meiji, conocido por obras como «Kokoro» y «Soy un gato»…",
        en: "Japanese novelist of the Meiji era, known for works such as “Kokoro” and “I Am a Cat”…",
    },
}

/**
 * Textos del formulario de autores, compartidos por crear y editar.
 * Lo propio de cada página (cabecera, botones) va en AUTHOR_PAGES.
 */
const es = {
    routes: {
        workshop: "Taller",
        posts: "Publicaciones",
    },
    labels: {
        profile: "Foto de perfil",
        identity: "Identidad",
        name: "Nombre",
        last_name: "Apellidos",
        pseudonym: "Seudónimo",
        birth_year: "Año de nacimiento",
        description: "Descripción",
        works: "Obras",
    },
    hints: {
        identity: "Rellena al menos uno: nombre, apellidos o seudónimo. No se traducen.",
        pseudonym: "Si lo rellenas, será el nombre que se muestre en público.",
        birth_year: "Opcional. Usa un número negativo para los años a. C. (ej. -496).",
        description: "Opcional. Descripción neutra de al menos 50 caracteres; tu opinión va en el post.",
        locked: (source: string) => `Texto de ${source}: no se cambia. Escribe la descripción en español en su pestaña.`,
        works: "Opcional. Si la obra aún no existe, crea primero el autor y elígelo después al crear la obra.",
    },
    works_dialog: {
        title: "Obras del autor",
        description: "Elige las obras que ha creado o en las que ha participado.",
        close: "Listo",
        edit: "Editar",
        add: "Añadir",
        empty: "Aún no has elegido obras",
        search: "Buscar por título o abreviatura…",
        no_results: "Ninguna obra coincide con la búsqueda",
        no_works: "Todavía no hay obras",
        selected: "seleccionadas",
        remove: "Quitar",
        clear: "Limpiar",
    },
    submit: {
        processing: "Guardando…",
    },
    /** Guía propia de autores: misma estructura que la de works (la pinta WorkGuide) */
    guide: {
        header: "Antes de publicar el autor",
        sections: [
            {
                value: "duplicates",
                header: "¿Ya existe este autor?",
                items: [
                    "Búscalo por su nombre, sus apellidos y su seudónimo antes de crearlo.",
                    "Si ya existe, usa su ficha en lugar de crear una nueva.",
                ],
            },
            {
                value: "neutral",
                header: "Cómo escribir la ficha",
                items: [
                    "La ficha habla de una persona real: usa solo datos públicos y contrastados.",
                    "Escribe la descripción de forma neutra, sin opiniones ni primera persona.",
                    "Tu opinión y tu análisis van en tu publicación, sin límite de extensión.",
                ],
                example: {
                    good_label: "Bien",
                    good: "Novelista japonés de la era Meiji, autor de «Kokoro» y «Soy un gato».",
                    bad_label: "Evita",
                    bad: "El mejor escritor de la historia; sus libros me encantaron.",
                },
            },
            {
                value: "after",
                header: "¿Quién gestiona la ficha?",
                items: [
                    "Las fichas nuevas se publican al momento con el aviso «sin moderar», hasta que las revisa un administrador.",
                    "La ficha es de la comunidad: haberla creado no te da permisos sobre ella.",
                    "Cualquier cambio posterior también se aplica al momento, deja un ticket y vuelve a mostrar el aviso.",
                ],
            },
        ],
    },
    /** Texto del acordeón Ayuda (HelpForms) en estas páginas */
    help: "Este formulario sirve para crear y editar autores. Es obligatorio rellenar al menos uno de estos campos: nombre, apellidos o seudónimo. La descripción es opcional. Si necesitas ayuda con otras entidades o con el manejo de su interfaz, consulta estos enlaces.",
}

// Tipado contra `es`: si falta o sobra una clave en `en`, falla al compilar
const en: typeof es = {
    routes: {
        workshop: "Workshop",
        posts: "Posts",
    },
    labels: {
        profile: "Profile photo",
        identity: "Identity",
        name: "First name",
        last_name: "Last name",
        pseudonym: "Pseudonym",
        birth_year: "Year of birth",
        description: "Description",
        works: "Works",
    },
    hints: {
        identity: "Fill in at least one: first name, last name or pseudonym. They are not translated.",
        pseudonym: "If you fill it in, it will be the name shown publicly.",
        birth_year: "Optional. Use a negative number for BC years (e.g. -496).",
        description: "Optional. Neutral description of at least 50 characters; your opinion goes in the post.",
        locked: (source: string) => `Text from ${source}: it cannot be changed. Write the Spanish description in its tab.`,
        works: "Optional. If the work doesn't exist yet, create the author first and choose them when you create the work.",
    },
    works_dialog: {
        title: "Author's works",
        description: "Choose the works they created or took part in.",
        close: "Done",
        edit: "Edit",
        add: "Add",
        empty: "You haven't chosen any works yet",
        search: "Search by title or abbreviation…",
        no_results: "No works match your search",
        no_works: "There are no works yet",
        selected: "selected",
        remove: "Remove",
        clear: "Clear",
    },
    submit: {
        processing: "Saving…",
    },
    guide: {
        header: "Before publishing the author",
        sections: [
            {
                value: "duplicates",
                header: "Does this author already exist?",
                items: [
                    "Search by first name, last name and pseudonym before creating the author.",
                    "If the author already exists, use their entry instead of creating a new one.",
                ],
            },
            {
                value: "neutral",
                header: "How to write the entry",
                items: [
                    "The entry is about a real person: only use public, verified information.",
                    "Write the description neutrally, with no opinions or first person.",
                    "Your opinion and analysis go in your post, with no length limit.",
                ],
                example: {
                    good_label: "Good",
                    good: "Japanese novelist of the Meiji era, author of “Kokoro” and “I Am a Cat”.",
                    bad_label: "Avoid",
                    bad: "The best writer in history; I loved their books.",
                },
            },
            {
                value: "after",
                header: "Who manages the entry?",
                items: [
                    "New entries are published right away with the “unmoderated” notice, until an administrator reviews them.",
                    "The entry belongs to the community: creating it gives you no permissions over it.",
                    "Any later change is also applied right away, leaves a ticket and shows the notice again.",
                ],
            },
        ],
    },
    help: "Use this form to create and edit authors. You must fill in at least one of these fields: first name, last name or pseudonym. The description is optional. If you need help with other entities or how to use their interfaces, check these links.",
}

export const AUTHOR_FORM_CONSTANTS: Record<Lang, typeof es> = { es, en }
export type AUTHOR_FORM_TYPE = typeof es

/** Textos propios de cada página que usa el formulario: cabecera y botones */
export const AUTHOR_PAGES = {
    create: {
        es: { head: "Crear autor", submit: "Crear autor" },
        en: { head: "Create author", submit: "Create author" },
    },
    edit: {
        es: { head: "Editar", submit: "Guardar cambios", delete: "Borrar autor", confirm: { title: "¿Borrar este autor?", text: "Dejará de verse en la web. Un administrador puede restaurarlo desde su ticket." }, article: {
            edit: { text: "Cada autor tiene una única biografía en toda la web y cualquier editor puede mejorarla.", link: "Editar biografía" },
            create: { text: "Este autor aún no tiene biografía. Al escribirla, elígelo como tema del artículo.", link: "Escribir biografía" },
        } },
        en: { head: "Edit", submit: "Save changes", delete: "Delete author", confirm: { title: "Delete this author?", text: "It will no longer be shown on the site. An administrator can restore it from its ticket." }, article: {
            edit: { text: "Each author has a single biography on the whole site and any editor can improve it.", link: "Edit biography" },
            create: { text: "This author has no biography yet. When writing it, choose them as the article's subject.", link: "Write biography" },
        } },
    },
} as const
