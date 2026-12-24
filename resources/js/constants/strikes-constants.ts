/**
 * @fileoverview Textos es/en de "Mis faltas" (settings/strikes)
 */
import type { Lang } from "@/store/lang-store"
import type { StrikeSeverity, ViolationType } from "@/types/custom/strikes-types"

const es = {
    title: "Mis faltas",
    subtitle: "Las faltas son automáticas: se ponen solas cuando incumples las normas.",
    summary: (months: number) => `Cada falta caduca a los ${months} meses.`,
    severity: { light: "Leves", medium: "Medias", severe: "Severas" } as Record<StrikeSeverity, string>,
    severitySingle: { light: "Leve", medium: "Media", severe: "Severa" } as Record<StrikeSeverity, string>,
    progress: (n: number, limit: number) => `${n} de ${limit}`,
    consequence: (severity: StrikeSeverity, limit: number, banDays: number) =>
        severity === "light"
            ? `Al llegar a ${limit}: bloqueo de ${banDays} días`
            : `Al llegar a ${limit}: bloqueo permanente`,
    activeTitle: "Faltas activas",
    attempts: (n: number) => `${n} intentos`,
    createdAt: "Fecha",
    expiresAt: "Caduca",
    post: "Post",
    empty: "No tienes ninguna falta. ¡Sigue así!",
    claim: "¿Crees que hay un error? Para reclamar, escríbenos a",
    rules: "Cómo funcionan las faltas",
    types: {
        comment_profanity: "Palabras ofensivas en un comentario",
        rate_limit: "Insistir tras superar el límite de peticiones",
        report_minor: "Reporte confirmado (spoiler, información falsa u otro)",
        report_ignored: "No corregir a tiempo lo pedido tras un reporte",
        discarded_entry: "Ficha nueva descartada por un administrador",
        api_abuse: "Insistir tras superar el límite del buscador externo",
        spam: "Spam confirmado",
        copyright: "Reclamación de derechos aceptada sobre tu post",
        vandalism: "Borraste una ficha que hubo que restaurar",
        unauthorized_access: "Intentos repetidos de acciones sin permiso",
        offensive_content: "Contenido ofensivo u obsceno confirmado",
    } as Record<ViolationType, string>,
}

const en: typeof es = {
    title: "My strikes",
    subtitle: "Strikes are automatic: they are added by themselves when you break the rules.",
    summary: (months: number) => `Each strike expires after ${months} months.`,
    severity: { light: "Light", medium: "Medium", severe: "Severe" },
    severitySingle: { light: "Light", medium: "Medium", severe: "Severe" },
    progress: (n: number, limit: number) => `${n} of ${limit}`,
    consequence: (severity: StrikeSeverity, limit: number, banDays: number) =>
        severity === "light"
            ? `At ${limit}: ${banDays}-day block`
            : `At ${limit}: permanent block`,
    activeTitle: "Active strikes",
    attempts: (n: number) => `${n} attempts`,
    createdAt: "Date",
    expiresAt: "Expires",
    post: "Post",
    empty: "You have no strikes. Keep it up!",
    claim: "Think there is a mistake? To appeal, write to us at",
    rules: "How strikes work",
    types: {
        comment_profanity: "Offensive words in a comment",
        rate_limit: "Insisting after exceeding the request limit",
        report_minor: "Confirmed report (spoiler, false information or other)",
        report_ignored: "Not correcting in time what was asked after a report",
        discarded_entry: "New entry discarded by an administrator",
        api_abuse: "Insisting after exceeding the external search limit",
        spam: "Confirmed spam",
        copyright: "Copyright claim accepted on your post",
        vandalism: "You deleted an entry that had to be restored",
        unauthorized_access: "Repeated attempts at actions without permission",
        offensive_content: "Confirmed offensive or obscene content",
    },
}

export const STRIKES_CONSTANTS: Record<Lang, typeof es> = { es, en }

export const STRIKE_SEVERITIES: StrikeSeverity[] = ["light", "medium", "severe"]
