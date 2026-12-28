/**
 * @fileoverview Etiquetas ES ✓ / EN ✗: en qué idiomas tiene contenido un post (MarkdownService::locales)
 */

import { cn } from "@/lib/utils"
import { Lang } from "@/store/lang-store"
import { PostLocales } from "@/types/definitions"
import { Check, X } from "lucide-react"

const TEXT = {
    es: {
        label: "Idiomas del contenido",
        names: { es: "castellano", en: "inglés" },
        yes: "disponible",
        no: "sin versión",
    },
    en: {
        label: "Content languages",
        names: { es: "Spanish", en: "English" },
        yes: "available",
        no: "no version",
    },
} as const

interface LocaleBadgesProps {
    locales: PostLocales
    /** Idioma de la interfaz (textos para lectores de pantalla y tooltip) */
    lang: Lang
    className?: string
}

/** Una pastilla por idioma: opaca con ✓ si existe; atenuada y tachada con ✗ si falta */
export default function LocaleBadges({ locales, lang, className }: LocaleBadgesProps) {
    const T = TEXT[lang]

    return (
        <ul aria-label={T.label} className={cn("flex shrink-0 items-center gap-1", className)}>
            {(Object.keys(locales) as (keyof PostLocales)[]).map((code) => {
                const has = locales[code]
                const label = `${T.names[code]}: ${has ? T.yes : T.no}`

                return (
                    <li
                        key={code}
                        title={label}
                        className={cn(
                            "flex items-center gap-0.5 rounded-full border px-1.5 py-0.5 text-micro font-bold uppercase leading-none",
                            has
                                ? "border-btn-success bg-btn-success text-btn-success-foreground"
                                : "border-current/30 bg-transparent line-through",
                        )}
                    >
                        <span className="sr-only">{label}</span>
                        <span aria-hidden="true">{code}</span>
                        {has ? <Check className="size-icon-sm" strokeWidth={3} aria-hidden="true" /> : <X className="size-icon-sm" strokeWidth={3} aria-hidden="true" />}
                    </li>
                )
            })}
        </ul>
    )
}
