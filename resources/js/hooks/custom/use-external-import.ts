/**
 * @fileoverview Lógica del diálogo «Buscar obra» (Hardcover, AniList, VNDB): Buscar → Elegir → Confirmar → Añadir.
 *
 * Cada paso es un clic: nunca se llama a la API al escribir ni al abrir el diálogo.
 * Buscar y Elegir piden JSON; Añadir es un envío de Inertia que redirige a la edición de la obra creada.
 */

import { mediumsOf, SOURCE_RULES } from "@/constants/external-import-constants"
import { CATEGORY_VALUE } from "@/constants/work-form-constants"
import useConsentTerms from "@/hooks/custom/forms/use-consent-terms"
import { applyServerErrors } from "@/lib/form-errors"
import { ApiError, apiFetch } from "@/types/api"
import { ExternalImportInput, ExternalImportOutput, ExternalImportSchema } from "@/types/schemas"
import { ExternalId, ExternalImportStep, ExternalSearchResult, ExternalSource, ExternalWorkPreview } from "@/types/custom/external-import-types"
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

/** Primer medio que admite la fuente si el actual no es de los suyos (el select solo ofrece esos) */
export const mediumFor = (source: ExternalSource, category: CATEGORY_VALUE, medium?: Medium | null): Medium => {
    const allowed = mediumsOf(source, category)
    return medium && allowed.includes(medium) ? medium : allowed[0]
}

/** Siglas: sin espacios y con dos mayúsculas («AoT», «S;G») */
const isAbbreviation = (name: string) => name.length >= 2 && name.length <= 15 && !/\s/.test(name) && (name.match(/\p{Lu}/gu)?.length ?? 0) >= 2

/** Títulos alternativos que podrían ser el título en español: los del alfabeto latino que no son siglas */
export const titleOptions = (synonyms: string[]) => synonyms.filter((name) => name.length >= 2 && !isAbbreviation(name) && /^[\p{Script=Latin}\p{N}\p{P}\p{S}\p{Z}]+$/u.test(name))

export const abbreviationOptions = (synonyms: string[]) => synonyms.filter((name) => isAbbreviation(name) && /\p{Script=Latin}/u.test(name))

/** @param sources Fuentes encendidas (WorkController::create). Se empieza por la primera */
export default function useExternalImport(T: ImportErrors, sources: ExternalSource[]) {
    const [source, setSource] = useState<ExternalSource>(sources[0])
    const [step, setStep] = useState<ExternalImportStep>("search")

    // --- Buscar ---
    const [search, setSearch] = useState("")
    /** null = aún no se ha buscado (se enseña la ayuda, no «sin resultados») */
    const [results, setResults] = useState<ExternalSearchResult[] | null>(null)
    const [searching, setSearching] = useState(false)

    // --- Elegir ---
    const [choosing, setChoosing] = useState<ExternalId | null>(null)
    const [preview, setPreview] = useState<ExternalWorkPreview | null>(null)

    const [error, setError] = useState<string | null>(null)

    // --- Confirmar ---
    const [processing, setProcessing] = useState(false)
    const { terms, resolver } = useConsentTerms(ExternalImportSchema)
    const form = useForm<ExternalImportInput, unknown, ExternalImportOutput>({ resolver })

    /** Cambiar de fuente no busca: solo quita los resultados de la anterior */
    const onSource = useCallback((next: ExternalSource) => {
        setSource(next)
        setResults(null)
        setError(null)
    }, [])

    const onSearch = useCallback(async () => {
        const text = search.trim()
        if (text.length < 2 || searching) return

        setSearching(true)
        setError(null)

        try {
            const data = await apiFetch(route(`panel.${source}.search`, { search: text }))
            setResults(data.results)
        } catch (e) {
            setError(messageOf(e, T))
        } finally {
            setSearching(false)
        }
    }, [search, searching, source, T])

    const onChoose = useCallback(async (id: ExternalId) => {
        if (choosing !== null) return

        setChoosing(id)
        setError(null)

        try {
            const data = await apiFetch(route(`panel.${source}.show`, id))
            const work: ExternalWorkPreview = data.work
            const category: CATEGORY_VALUE = SOURCE_RULES[source].category ?? work.category ?? "literatura"

            setPreview(work)
            form.reset({
                id,
                category,
                medium: mediumFor(source, category, work.medium),
                title_es: "",
                abbreviation: "",
                confirm_duplicate: false,
                accept_terms: [],
            })
            setStep("confirm")
        } catch (e) {
            setError(messageOf(e, T))
        } finally {
            setChoosing(null)
        }
    }, [choosing, form, source, T])

    /** Vuelve a los resultados sin perderlos: no se repite la búsqueda */
    const onBack = useCallback(() => {
        setStep("search")
        setPreview(null)
        setError(null)
    }, [])

    const onImport = useCallback((data: ExternalImportOutput) => {
        if (processing) return

        setError(null)

        handleRequest("store", route(`panel.${source}.import`), data, {
            onStart: () => setProcessing(true),
            // 422: cada mensaje a su campo; el de `id` (fuente caída, obra que ya no existe) va arriba
            onError: (errors) => {
                if (errors.id) setError(errors.id)
                applyServerErrors(errors, form.setError)
            },
            onFinish: () => setProcessing(false),
        })
    }, [processing, form, source])

    return {
        step,
        source: { value: source, onSource, disabled: searching || choosing !== null },
        search: { value: search, setValue: setSearch, results, searching, onSearch },
        choose: { choosing, onChoose },
        confirm: { preview, form, terms, processing, onBack, onImport: form.handleSubmit(onImport) },
        error,
    }
}
