/**
 * @fileoverview Diálogo de edición de un usuario del backoffice: rol y cupo de destacados
 */

import type { UserRoleType } from "@/constants/backoffice-constants";
import type { BackofficeUser } from "@/types/custom/backoffice-types";
import { handleRequest } from "@/types/request";
import { useState } from "react";

/** Solo se recargan la tabla de usuarios y el aviso: la curación de la home conserva su estado */
const ONLY = ["users", "userFilter", "flash"]

/**
 * - Al abrir se reinician los valores con los del usuario (la tabla pudo cambiar entre aperturas).
 * - quota es texto para que el <input> admita estar vacío; se envía como número y el servidor valida (0..255).
 * - unban (casilla "Quitar el bloqueo") se reinicia al abrir y viaja al pulsar Guardar.
 * - Tras un error de validación el diálogo sigue abierto con los errores ({ role?, featured_quota? }).
 */
export default function useBackofficeUserEdit(user: BackofficeUser) {
    const [open, setOpen] = useState(false)
    const [role, setRole] = useState<UserRoleType>(user.role)
    const [quota, setQuota] = useState<string>(String(user.featured_quota))
    const [unban, setUnban] = useState(false)
    const [errors, setErrors] = useState<Record<string, string>>({})
    const [processing, setProcessing] = useState(false)

    const onOpenChange = (next: boolean) => {
        if (next) {
            setRole(user.role)
            setQuota(String(user.featured_quota))
            setUnban(false)
            setErrors({})
        }
        setOpen(next)
    }

    const onSubmit = () => {
        if (processing) return

        handleRequest("update", route("panel.backoffice.users.update", user.uuid), {
            role,
            featured_quota: quota.trim() === "" ? "" : Number(quota),
            // Solo se envía al pulsar Guardar y si está bloqueado
            ...(user.banned && unban ? { unban: true } : {}),
        }, {
            only: ONLY,
            preserveState: true,
            preserveScroll: true,
            onStart: () => { setProcessing(true); setErrors({}) },
            onFinish: () => setProcessing(false),
            onSuccess: () => setOpen(false),
            onError: (serverErrors) => setErrors(serverErrors),
        })
    }

    return { open, onOpenChange, role, setRole, quota, setQuota, unban, setUnban, errors, processing, onSubmit }
}
