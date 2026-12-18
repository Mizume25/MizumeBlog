/**
 * @fileoverview Imágenes de varias fichas: se eligen en local (con vista previa) y se guardan todas
 * con un solo «Aplicar cambios» (edit-then-apply). Una petición multipart: covers[id] y profiles[id].
 */

import { IMAGE_TYPES } from "@/lib/schema-messages"
import { ImageKind, StagedImage } from "@/types/custom/work-images-types"
import { handleRequest } from "@/types/request"
import { useCallback, useEffect, useRef, useState } from "react"

const MAX_BYTES = 5 * 1024 * 1024

/** "covers.12" → la tarjeta de esa obra */
export const imageKey = (kind: ImageKind, id: number) => `${kind}.${id}`

interface ImageErrors {
    invalid_type: string
    too_big: string
}

export default function useWorkImages(T: ImageErrors) {
    const [staged, setStaged] = useState<Record<string, StagedImage>>({})
    const [errors, setErrors] = useState<Record<string, string>>({})
    const [processing, setProcessing] = useState(false)

    // Las URL locales se liberan al cambiar o quitar una imagen y al salir de la página
    const urls = useRef(new Set<string>())
    useEffect(() => () => urls.current.forEach((url) => URL.revokeObjectURL(url)), [])

    const release = (image?: StagedImage) => {
        if (!image) return
        URL.revokeObjectURL(image.url)
        urls.current.delete(image.url)
    }

    /** Mismas reglas que el servidor: avisar antes de subir nada */
    const stage = useCallback((kind: ImageKind, id: number, file: File) => {
        const key = imageKey(kind, id)
        const error = !IMAGE_TYPES.includes(file.type) ? T.invalid_type : file.size > MAX_BYTES ? T.too_big : null

        setErrors((prev) => {
            const next = { ...prev }
            if (error) next[key] = error
            else delete next[key]
            return next
        })
        if (error) return

        const url = URL.createObjectURL(file)
        urls.current.add(url)
        setStaged((prev) => {
            release(prev[key])
            return { ...prev, [key]: { file, url } }
        })
    }, [T])

    const unstage = useCallback((kind: ImageKind, id: number) => {
        const key = imageKey(kind, id)
        setStaged((prev) => {
            release(prev[key])
            const next = { ...prev }
            delete next[key]
            return next
        })
        setErrors((prev) => {
            const next = { ...prev }
            delete next[key]
            return next
        })
    }, [])

    const discard = useCallback(() => {
        setStaged((prev) => {
            Object.values(prev).forEach(release)
            return {}
        })
        setErrors({})
    }, [])

    const apply = useCallback(() => {
        const entries = Object.entries(staged)
        if (processing || entries.length === 0) return

        const data = new FormData()
        entries.forEach(([key, image]) => {
            const [kind, id] = key.split(".")
            data.append(`${kind}[${id}]`, image.file)
        })

        handleRequest("store", route("panel.works.images.save"), data, {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            // Guardadas: la página vuelve con las imágenes nuevas; se suelta lo local
            onSuccess: () => discard(),
            onError: (serverErrors) => setErrors(serverErrors as Record<string, string>),
            onFinish: () => setProcessing(false),
        })
    }, [staged, processing, discard])

    return { staged, errors, processing, stage, unstage, discard, apply, count: Object.keys(staged).length }
}
