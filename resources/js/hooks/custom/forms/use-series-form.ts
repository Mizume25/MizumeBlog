/**
 * @fileoverview Envío del formulario de series (crear y editar)
 */

import { SeriesFormHandler } from "@/core/forms/series-form";
import { SeriesOutput } from "@/types";
import { SeriesEditRecord } from "@/types/custom/series-types";
import { handleRequest } from "@/types/request";
import { useCallback, useRef, useState } from "react";

/**
 * - `formRef`: acciones del formulario (recargar lo guardado y errores del servidor).
 * - `processing`: petición en curso; deshabilita el botón de enviar.
 *
 * @param id Universo o serie que se edita; sin él, se crea
 */
export default function useSeriesForm(id?: number) {
    const formRef = useRef<SeriesFormHandler>(null);
    const [processing, setProcessing] = useState(false);

    const onSubmit = useCallback((data: SeriesOutput) => {
        // Evita un segundo envío si el primero sigue en curso
        if (processing) return;

        handleRequest(id ? 'update' : 'store', id ? route('panel.series.update', id) : route('panel.series.store'), data, {
            // Puede haber archivos (carátulas): siempre multipart
            forceFormData: true,
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onError: (errors) => formRef.current?.setServerErrors(errors),
            // Las series nuevas ya tienen id: sin recargarlo, al guardar otra vez se duplicarían
            onSuccess: (page) => formRef.current?.reload(page.props.record as SeriesEditRecord | undefined),
            onFinish: () => setProcessing(false),
        });
    }, [processing, id]);

    return { formRef, processing, onSubmit }
}
