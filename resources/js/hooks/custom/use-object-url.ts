/**
 * @fileoverview URL temporal (blob:) para previsualizar un archivo local sin subirlo
 */

import { useEffect, useState } from "react";

/** Se libera al cambiar de archivo o al desmontar: no quedan blobs en memoria */
export default function useObjectUrl(file: File | null): string | null {
    const [url, setUrl] = useState<string | null>(null)

    useEffect(() => {
        if (!file) {
            setUrl(null)
            return
        }

        const next = URL.createObjectURL(file)
        setUrl(next)

        return () => URL.revokeObjectURL(next)
    }, [file])

    return url
}
