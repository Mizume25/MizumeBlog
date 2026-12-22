/**
 * @fileoverview Tickets de revisión de las fichas (panel/backoffice/tickets y tickets/show)
 */

import { Lang } from "@/store/lang-store"
import type { RevisableType, RevisionAction, RevisionSource } from "@/types/definitions"

/** Pestañas del filtro de estado. "pending" es la de entrada: el servidor la usa si no llega ?status= */
export const TICKET_TABS = ["pending", "approved", "all"] as const
export type TicketTab = typeof TICKET_TABS[number]

export const TICKET_TYPES = ["work", "author", "tag", "series", "media"] as const satisfies readonly RevisableType[]
export const TICKET_ACTIONS = ["create", "update", "delete", "restore"] as const satisfies readonly RevisionAction[]
export const TICKET_SOURCES = ["user", "moderator", "system"] as const satisfies readonly RevisionSource[]

const es = {
    STATUS_LABELS: { pending: "Pendiente", approved: "Aceptado", rejected: "Rechazado" },
    TYPE_LABELS: { work: "Obra", author: "Autor", tag: "Etiqueta", series: "Serie", media: "Imagen" } as Record<RevisableType, string>,
    ACTION_LABELS: { create: "Creación", update: "Edición", delete: "Borrado", restore: "Restauración" } as Record<RevisionAction, string>,
    SOURCE_LABELS: { user: "Editor", moderator: "Administrador", system: "Sistema" } as Record<RevisionSource, string>,
    /** Campos del diff. Los traducibles llegan como "title.es": el idioma se añade aparte */
    FIELD_LABELS: {
        title: "Título",
        abbreviation: "Abreviatura",
        synonyms: "Títulos alternativos",
        details: "Detalles",
        links: "Enlaces",
        series_id: "Serie",
        parent_id: "Universo",
        category: "Categoría",
        medium: "Medio",
        publish_date: "Fecha de publicación",
        sinopsi: "Sinopsis",
        authors: "Autores",
        tags: "Etiquetas",
        cover: "Portada",
        name: "Nombre",
        last_name: "Apellidos",
        pseudonym: "Seudónimo",
        birth_year: "Año de nacimiento",
        description: "Descripción",
        works: "Obras",
        profile: "Foto",
        alt: "Texto alternativo",
        "credit.artist": "Artista",
        "credit.social": "Red social o web",
        image: "Imagen",
        // Biografía del autor: se revisa con su ficha (Author::revisionState)
        article_title: "Título de la biografía",
        article_description: "Descripción de la biografía",
        article_publish_date: "Publicación de la biografía",
        article_content: "Contenido de la biografía",
        article_gallery: "Imágenes de la biografía",
    } as Record<string, string>,
    noName: "Ficha no disponible",
    noUser: "Cuenta borrada o sistema",
    flagged: "Con alertas",
    accept: "Aceptar",
    index: {
        title: "Tickets",
        intro: "Cambios de los editores en obras, autores, etiquetas, series e imágenes. Ya están publicados: aceptarlos quita el aviso «sin moderar». Los resueltos se borran a las 24 horas.",
        header: ["Ficha", "Cambio", "Hecho por", "Estado", "Fecha", "Acciones"],
        search: "Buscar por ficha o usuario...",
        type: "Tipo",
        action: "Cambio",
        source: "Origen",
        all: "Todos",
        from: "Desde",
        to: "Hasta",
        onlyFlagged: "Solo con alertas",
        apply: "Aplicar",
        reset: "Resetear",
        empty: "No hay tickets que coincidan con el filtro.",
        view: "Ver",
        TAB_LABELS: { pending: "Pendientes", approved: "Aceptados", all: "Todos" } as Record<TicketTab, string>,
    },
    show: {
        back: "Volver a tickets",
        summary: "Ticket",
        by: "Hecho por",
        date: "Fecha",
        source: "Origen",
        reviewed: "Aceptado por",
        deleted: "La ficha está borrada.",
        imported: (source: string) => `Contenido añadido desde ${source}: la obra y lo que se creó con ella. Los textos en inglés llegan tal cual de la fuente.`,
        currentImage: "Imagen actual",
        alerts: "Alertas",
        flags: {
            field_cleared: "Campos vaciados",
            text_reduction: "Textos que pierden más del 30 %",
            burst: (count: number, minutes: number) => `${count} cambios del mismo usuario en ${minutes} minutos`,
        },
        changes: "Cambios",
        noChanges: "No cambia ningún campo.",
        before: "Antes",
        after: "Ahora",
        empty: "Vacío",
        recent: "Otros tickets recientes del usuario",
        noRecent: "No tiene más tickets recientes.",
        resolution: "Resolución",
        hint: "El cambio ya está publicado. Acéptalo si está bien; si no, corrige la ficha: al guardarla, sus tickets se cierran solos.",
        others: (n: number) => n === 1
            ? "Hay otro ticket pendiente de esta ficha: se aceptará también."
            : `Hay otros ${n} tickets pendientes de esta ficha: se aceptarán también.`,
        fix: "Corregir",
        /** Solo para lectores de pantalla: el formulario se abre en otra pestaña */
        newTab: "(se abre en otra pestaña)",
        restore: "Restaurar",
        cancel: "Cancelar",
        confirmRestore: { title: "¿Restaurar la ficha?", text: "Saldrá de la papelera y volverá a verse en la web. Quien la borró recibirá una falta media automática." },
        resolved: "Este ticket ya está resuelto. Se borra a las 24 horas.",
        backToBatch: "Volver a la importación",
    },
    /** Importación por CSV: un solo ticket para todas sus obras */
    batch: {
        name: "Importación CSV",
        counts: (works: number, authors: number, tags: number) =>
            `${works} ${works === 1 ? "obra" : "obras"} · ${authors} ${authors === 1 ? "autor" : "autores"} · ${tags} ${tags === 1 ? "etiqueta" : "etiquetas"}`,
        pending: (n: number) => n === 1 ? "Queda 1 obra sin aceptar." : `Quedan ${n} obras sin aceptar.`,
        title: "Importación por CSV",
        hint: "Todo ya está publicado. Aceptar la importación acepta cada obra y verifica los autores y etiquetas que se crearon con ellas. Si una obra está mal, ábrela y corrige su ficha.",
        resolved: "Importación ya aceptada. Sus tickets se borran a las 24 horas.",
        accept: "Aceptar la importación",
        works: "Obras de la importación",
    },
}

