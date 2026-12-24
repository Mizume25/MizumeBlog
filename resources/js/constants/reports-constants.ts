/**
 * @fileoverview Reportes de moderación: motivos (compartidos con el formulario del post) y textos del
 * backoffice (panel/backoffice/reports y reports/show)
 */

import { Lang } from "@/store/lang-store"

/** Estados de un reporte (enum ReportStatus del backend) */
export const REPORT_STATUSES = ["pending", "resolved", "rejected"] as const
export type ReportStatusType = typeof REPORT_STATUSES[number]

/** Cómo quedó un reporte fundado (enum ReportOutcome del backend) */
export const REPORT_OUTCOMES = ["corrected", "author_action", "withdrawn"] as const
export type ReportOutcomeType = typeof REPORT_OUTCOMES[number]

/** Máximo del mensaje para el autor (ResolveReport) */
export const AUTHOR_MESSAGE_MAX = 2000

/** Pestañas del filtro de estado: "all" = sin filtro */
export const REPORT_TABS = ["all", ...REPORT_STATUSES] as const
export type ReportTab = typeof REPORT_TABS[number]

/** Motivos (enum ReportReason del backend). Que el contenido sea tuyo no es un motivo: es una reclamación */
export const REPORT_REASONS = ["spoiler", "offensive", "spam", "misinformation", "other"] as const
export type ReportReasonType = typeof REPORT_REASONS[number]

/** Nombre y explicación de cada motivo: los usan el formulario y el backoffice */
export const REPORT_REASON_TEXT: Record<Lang, Record<ReportReasonType, { label: string, hint: string }>> = {
    es: {
        spoiler: { label: "Spoiler sin aviso", hint: "Desvela partes clave de la obra sin avisar antes." },
        offensive: { label: "Ofensivo o acoso", hint: "Insultos, odio o ataques a personas o colectivos." },
        spam: { label: "Spam o publicidad", hint: "Promoción, enlaces sospechosos o contenido sin relación con la obra." },
        misinformation: { label: "Información falsa", hint: "Datos de la obra o del autor que son incorrectos." },
        other: { label: "Otro", hint: "Incumple las normas por otro motivo: explícalo en el mensaje." },
    },
    en: {
        spoiler: { label: "Unmarked spoiler", hint: "Reveals key parts of the work without warning first." },
        offensive: { label: "Offensive or harassment", hint: "Insults, hate or attacks on people or groups." },
        spam: { label: "Spam or advertising", hint: "Promotion, suspicious links or content unrelated to the work." },
        misinformation: { label: "False information", hint: "Facts about the work or the author that are wrong." },
        other: { label: "Other", hint: "Breaks the rules for another reason: explain it in the message." },
    },
}

const es = {
    STATUS_LABELS: {
        pending: "Pendiente",
        resolved: "Fundado",
        rejected: "Rechazado",
    } as Record<ReportStatusType, string>,
    OUTCOME_LABELS: {
        corrected: "Corregido",
        author_action: "Pendiente del autor",
        withdrawn: "Retirado",
    } as Record<ReportOutcomeType, string>,
    /** Plazo del autor: taller y backoffice */
    deadline: {
        until: "Hasta el",
        done: "Avisó de que está corregido el",
        overdue: "Fuera de plazo",
    },
    /** Taller: los de los posts propios */
    workshop: {
        title: "Reportes de tus publicaciones",
        intro: "Avisos de la comunidad sobre lo que has publicado. Los revisa un administrador; tú puedes corregir la publicación mientras tanto.",
        rules: "Cómo funcionan los reportes",
        empty: "Nadie ha reportado tus publicaciones.",
        review: "Revisar la publicación",
        outcomes: {
            corrected: "Lo hemos corregido nosotros. No tienes que hacer nada.",
            author_action: "Corrige la publicación y avísanos desde aquí antes de la fecha límite. Si no, recibirás una falta leve.",
            withdrawn: "Hemos retirado la publicación: ya no se ve en la web.",
        } as Record<ReportOutcomeType, string>,
        message: "Mensaje del administrador",
        done: "Ya lo he corregido",
        confirmDone: { title: "¿Ya has corregido la publicación?", text: "Un administrador lo comprobará.", cancel: "Cancelar" },
    },
    index: {
        title: "Reportes",
        intro: "Avisos de la comunidad sobre posts que incumplen las normas. Darlos por fundados pone una falta automática al autor del post; rechazarlos solo deja constancia. Al cerrarlos se avisa al autor por correo del resultado.",
        header: ["Motivo", "Post", "Reportado por", "Estado", "Recibido", "Acciones"],
        search: "Buscar por post o por quien reporta...",
        allReasons: "Todos los motivos",
        reasonFilter: "Filtrar por motivo",
        apply: "Aplicar",
        reset: "Resetear",
        empty: "No hay reportes que coincidan con el filtro.",
        TAB_LABELS: {
            all: "Todos",
            pending: "Pendientes",
            resolved: "Fundados",
            rejected: "Rechazados",
        } as Record<ReportTab, string>,
        noPost: "Post no disponible",
        deletedUser: "Cuenta borrada",
        media: "imágenes",
        view: "Ver",
        awaiting: "Solo pendientes del autor",
    },
    show: {
        back: "Volver a reportes",
        reporter: "Reportado por",
        reason: "Motivo",
        received: "Recibido",
        message: "Mensaje",
        posts: "Post reportado",
        noPosts: "El post ya no existe.",
        media: "Imágenes señaladas",
        noMedia: "No señala ninguna imagen.",
        removed: "Retiradas después del reporte",
        removedAt: "borrada el",
        deletedUser: "Cuenta borrada",
        // Textos que comparte con la ficha de claims (PostRow, MediaTile)
        by: "de",
        unpublished: "Sin publicar",
        deleted: "Borrado",
        open: "Abrir",
        noUrl: "Sin página pública",
        ARTICLE_LABELS: { work: "Obra", author: "Autor" } as Record<"work" | "author", string>,
        credit: "Arte de",
        resolution: {
            title: "Resolución",
            hint: "Cerrar el reporte no se puede deshacer. Si es fundado, el autor del post recibe una falta automática (severa si es ofensivo, media si es spam, leve en el resto) y un correo con el resultado que elijas. Si lo rechazas, solo queda constancia.",
            outcome: "Resultado, si es fundado",
            outcomes: {
                corrected: "Ya lo he corregido yo",
                author_action: "Lo tiene que corregir su autor, en 7 días",
                withdrawn: "Retirar la publicación de la web",
            } as Record<ReportOutcomeType, string>,
            authorMessage: "Mensaje para el autor",
            authorMessageHint: "obligatorio si lo corrige él o se retira",
            authorPlaceholder: "Qué está mal y qué tiene que cambiar...",
            notes: "Notas internas",
            notesHint: "El autor no las ve. Obligatorias al rechazar.",
            placeholder: "Qué se ha comprobado y qué se ha hecho...",
            resolve: "Fundado",
            reject: "Rechazar",
            cancel: "Cancelar",
            confirmResolve: { title: "¿Cerrar el reporte como fundado?", text: "Quedará cerrado y no se podrá reabrir. El autor del post recibirá una falta automática (severa si es ofensivo, media si es spam, leve en el resto)." },
            confirmReject: { title: "¿Rechazar el reporte?", text: "Quedará cerrado como rechazado y no se podrá reabrir." },
            resolvedBy: "Cerrado por",
            resolvedAt: "el",
            noNotes: "Sin notas.",
        },
    },
}

