/**
 * @fileoverview Borradores y guardado del editor de posts (página works/show/post)
 */

import { DATA_WORK_SHOW_TYPE } from "@/constants/work-show-constants"
import { ApiError, apiFetch } from "@/types/api"
import { PostSource } from "@/types/definitions"
import { router } from "@inertiajs/react"
import { useCallback, useEffect, useMemo, useRef, useState } from "react"
import { toast } from "sonner"

interface Draft {
    content: string
    /** Último contenido guardado: si es distinto de content, hay cambios sin guardar */
    saved: string
    /** Versión del archivo en la que se basa el borrador; el servidor rechaza las antiguas (409) */
    version: string
}

type EditorTexts = DATA_WORK_SHOW_TYPE["editor"]

const errorMessage = (error: unknown, T: EditorTexts): string => {
    if (!(error instanceof ApiError)) return T.errors.generic
    if (error.status === 409) return T.errors.conflict
    if (error.status === 401 || error.status === 419) return T.errors.session
    // 422: el mensaje ya llega traducido
    return Object.values(error.errors ?? {})[0] ?? T.errors.generic
}

/**
 * - Un borrador por idioma: al cambiar de idioma y volver no se pierde lo escrito.
 * - El borrador manda sobre `source`: recargar las props no pisa lo que se está escribiendo
 *   ni actualiza su versión (si no, se podría sobrescribir un cambio hecho en otra pestaña).
 * - Guarda con apiFetch: se puede seguir escribiendo mientras tanto.
 *
 * @param source Contenido editable; null si el usuario no puede escribirlo
 * @param url    PUT del contenido
 */
export default function usePostEditor(source: PostSource | null, postId: number, url: string, T: EditorTexts) {

    const [drafts, setDrafts] = useState<Record<string, Draft>>({})
    const [saving, setSaving] = useState(false)

    /** Identifica el borrador; también es la key de PostEditor, que se monta de nuevo al cambiar */
    const key = `${postId}:${source?.locale ?? ""}`

    const initial = useMemo<Draft>(() => ({
        content: source?.content ?? "",
        saved: source?.content ?? "",
        version: source?.version ?? "",
    }), [source])

    const draft = drafts[key] ?? initial
    const dirty = draft.content !== draft.saved

    /** Cambios sin guardar en cualquier idioma del post */
    const pending = Object.values(drafts).some((d) => d.content !== d.saved)

    // Inertia reutiliza la página entre posts: los borradores del anterior ya no sirven
    useEffect(() => setDrafts({}), [postId])

    const setContent = useCallback((content: string) => {
        setDrafts((all) => ({ ...all, [key]: { ...(all[key] ?? initial), content } }))
    }, [key, initial])

    // Ref: `save` no cambia con cada tecla (el layout lo recibe en sus slots)
    const latest = useRef({ key, draft, locale: source?.locale })
    useEffect(() => { latest.current = { key, draft, locale: source?.locale } })

    const savingRef = useRef(false)
    const mounted = useRef(false)
    useEffect(() => {
        mounted.current = true
        return () => { mounted.current = false }
    }, [])

    const save = useCallback(async () => {
        const { key, draft, locale } = latest.current
        if (!locale || savingRef.current) return

        savingRef.current = true
        setSaving(true)

        try {
            // message: lang/{es,en}/entities.php › posts.content (T.saved solo si no llega)
            const { version, message }: { version: string, message?: string } = await apiFetch(url, {
                method: "PUT",
                body: JSON.stringify({ content: draft.content, locale, version: draft.version }),
            })

            // Solo cambia lo guardado: si se ha seguido escribiendo, esos cambios quedan pendientes
            setDrafts((all) => ({ ...all, [key]: { ...(all[key] ?? draft), saved: draft.content, version } }))
            toast.success(message ?? T.saved)

            // Las páginas precargadas tienen el contenido anterior
            router.flushAll()
            // Actualiza la lectura, el índice y la página del historial; el borrador no se toca
            // author (authors/show): al guardar un editor, su ficha pasa a «sin moderar»
            if (mounted.current) router.reload({ only: ["build", "source", "locales", "author", "flash"] })
        } catch (error) {
            toast.error(errorMessage(error, T))
        } finally {
            savingRef.current = false
            setSaving(false)
        }
    }, [url, T])

    // Con cambios sin guardar: pide confirmación al cerrar la pestaña o ir a otra página
    useEffect(() => {
        if (!pending) return

        const onUnload = (event: BeforeUnloadEvent) => event.preventDefault()
        window.addEventListener("beforeunload", onUnload)

        const off = router.on("before", (event) => {
            const { visit } = event.detail
            // Ni las precargas ni las recargas de esta página (p. ej. cambiar de idioma) pierden el borrador
            if (visit.prefetch || visit.url.pathname === window.location.pathname) return
            if (!window.confirm(T.leave)) event.preventDefault()
        })

        return () => {
            window.removeEventListener("beforeunload", onUnload)
            off()
        }
    }, [pending, T.leave])

    return {
        editorKey: key,
        content: draft.content,
        setContent,
        dirty,
        saving,
        save,
    }
}
