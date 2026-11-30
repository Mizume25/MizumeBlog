/**
 * @fileoverview Lógica del diálogo de imágenes del editor de posts.
 *
 * Usa apiFetch y no el router de Inertia: una visita recargaría las props de la página
 * y se perdería lo que el usuario ha escrito en el post.
 */

import { MediaFormHandler } from "@/core/forms/media-form";
import { useMediaFilters } from "@/hooks/custom/user-medialibrary";
import { CreateMediaOutput } from "@/types";
import { ApiError, apiFetch } from "@/types/api";
import { Media, Paginated, Work } from "@/types/definitions";
import { useEffect, useRef, useState } from "react";

interface LibraryResponse {
    paginated: Paginated<Media>
    works: Pick<Work, "id" | "title">[]
}

/** Mediateca dentro del diálogo: mismos filtros que la página, sin cambiar de URL */
export function usePostMediaLibrary() {
    const { fields, params, clear } = useMediaFilters()

    /** Búsqueda en curso: solo cambia al aplicar, resetear o cambiar de página (no al escribir) */
    const [query, setQuery] = useState<{ params: typeof params, page: number }>({ params, page: 1 })

    const [library, setLibrary] = useState<LibraryResponse | null>(null)
    const [loading, setLoading] = useState(true)
    const [failed, setFailed] = useState(false)

    useEffect(() => {
        // Al cambiar la búsqueda o cerrar el diálogo, se descarta la respuesta anterior
        const controller = new AbortController()
        const { signal } = controller

        setLoading(true)
        setFailed(false)

        apiFetch(route("panel.media.library", { ...query.params, page: query.page }), { signal })
            .then((data: LibraryResponse) => { if (!signal.aborted) setLibrary(data) })
            .catch(() => { if (!signal.aborted) setFailed(true) })
            .finally(() => { if (!signal.aborted) setLoading(false) })

        return () => controller.abort()
    }, [query])

    return {
        filters: {
            ...fields,
            onFilter: () => setQuery({ params, page: 1 }),
            onReset: () => {
                clear()
                setQuery({ params: {}, page: 1 })
            },
        },
        library,
        loading,
        failed,
        setPage: (page: number) => setQuery((q) => ({ ...q, page })),
        /** Objeto nuevo: vuelve a lanzar la misma búsqueda */
        retry: () => setQuery((q) => ({ ...q })),
    }
}

interface PostMediaUploadOptions {
    /** POST a la galería del post */
    url: string
    /** Avisa al diálogo: no se puede cerrar mientras se sube */
    onProcessing: (processing: boolean) => void
    onUploaded: (media: Media) => void
}

/** Subida a la galería del post. Los errores de cada campo se muestran en MediaForm */
export function usePostMediaUpload({ url, onProcessing, onUploaded }: PostMediaUploadOptions) {
    const formRef = useRef<MediaFormHandler>(null)
    const [failed, setFailed] = useState(false)

    const handleUpload = async (data: CreateMediaOutput) => {
        const form = new FormData()
        if (data.image) form.append("image", data.image)
        form.append("name", data.name ?? "")
        form.append("alt[es]", data.alt?.es ?? "")
        form.append("alt[en]", data.alt?.en ?? "")
        form.append("credit[artist]", data.credit.artist ?? "")
        form.append("credit[social]", data.credit.social ?? "")

        setFailed(false)
        onProcessing(true)

        try {
            const { media }: { media: Media } = await apiFetch(url, { method: "POST", body: form })
            onUploaded(media)
        } catch (error) {
            if (error instanceof ApiError && error.errors) formRef.current?.setServerErrors(error.errors)
            else setFailed(true)
        } finally {
            onProcessing(false)
        }
    }

    return { formRef, failed, handleUpload }
}
