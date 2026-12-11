/**
 * @fileoverview Envío del formulario de reclamaciones (forms/claim)
 */

import { ClaimFormHandler } from "@/core/forms/claim-form";
import { CreateClaimOutput } from "@/types";
import { handleRequest } from "@/types/request";
import { useCallback, useRef, useState } from "react";

/**
 * Conecta el formulario con el servidor. Una reclamación solo se envía (no hay update):
 * - `formRef`: acciones del formulario (reset y errores del servidor).
 * - `processing`: petición en curso; deshabilita el botón de enviar.
 * - `handleCreate`: envía los datos ya validados por zod. El servidor vuelve atrás con el aviso
 *   (confirmar el email o "en revisión") y el formulario se limpia.
 */
export default function useClaimCreate() {
    const formRef = useRef<ClaimFormHandler>(null);
    const [processing, setProcessing] = useState(false);

    const handleCreate = useCallback((data: CreateClaimOutput) => {
        if (processing) return;

        handleRequest('store', route('claims.store'), data, {
            onStart: () => setProcessing(true),
            // 422 del FormRequest: cada mensaje va a su campo
            onError: (errors) => formRef.current?.setServerErrors(errors),
            onSuccess: () => formRef.current?.resetForm(),
            onFinish: () => setProcessing(false),
        });
    }, [processing]);

    return {
        formRef,
        processing,
        handleCreate,
    }
}
