/**
 * @fileoverview Envío del formulario Work Edit
 */

import { WorkFormHandler } from "@/core/forms/work-form";
import { CreateWorkOutput } from "@/types";
import { handleRequest } from "@/types/request";
import { useCallback, useRef, useState } from "react";

/**
 * Conecta el formulario de edición con el servidor:
 * - `formRef`: acciones del formulario (errores del servidor).
 * - `processing`: petición en curso; deshabilita el botón de enviar.
 * - `handleUpdate`: recibe los datos ya validados y transformados por zod
 *   (CreateWorkOutput) y los envía como PUT (spoof `_method`) a `panel.works.update`.
 *
 * @param slug Slug del work que se edita (route model binding de `{work}`)
 */
export default function useWorkEdit(slug: string) {
    const formRef = useRef<WorkFormHandler>(null);
    const [processing, setProcessing] = useState(false);

    const handleUpdate = useCallback((data: CreateWorkOutput) => {
        // Evita un segundo envío si el primero sigue en curso
        if (processing) return;

        handleRequest('update', route('panel.works.update', slug), data, {
            // Hay un File (portada): siempre multipart; PUT va como POST + _method
            forceFormData: true,
            onStart: () => setProcessing(true),
            // 422 del FormRequest: cada mensaje va a su campo
            onError: (errors) => formRef.current?.setServerErrors(errors),
            onSuccess: () => formRef.current?.keepSaved(),
            // En edición no se resetea: el formulario conserva los valores guardados
            // Éxito, error o cancelación: siempre se libera el botón
            onFinish: () => setProcessing(false),
        });
    }, [processing, slug]);

    return {
        formRef,
        processing,
        handleUpdate,
    }
}
