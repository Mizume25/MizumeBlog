import MarkdownService from "@/services/MarkdownService"
import { PostBuild } from "@/types/definitions"
import { useMemo, useState } from "react"
import { useIsMobile } from "@/hooks/use-mobile"

/** Encabezados del lector */
const HEADINGS = ["h2", "h3", "h4", "h5", "h6"].map((h) => `[data-post-content] ${h}`).join(",")

/**
 * Lectura del post: por secciones en escritorio; en móvil, todo el contenido en cascada.
 * La página se monta de nuevo con cada post, así que la sección siempre empieza en 0.
 */
export default function usePostSections(build: PostBuild) {

    /** Servicio de markdown: se crea una vez por build */
    const markdown = useMemo(() => new MarkdownService(build.content, build.index), [build])

    const isMobile = useIsMobile()

    const [selected, setSection] = useState(0)

    /** Sección actual (base 0). Limitada: al guardar, el post puede quedarse con menos secciones */
    const section = Math.min(selected, Math.max(markdown.total() - 1, 0))

    /** Dirección del último cambio: 1 = avanza (entra por la derecha), -1 = vuelve (entra por la izquierda) */
    const [direction, setDirection] = useState<1 | -1>(1)

    /** Cambia de sección guardando hacia dónde se mueve */
    const changeSection = (next: number) => {
        if (next === section) return
        setDirection(next > section ? 1 : -1)
        setSection(next)
    }

    /** Clic en un nodo del índice: salta a su sección ## o, en cascada, baja hasta su encabezado */
    const onIndex = (id: string) => {
        if (!isMobile) return changeSection(markdown.sectionOf(id))

        const headings = Array.from(document.querySelectorAll<HTMLElement>(HEADINGS))
        markdown.headingOf(id, headings)?.scrollIntoView({ block: "start" })
    }

    return {
        /** Contenido en cascada: sin selector de secciones ni barra de progreso */
        isMobile,
        section,
        setSection: changeSection,
        direction,
        onIndex,
        /** Total de secciones del post */
        totalSections: markdown.total(),
        /** Markdown a renderizar: la sección actual o, en móvil, todas */
        body: isMobile ? markdown.all() : markdown.section(section),
    }
}
