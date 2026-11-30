/**
 * @fileoverview Envío del formulario Media Create
 */

import { MediaFormHandler } from "@/core/forms/media-form";
import { CreateMediaOutput } from "@/types";
import { handleRequest } from "@/types/request";
import { useCallback, useRef, useState } from "react";

/**
 * Conecta el formulario con el servidor:
 * - `formRef`: acciones del formulario (reset y errores del servidor).
 * - `processing`: petición en curso; deshabilita el botón de enviar.
 * - `handleCreate`: recibe los datos ya validados y transformados por zod
 *   (CreateMediaOutput) y los envía tal cual; Inertia construye el FormData.
 */
export default function useMediaCreate() {
    const formRef = useRef<MediaFormHandler>(null);
    const [processing, setProcessing] = useState(false);

    const handleCreate = useCallback((data: CreateMediaOutput) => {
        // Evita un segundo envío si el primero sigue en curso
        if (processing) return;

        handleRequest('store', route('panel.media.store'), data, {
            // Hay un File (imagen): siempre multipart
            forceFormData: true,
            onStart: () => setProcessing(true),
            // 422 del FormRequest: cada mensaje va a su campo
            onError: (errors) => formRef.current?.setServerErrors(errors),
            // Si el controlador no redirige a otra página, se limpia el formulario
            onSuccess: () => formRef.current?.resetForm(),
            // Éxito, error o cancelación: siempre se libera el botón
            onFinish: () => setProcessing(false),
        });
    }, [processing]);

    return {
        formRef,
        processing,
        handleCreate,
    }
}
