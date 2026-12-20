/**
 * @fileoverview Borradores y guardado del editor de contenido (works/show/post, authors/show, legality, community).
 * Lo pinta PostEditorPanel.
 */

import { DATA_WORK_SHOW_TYPE } from "@/constants/work-show-constants"
import { draftKey, readDraft, removeDraft, StoredDraft, writeDraft } from "@/lib/post-drafts"
import { SharedData } from "@/types"
import { ApiError, apiFetch } from "@/types/api"
import { PostSource } from "@/types/definitions"
import { router, usePage } from "@inertiajs/react"
import { useCallback, useEffect, useLayoutEffect, useMemo, useRef, useState } from "react"
import { toast } from "sonner"

interface Draft {
    content: string
    /** Último contenido guardado: si es distinto de content, hay cambios sin guardar */
    saved: string
    /** Versión del archivo en la que se basa el borrador; el servidor rechaza las antiguas (409) */
    version: string
}

/** Lo que hay guardado en el servidor cuando el borrador se basa en una versión anterior */
interface Conflict {
    content: string
    version: string
}

interface SaveError {
    message: string
    /** Con conflicto no basta con reintentar: hay que elegir una de las dos versiones */
    conflict: Conflict | null
}

type EditorTexts = DATA_WORK_SHOW_TYPE["editor"]

/** Sin respuesta en este tiempo, el guardado se da por fallido */
const SAVE_TIMEOUT = 30_000

/** Espera tras la última tecla antes de escribir el borrador en el navegador */
const DRAFT_DELAY = 500

const errorMessage = (error: unknown, T: EditorTexts): string => {
    if (error instanceof DOMException && (error.name === "TimeoutError" || error.name === "AbortError")) return T.errors.timeout
    // fetch lanza TypeError si no llega al servidor
    if (error instanceof TypeError) return T.errors.offline
    if (!(error instanceof ApiError)) return T.errors.generic
    if (error.status === 409) return T.errors.conflict
    if (error.status === 401 || error.status === 419) return T.errors.session
    if (error.status === 413) return T.errors.size
    // 422: el mensaje ya llega traducido
    return Object.values(error.errors ?? {})[0] ?? T.errors.generic
}

/**
 * - Un borrador por idioma: al cambiar de idioma y volver no se pierde lo escrito.
 * - Copia de cada borrador en el navegador (lib/post-drafts). Al volver se ofrece recuperarla (`recovery`), nunca se carga sola.
 * - El borrador manda sobre `source`: recargar las props no pisa lo que se está escribiendo
 *   ni actualiza su versión (si no, se podría sobrescribir un cambio hecho en otra pestaña).
 * - Guarda con apiFetch: se puede seguir escribiendo mientras tanto.
 *
 * @param source Contenido editable; null si el usuario no puede escribirlo
 * @param url    PUT del contenido
 */
