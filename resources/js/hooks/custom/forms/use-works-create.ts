/**
 * @fileoverview Envío del formulario Work Create
 */

import { WorkFormHandler } from "@/core/forms/work-form";
import { CreateWorkOutput } from "@/types";
import { handleRequest } from "@/types/request";
import { useCallback, useRef, useState } from "react";

/**
 * Conecta el formulario con el servidor:
 * - `formRef`: acciones del formulario (reset y errores del servidor).
 * - `processing`: petición en curso; deshabilita el botón de enviar.
 * - `handleCreate`: recibe los datos ya validados y transformados por zod
 *   (CreateWorkOutput) y los envía tal cual; Inertia construye el FormData.
 */
export default function useWorkCreate() {
    const formRef = useRef<WorkFormHandler>(null);
    const [processing, setProcessing] = useState(false);

    const handleCreate = useCallback((data: CreateWorkOutput) => {
        // Evita un segundo envío si el primero sigue en curso
        if (processing) return;

        handleRequest('store', route('panel.works.store'), data, {
            // Hay un File (portada): siempre multipart, también cuando no se elige portada
            forceFormData: true,
            onStart: () => setProcessing(true),
            // 422 del FormRequest: cada mensaje va a su campo
            onError: (errors) => formRef.current?.setServerErrors(errors),
            // El controlador redirige (p. ej. a la ficha); si se queda en la página, se limpia el formulario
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
