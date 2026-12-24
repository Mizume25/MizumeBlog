/**
 * @fileoverview «Ya lo he corregido»: el autor avisa de que ha hecho lo que se le pidió tras un reporte
 */

import { confirmAction } from "@/types"
import { handleRequest } from "@/types/request"
import { useState } from "react"

export default function useReportDone() {
    /** Reporte que se está enviando */
    const [sending, setSending] = useState<number | null>(null)

    const done = (id: number, text: { title: string, text: string, ok: string, cancel: string }) =>
        confirmAction(text.title, text.text, { confirm: text.ok, cancel: text.cancel }, () =>
            handleRequest("update", route("panel.workshop.reports.done", id), {}, {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setSending(id),
                onFinish: () => setSending(null),
            }))

    return { sending, done }
}
