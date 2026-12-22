/**
 * @fileoverview Bloques de las obras para mayores de 18:
 * - AdultNotice: aviso fijo de las listas (obras, autores) mientras la consulta está limitada
 * - AdultBadge: etiqueta «+18» de una obra
 * - AdultMeta: noindex y rating en las páginas de una obra para adultos
 */

import { DATA_ADULT_CONTENT } from "@/constants/adult-content-constants"
import { cn } from "@/lib/utils"
import { useLangStore } from "@/store/lang-store"
import { SharedData } from "@/types"
import { Head, Link, usePage } from "@inertiajs/react"
import { ShieldAlert } from "lucide-react"

const LINK = "inline-flex items-center rounded-lg px-3 py-1.5 text-sm font-semibold outline-none focus-visible:ring-2 focus-visible:ring-input-focus"

/**
 * Aviso de que la consulta está limitada. Siempre el mismo, haya o no algo oculto: así no delata si existe lo que se busca.
 * Nada si quien mira puede verlas o la función está apagada.
 */
export const AdultNotice = ({ className }: { className?: string }) => {
    const lang = useLangStore((l) => l.lang)
    const { adultAccess } = usePage<SharedData>().props

    if (adultAccess !== "minor" && adultAccess !== "guest" && adultAccess !== "missing") return null

    const DATA = DATA_ADULT_CONTENT[lang]

    return (
        <div role="status" className={cn("flex flex-col gap-3 rounded-xl border-2 border-item-border bg-card p-4 text-card-foreground sm:flex-row sm:items-center", className)}>
            <ShieldAlert aria-hidden className="size-6 shrink-0" />
            <p className="flex-1 text-sm">{DATA.notice[adultAccess]}</p>
            {adultAccess === "guest" && (
                <div className="flex flex-wrap gap-2">
                    <Link href={route("register")} className={cn(LINK, "bg-btn-success text-btn-success-foreground")}>{DATA.actions.register}</Link>
                    <Link href={route("login")} className={cn(LINK, "bg-btn-info text-btn-info-foreground")}>{DATA.actions.login}</Link>
                </div>
            )}
            {adultAccess === "missing" && (
                <Link href={route("profile.edit")} className={cn(LINK, "bg-btn-info text-btn-info-foreground")}>{DATA.actions.complete}</Link>
            )}
        </div>
    )
}

/** Etiqueta «+18». Solo la ve quien puede ver la obra */
export const AdultBadge = ({ className }: { className?: string }) => {
    const lang = useLangStore((l) => l.lang)
    const DATA = DATA_ADULT_CONTENT[lang]

    return (
        <span title={DATA.badgeLabel} aria-label={DATA.badgeLabel} className={cn("inline-flex items-center rounded-md bg-btn-danger px-2 py-0.5 text-xs font-bold text-btn-danger-foreground", className)}>
            {DATA.badge}
        </span>
    )
}

/** Que los buscadores no indexen la página de una obra para adultos */
export const AdultMeta = ({ adult }: { adult: boolean }) => adult ? (
    <Head>
        <meta head-key="robots" name="robots" content="noindex" />
        <meta head-key="rating" name="rating" content="adult" />
    </Head>
) : null
