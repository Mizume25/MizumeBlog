/**
 * @fileoverview Lógica del diálogo «Importar CSV»: Subir → Revisar (JSON) → Crear.
 *
 * Revisar envía el archivo y recibe lo que se creará, sin escribir nada. Crear solo manda el token de esa
 * revisión: el servidor crea lo que ya validó y redirige a subir las imágenes (panel.works.images).
 */

import useConsentTerms from "@/hooks/custom/forms/use-consent-terms"
import { applyServerErrors } from "@/lib/form-errors"
import { ApiError, apiFetch } from "@/types/api"
import { CsvImportStep, CsvPreview } from "@/types/custom/work-csv-types"
import { handleRequest } from "@/types/request"
import { WorkCsvImportInput, WorkCsvImportOutput, WorkCsvImportSchema } from "@/types/schemas"
import { useCallback, useState } from "react"
import { useForm } from "react-hook-form"

interface CsvErrors {
    generic: string
    throttled: string
}

/** El del servidor (422 del archivo) o uno propio */
const messageOf = (error: unknown, T: CsvErrors): string => {
    if (error instanceof ApiError) {
        if (error.status === 429) return T.throttled
        return Object.values(error.errors ?? {})[0] ?? error.message ?? T.generic
    }
    return T.generic
}

export default function useWorkCsv(T: CsvErrors) {
    const [step, setStep] = useState<CsvImportStep>("upload")
    const [file, setFile] = useState<File | null>(null)
    const [reading, setReading] = useState(false)
    const [preview, setPreview] = useState<CsvPreview | null>(null)
    const [error, setError] = useState<string | null>(null)
    const [processing, setProcessing] = useState(false)

    const { terms, resolver } = useConsentTerms(WorkCsvImportSchema)
    const form = useForm<WorkCsvImportInput, unknown, WorkCsvImportOutput>({ resolver })

    const onPreview = useCallback(async () => {
        if (!file || reading) return

        setReading(true)
        setError(null)

        const body = new FormData()
        body.append("file", file)

        try {
            const data: CsvPreview = await apiFetch(route("panel.works.import.preview"), { method: "POST", body })
            setPreview(data)
            if (data.error) setError(data.error)
            form.reset({ token: data.token ?? undefined, confirm_duplicate: false, accept_terms: [] })
            setStep("preview")
        } catch (e) {
            setError(messageOf(e, T))
        } finally {
            setReading(false)
        }
    }, [file, reading, form, T])

    /** Vuelve a elegir archivo: la revisión anterior ya no vale */
    const onBack = useCallback(() => {
        setStep("upload")
        setPreview(null)
        setError(null)
    }, [])

    const onImport = useCallback((data: WorkCsvImportOutput) => {
        if (processing) return

        setError(null)

        handleRequest("store", route("panel.works.import"), data, {
            onStart: () => setProcessing(true),
            // Token caducado: arriba; confirm_duplicate y condiciones: en su casilla
            onError: (errors) => {
                if (errors.token) setError(errors.token)
                applyServerErrors(errors, form.setError)
            },
            onFinish: () => setProcessing(false),
        })
    }, [processing, form])

    return {
        step,
        upload: { file, setFile, reading, onPreview },
        confirm: { preview, form, terms, processing, onBack, onImport: form.handleSubmit(onImport) },
        error,
    }
}
