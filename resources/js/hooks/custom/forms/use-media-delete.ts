/**
 * @fileoverview Borrado de una imagen desde la mediateca del taller
 */

import { confirmDelete } from "@/types";
import { handleRequest } from "@/types/request";
import { useCallback, useState } from "react";

/**
 * - `processing`: petición en curso; deshabilita el botón (evita doble envío).
 * - `handleDelete`: DELETE (spoof `_method`) a `panel.media.destroy`, tras confirmar con `confirmDelete`.
 *
 * Vuelve a la misma página (back()) con los filtros de la URL: la imagen desaparece de la rejilla.
 */
export default function useMediaDelete() {
    const [processing, setProcessing] = useState(false);

    /**
     * @param mediaId Id de la imagen (route model binding de `{media}`)
     * @param title Título del aviso de confirmación (idioma activo)
     * @param text Texto del aviso de confirmación (idioma activo)
     */
    const handleDelete = useCallback((mediaId: number, title: string, text: string) => {
        if (processing) return;

        confirmDelete(title, text, () =>
            handleRequest('destroy', route('panel.media.destroy', mediaId), {}, {
                preserveState: true,
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
            })
        );
    }, [processing]);

    return { processing, handleDelete };
}
