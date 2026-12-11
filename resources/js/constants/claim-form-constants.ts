/**
 * @fileoverview Constantes del formulario público de reclamaciones (forms/claim)
 */

import { Lang } from "@/store/lang-store";

/** Ejemplos de los campos: no se traducen */
export const CLAIM_PLACEHOLDERS = {
    name: "Hokusai Katsushika",
    email: "hokusai@example.com",
    proof: "https://www.artstation.com/hokusai",
}

/**
 * Textos del formulario de reclamaciones. A diferencia de work o author, no hay crear / editar:
 * una reclamación solo se envía y la recibe el backoffice.
 */
const es = {
    head: "Reclamar contenido",
    intro: "¿Este post usa tu obra, tus imágenes o habla de ti sin tu permiso? Cuéntanoslo. Un administrador revisará la reclamación y te responderá por email.",
    routes: {
        claim: "Reclamaciones",
    },
    target: {
        title: "Qué reclamas",
        post: "Post",
        hint: "Elige el post que usa tu contenido. Si llegas desde un post, ya viene elegido.",
        search: "Buscar por título, obra o autor…",
        no_results: "Ningún post coincide con la búsqueda",
        no_posts: "Todavía no hay posts publicados",
        change: "Cambiar",
        loading: "Cargando imágenes…",
        ARTICLE_LABELS: { work: "Obra", author: "Autor" } as Record<"work" | "author", string>,
        open: "Ver el post",
    },
    labels: {
        claimant: "Tus datos",
        name: "Nombre",
        email: "Email",
        message: "Mensaje",
        proofs: "Pruebas",
        media: "Imágenes",
    },
    hints: {
        name: "Tu nombre o el nombre con el que firmas tu trabajo.",
        email: "Te enviaremos un enlace para confirmar la reclamación (caduca en 24 horas).",
        email_account: "Es el email de tu cuenta: ya está verificado, no hace falta confirmar nada.",
        message: "Explica qué es tuyo, dónde aparece y qué quieres que hagamos (citarte, retirarlo…).",
        proofs: "Enlaces que demuestren que es tuyo: tu portfolio, una red social, la publicación original…",
        media: "Opcional. Marca las imágenes del post que son tuyas. Si reclamas solo el texto, no marques ninguna.",
        no_media: "Este post no tiene imágenes en su galería.",
        no_post: "Elige primero el post para ver sus imágenes.",
    },
    proofs: {
        add: "Añadir enlace",
        remove: "Quitar enlace",
        label: "Enlace",
    },
    media: {
        selected: "marcadas",
        credit: "Arte de",
        select: "Marcar",
        unselect: "Desmarcar",
    },
    chars: "caracteres",
    submit: {
        label: "Enviar reclamación",
        processing: "Enviando…",
    },
    notice: "Una reclamación no se puede editar una vez enviada. Si te equivocas, envía otra cuando se resuelva la primera.",
    guide: {
        header: "Antes de reclamar",
        sections: [
            {
                value: "what",
                header: "¿Qué se puede reclamar?",
                items: [
                    "Imágenes de tu autoría usadas sin crédito o sin permiso.",
                    "Textos tuyos copiados en el post.",
                    "La ficha de un autor si eres esa persona.",
                ],
            },
            {
                value: "proofs",
                header: "Qué pruebas sirven",
                items: [
                    "Enlaces públicos donde se vea que la obra es tuya y desde cuándo.",
                    "Perfiles o webs con tu nombre que enlacen a la obra original.",
                    "No hace falta que subas archivos: solo enlaces.",
                ],
                example: {
                    good_label: "Bien",
                    good: "https://www.artstation.com/artwork/abc123 (publicada en 2021 con mi firma).",
                    bad_label: "Evita",
                    bad: "«Es mía, créeme», sin ningún enlace.",
                },
            },
            {
                value: "after",
                header: "¿Qué pasa después?",
                items: [
                    "Si no tienes sesión, confirma tu email desde el enlace que te enviamos.",
                    "Un administrador revisa la reclamación y la acepta o la rechaza.",
                    "Si procede, el contenido se corrige o se retira desde el taller.",
                ],
            },
        ],
    },
}

// Tipado contra `es`: si falta o sobra una clave en `en`, falla al compilar
const en: typeof es = {
    head: "Claim content",
    intro: "Does this post use your work, your images or talk about you without your permission? Tell us. An administrator will review the claim and reply by email.",
    routes: {
        claim: "Claims",
    },
    target: {
        title: "What you are claiming",
        post: "Post",
        hint: "Choose the post that uses your content. If you come from a post, it is already chosen.",
        search: "Search by title, work or author…",
        no_results: "No post matches your search",
        no_posts: "There are no published posts yet",
        change: "Change",
        loading: "Loading images…",
        ARTICLE_LABELS: { work: "Work", author: "Author" },
        open: "View the post",
    },
    labels: {
        claimant: "Your details",
        name: "Name",
        email: "Email",
        message: "Message",
        proofs: "Evidence",
        media: "Images",
    },
    hints: {
        name: "Your name or the name you sign your work with.",
        email: "We will send you a link to confirm the claim (it expires in 24 hours).",
        email_account: "This is your account email: it is already verified, nothing to confirm.",
        message: "Explain what is yours, where it appears and what you want us to do (credit you, remove it…).",
        proofs: "Links that prove it is yours: your portfolio, a social profile, the original publication…",
        media: "Optional. Tick the post images that are yours. If you only claim the text, tick none.",
        no_media: "This post has no images in its gallery.",
        no_post: "Choose the post first to see its images.",
    },
    proofs: {
        add: "Add link",
        remove: "Remove link",
        label: "Link",
    },
    media: {
        selected: "selected",
        credit: "Art by",
        select: "Select",
        unselect: "Unselect",
    },
    chars: "characters",
    submit: {
        label: "Send claim",
        processing: "Sending…",
    },
    notice: "A claim cannot be edited once sent. If you make a mistake, send another one when the first is resolved.",
    guide: {
        header: "Before claiming",
        sections: [
            {
                value: "what",
                header: "What can be claimed?",
                items: [
                    "Images you made that are used without credit or permission.",
                    "Your texts copied into the post.",
                    "An author's entry if you are that person.",
                ],
            },
            {
                value: "proofs",
                header: "What evidence works",
                items: [
                    "Public links showing the work is yours and since when.",
                    "Profiles or websites with your name that link to the original work.",
                    "You don't need to upload files: links only.",
                ],
                example: {
                    good_label: "Good",
                    good: "https://www.artstation.com/artwork/abc123 (published in 2021 with my signature).",
                    bad_label: "Avoid",
                    bad: "“It's mine, trust me”, with no link at all.",
                },
            },
            {
                value: "after",
                header: "What happens next?",
                items: [
                    "If you are not signed in, confirm your email from the link we send you.",
                    "An administrator reviews the claim and accepts or rejects it.",
                    "If appropriate, the content is fixed or removed from the workshop.",
                ],
            },
        ],
    },
}

export const CLAIM_FORM_CONSTANTS: Record<Lang, typeof es> = { es, en }
export type CLAIM_FORM_TYPE = typeof es
