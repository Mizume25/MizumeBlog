/**
 * @fileoverview Aviso de contenido que ningún administrador ha revisado todavía (fichas, etiquetas e imágenes)
 */

import { cn } from "@/lib/utils"
import { useLangStore } from "@/store/lang-store"
import { ShieldAlert } from "lucide-react"

const TEXT = {
    es: {
        short: "Sin moderar",
        full: "Contenido sin moderar: puede contener errores.",
    },
    en: {
        short: "Unmoderated",
        full: "Unmoderated content: it may contain errors.",
    },
}

interface UnmoderatedNoticeProps {
    /** Solo «Sin moderar» (tarjetas y listas); la frase completa la leen los lectores de pantalla */
    compact?: boolean
    className?: string
}

/** Siempre icono + texto: el aviso no depende solo del color */
export default function UnmoderatedNotice({ compact = false, className }: UnmoderatedNoticeProps) {
    const T = TEXT[useLangStore((l) => l.lang)]

    if (compact) {
        return (
            <span title={T.full} className={cn("inline-flex w-fit shrink-0 items-center gap-1 rounded-full border border-btn-warning/50 bg-black/70 px-2 py-0.5 text-xs font-bold not-italic text-white", className)}>
                <ShieldAlert className="size-icon-sm" aria-hidden="true" />
                <span aria-hidden="true">{T.short}</span>
                <span className="sr-only">{T.full}</span>
            </span>
        )
    }

    return (
        <p className={cn("flex w-fit max-w-full items-center gap-2 rounded-lg border border-btn-warning/60 bg-black/40 px-3 py-1.5 text-sm text-white", className)}>
            <ShieldAlert className="size-icon shrink-0 text-btn-warning" aria-hidden="true" />
            {T.full}
        </p>
    )
}
