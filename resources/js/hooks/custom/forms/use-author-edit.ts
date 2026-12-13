/**
 * @fileoverview Envío del formulario Author Edit
 */

import { AuthorFormHandler } from "@/core/forms/author-form";
import { CreateAuthorOutput } from "@/types";
import { handleRequest } from "@/types/request";
import { useCallback, useRef, useState } from "react";

/**
 * Conecta el formulario de edición con el servidor:
 * - `formRef`: acciones del formulario (errores del servidor).
 * - `processing`: petición en curso; deshabilita el botón de enviar.
 * - `handleUpdate`: recibe los datos ya validados y transformados por zod
 *   (CreateAuthorOutput) y los envía como PUT (spoof `_method`) a `panel.authors.update`.
 *
 * Los campos opcionales vacíos salen como undefined y no se envían.
 *
 * @param slug Slug del autor que se edita (route model binding de `{author}`)
 */
export default function useAuthorEdit(slug: string) {
    const formRef = useRef<AuthorFormHandler>(null);
    const [processing, setProcessing] = useState(false);

    const handleUpdate = useCallback((data: CreateAuthorOutput) => {
        // Evita un segundo envío si el primero sigue en curso
        if (processing) return;

        handleRequest('update', route('panel.authors.update', slug), data, {
            // Hay un File (foto): siempre multipart; PUT va como POST + _method
            forceFormData: true,
            onStart: () => setProcessing(true),
            // 422 del FormRequest: cada mensaje va a su campo
            onError: (errors) => formRef.current?.setServerErrors(errors),
            onSuccess: () => formRef.current?.keepSaved(),
            // En edición no se resetea. Éxito, error o cancelación: siempre se libera el botón
            onFinish: () => setProcessing(false),
        });
    }, [processing, slug]);

    return {
        formRef,
        processing,
        handleUpdate,
    }
}
