/**
 * @fileoverview Envío del formulario ConsentTerm Edit (guardar y borrar)
 */

import { ConsentTermFormHandler } from "@/core/forms/consent-term-form";
import { confirmDelete, CreateConsentTermOutput } from "@/types";
import { handleRequest } from "@/types/request";
import { useCallback, useRef, useState } from "react";

/**
 * Conecta el formulario de edición con el servidor:
 * - `formRef`: acciones del formulario (errores del servidor).
 * - `processing`: petición en curso; deshabilita los botones.
 * - `handleUpdate`: PUT (spoof `_method`) a `panel.backoffice.consent-terms.update`. Vuelve a esta página.
 * - `handleDelete`: DELETE tras confirmar; el servidor vuelve a Accesibilidad web.
 *
 * @param id Id del término (route model binding de `{consentTerm}`)
 */
export default function useConsentTermEdit(id: number) {
    const formRef = useRef<ConsentTermFormHandler>(null);
    const [processing, setProcessing] = useState(false);

    const handleUpdate = useCallback((data: CreateConsentTermOutput) => {
        if (processing) return;

        handleRequest('update', route('panel.backoffice.consent-terms.update', id), data, {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onError: (errors) => formRef.current?.setServerErrors(errors),
            // En edición no se resetea: el formulario ya muestra los valores guardados
            onFinish: () => setProcessing(false),
        });
    }, [processing, id]);

    /**
     * @param title Título del aviso de confirmación (idioma activo)
     * @param text Texto del aviso de confirmación (idioma activo)
     */
    const handleDelete = useCallback((title: string, text: string) => {
        if (processing) return;

        confirmDelete(title, text, () =>
            handleRequest('destroy', route('panel.backoffice.consent-terms.destroy', id), {}, {
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
            })
        );
    }, [processing, id]);

    return {
        formRef,
        processing,
        handleUpdate,
        handleDelete,
    }
}
