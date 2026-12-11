/**
 * @fileoverview Envío del formulario de reportes de un post (works/show/reports)
 */

import { ReportFormHandler } from "@/core/forms/report-form";
import { CreateReportOutput } from "@/types";
import { handleRequest } from "@/types/request";
import { useCallback, useRef, useState } from "react";

/**
 * Un reporte solo se envía (no hay update). El servidor vuelve a la pestaña: `reportForm.state`
 * llega como "reported" y la página cambia el formulario por el aviso.
 */
export default function useReportCreate(workSlug: string, postId: number) {
    const formRef = useRef<ReportFormHandler>(null);
    const [processing, setProcessing] = useState(false);

    const handleCreate = useCallback((data: CreateReportOutput) => {
        if (processing) return;

        handleRequest('store', route('works.posts.reports.store', [workSlug, postId]), data, {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onError: (errors) => formRef.current?.setServerErrors(errors),
            onSuccess: () => formRef.current?.resetForm(),
            onFinish: () => setProcessing(false),
        });
    }, [processing, workSlug, postId]);

    return { formRef, processing, handleCreate }
}
