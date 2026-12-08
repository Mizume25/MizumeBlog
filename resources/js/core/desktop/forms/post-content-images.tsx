/**
 * @fileoverview Aviso de las imágenes que cita el .md elegido en el formulario del post.
 *
 * Mismo criterio que el servidor (PostImagesService ↔ MarkdownService::import): una imagen del
 * ordenador que no está en el gestor se quitará del contenido al guardar, porque en la web no existe.
 */

import { POST_GALLERY_TYPE } from "@/constants/post-gallery-constants";
import { imageRefs } from "@/services/PostImagesService";
import { GalleryItem } from "@/types/custom/post-gallery-types";
import { CircleCheck, TriangleAlert } from "lucide-react";
import { useEffect, useState } from "react";

interface PostContentImagesProps {
    T: POST_GALLERY_TYPE;
    /** .md elegido (watch('content')[0]) */
    file?: File;
    /** Imágenes del gestor (watch('images')) */
    items: GalleryItem[];
}

export function PostContentImages({ T, file, items }: PostContentImagesProps) {
    /** Texto del .md; null mientras se lee */
    const [text, setText] = useState<string | null>(null)

    useEffect(() => {
        setText(null)
        if (!file) return

        // Si se elige otro archivo antes de terminar, se descarta la lectura anterior
        let live = true
        file.text().then((t) => { if (live) setText(t) }).catch(() => { if (live) setText("") })
        return () => { live = false }
    }, [file])

    if (!file) return null
    if (text === null) return <p role="status" className="text-xs opacity-70">{T.md.reading}</p>

    // Las de la web (http, /ruta del sitio) no dependen del gestor
    const refs = imageRefs(text, items).filter((ref) => ref.state !== "web")
    if (refs.length === 0) return null

    const missing = refs.filter((ref) => ref.state === "missing")
    const linked = refs.filter((ref) => ref.state === "linked")

    return missing.length > 0 ? (
        <div role="alert" className="flex flex-col gap-2 rounded-xl bg-btn-warning px-4 py-3 text-sm text-btn-warning-foreground">
            <p className="flex flex-row items-start gap-2 font-bold">
                <TriangleAlert size={18} className="mt-0.5 shrink-0" aria-hidden="true" /> {T.md.missing(missing.length)}
            </p>
            <p>{T.md.missingHint}</p>
            <RefList label={T.md.missingList} refs={missing.map((r) => r.label)} />
            {linked.length > 0 && <RefList label={T.md.linkedList} refs={linked.map((r) => r.label)} />}
        </div>
    ) : (
        <p role="status" className="flex flex-row items-center gap-2 rounded-xl bg-btn-success px-4 py-3 text-sm font-bold text-btn-success-foreground">
            <CircleCheck size={18} className="shrink-0" aria-hidden="true" /> {T.md.linked(linked.length)}
        </p>
    )
}

const RefList = ({ label, refs }: { label: string, refs: string[] }) => (
    <div>
        <span className="text-xs font-bold uppercase">{label}</span>
        <ul className="mt-1 flex flex-row flex-wrap gap-1">
            {refs.map((ref) => (
                <li key={ref} className="max-w-full truncate rounded bg-black/10 px-2 py-0.5 font-mono text-xs" title={ref}>{ref}</li>
            ))}
        </ul>
    </div>
)
