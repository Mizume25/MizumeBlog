/**
 * @fileoverview Envío del formulario ConsentTerm Create
 */

import { ConsentTermFormHandler } from "@/core/forms/consent-term-form";
import { CreateConsentTermOutput } from "@/types";
import { handleRequest } from "@/types/request";
import { useCallback, useRef, useState } from "react";

/**
 * Conecta el formulario con el servidor:
 * - `formRef`: acciones del formulario (reset y errores del servidor).
 * - `processing`: petición en curso; deshabilita el botón de enviar.
 * - `handleCreate`: POST a `panel.backoffice.consent-terms.store`.
 *   Si va bien, el servidor vuelve a Accesibilidad web.
 */
export default function useConsentTermCreate() {
    const formRef = useRef<ConsentTermFormHandler>(null);
    const [processing, setProcessing] = useState(false);

    const handleCreate = useCallback((data: CreateConsentTermOutput) => {
        // Evita un segundo envío si el primero sigue en curso
        if (processing) return;

        handleRequest('store', route('panel.backoffice.consent-terms.store'), data, {
            onStart: () => setProcessing(true),
            // 422 del FormRequest: cada mensaje va a su campo
            onError: (errors) => formRef.current?.setServerErrors(errors),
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
