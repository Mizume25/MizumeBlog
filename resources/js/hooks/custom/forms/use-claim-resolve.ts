/**
 * @fileoverview Resolución de una claim (aceptar / rechazar) desde su ficha del backoffice
 */

import { confirmAction } from "@/types";
import { handleRequest } from "@/types/request";
import { useCallback, useState } from "react";

type Decision = "approve" | "reject"

/**
 * - `notes` / `setNotes`: notas de resolución (obligatorias al rechazar: lo valida el servidor).
 * - `error`: mensaje del servidor para el campo notes (422).
 * - `processing`: petición en curso; deshabilita los botones (evita doble envío).
 * - `resolve`: PUT (spoof `_method`) a `panel.backoffice.claims.{approve|reject}`, tras confirmar.
 *
 * Vuelve a la misma ficha (back()): llega ya resuelta y el formulario deja de mostrarse.
 */
export default function useClaimResolve(claimId: number) {
    const [notes, setNotes] = useState("")
    const [error, setError] = useState<string | null>(null)
    const [processing, setProcessing] = useState(false)

    /**
     * @param confirm Textos del aviso de confirmación (idioma activo): título, texto y botones
     */
    const resolve = useCallback((decision: Decision, confirm: { title: string, text: string, ok: string, cancel: string }) => {
        if (processing) return;

        confirmAction(confirm.title, confirm.text, { confirm: confirm.ok, cancel: confirm.cancel }, () =>
            handleRequest('update', route(`panel.backoffice.claims.${decision}`, claimId), { notes }, {
                preserveScroll: true,
                onStart: () => { setProcessing(true); setError(null) },
                onError: (errors) => setError(errors.notes ?? null),
                onFinish: () => setProcessing(false),
            })
        );
    }, [claimId, notes, processing])

    return { notes, setNotes, error, processing, resolve }
}