// Tipado contra `es`: si falta o sobra una clave en `en`, falla al compilar
const en: typeof es = {
    STATUS_LABELS: {
        pending: "Pending",
        resolved: "Founded",
        rejected: "Rejected",
    },
    OUTCOME_LABELS: {
        corrected: "Corrected",
        author_action: "Waiting for the author",
        withdrawn: "Withdrawn",
    },
    deadline: {
        until: "Until",
        done: "They said it was corrected on",
        overdue: "Overdue",
    },
    workshop: {
        title: "Reports on your posts",
        intro: "Notices from the community about what you have published. An administrator reviews them; meanwhile, you can correct the post.",
        rules: "How reports work",
        empty: "No one has reported your posts.",
        review: "Review the post",
        outcomes: {
            corrected: "We have corrected it ourselves. You don't have to do anything.",
            author_action: "Correct the post and let us know from here before the deadline. Otherwise, you will get a light strike.",
            withdrawn: "We have withdrawn the post: it is no longer visible on the site.",
        },
        message: "Message from the administrator",
        done: "I have corrected it",
        confirmDone: { title: "Have you corrected the post?", text: "An administrator will check it.", cancel: "Cancel" },
    },
    index: {
        title: "Reports",
        intro: "Community warnings about posts that break the rules. Marking them as founded gives the post author an automatic strike; rejecting them only records the decision. When you close one, the author is emailed the outcome.",
        header: ["Reason", "Post", "Reported by", "Status", "Received", "Actions"],
        search: "Search by post or reporter...",
        allReasons: "All reasons",
        reasonFilter: "Filter by reason",
        apply: "Apply",
        reset: "Reset",
        empty: "No reports match the filter.",
        TAB_LABELS: {
            all: "All",
            pending: "Pending",
            resolved: "Founded",
            rejected: "Rejected",
        },
        noPost: "Post not available",
        deletedUser: "Deleted account",
        media: "images",
        view: "View",
        awaiting: "Only waiting for the author",
    },
    show: {
        back: "Back to reports",
        reporter: "Reported by",
        reason: "Reason",
        received: "Received",
        message: "Message",
        posts: "Reported post",
        noPosts: "The post no longer exists.",
        media: "Flagged images",
        noMedia: "No images flagged.",
        removed: "Removed after the report",
        removedAt: "deleted on",
        deletedUser: "Deleted account",
        by: "by",
        unpublished: "Unpublished",
        deleted: "Deleted",
        open: "Open",
        noUrl: "No public page",
        ARTICLE_LABELS: { work: "Work", author: "Author" },
        credit: "Art by",
        resolution: {
            title: "Resolution",
            hint: "Closing the report cannot be undone. If it is founded, the post author gets an automatic strike (severe if offensive, medium if spam, light otherwise) and an email with the outcome you choose. If you reject it, it is only recorded.",
            outcome: "Outcome, if founded",
            outcomes: {
                corrected: "I have already corrected it",
                author_action: "Its author has to correct it, within 7 days",
                withdrawn: "Withdraw the post from the site",
            },
            authorMessage: "Message for the author",
            authorMessageHint: "required if they correct it or it is withdrawn",
            authorPlaceholder: "What is wrong and what they need to change...",
            notes: "Internal notes",
            notesHint: "The author does not see them. Required when rejecting.",
            placeholder: "What was checked and what was done...",
            resolve: "Founded",
            reject: "Reject",
            cancel: "Cancel",
            confirmResolve: { title: "Close the report as founded?", text: "It will be closed and cannot be reopened. The post author will get an automatic strike (severe if offensive, medium if spam, light otherwise)." },
            confirmReject: { title: "Reject the report?", text: "It will be closed as rejected and cannot be reopened." },
            resolvedBy: "Closed by",
            resolvedAt: "on",
            noNotes: "No notes.",
        },
    },
}

export const DATA_REPORTS: Record<Lang, typeof es> = { es, en }
export type DATA_REPORTS_TYPE = typeof es
