/**
 * @fileoverview Aviso de cambios en los textos legales: el de la home y el botón del administrador que lo pone.
 * Lo promete el apartado 3.5 de los términos. Dura 30 días (Post::ANNOUNCED_DAYS) y no guarda nada en el navegador.
 */

import HelpLink from "@/components/help-link"
import { Lang } from "@/store/lang-store"
import { router } from "@inertiajs/react"
import { Megaphone } from "lucide-react"
import { useState } from "react"

const TEXT = {
    es: {
        changed: "Hemos actualizado:",
        announce: "Avisar del cambio en la portada",
        remove: "Quitar el aviso de la portada",
        active: (date: string) => `Se avisa en la portada hasta el ${date}.`,
    },
    en: {
        changed: "We have updated:",
        announce: "Announce the change on the home page",
        remove: "Remove the notice from the home page",
        active: (date: string) => `Announced on the home page until ${date}.`,
    },
}

const FOCUS_RING = "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"

export interface LegalNotice {
    code: string
    title: string
}

/** Home: textos legales que han cambiado hace poco. Nada si no hay */
export const LegalNoticeBanner = ({ notices, lang }: { notices: LegalNotice[], lang: Lang }) => {
    if (!notices.length) return null

    return (
        <aside className="mb-4 flex flex-wrap items-center gap-x-3 gap-y-1 rounded-xl bg-mizume-fourthary px-4 py-3 text-sm text-mizume-fourthary-foreground">
            <Megaphone className="size-icon-lg shrink-0" aria-hidden="true" />
            <span className="font-bold">{TEXT[lang].changed}</span>
            {notices.map(({ code, title }) => (
                <HelpLink key={code} href={route("legality.show", code)} className={`rounded font-semibold underline underline-offset-2 hover-tint ${FOCUS_RING}`}>{title}</HelpLink>
            ))}
        </aside>
    )
}

/** Página legal, solo administradores: poner o quitar el aviso. `until`: "Y-m-d", null si no hay */
/**
 * Backoffice (lista de contenido legal): el mismo aviso como megáfono junto al lápiz.
 * Encendido (amarillo) mientras dura; pulsarlo lo pone o lo quita.
 */
export const LegalAnnounceIconButton = ({ postId, title, until, lang }: { postId: number, title: string, until: string | null, lang: Lang }) => {
    const [processing, setProcessing] = useState(false)
    const T = TEXT[lang]
    const label = `${until ? T.remove : T.announce}: ${title}`
    const hint = until ? `${label}. ${T.active(new Date(`${until}T00:00`).toLocaleDateString(lang, { dateStyle: "long" }))}` : label

    const toggle = () => router.put(route("site-pages.announce", postId), { announce: until === null }, {
        preserveScroll: true,
        onStart: () => setProcessing(true),
        onFinish: () => setProcessing(false),
    })

    return (
        <button
            type="button"
            onClick={toggle}
            disabled={processing}
            aria-label={label}
            aria-pressed={until !== null}
            title={hint}
            className={`flex w-11 shrink-0 items-center justify-center rounded-xl border border-border transition-colors cursor-pointer disabled:cursor-wait disabled:opacity-60 ${FOCUS_RING} ${until
                ? "bg-mizume-tertiary text-mizume-tertiary-foreground hover-tint"
                : "bg-mizume-fourthary text-mizume-fourthary-foreground hover-tint [--tint:10%]"}`}
        >
            <Megaphone className="size-icon" aria-hidden="true" />
        </button>
    )
}

export const LegalAnnounceButton = ({ postId, until, lang }: { postId: number, until: string | null, lang: Lang }) => {
    const [processing, setProcessing] = useState(false)
    const T = TEXT[lang]

    const toggle = () => router.put(route("site-pages.announce", postId), { announce: until === null }, {
        preserveScroll: true,
        onStart: () => setProcessing(true),
        onFinish: () => setProcessing(false),
    })

    return (
        <div className="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-mizume-fourthary px-4 py-3 text-sm text-mizume-fourthary-foreground">
            <span role="status">{until && T.active(new Date(`${until}T00:00`).toLocaleDateString(lang, { dateStyle: "long" }))}</span>
            <button
                type="button"
                onClick={toggle}
                disabled={processing}
                className={`min-h-control inline-flex items-center gap-2 rounded-md bg-mizume-tertiary px-4 font-bold text-mizume-tertiary-foreground cursor-pointer hover-tint disabled:cursor-wait disabled:opacity-60 ${FOCUS_RING}`}
            >
                <Megaphone className="size-icon" aria-hidden="true" />
                {until ? T.remove : T.announce}
            </button>
        </div>
    )
}
