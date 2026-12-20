/**
 * @fileoverview Textos de la sección de comentarios (core/coments y useComments).
 */

import { Lang } from "@/store/lang-store"

const es = {
    title: "Comentarios",
    refresh: "Actualizar comentarios",
    rules: "Normas de los comentarios",
    loading: "Cargando…",
    empty: "¡Sé el primero en comentar!",
    guest: "Si quieres ver los comentarios, ¡regístrate!",
    register: "Registrarse",
    placeholder: (name: string) => `${name}, puedes escribir tu comentario aquí`,
    reply_placeholder: "Escribe tu respuesta",
    actions: {
        publish: "Publicar comentario",
        publish_reply: "Publicar respuesta",
        publishing: "Publicando…",
        save: "Guardar",
        saving: "Guardando…",
        cancel: "Cancelar",
        reply: "Responder",
        edit: "Editar",
        delete: "Eliminar",
    },
    errors: {
        request: "Error en la petición",
        throttle: "Demasiadas peticiones, espera un momento",
        network: "Error de red",
        incomplete: "La acción no se completó",
    },
}

const en: typeof es = {
    title: "Comments",
    rules: "Comment rules",
    refresh: "Refresh comments",
    loading: "Loading…",
    empty: "Be the first to comment!",
    guest: "Sign up to see the comments!",
    register: "Sign up",
    placeholder: (name) => `${name}, you can write your comment here`,
    reply_placeholder: "Write your reply",
    actions: {
        publish: "Post comment",
        publish_reply: "Post reply",
        publishing: "Posting…",
        save: "Save",
        saving: "Saving…",
        cancel: "Cancel",
        reply: "Reply",
        edit: "Edit",
        delete: "Delete",
    },
    errors: {
        request: "Request error",
        throttle: "Too many requests, please wait a moment",
        network: "Network error",
        incomplete: "The action was not completed",
    },
}

export const COMMENTS_DATA: Record<Lang, typeof es> = { es, en }
