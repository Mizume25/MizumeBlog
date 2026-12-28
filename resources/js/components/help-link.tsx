/**
 * @fileoverview Enlace a unas normas o a un texto legal desde otra página. Se abre en otra pestaña: no se
 * pierde lo que se estaba escribiendo. Con un <a> normal: el Link de Inertia navegaría en la misma.
 */

import { useLangStore } from "@/store/lang-store"
import { AnchorHTMLAttributes } from "react"

const NEW_TAB = { es: "se abre en otra pestaña", en: "opens in a new tab" }

type HelpLinkProps = Omit<AnchorHTMLAttributes<HTMLAnchorElement>, "target" | "rel">

export default function HelpLink({ children, ...props }: HelpLinkProps) {
    const lang = useLangStore((l) => l.lang)

    return (
        <a {...props} target="_blank" rel="noopener noreferrer">
            {children}
            <span className="sr-only"> ({NEW_TAB[lang]})</span>
        </a>
    )
}
