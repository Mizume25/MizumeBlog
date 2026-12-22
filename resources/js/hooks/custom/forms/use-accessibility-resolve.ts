/**
 * @fileoverview Aviso de accesibilidad multilenguaje: revisar ahora o marcarlo como revisado (vuelve a la misma página)
 */

import { handleRequest } from "@/types/request";
import { useCallback, useState } from "react";

export default function useAccessibilityResolve() {
    const [processing, setProcessing] = useState(false)

    const resolve = useCallback((id: number) => {
        if (processing) return

        handleRequest('update', route("panel.backoffice.accessibility.resolve", id), {}, {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
        })
    }, [processing])

    /** Lo mismo que php artisan accessibility:translations: crea o actualiza el aviso de hoy */
    const audit = useCallback(() => {
        if (processing) return

        handleRequest('store', route("panel.backoffice.accessibility.audit"), {}, {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
        })
    }, [processing])

    return { processing, resolve, audit }
}
