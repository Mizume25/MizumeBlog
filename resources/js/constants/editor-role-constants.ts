/**
 * @fileoverview settings/profile: conservar las publicaciones, dejar de ser editor y qué se borra con la cuenta
 */
import type { Lang } from "@/store/lang-store"

const es = {
    keeps: {
        label: "Conservar mis publicaciones en la web, con mi nombre, si dejo de ser editor",
        labelFormer: "Conservar mis publicaciones en la web, con mi nombre",
        help: "Decide qué pasa con lo que has publicado cuando ya no eres editor.",
        notes: (days: number) => [
            "Marcada: tus publicaciones siguen visibles con tu nombre.",
            `Sin marcar: se ocultan y se borran a los ${days} días. Antes te enviamos una copia.`,
            `Los borradores y las publicaciones programadas se borran a los ${days} días en cualquier caso.`,
            "Si borras la cuenta, tus publicaciones se borran con ella aunque esté marcada.",
        ],
        pending: (n: number) => n === 1
            ? "Tienes 1 publicación oculta, pendiente de borrarse."
            : `Tienes ${n} publicaciones ocultas, pendientes de borrarse.`,
        confirm: {
            title: "¿Dejar de conservar tus publicaciones?",
            text: (days: number) => `Se ocultan ahora y se borran a los ${days} días. Te enviaremos una copia por correo. Puedes volver a marcarla antes.`,
            ok: "Sí, ocultarlas",
            cancel: "Cancelar",
        },
    },
    /** Aviso a quien ya no lo es */
    left: {
        title: (date: string) => `Dejaste de ser editor el ${date}.`,
        byAdmin: "Lo decidió un administrador.",
        bySelf: "Lo pediste tú.",
        reason: "Motivo",
    },
    leave: {
        title: "Dejar de ser editor",
        subtitle: "Conservas tu cuenta, pero ya no podrás publicar ni editar",
        action: "Dejar de ser editor",
        dialogTitle: "¿Quieres dejar de ser editor?",
        dialogText: "Es inmediato. Te enviaremos por correo un enlace para descargar tus publicaciones. Para volver, envía otra solicitud.",
        published: (n: number, keeps: boolean, days: number) => keeps
            ? `Publicadas (${n}): siguen visibles con tu nombre.`
            : `Publicadas (${n}): se ocultan ahora y se borran a los ${days} días.`,
        drafts: (n: number, days: number) => `Borradores y programadas (${n}): se borran a los ${days} días.`,
        drive: "Google Drive se desconecta. La copia que ya tengas allí no se borra.",
        cancel: "Cancelar",
        saving: "Aplicando…",
    },
    deletion: {
        loses: (posts: number, comments: number, entries: number) =>
            `Se borrarán tus publicaciones (${posts}) y tus comentarios (${comments}). Las fichas de la comunidad en las que has colaborado (${entries}) se quedan, sin tu nombre.`,
        copy: "Antes te enviaremos por correo una copia de tus publicaciones. Mientras se prepara no podrás entrar en la cuenta.",
        alternative: "Si solo quieres dejar de publicar y conservar lo que has hecho, usa «Dejar de ser editor».",
        admin: "Un administrador no puede borrar su cuenta. Otro administrador tiene que quitarte antes el rol.",
    },
}

const en: typeof es = {
    keeps: {
        label: "Keep my posts on the site, under my name, if I stop being an editor",
        labelFormer: "Keep my posts on the site, under my name",
        help: "Decide what happens to what you have published once you are no longer an editor.",
        notes: (days) => [
            "Ticked: your posts stay visible under your name.",
            `Unticked: they are hidden and deleted after ${days} days. We send you a copy first.`,
            `Drafts and scheduled posts are deleted after ${days} days in any case.`,
            "If you delete your account, your posts are deleted with it even if this is ticked.",
        ],
        pending: (n) => n === 1
            ? "You have 1 hidden post waiting to be deleted."
            : `You have ${n} hidden posts waiting to be deleted.`,
        confirm: {
            title: "Stop keeping your posts?",
            text: (days) => `They are hidden now and deleted after ${days} days. We will email you a copy. You can tick it again before then.`,
            ok: "Yes, hide them",
            cancel: "Cancel",
        },
    },
    left: {
        title: (date) => `You stopped being an editor on ${date}.`,
        byAdmin: "An administrator decided it.",
        bySelf: "You asked for it.",
        reason: "Reason",
    },
    leave: {
        title: "Stop being an editor",
        subtitle: "You keep your account, but you will no longer be able to publish or edit",
        action: "Stop being an editor",
        dialogTitle: "Do you want to stop being an editor?",
        dialogText: "It takes effect immediately. We will email you a link to download your posts. To come back, send another request.",
        published: (n, keeps, days) => keeps
            ? `Published (${n}): they stay visible under your name.`
            : `Published (${n}): they are hidden now and deleted after ${days} days.`,
        drafts: (n, days) => `Drafts and scheduled (${n}): they are deleted after ${days} days.`,
        drive: "Google Drive is disconnected. The copy you already have there is not deleted.",
        cancel: "Cancel",
        saving: "Applying…",
    },
    deletion: {
        loses: (posts, comments, entries) =>
            `Your posts (${posts}) and comments (${comments}) will be deleted. The community entries you have contributed to (${entries}) stay, without your name.`,
        copy: "We will first email you a copy of your posts. While it is being prepared you won't be able to access the account.",
        alternative: "If you only want to stop publishing and keep what you have done, use “Stop being an editor”.",
        admin: "An administrator cannot delete their own account. Another administrator has to remove your role first.",
    },
}

export const EDITOR_ROLE_DATA: Record<Lang, typeof es> = { es, en }
