/**
 * @fileoverview Lógica del diálogo «Buscar en Hardcover»: Buscar → Elegir → Confirmar → Añadir.
 *
 * Cada paso es un clic: nunca se llama a la API al escribir ni al abrir el diálogo (hardcover.md, punto 5).
 * Buscar y Elegir piden JSON; Añadir es un envío de Inertia que redirige a la edición de la obra creada.
 */

import { CATEGORY_VALUE, MEDIUM_BY_CATEGORY } from "@/constants/work-form-constants"
import useConsentTerms from "@/hooks/custom/forms/use-consent-terms"
import { applyServerErrors } from "@/lib/form-errors"
import { ApiError, apiFetch } from "@/types/api"
import { ExternalImportInput, ExternalImportOutput, ExternalImportSchema } from "@/types/schemas"
import { ExternalImportStep, ExternalSearchResult, ExternalWorkPreview } from "@/types/custom/external-import-types"
import { handleRequest } from "@/types/request"
import { Medium } from "@/types/definitions"
import { useCallback, useState } from "react"
import { useForm } from "react-hook-form"

/** Mensajes de error ya traducidos que el hook necesita (EXTERNAL_IMPORT_CONSTANTS[lang].errors) */
interface ImportErrors {
    generic: string
    throttled: string
}

/** Mensaje para el editor: el del servidor (503, 404…) o uno propio si no lo trae */
const messageOf = (error: unknown, T: ImportErrors): string => {
    if (error instanceof ApiError) {
        if (error.status === 429) return T.throttled
        return error.message || T.generic
    }
    return T.generic
}

/** Primer medio de la categoría si el actual no le pertenece (el select solo ofrece los suyos) */
export const mediumFor = (category: CATEGORY_VALUE, medium?: Medium | null): Medium => {
    const allowed: readonly Medium[] = MEDIUM_BY_CATEGORY[category]
    return medium && allowed.includes(medium) ? medium : allowed[0]
}

export default function useExternalImport(T: ImportErrors) {
    const [step, setStep] = useState<ExternalImportStep>("search")

    // --- Buscar ---
    const [search, setSearch] = useState("")
    /** null = aún no se ha buscado (se enseña la ayuda, no «sin resultados») */
    const [results, setResults] = useState<ExternalSearchResult[] | null>(null)
    const [searching, setSearching] = useState(false)

    // --- Elegir ---
    const [choosing, setChoosing] = useState<number | null>(null)
    const [preview, setPreview] = useState<ExternalWorkPreview | null>(null)

    const [error, setError] = useState<string | null>(null)

    // --- Confirmar ---
    const [processing, setProcessing] = useState(false)
    const { terms, resolver } = useConsentTerms(ExternalImportSchema)
    const form = useForm<ExternalImportInput, unknown, ExternalImportOutput>({ resolver })

    const onSearch = useCallback(async () => {
        const text = search.trim()
        if (text.length < 2 || searching) return

        setSearching(true)
        setError(null)

        try {
            const data = await apiFetch(route("panel.hardcover.search", { search: text }))
            setResults(data.results)
        } catch (e) {
            setError(messageOf(e, T))
        } finally {
            setSearching(false)
        }
    }, [search, searching, T])

    const onChoose = useCallback(async (id: number) => {
        if (choosing !== null) return

        setChoosing(id)
        setError(null)

        try {
            const data = await apiFetch(route("panel.hardcover.show", id))
            const work: ExternalWorkPreview = data.work
            const category: CATEGORY_VALUE = work.category ?? "literatura"

            setPreview(work)
            form.reset({
                id,
                category,
                medium: mediumFor(category, work.medium),
                confirm_duplicate: false,
                accept_terms: [],
            })
            setStep("confirm")
        } catch (e) {
            setError(messageOf(e, T))
        } finally {
            setChoosing(null)
        }
    }, [choosing, form, T])

    /** Vuelve a los resultados sin perderlos: no se repite la búsqueda */
    const onBack = useCallback(() => {
        setStep("search")
        setPreview(null)
        setError(null)
    }, [])

    const onImport = useCallback((data: ExternalImportOutput) => {
        if (processing) return

        setError(null)

        handleRequest("store", route("panel.hardcover.import"), data, {
            onStart: () => setProcessing(true),
            // 422: cada mensaje a su campo; el de `id` (Hardcover caído, libro que ya no existe) va arriba
            onError: (errors) => {
                if (errors.id) setError(errors.id)
                applyServerErrors(errors, form.setError)
            },
            onFinish: () => setProcessing(false),
        })
    }, [processing, form])

    /** Al cerrar el diálogo se empieza de cero la próxima vez, salvo el texto buscado */
    const reset = useCallback(() => {
        setStep("search")
        setPreview(null)
        setError(null)
    }, [])

    return {
        step,
        search: { value: search, setValue: setSearch, results, searching, onSearch },
        choose: { choosing, onChoose },
        confirm: { preview, form, terms, processing, onBack, onImport: form.handleSubmit(onImport) },
        error,
        reset,
    }
}
