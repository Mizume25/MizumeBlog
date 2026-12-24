/**
 * @fileoverview Textos de moderación del backoffice: banear, borrar una cuenta y retirar un post
 */
import type { Lang } from "@/store/lang-store"

/** Duraciones de un baneo manual, en días (null = permanente). Las valida BanUser en el servidor */
export const BAN_DAYS = [7, 30, null] as const
export type BanDays = typeof BAN_DAYS[number]

export const BAN_REASON_MAX = 1000

const es = {
    cancel: "Cancelar",
    ban: {
        action: "Banear",
        title: (name: string) => `Banear a ${name}`,
        description: "No podrá entrar en su cuenta y recibirá un correo con el motivo.",
        reason: "Motivo",
        duration: "Duración",
        days: (days: BanDays) => days === null ? "Permanente" : `${days} días`,
        permanent: (posts: number, comments: number) =>
            `Sus publicaciones (${posts}) se ocultan ahora. A los 30 días se borran, junto con sus comentarios (${comments}). Si levantas el baneo antes, vuelven a verse.`,
        temporary: "Un baneo temporal no cambia su contenido.",
        submit: "Banear",
        saving: "Baneando…",
    },
    unban: {
        action: "Levantar el baneo",
        title: (name: string) => `¿Levantar el baneo de ${name}?`,
        text: "Podrá volver a entrar, sus faltas activas caducan y sus publicaciones ocultas por el baneo vuelven a verse.",
    },
    deleteAccount: {
        action: "Borrar cuenta",
        title: (name: string) => `Borrar la cuenta de ${name}`,
        description: (posts: number, comments: number) =>
            `Se borran sus publicaciones (${posts}) y sus comentarios (${comments}). Antes se le envía una copia de sus publicaciones, salvo que esté baneado de forma permanente. No se puede deshacer.`,
        note: "Es para bajas que piden por correo y cuentas falsas. Para castigar, usa el baneo: si solo borras la cuenta, puede registrarse de nuevo.",
        email: (email: string) => `Escribe ${email} para confirmar`,
        submit: "Borrar cuenta",
        saving: "Borrando…",
        pending: "Borrado en curso",
    },
    post: {
        withdraw: "Retirar",
        withdrawn: "Retirado",
        republish: "Volver a mostrar",
        confirmWithdraw: { title: "¿Retirar esta publicación?", text: "Dejará de verse en la web. Su autor la verá como retirada y tú podrás volver a mostrarla." },
        confirmRepublish: { title: "¿Volver a mostrar esta publicación?", text: "Se verá de nuevo en la web, si estaba publicada." },
    },
}

const en: typeof es = {
    cancel: "Cancel",
    ban: {
        action: "Ban",
        title: (name) => `Ban ${name}`,
        description: "They won't be able to access their account and will get an email with the reason.",
        reason: "Reason",
        duration: "Duration",
        days: (days) => days === null ? "Permanent" : `${days} days`,
        permanent: (posts, comments) =>
            `Their posts (${posts}) are hidden now. After 30 days they are deleted, together with their comments (${comments}). If you lift the ban before then, they become visible again.`,
        temporary: "A temporary ban does not change their content.",
        submit: "Ban",
        saving: "Banning…",
    },
    unban: {
        action: "Lift the ban",
        title: (name) => `Lift the ban on ${name}?`,
        text: "They will be able to log in again, their active strikes expire and the posts hidden by the ban become visible again.",
    },
    deleteAccount: {
        action: "Delete account",
        title: (name) => `Delete ${name}'s account`,
        description: (posts, comments) =>
            `Their posts (${posts}) and comments (${comments}) are deleted. They are sent a copy of their posts first, unless they are permanently banned. This cannot be undone.`,
        note: "This is for deletions requested by email and fake accounts. To punish someone, use a ban: if you only delete the account, they can sign up again.",
        email: (email) => `Type ${email} to confirm`,
        submit: "Delete account",
        saving: "Deleting…",
        pending: "Deletion in progress",
    },
    post: {
        withdraw: "Withdraw",
        withdrawn: "Withdrawn",
        republish: "Show again",
        confirmWithdraw: { title: "Withdraw this post?", text: "It will no longer be visible on the site. Its author will see it as withdrawn and you can show it again." },
        confirmRepublish: { title: "Show this post again?", text: "It will be visible on the site again, if it was published." },
    },
}

export const MODERATION_DATA: Record<Lang, typeof es> = { es, en }
export type MODERATION_DATA_TYPE = typeof es
