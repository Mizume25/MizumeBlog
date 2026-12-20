/**
 * @fileoverview Formulario de reportes de un post. Solo envía: el reporte se revisa en el backoffice
 */

import { Button } from "@/components/animate-ui/components/buttons/button";
import HelpForms from "@/components/help-forms";
import { REPORT_FORM_TYPE } from "@/constants/report-form-constants";
import { ReportMediaField, ReportMessageField, ReportReasonField } from "@/core/desktop/forms/report-form-components";
import { applyServerErrors } from "@/lib/form-errors";
import { Lang } from "@/store/lang-store";
import { CreateReportInput, CreateReportOutput, ReportSchema } from "@/types";
import { ReportFormProps } from "@/types/custom/reports-types";
import { zodResolver } from "@hookform/resolvers/zod";
import { forwardRef, useImperativeHandle } from "react";
import { SubmitHandler, useForm } from "react-hook-form";

interface ReportFormComponentProps extends Pick<ReportFormProps, "media" | "limits"> {
    DATA: REPORT_FORM_TYPE;
    lang: Lang;
    onSubmit: SubmitHandler<CreateReportOutput>;
    processing?: boolean;
}

/**
 * @interface Acciones que el formulario expone a la página (vía ref)
 */
export interface ReportFormHandler {
    resetForm: () => void;
    setServerErrors: (errors: Record<string, string>) => void;
}

const ReportForm = forwardRef<ReportFormHandler, ReportFormComponentProps>(({ DATA, lang, media, limits, onSubmit, processing = false }, ref) => {

    const {
        register,
        control,
        handleSubmit,
        formState: { errors },
        reset,
        setError,
    } = useForm<CreateReportInput, unknown, CreateReportOutput>({
        resolver: zodResolver(ReportSchema),
        defaultValues: {
            reason: undefined,
            message: '',
            media: [],
        },
    });

    useImperativeHandle(ref, () => ({
        resetForm: () => reset(),
        setServerErrors: (serverErrors) => applyServerErrors(serverErrors, setError),
    }), [reset, setError]);

    return (
        <form onSubmit={handleSubmit(onSubmit)} noValidate className="flex flex-col gap-4">
            <ReportReasonField DATA={DATA} lang={lang} control={control} />
            <ReportMessageField DATA={DATA} limits={limits} control={control} register={register} errors={errors} />
            <ReportMediaField DATA={DATA} media={media} control={control} />

            <div className="rounded-xl bg-mizume-primary p-4 text-mizume-primary-foreground">
                <HelpForms className="" lang={lang} links={false} policies={["reports", "claims"]} helpText={DATA.help} notes={[DATA.hints.message, ...(media.length > 0 ? [DATA.hints.media] : [])]} />
            </div>

            <div className="flex justify-end">
                <Button
                    type="submit"
                    disabled={processing}
                    aria-busy={processing}
                    className="rounded-md bg-mizume-tertiary hover:bg-mizume-tertiary/85 px-6 py-2 font-bold text-mizume-tertiary-foreground cursor-pointer transition-opacity focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-wait disabled:opacity-60"
                >
                    {processing ? DATA.submit.processing : DATA.submit.label}
                </Button>
            </div>
        </form>
    )
})

ReportForm.displayName = 'ReportForm'

export default ReportForm
