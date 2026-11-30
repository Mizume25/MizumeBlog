/**
 * @fileoverview Envío del formulario Media Edit
 */

import { MediaFormHandler } from "@/core/forms/media-form";
import { CreateMediaOutput } from "@/types";
import { handleRequest } from "@/types/request";
import { useCallback, useRef, useState } from "react";

/**
 * Conecta el formulario de edición con el servidor:
 * - `formRef`: acciones del formulario (errores del servidor).
 * - `processing`: petición en curso; deshabilita el botón de enviar.
 * - `handleUpdate`: recibe los datos ya validados y transformados por zod
 *   (CreateMediaOutput) y los envía como PUT (spoof `_method`) a `panel.media.update`.
 *
 * Los campos vacíos salen como undefined; en FormData, Inertia los envía como "" y Laravel
 * los recibe como null: null en un texto = borrarlo; null en `image` = mantener la actual.
 *
 * @param id Id de la imagen que se edita (route model binding de `{media}`)
 */
export default function useMediaEdit(id: number) {
    const formRef = useRef<MediaFormHandler>(null);
    const [processing, setProcessing] = useState(false);

    const handleUpdate = useCallback((data: CreateMediaOutput) => {
        // Evita un segundo envío si el primero sigue en curso
        if (processing) return;

        handleRequest('update', route('panel.media.update', id), data, {
            // Puede haber un File (imagen): siempre multipart; PUT va como POST + _method
            forceFormData: true,
            onStart: () => setProcessing(true),
            // 422 del FormRequest: cada mensaje va a su campo
            onError: (errors) => formRef.current?.setServerErrors(errors),
            // En edición no se resetea. Éxito, error o cancelación: siempre se libera el botón
            onFinish: () => setProcessing(false),
        });
    }, [processing, id]);

    return {
        formRef,
        processing,
        handleUpdate,
    }
}
