/**
 * @fileoverview Formulario de autores, compartido por crear y editar
 */

import { Button } from "@/components/animate-ui/components/buttons/button";
import { AUTHOR_FORM_TYPE } from "@/constants/author-form-constants";
import { AuthorFields } from "@/core/desktop/forms/author-form-components";
import { StatusBadge, WorkshopLink } from "@/core/forms/work-form";
import useWorkForm from "@/hooks/custom/forms/use-works-form";
import { applyServerErrors } from "@/lib/form-errors";
import { useLangStore } from "@/store/lang-store";
import { AuthorSchema, CreateAuthorInput, CreateAuthorOutput } from "@/types";
import { EntityStatus, ImportedTexts, WorkLocal } from "@/types/definitions";
import ConfirmDuplicate from "@/components/confirm-duplicate";
import ConsentTerms from "@/components/consent-terms";
import useConsentTerms from "@/hooks/custom/forms/use-consent-terms";
import { forwardRef, useImperativeHandle } from "react";
import { SubmitHandler, useForm } from "react-hook-form";

/**
 * @interface Propiedades comunes de create y edit
 */
interface AuthorFormProps {
    DATA: AUTHOR_FORM_TYPE;
    /** Todas las obras que se pueden asociar */
    works: WorkLocal[];
    defaultValues?: Partial<CreateAuthorInput>;
    onSubmit: SubmitHandler<CreateAuthorOutput>;
    /** Cabecera y textos de los botones: los pone cada página (AUTHOR_PAGES) */
    head: string;
    submitLabel: string;
    /** Solo al editar: texto y acción del botón de borrar (la confirmación la pide la página) */
    deleteLabel?: string;
    onDelete?: () => void;
    processing?: boolean;
    /** Foto ya guardada (edición) */
    profile_url?: string | null;
    status?: EntityStatus;
    /** Solo al editar un autor importado: textos en solo lectura */
    imported?: ImportedTexts;
}

/**
 * @interface Acciones que el formulario expone a la página (vía ref)
 */
export interface AuthorFormHandler {
    /** Vuelve a los valores iniciales (tras crear con éxito) */
    resetForm: () => void;
    /** Tras guardar una edición: se queda con lo escrito y suelta el archivo, para no volver a subirlo */
    keepSaved: () => void;
    /** Pinta en cada campo los errores del FormRequest de Laravel */
    setServerErrors: (errors: Record<string, string>) => void;
}

const AuthorForm = forwardRef<AuthorFormHandler, AuthorFormProps>(({ DATA, works, defaultValues, onSubmit, head, submitLabel, deleteLabel, onDelete, processing = false, profile_url, status, imported = null }, ref) => {

    // Condiciones de la comunidad: solo si aún no ha aceptado la versión vigente
    const { terms, resolver } = useConsentTerms(AuthorSchema)

    const {
        register,
        control,
        handleSubmit,
        formState: { errors, submitCount },
        reset,
        watch,
        getValues,
        setError,
    } = useForm<CreateAuthorInput, unknown, CreateAuthorOutput>({
        resolver,

        defaultValues: {
            name: '',
            last_name: '',
            pseudonym: '',
            birth_year: '',
            description: { es: '', en: '' },
            works: [],
            ...defaultValues,
        },
    });

    // La página controla el formulario solo a través de estas acciones
    useImperativeHandle(ref, () => ({
        resetForm: () => reset(),
        keepSaved: () => reset({ ...getValues(), profile: undefined }),
        setServerErrors: (serverErrors) => applyServerErrors(serverErrors, setError),
    }), [reset, getValues, setError]);

    // Preview: archivo recién elegido o, en edición, la foto guardada
    const { coverPreview: profilePreview } = useWorkForm(watch('profile'), profile_url);

    const lang = useLangStore((l) => l.lang)

    return (
        <div className="bg-secondary text-secondary-foreground border-border/50 mx-auto rounded-lg border p-4 shadow-lg sm:p-8 w-full max-w-7xl h-full">
            <form onSubmit={handleSubmit(onSubmit)}>
                {/* Sin alto fijo: título y badge se centran entre sí; en móvil el badge baja de línea */}
                <div className="w-full flex flex-row flex-wrap justify-between items-center gap-4 mb-10">
                    <h2 className="form_title">
                        {head}
                    </h2>
                    {status !== undefined && (
                        <div className="flex flex-wrap items-center gap-3">
                            <WorkshopLink lang={lang} />
                            <StatusBadge lang={lang} status={status} />
                        </div>
                    )}
                </div>

                <AuthorFields
                    DATA={DATA}
                    lang={lang}
                    profilePreview={profilePreview}
                    works={works}
                    control={control}
                    register={register}
                    errors={errors}
                    submitCount={submitCount}
                    imported={imported}
                />

                <ConfirmDuplicate control={control} />

                <ConsentTerms terms={terms} control={control} />

                {/* Enviar: deshabilitado mientras la petición está en curso (evita doble envío) */}
                <div className="mt-8 flex flex-col gap-4 justify-center items-end p-3">
                    <Button
                        type="submit"
                        disabled={processing}
                        aria-busy={processing}
                        className="rounded-md bg-mizume-tertiary hover:bg-mizume-tertiary/85 px-6 py-2 font-bold text-mizume-tertiary-foreground cursor-pointer transition-opacity  focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-wait disabled:opacity-60"
                    >
                        {processing ? DATA.submit.processing : submitLabel}
                    </Button>
                    {deleteLabel !== undefined && (
                        <Button
                            type="button"
                            onClick={onDelete}
                            disabled={processing}
                            className="rounded-md bg-btn-danger hover:bg-btn-danger/85 px-6 py-2 font-bold text-btn-danger-foreground cursor-pointer transition-opacity  focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-wait disabled:opacity-60"
                        >
                            {deleteLabel}
                        </Button>
                    )}
                </div>
            </form>
        </div>
    )

})

AuthorForm.displayName = 'AuthorForm'

export default AuthorForm