// Tipado contra `es`: si falta o sobra una clave en `en`, falla al compilar
const en: typeof es = {
    STATUS_LABELS: { pending: "Pending", approved: "Accepted", rejected: "Rejected" },
    TYPE_LABELS: { work: "Work", author: "Author", tag: "Tag", series: "Series", media: "Image" },
    ACTION_LABELS: { create: "Creation", update: "Edit", delete: "Deletion", restore: "Restoration" },
    SOURCE_LABELS: { user: "Editor", moderator: "Administrator", system: "System" },
    FIELD_LABELS: {
        title: "Title",
        abbreviation: "Abbreviation",
        synonyms: "Alternative titles",
        details: "Details",
        links: "Links",
        series_id: "Series",
        parent_id: "Universe",
        category: "Category",
        medium: "Medium",
        publish_date: "Publish date",
        sinopsi: "Synopsis",
        authors: "Authors",
        tags: "Tags",
        cover: "Cover",
        name: "Name",
        last_name: "Last name",
        pseudonym: "Pseudonym",
        birth_year: "Year of birth",
        description: "Description",
        works: "Works",
        profile: "Photo",
        alt: "Alternative text",
        "credit.artist": "Artist",
        "credit.social": "Social media or website",
        image: "Image",
        article_title: "Biography title",
        article_description: "Biography description",
        article_publish_date: "Biography publication",
        article_content: "Biography content",
        article_gallery: "Biography images",
    },
    noName: "Entry not available",
    noUser: "Deleted account or system",
    flagged: "With alerts",
    accept: "Accept",
    index: {
        title: "Tickets",
        intro: "Changes made by editors to works, authors, tags and images. They are already published: accepting them removes the “unmoderated” notice. Resolved tickets are deleted after 24 hours.",
        header: ["Entry", "Change", "Made by", "Status", "Date", "Actions"],
        search: "Search by entry or user...",
        type: "Type",
        action: "Change",
        source: "Origin",
        all: "All",
        from: "From",
        to: "To",
        onlyFlagged: "Only with alerts",
        apply: "Apply",
        reset: "Reset",
        empty: "No tickets match the filter.",
        view: "View",
        TAB_LABELS: { pending: "Pending", approved: "Accepted", all: "All" },
    },
    show: {
        back: "Back to tickets",
        summary: "Ticket",
        by: "Made by",
        date: "Date",
        source: "Origin",
        reviewed: "Accepted by",
        deleted: "The entry is deleted.",
        imported: (source: string) => `Content added from ${source}: the work and what was created with it. The English texts come unchanged from the source.`,
        currentImage: "Current image",
        alerts: "Alerts",
        flags: {
            field_cleared: "Emptied fields",
            text_reduction: "Texts that lose more than 30%",
            burst: (count, minutes) => `${count} changes by the same user in ${minutes} minutes`,
        },
        changes: "Changes",
        noChanges: "No field changes.",
        before: "Before",
        after: "Now",
        empty: "Empty",
        recent: "Other recent tickets by this user",
        noRecent: "They have no other recent tickets.",
        resolution: "Resolution",
        hint: "The change is already published. Accept it if it is right; if not, fix the entry: saving it closes its tickets.",
        others: (n) => n === 1
            ? "There is another pending ticket for this entry: it will be accepted too."
            : `There are ${n} other pending tickets for this entry: they will be accepted too.`,
        fix: "Fix",
        newTab: "(opens in a new tab)",
        restore: "Restore",
        cancel: "Cancel",
        confirmRestore: { title: "Restore the entry?", text: "It will leave the trash and be shown on the site again. Whoever deleted it will get an automatic medium strike." },
        resolved: "This ticket is already resolved. It is deleted after 24 hours.",
        backToBatch: "Back to the import",
    },
    batch: {
        name: "CSV import",
        counts: (works, authors, tags) =>
            `${works} ${works === 1 ? "work" : "works"} · ${authors} ${authors === 1 ? "author" : "authors"} · ${tags} ${tags === 1 ? "tag" : "tags"}`,
        pending: (n) => n === 1 ? "1 work is still unaccepted." : `${n} works are still unaccepted.`,
        title: "CSV import",
        hint: "Everything is already published. Accepting the import accepts every work and verifies the authors and tags created with them. If a work is wrong, open it and fix its entry.",
        resolved: "Import already accepted. Its tickets are deleted after 24 hours.",
        accept: "Accept the import",
        works: "Works in the import",
    },
}

export const DATA_TICKETS: Record<Lang, typeof es> = { es, en }
export type DATA_TICKETS_TYPE = typeof es

/** "title.es" → "Título (ES)"; "credit.artist" tiene nombre propio */
export const fieldLabel = (field: string, DATA: DATA_TICKETS_TYPE): string => {
    if (DATA.FIELD_LABELS[field]) return DATA.FIELD_LABELS[field]

    const [name, locale] = field.split(".")
    const label = DATA.FIELD_LABELS[name] ?? name

    return locale ? `${label} (${locale.toUpperCase()})` : label
}
