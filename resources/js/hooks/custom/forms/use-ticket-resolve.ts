/**
 * @fileoverview Resolver un ticket del backoffice: aceptarlo (desde la lista o su ficha) o restaurar lo borrado
 */

import { confirmAction } from "@/types";
import { handleRequest } from "@/types/request";
import { useCallback, useState } from "react";

/**
 * - `processing`: petición en curso; deshabilita los botones (evita doble envío).
 * - `approve`: sin confirmación, porque no cambia el contenido y permite resolver muchos seguidos.
 * - `restore`: con confirmación, porque la ficha vuelve a la web.
 * - `approveBatch`: una importación por CSV entera, sin confirmación como `approve`.
 *
 * Los dos vuelven a la misma página (back()).
 */
export default function useTicketResolve() {
    const [processing, setProcessing] = useState(false)

    const send = useCallback((decision: "approve" | "restore", id: number) =>
        handleRequest('update', route(`panel.backoffice.tickets.${decision}`, id), {}, {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
        }), [])

    const approve = useCallback((id: number) => {
        if (!processing) send("approve", id)
    }, [processing, send])

    const restore = useCallback((id: number, confirm: { title: string, text: string, ok: string, cancel: string }) => {
        if (processing) return

        confirmAction(confirm.title, confirm.text, { confirm: confirm.ok, cancel: confirm.cancel }, () => send("restore", id))
    }, [processing, send])

    const approveBatch = useCallback((batch: string) => {
        if (processing) return

        handleRequest('update', route("panel.backoffice.tickets.batch.approve", batch), {}, {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
        })
    }, [processing])

    return { processing, approve, restore, approveBatch }
}
