/**
 * @fileoverview Crear una copia de seguridad de la base de datos desde el backoffice (vuelve a la misma página)
 */

import { handleRequest } from "@/types/request";
import { useCallback, useState } from "react";

export default function useDatabaseBackup() {
    const [processing, setProcessing] = useState(false)

    const create = useCallback(() => {
        if (processing) return

        handleRequest('store', route("panel.backoffice.backups.store"), {}, {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
        })
    }, [processing])

    return { processing, create }
}
