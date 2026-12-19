/**
 * @fileoverview Textos de las solicitudes de editor: la página pública y la pestaña del backoffice
 */

import { Lang } from "@/store/lang-store"
import type { EditorRequestRecord, EditorRequestState } from "@/types/custom/editor-request-types"

const es = {
    form: {
        title: "Solicitar ser editor",
        intro: "Los editores escriben publicaciones y añaden obras, autores e imágenes a la comunidad.",
        message: "¿Por qué quieres ser editor?",
        placeholder: "Qué te gustaría escribir, qué lees, si tienes experiencia…",
        help: "Un administrador leerá tu solicitud y te responderá por email.",
        notes: (min: number, max: number) => [
            `El mensaje debe tener entre ${min} y ${max} caracteres.`,
            "Si la aceptamos, podrás entrar al taller desde ese momento.",
            "Si la rechazamos, podrás volver a intentarlo a los 30 días.",
        ],
        submit: "Enviar solicitud",
        processing: "Enviando…",
    },
    /** Lo que se enseña en lugar del formulario */
    states: {
        guest: "Para ser editor necesitas una cuenta.",
        editor: "Ya eres editor: puedes entrar al taller.",
        unverified: "Confirma tu email para poder solicitarlo.",
        pending: "Estamos revisando tu solicitud. Te responderemos por email.",
        waiting: "Tu última solicitud no se aceptó.",
        strikes: "No puedes solicitarlo mientras tengas faltas medias o severas activas.",
    } as Record<Exclude<EditorRequestState, "open">, string>,
    links: {
        guest: "Crear cuenta",
        login: "Iniciar sesión",
        editor: "Ir al taller",
        unverified: "Confirmar email",
        strikes: "Ver mis faltas",
    },
    sentAt: "Enviada el",
    retryAt: "Puedes volver a solicitarlo a partir del",
    reply: "Respuesta",
    backoffice: {
        title: "Solicitudes de editor",
        intro: "Al aceptar una, el usuario pasa a ser editor. En ambos casos recibe tu respuesta por email.",
        empty: "No hay solicitudes.",
        status: { pending: "Pendiente", accepted: "Aceptada", rejected: "Rechazada" } as Record<EditorRequestRecord["status"], string>,
        since: "En la web desde",
        comments: "Comentarios",
        strikes: "Faltas activas",
        reply: "Respuesta",
        replyHint: "Obligatoria al rechazar.",
        accept: "Aceptar",
        reject: "Rechazar",
        cancel: "Cancelar",
        confirmAccept: { title: "¿Hacerle editor?", text: "Podrá publicar y editar fichas de la comunidad. Se le avisará por email." },
        confirmReject: { title: "¿Rechazar la solicitud?", text: "Se le enviará tu respuesta por email. Podrá volver a pedirlo a los 30 días." },
        resolvedBy: "Resuelta por",
    },
}

const en: typeof es = {
    form: {
        title: "Request to become an editor",
        intro: "Editors write posts and add works, authors and images to the community.",
        message: "Why do you want to be an editor?",
        placeholder: "What you would like to write, what you read, any experience…",
        help: "An administrator will read your request and reply by email.",
        notes: (min, max) => [
            `The message must be between ${min} and ${max} characters long.`,
            "If we accept it, you can enter the workshop from that moment.",
            "If we reject it, you can try again after 30 days.",
        ],
        submit: "Send request",
        processing: "Sending…",
    },
    states: {
        guest: "You need an account to become an editor.",
        editor: "You are already an editor: you can enter the workshop.",
        unverified: "Confirm your email to be able to request it.",
        pending: "We are reviewing your request. We will reply by email.",
        waiting: "Your last request was not accepted.",
        strikes: "You cannot request it while you have active medium or severe strikes.",
    },
    links: {
        guest: "Sign up",
        login: "Log in",
        editor: "Go to the workshop",
        unverified: "Confirm email",
        strikes: "View my strikes",
    },
    sentAt: "Sent on",
    retryAt: "You can request it again from",
    reply: "Reply",
    backoffice: {
        title: "Editor requests",
        intro: "When you accept one, the user becomes an editor. Either way they receive your reply by email.",
        empty: "There are no requests.",
        status: { pending: "Pending", accepted: "Accepted", rejected: "Rejected" },
        since: "On the site since",
        comments: "Comments",
        strikes: "Active strikes",
        reply: "Reply",
        replyHint: "Required when rejecting.",
        accept: "Accept",
        reject: "Reject",
        cancel: "Cancel",
        confirmAccept: { title: "Make them an editor?", text: "They will be able to publish and edit community entries. They will be notified by email." },
        confirmReject: { title: "Reject the request?", text: "Your reply will be sent by email. They can ask again after 30 days." },
        resolvedBy: "Resolved by",
    },
}

export const EDITOR_REQUEST_DATA: Record<Lang, typeof es> = { es, en }

export type EDITOR_REQUEST_TYPE = typeof es
