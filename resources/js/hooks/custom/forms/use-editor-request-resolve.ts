/**
 * @fileoverview Aceptar o rechazar una solicitud de editor desde la pestaña del backoffice
 */

import { confirmAction } from "@/types";
import { handleRequest } from "@/types/request";
import { useCallback, useState } from "react";

/**
 * - `reply` / `setReply`: respuesta para el usuario (obligatoria al rechazar: lo valida el servidor).
 * - `resolve`: PUT a `panel.backoffice.requests.resolve`, tras confirmar.
 */
export default function useEditorRequestResolve(id: number) {
    const [reply, setReply] = useState("")
    const [error, setError] = useState<string | null>(null)
    const [processing, setProcessing] = useState(false)

    const resolve = useCallback((accept: boolean, confirm: { title: string, text: string, ok: string, cancel: string }) => {
        if (processing) return

        confirmAction(confirm.title, confirm.text, { confirm: confirm.ok, cancel: confirm.cancel }, () =>
            handleRequest('update', route('panel.backoffice.requests.resolve', id), { accept, reply }, {
                preserveScroll: true,
                onStart: () => { setProcessing(true); setError(null) },
                onError: (errors) => setError(errors.reply ?? null),
                onFinish: () => setProcessing(false),
            })
        )
    }, [id, reply, processing])

    return { reply, setReply, error, processing, resolve }
}
