/**
 * @fileoverview Borrado de una ficha (obra, autor) desde su formulario de edición
 */

import { confirmDelete } from "@/types";
import { handleRequest } from "@/types/request";
import { useCallback, useState } from "react";

/**
 * - `deleting`: petición en curso; deshabilita el botón (evita doble envío).
 * - `handleDelete`: DELETE (spoof `_method`) a `url`, tras confirmar con `confirmDelete`.
 *
 * Si se borra, el servidor lleva al listado; si no se puede (tiene posts), vuelve aquí con el motivo.
 *
 * @param url URL de borrado: route('panel.works.destroy', slug) / route('panel.authors.destroy', slug)
 */
export default function useEntityDelete(url: string) {
    const [deleting, setDeleting] = useState(false);

    /**
     * @param title Título del aviso de confirmación (idioma activo)
     * @param text Texto del aviso de confirmación (idioma activo)
     */
    const handleDelete = useCallback((title: string, text: string) => {
        if (deleting) return;

        confirmDelete(title, text, () =>
            handleRequest('destroy', url, {}, {
                onStart: () => setDeleting(true),
                onFinish: () => setDeleting(false),
            })
        );
    }, [deleting, url]);

    return { deleting, handleDelete };
}
