/**
 * @fileoverview Cierre de un reporte (fundado / rechazado) desde su ficha del backoffice
 */

import { confirmAction } from "@/types";
import { handleRequest } from "@/types/request";
import { useCallback, useState } from "react";

type Decision = "resolve" | "reject"

/**
 * Igual que useClaimResolve: notas (obligatorias al rechazar, lo valida el servidor), error del
 * servidor, petición en curso y `close`, que hace PUT a `panel.backoffice.reports.{resolve|reject}` tras confirmar.
 */
export default function useReportResolve(reportId: number) {
    const [notes, setNotes] = useState("")
    const [error, setError] = useState<string | null>(null)
    const [processing, setProcessing] = useState(false)

    const close = useCallback((decision: Decision, confirm: { title: string, text: string, ok: string, cancel: string }) => {
        if (processing) return;

        confirmAction(confirm.title, confirm.text, { confirm: confirm.ok, cancel: confirm.cancel }, () =>
            handleRequest('update', route(`panel.backoffice.reports.${decision}`, reportId), { notes }, {
                preserveScroll: true,
                onStart: () => { setProcessing(true); setError(null) },
                onError: (errors) => setError(errors.notes ?? null),
                onFinish: () => setProcessing(false),
            })
        );
    }, [reportId, notes, processing])

    return { notes, setNotes, error, processing, close }
}