export default function usePostEditor(source: PostSource | null, postId: number, url: string, T: EditorTexts) {

    const userId = usePage<SharedData>().props.auth.user?.id ?? 0

    const [drafts, setDrafts] = useState<Record<string, Draft>>({})
    const [saving, setSaving] = useState(false)
    const [error, setError] = useState<SaveError | null>(null)
    const [recovery, setRecovery] = useState<StoredDraft | null>(null)
    const [savedAt, setSavedAt] = useState<Date | null>(null)
    /** El navegador no guarda borradores (lleno o bloqueado): se avisa en el editor */
    const [unstored, setUnstored] = useState(false)
    /** Cambia al sustituir el texto desde fuera del editor, que solo lee su valor al montarse */
    const [revision, setRevision] = useState(0)

    /** Identifica el borrador */
    const key = `${postId}:${source?.locale ?? ""}`
    const storeKey = draftKey(userId, postId, source?.locale ?? "")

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
    useEffect(() => {
        setDrafts({})
        setSavedAt(null)
    }, [postId])

    // Ref: `save` no cambia con cada tecla (el layout lo recibe en sus slots)
    const latest = useRef({ key, storeKey, draft, drafts, source })
    useEffect(() => { latest.current = { key, storeKey, draft, drafts, source } })

    // Al abrir un post o un idioma: ¿quedó un borrador distinto de lo guardado?
    useLayoutEffect(() => {
        const { drafts, source } = latest.current
        setError(null)
        setRecovery(null)
        if (!source || drafts[key]) return

        const stored = readDraft(storeKey)
        if (!stored) return
        if (stored.content === source.content) removeDraft(storeKey)
        else setRecovery(stored)
    }, [key, storeKey])

    const setContent = useCallback((content: string) => {
        setDrafts((all) => ({ ...all, [key]: { ...(all[key] ?? initial), content } }))
    }, [key, initial])

    /** Sustituye el texto del editor: recuperar un borrador o cargar otra versión */
    const replace = useCallback((content: string, version?: string) => {
        setDrafts((all) => {
            const current = all[key] ?? initial
            return { ...all, [key]: { ...current, content, version: version ?? current.version } }
        })
        setRevision((n) => n + 1)
    }, [key, initial])

    // --- Copia en el navegador ---

    const store = useCallback(() => {
        const { storeKey, draft, source } = latest.current
        if (!source || draft.content === draft.saved) return
        setUnstored(!writeDraft(storeKey, { content: draft.content, version: draft.version }))
    }, [])

    // recovery: mientras no se decida qué hacer con el borrador anterior, no se pisa
    useEffect(() => {
        if (recovery || !source || !drafts[key]) return

        if (!dirty) {
            removeDraft(storeKey)
            return
        }

        const timer = setTimeout(store, DRAFT_DELAY)
        return () => clearTimeout(timer)
    }, [draft.content, draft.version, dirty, recovery, storeKey, store]) // eslint-disable-line react-hooks/exhaustive-deps

    // El móvil puede descartar la pestaña al pasar a segundo plano: se guarda sin esperar
    useEffect(() => {
        const flush = () => { if (document.visibilityState === "hidden") store() }
        document.addEventListener("visibilitychange", flush)
        window.addEventListener("pagehide", store)

        return () => {
            store()
            document.removeEventListener("visibilitychange", flush)
            window.removeEventListener("pagehide", store)
        }
    }, [store])

    // --- Guardado ---

    const savingRef = useRef(false)
    const mounted = useRef(false)
    useEffect(() => {
        mounted.current = true
        return () => { mounted.current = false }
    }, [])

    /** @param version La que se sustituye, si no es la del borrador (quedarse con el propio texto en un conflicto) */
    const send = useCallback(async (version?: string) => {
        const { key, storeKey, draft, source } = latest.current
        if (!source || savingRef.current) return

        const base = version ?? draft.version
        const body = (confirmShort: boolean) => JSON.stringify({
            content: draft.content, locale: source.locale, version: base, ...(confirmShort && { confirm_short: true }),
        })

        if (source.max_bytes > 0 && new Blob([body(false)]).size > source.max_bytes) {
            setError({ message: T.errors.size, conflict: null })
            return
        }

        savingRef.current = true
        setSaving(true)
        setError(null)

        const put = (confirmShort = false): Promise<{ version: string, message?: string }> =>
            apiFetch(url, { method: "PUT", body: body(confirmShort), signal: AbortSignal.timeout(SAVE_TIMEOUT) })

        try {
            const response = await put().catch((error) => {
                // 428: mucho más corto que el guardado. Suele ser un fallo, así que se pregunta
                if (error instanceof ApiError && error.status === 428 && window.confirm(T.shorter)) return put(true)
                throw error
            })

            // Solo cambia lo guardado: si se ha seguido escribiendo, esos cambios quedan pendientes
            setDrafts((all) => ({ ...all, [key]: { ...(all[key] ?? draft), saved: draft.content, version: response.version } }))
            setSavedAt(new Date())
            if (latest.current.draft.content === draft.content) removeDraft(storeKey)
            // message: lang/{es,en}/entities.php › posts.content (T.saved solo si no llega)
            toast.success(response.message ?? T.saved)

            // Las páginas precargadas tienen el contenido anterior
            router.flushAll()
            // Actualiza la lectura, el índice y la página del historial; el borrador no se toca
            // author (authors/show): al guardar un editor, su ficha pasa a «sin moderar»
            if (mounted.current) router.reload({ only: ["build", "source", "locales", "author", "flash"] })
        } catch (error) {
            if (error instanceof ApiError && error.status === 428) return

            const current = error instanceof ApiError && error.status === 409 ? error.data?.current as Conflict | undefined : undefined
            setError({ message: errorMessage(error, T), conflict: current ?? null })
            store()
        } finally {
            savingRef.current = false
            setSaving(false)
        }
    }, [url, T, store])

    const save = useCallback(() => { void send() }, [send])

    /** Conflicto: se guarda el texto propio encima. El otro queda en las versiones anteriores */
    const keepMine = useCallback(() => {
        if (error?.conflict) void send(error.conflict.version)
    }, [error, send])

    /** Conflicto: se carga lo guardado y se descarta el texto propio */
    const takeSaved = useCallback(() => {
        if (!error?.conflict) return
        const { content, version } = error.conflict
        setDrafts((all) => ({ ...all, [key]: { content, saved: content, version } }))
        setRevision((n) => n + 1)
        setError(null)
    }, [error, key])

    const recover = useCallback(() => {
        if (!recovery) return
        // Con su versión: si el post ha cambiado desde entonces, al guardar saldrá el conflicto
        replace(recovery.content, recovery.version)
        setRecovery(null)
    }, [recovery, replace])

    const discard = useCallback(() => {
        removeDraft(storeKey)
        setRecovery(null)
    }, [storeKey])

    // Con cambios sin guardar: pide confirmación al cerrar la pestaña o ir a otra página
    useEffect(() => {
        if (!pending) return

        const onUnload = (event: BeforeUnloadEvent) => event.preventDefault()
        window.addEventListener("beforeunload", onUnload)

        const off = router.on("before", (event) => {
            const { visit } = event.detail
            // Ni las precargas ni las recargas de esta página (p. ej. cambiar de idioma) pierden el borrador.
            // Al cerrar sesión ya pregunta su botón (confirmLogout)
            if (visit.prefetch || visit.url.pathname === window.location.pathname || visit.url.pathname === "/logout") return
            if (!window.confirm(T.leave)) event.preventDefault()
        })

        return () => {
            window.removeEventListener("beforeunload", onUnload)
            off()
        }
    }, [pending, T.leave])

    return {
        /** key del editor: cada versión, y cada texto cargado desde fuera, monta el suyo */
        editorKey: `${key}:${revision}`,
        postId,
        content: draft.content,
        setContent,
        replace,
        dirty,
        saving,
        save,
        savedAt,
        error,
        dismissError: () => setError(null),
        keepMine,
        takeSaved,
        recovery,
        recover,
        discard,
        unstored,
    }
}

export type PostEditorState = ReturnType<typeof usePostEditor>
