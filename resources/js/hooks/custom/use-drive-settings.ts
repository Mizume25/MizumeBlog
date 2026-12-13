/**
 * @fileoverview Lógica de settings/drive: guardar una copia, ver su progreso y desconectar
 */

import { DATA_DRIVE_TYPE, DRIVE_POLL_MS } from "@/constants/drive-constants"
import { confirmAction } from "@/types"
import type { DriveConnection } from "@/types/custom/drive-types"
import { handleRequest } from "@/types/request"
import { usePoll } from "@inertiajs/react"
import { useEffect, useState } from "react"

export default function useDriveSettings(connection: DriveConnection | null, T: DATA_DRIVE_TYPE) {
    const [processing, setProcessing] = useState(false)
    const running = connection?.status === "running"

    // Solo se consulta al servidor mientras hay una copia en marcha
    const { start, stop } = usePoll(DRIVE_POLL_MS, { only: ["connection"] }, { autoStart: false })

    useEffect(() => {
        if (!running) return

        start()
        return stop
        // start y stop cambian en cada render
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [running])

    const options = {
        preserveScroll: true,
        onStart: () => setProcessing(true),
        onFinish: () => setProcessing(false),
    }

    return {
        processing,
        running,
        backup: () => handleRequest("store", route("drive.backup"), {}, options),
        disconnect: () => confirmAction(
            T.disconnect.title,
            T.disconnect.text,
            { confirm: T.disconnect.confirm, cancel: T.disconnect.cancel },
            () => handleRequest("destroy", route("drive.destroy"), {}, options),
        ),
    }
}
