/**
 * @fileoverview Formulario de términos y condiciones de uso (consent_terms), compartido por crear y editar
 */

import { Button } from "@/components/animate-ui/components/buttons/button";
import { Checkbox, CheckboxIndicator } from "@/components/animate-ui/primitives/radix/checkbox";
import FormField from "@/components/form-label";
import HelpForms from "@/components/help-forms";
import InputError from "@/components/input-error";
import LangFields from "@/components/lang-fields";
import { CONSENT_CONTEXTS, CONSENT_TERM_TYPE } from "@/constants/consent-term-constants";
import { applyServerErrors } from "@/lib/form-errors";
import { useLangStore } from "@/store/lang-store";
import { ConsentTermSchema, CreateConsentTermInput, CreateConsentTermOutput } from "@/types";
import { zodResolver } from "@hookform/resolvers/zod";
import { ListOrdered, ScrollText } from "lucide-react";
import { forwardRef, useImperativeHandle } from "react";
import { Controller, SubmitHandler, useForm } from "react-hook-form";

const FIELD_CLASS = "flex flex-col gap-2"
const LABEL_CLASS = "text-mizume-primary-foreground font-bold flex flex-row items-center gap-2"
const BLOCK_CLASS = "w-full flex flex-col gap-2 p-4 bg-mizume-primary text-mizume-primary-foreground rounded-xl"

/**
 * @interface Propiedades comunes de create y edit
 */
interface ConsentTermFormProps {
    DATA: CONSENT_TERM_TYPE;
    defaultValues?: Partial<CreateConsentTermInput>;
    onSubmit: SubmitHandler<CreateConsentTermOutput>;
    head: string;
    submitLabel: string;
    /** Solo en edición */
    onDelete?: () => void;
    processing?: boolean;
}

/**
 * @interface Acciones que el formulario expone a la página (vía ref)
 */
export interface ConsentTermFormHandler {
    /** Vuelve a los valores iniciales (tras crear con éxito) */
    resetForm: () => void;
    /** Pinta en cada campo los errores del FormRequest de Laravel */
    setServerErrors: (errors: Record<string, string>) => void;
}

const ConsentTermForm = forwardRef<ConsentTermFormHandler, ConsentTermFormProps>(({ DATA, defaultValues, onSubmit, head, submitLabel, onDelete, processing = false }, ref) => {

    const lang = useLangStore((l) => l.lang);

    const {
        register,
        control,
        handleSubmit,
        formState: { errors, submitCount },
        reset,
        setError,
    } = useForm<CreateConsentTermInput, unknown, CreateConsentTermOutput>({
        // Solo administradores: sin checkbox de condiciones (no usa useConsentTerms)
        resolver: zodResolver(ConsentTermSchema),

        defaultValues: {
            context: 'post_create',
            body: { es: '', en: '' },
            position: '',
            active: true,
            ...defaultValues,
        },
    });

    // La página controla el formulario solo a través de estas dos acciones
    useImperativeHandle(ref, () => ({
        resetForm: () => reset(),
        setServerErrors: (serverErrors) => applyServerErrors(serverErrors, setError),
    }), [reset, setError]);

    return (
        <div className="bg-secondary text-secondary-foreground border-border/50 mx-auto rounded-lg border p-4 shadow-lg sm:p-8 w-full max-w-7xl h-full">
            <form onSubmit={handleSubmit(onSubmit)}>
                <div className="w-full flex flex-row flex-wrap justify-between items-center gap-4 mb-10">
                    <h2 className="form_title">
                        {head}
                    </h2>
                </div>

                {/* Formulario + posición en una fila (en móvil, apilados) */}
                <div className="grid grid-cols-1 gap-4 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                    <div className={BLOCK_CLASS}>
                        <FormField
                            type="select"
                            id="context"
                            label={DATA.labels.context}
                            icon={ScrollText}
                            options={CONSENT_CONTEXTS.map((value) => ({ value, label: DATA.CONTEXT_LABELS[value] }))}
                            className={FIELD_CLASS}
                            labelClass={LABEL_CLASS}
                            {...register('context')}
                            error={errors.context?.message}
                        />
                    </div>

                    <div className={BLOCK_CLASS}>
                        <FormField
                            type="input"
                            id="position"
                            inputMode="numeric"
                            label={DATA.labels.position}
                            icon={ListOrdered}
                            placeholder={DATA.placeholders.position}
                            className={FIELD_CLASS}
                            labelClass={LABEL_CLASS}
                            {...register('position')}
                            error={errors.position?.message}
                        />
                    </div>
                </div>

                {/* Texto traducible: pestañas ES | EN */}
                <LangFields
                    className="mt-6 w-full"
                    form={{ register, errors, submitCount }}
                    noDefault
                    fields={[
                        { name: 'body', label: DATA.labels.body, type: 'textarea', rows: 6, icon: ScrollText, placeholder: DATA.placeholders.body },
                    ]}
                />

                {/* Activo */}
                <Controller
                    control={control}
                    name="active"
                    render={({ field, fieldState }) => (
                        <div className={`mt-6 ${BLOCK_CLASS}`}>
                            <div className="flex flex-row items-center gap-3">
                                <Checkbox
                                    id="active"
                                    ref={field.ref}
                                    checked={field.value}
                                    onCheckedChange={(value) => field.onChange(value === true)}
                                    onBlur={field.onBlur}
                                    className="size-5 shrink-0 flex items-center justify-center rounded-sm border-2 border-current cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
                                >
                                    <CheckboxIndicator className="size-3.5" />
                                </Checkbox>
                                <label htmlFor="active" className="font-bold cursor-pointer">{DATA.labels.active}</label>
                            </div>
                            <InputError message={fieldState.error?.message} />
                        </div>
                    )}
                />

                <div className="mt-6 w-full rounded-xl bg-mizume-primary p-4 text-mizume-primary-foreground">
                    <HelpForms
                        className=""
                        lang={lang}
                        links={false}
                        helpText={DATA.note}
                        notes={[DATA.hints.context, DATA.hints.position, DATA.hints.body, DATA.hints.active]}
                    />
                </div>

                {/* Enviar: deshabilitado mientras la petición está en curso (evita doble envío) */}
                <div className="mt-8 flex flex-row gap-4 justify-end items-end p-3">
                    <Button
                        type="submit"
                        disabled={processing}
                        aria-busy={processing}
                        className="rounded-md bg-mizume-tertiary hover:bg-mizume-tertiary/85 px-6 py-2 font-bold text-mizume-tertiary-foreground cursor-pointer transition-opacity  focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-wait disabled:opacity-60"
                    >
                        {processing ? DATA.submit.processing : submitLabel}
                    </Button>
                    {onDelete !== undefined && (
                        <Button
                            type="button"
                            onClick={onDelete}
                            disabled={processing}
                            aria-busy={processing}
                            className="rounded-md bg-btn-danger hover:bg-btn-danger/85 px-6 py-2 font-bold text-btn-danger-foreground cursor-pointer transition-opacity  focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-wait disabled:opacity-60"
                        >
                            {DATA.delete.label}
                        </Button>
                    )}
                </div>
            </form>
        </div>
    )

})

ConsentTermForm.displayName = 'ConsentTermForm'

export default ConsentTermForm
