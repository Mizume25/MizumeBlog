/**
 * @fileoverview Cierre de un reporte (fundado / rechazado) desde su ficha del backoffice
 */

import type { ReportOutcomeType } from "@/constants/reports-constants";
import { confirmAction } from "@/types";
import { handleRequest } from "@/types/request";
import { useCallback, useState } from "react";

type Decision = "resolve" | "reject"

/**
 * Igual que useClaimResolve: notas internas (obligatorias al rechazar, lo valida el servidor), errores del
 * servidor, petición en curso y `close`, que hace PUT a `panel.backoffice.reports.{resolve|reject}` tras confirmar.
 *
 * El resultado y el mensaje para el autor solo viajan al darlo por fundado.
 */
export default function useReportResolve(reportId: number) {
    const [notes, setNotes] = useState("")
    const [outcome, setOutcome] = useState<ReportOutcomeType | null>(null)
    const [authorMessage, setAuthorMessage] = useState("")
    const [errors, setErrors] = useState<Record<string, string>>({})
    const [processing, setProcessing] = useState(false)

    const close = useCallback((decision: Decision, confirm: { title: string, text: string, ok: string, cancel: string }) => {
        if (processing) return;

        confirmAction(confirm.title, confirm.text, { confirm: confirm.ok, cancel: confirm.cancel }, () =>
            handleRequest('update', route(`panel.backoffice.reports.${decision}`, reportId), decision === "resolve" ? { notes, outcome, author_message: authorMessage } : { notes }, {
                preserveScroll: true,
                onStart: () => { setProcessing(true); setErrors({}) },
                onError: (serverErrors) => setErrors(serverErrors),
                onFinish: () => setProcessing(false),
            })
        );
    }, [reportId, notes, outcome, authorMessage, processing])

    return { notes, setNotes, outcome, setOutcome, authorMessage, setAuthorMessage, errors, processing, close }
}
