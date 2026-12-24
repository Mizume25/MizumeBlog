/**
 * @fileoverview Retirar un post ajeno o volver a mostrarlo (fichas de reportes y reclamaciones del backoffice)
 */

import { confirmAction } from "@/types"
import { handleRequest } from "@/types/request"
import { useState } from "react"

export default function usePostModeration(id: number) {
    const [processing, setProcessing] = useState(false)

    const send = (action: "withdraw" | "republish", text: { title: string, text: string, ok: string, cancel: string }) =>
        confirmAction(text.title, text.text, { confirm: text.ok, cancel: text.cancel }, () =>
            handleRequest("update", route(`panel.backoffice.posts.${action}`, id), {}, {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
            }))

    return { processing, send }
}
