/**
 * @fileoverview Papelera de la tabla de posts del taller: enviar un post o restaurarlo
 */

import { confirmDelete } from "@/types";
import { handleRequest } from "@/types/request";
import { useState } from "react";

/**
 * - `processing`: petición en curso; deshabilita el botón (evita doble envío).
 * - `trash`: pide confirmación. `restore`: sin ella, el post vuelve como estaba.
 *
 * Los dos vuelven a la misma página con los mismos filtros (back()).
 */
export default function usePostTrash(id: number) {
    const [processing, setProcessing] = useState(false)

    const options = {
        preserveScroll: true,
        preserveState: true,
        onStart: () => setProcessing(true),
        onFinish: () => setProcessing(false),
    }

    return {
        processing,
        trash: (title: string, text: string) =>
            confirmDelete(title, text, () => handleRequest("destroy", route("panel.posts.destroy", id), {}, options)),
        restore: () => handleRequest("update", route("panel.posts.restore", id), {}, options),
    }
}
