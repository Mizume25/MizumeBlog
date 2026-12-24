/**
 * @fileoverview Banear, levantar el baneo y borrar la cuenta de un usuario desde la tabla del backoffice
 */

import type { BanDays } from "@/constants/moderation-constants"
import { confirmAction } from "@/types"
import type { BackofficeUser } from "@/types/custom/backoffice-types"
import { handleRequest } from "@/types/request"
import { useState } from "react"

/** Solo la tabla y el aviso: la curación de la home conserva su estado */
const ONLY = ["users", "userFilter", "flash"]

/**
 * - `dialog`: qué diálogo está abierto. Al abrir uno se vacían sus campos y errores.
 * - `submitBan` / `submitDelete`: si el servidor devuelve errores, el diálogo sigue abierto con ellos.
 * - `unban`: pide confirmación, sin diálogo propio.
 */
export default function useUserModeration(user: BackofficeUser) {
    const [dialog, setDialog] = useState<"ban" | "delete" | null>(null)
    const [reason, setReason] = useState("")
    const [days, setDays] = useState<BanDays>(7)
    const [email, setEmail] = useState("")
    const [errors, setErrors] = useState<Record<string, string>>({})
    const [processing, setProcessing] = useState(false)

    const open = (next: "ban" | "delete") => {
        setReason("")
        setDays(7)
        setEmail("")
        setErrors({})
        setDialog(next)
    }

    const options = {
        only: ONLY,
        preserveState: true,
        preserveScroll: true,
        onStart: () => { setProcessing(true); setErrors({}) },
        onFinish: () => setProcessing(false),
        onSuccess: () => setDialog(null),
        onError: (serverErrors: Record<string, string>) => setErrors(serverErrors),
    }

    return {
        dialog, open, close: () => setDialog(null),
        reason, setReason, days, setDays, email, setEmail,
        errors, processing,
        submitBan: () => {
            if (!processing) handleRequest("update", route("panel.backoffice.users.ban", user.uuid), { reason, days }, options)
        },
        submitDelete: () => {
            if (!processing) handleRequest("destroy", route("panel.backoffice.users.destroy", user.uuid), { email }, options)
        },
        unban: (text: { title: string, text: string, ok: string, cancel: string }) =>
            confirmAction(text.title, text.text, { confirm: text.ok, cancel: text.cancel }, () =>
                handleRequest("destroy", route("panel.backoffice.users.unban", user.uuid), {}, options)),
    }
}
