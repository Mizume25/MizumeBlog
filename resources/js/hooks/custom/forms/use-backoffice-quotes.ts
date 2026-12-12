/**
 * @fileoverview Diálogo de citas del backoffice: carga de la lista, selección y crear / editar / borrar
 */

import { QuoteRecord } from "@/types/custom/backoffice-types";
import { QuoteOutput } from "@/types/schemas";
import { handleRequest } from "@/types/request";
import { confirmDelete } from "@/utils";
import { router } from "@inertiajs/react";
import type { VisitOptions } from "@inertiajs/core";
import { useState } from "react";

/** Acciones que el formulario expone (vía ref) */
export interface QuoteFormHandler {
    resetForm: () => void;
    setServerErrors: (errors: Record<string, string>) => void;
}

/** Tras cada acción solo se recargan las citas y el aviso (la home y los usuarios no) */
const ONLY = ["quotes", "quoteCount", "flash"]

/**
 * - La lista (prop opcional `quotes`) se pide al abrir el diálogo, no al cargar la página.
 * - selectedId: null = formulario de nueva cita; un id = editar esa cita.
 * - Al crear, el formulario se vacía; al borrar la seleccionada, se vuelve a "nueva".
 */
export default function useBackofficeQuotes(quotes: QuoteRecord[] | undefined, form: React.RefObject<QuoteFormHandler | null>) {
    const [open, setOpen] = useState(false)
    const [loading, setLoading] = useState(false)
    const [processing, setProcessing] = useState(false)
    const [selectedId, setSelectedId] = useState<number | null>(null)

    const selected = quotes?.find((q) => q.id === selectedId) ?? null

    const onOpenChange = (next: boolean) => {
        setOpen(next)
        if (next && quotes === undefined) {
            router.reload({ only: ["quotes"], onStart: () => setLoading(true), onFinish: () => setLoading(false) })
        }
        if (!next) setSelectedId(null)
    }

    const visit = (options: Partial<VisitOptions> = {}): Partial<VisitOptions> => ({
        only: ONLY,
        preserveState: true,
        preserveScroll: true,
        onStart: () => setProcessing(true),
        onFinish: () => setProcessing(false),
        onError: (errors) => form.current?.setServerErrors(errors),
        ...options,
    })

    const onSubmit = (data: QuoteOutput) => {
        if (processing) return

        if (selectedId === null) {
            handleRequest("store", route("panel.backoffice.quotes.store"), data, visit({
                onSuccess: () => form.current?.resetForm(),
            }))
            return
        }

        handleRequest("update", route("panel.backoffice.quotes.update", selectedId), data, visit())
    }

    const onDelete = (title: string, text: string) => {
        if (processing || selectedId === null) return
        const id = selectedId

        confirmDelete(title, text, () =>
            handleRequest("destroy", route("panel.backoffice.quotes.destroy", id), {}, visit({
                onSuccess: () => setSelectedId(null),
            }))
        )
    }

    return { open, onOpenChange, loading, processing, selected, selectedId, setSelectedId, onSubmit, onDelete }
}
