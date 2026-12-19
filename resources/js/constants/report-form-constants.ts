/**
 * @fileoverview Textos del formulario de reportes de un post (works/show/reports).
 * Los motivos (nombre y explicación) están en reports-constants (REPORT_REASON_TEXT).
 */

import { Lang } from "@/store/lang-store"

const es = {
    title: "Reportar este post",
    intro: "Avisa a los administradores si el post incumple las normas de la comunidad. Tu reporte es privado: el autor no sabrá quién lo envió.",
    labels: {
        reason: "Motivo",
        message: "Qué ocurre",
        media: "Imágenes",
    },
    help: "Elige un motivo y explica qué pasa. Un administrador lo revisará.",
    hints: {
        message: "Indica dónde está el problema (sección, frase, imagen…) para que se pueda comprobar rápido.",
        media: "Opcional. Marca las imágenes del post que incumplen las normas.",
    },
    placeholder: "Ej.: en la sección 3 se cuenta el final sin aviso de spoiler.",
    media: {
        select: "Marcar",
        unselect: "Desmarcar",
        credit: "Arte de",
    },
    chars: "caracteres",
    submit: {
        label: "Enviar reporte",
        processing: "Enviando…",
    },
    states: {
        guest: { text: "Para reportar un post necesitas una cuenta. Así evitamos reportes falsos y podemos avisarte si hace falta.", login: "Iniciar sesión", register: "Crear cuenta" },
        unverified: { text: "Verifica tu email para poder reportar posts.", link: "Verificar email" },
        own: "Es tu post: no puedes reportarlo. Si alguien te ha avisado de un problema, corrígelo desde el editor.",
        reported: "Ya has reportado este post. Un administrador lo revisará; no hace falta enviarlo de nuevo.",
    },
    claim: {
        text: "¿El post usa tu obra, tus imágenes o tus textos? Eso no es un reporte: es una reclamación de derechos.",
        link: "Enviar una reclamación",
    },
}

// Tipado contra `es`: si falta o sobra una clave en `en`, falla al compilar
const en: typeof es = {
    title: "Report this post",
    intro: "Let the administrators know if the post breaks the community rules. Your report is private: the author will not know who sent it.",
    labels: {
        reason: "Reason",
        message: "What is wrong",
        media: "Images",
    },
    help: "Choose a reason and explain what is wrong. An administrator will review it.",
    hints: {
        message: "Point out where the problem is (section, sentence, image…) so it can be checked quickly.",
        media: "Optional. Tick the post images that break the rules.",
    },
    placeholder: "E.g.: section 3 reveals the ending without a spoiler warning.",
    media: {
        select: "Select",
        unselect: "Unselect",
        credit: "Art by",
    },
    chars: "characters",
    submit: {
        label: "Send report",
        processing: "Sending…",
    },
    states: {
        guest: { text: "You need an account to report a post. This keeps out fake reports and lets us contact you if needed.", login: "Log in", register: "Sign up" },
        unverified: { text: "Verify your email to be able to report posts.", link: "Verify email" },
        own: "This is your post: you cannot report it. If someone warned you about a problem, fix it from the editor.",
        reported: "You have already reported this post. An administrator will review it; there is no need to send it again.",
    },
    claim: {
        text: "Does the post use your work, your images or your texts? That is not a report: it is a rights claim.",
        link: "Send a claim",
    },
}

export const REPORT_FORM_CONSTANTS: Record<Lang, typeof es> = { es, en }
export type REPORT_FORM_TYPE = typeof es
