/**
 * @fileoverview Formulario de imágenes, compartido por crear y editar
 */

import { Button } from "@/components/animate-ui/components/buttons/button";
import { MEDIA_FORM_TYPE } from "@/constants/media-form-constants";
import { MediaFields } from "@/core/desktop/forms/media-form-components";
import useWorkForm from "@/hooks/custom/forms/use-works-form";
import { applyServerErrors } from "@/lib/form-errors";
import { useLangStore } from "@/store/lang-store";
import { CreateMediaInput, CreateMediaOutput, MediaCreateSchema, MediaEditSchema } from "@/types";
import ConsentTerms from "@/components/consent-terms";
import UnmoderatedNotice from "@/components/unmoderated-notice";
import useConsentTerms from "@/hooks/custom/forms/use-consent-terms";
import { forwardRef, useEffect, useImperativeHandle } from "react";
import { SubmitHandler, useForm } from "react-hook-form";
import FormPanel from "@/components/form-panel";

/**
 * @interface Propiedades comunes de create y edit
 */
interface MediaFormProps {
    DATA: MEDIA_FORM_TYPE;
    defaultValues?: Partial<CreateMediaInput>;
    onSubmit: SubmitHandler<CreateMediaOutput>;
    /** Cabecera y texto del botón: los pone cada página (MEDIA_PAGES) */
    head: string;
    submitLabel: string;
    processing?: boolean;
    /** Imagen ya guardada (edición). Si existe, elegir un archivo es opcional */
    image_url?: string;
    /** De la galería de un post: el nombre no se puede cambiar */
    isGallery?: boolean;
    moderated?: boolean;
}

/**
 * @interface Acciones que el formulario expone a la página (vía ref)
 */
export interface MediaFormHandler {
    /** Vuelve a los valores iniciales (tras crear con éxito) */
    resetForm: () => void;
    /** Pinta en cada campo los errores del FormRequest de Laravel */
    setServerErrors: (errors: Record<string, string>) => void;
    /** Pone un archivo que no viene del input (Google Drive) */
    setImage: (file: File) => void;
}

const MediaForm = forwardRef<MediaFormHandler, MediaFormProps>(({ DATA, defaultValues, onSubmit, head, submitLabel, processing = false, image_url, isGallery = false, moderated = true }, ref) => {

    // Al crear, la imagen es obligatoria; al editar, sin archivo se mantiene la actual.
    // La mediateca es de la comunidad: condiciones de entity_contribution
    const { terms, resolver } = useConsentTerms(image_url ? MediaEditSchema : MediaCreateSchema)

    const {
        register,
        control,
        handleSubmit,
        formState: { errors, submitCount, dirtyFields },
        reset,
        watch,
        setError,
        setValue,
    } = useForm<CreateMediaInput, unknown, CreateMediaOutput>({
        resolver,

        defaultValues: {
            name: '',
            alt: { es: '', en: '' },
            credit: { artist: '', social: '' },
            ...defaultValues,
        },
    });

    // La página controla el formulario solo a través de estas acciones
    useImperativeHandle(ref, () => ({
        resetForm: () => reset(),
        setServerErrors: (serverErrors) => applyServerErrors(serverErrors, setError),
        setImage: (file) => {
            // El campo es un input de archivo: solo admite un FileList
            const files = new DataTransfer()
            files.items.add(file)
            setValue('image', files.files, { shouldValidate: true, shouldDirty: true })
        },
    }), [reset, setError, setValue]);

    // Editar con otro archivo: el nombre pasa a ser el suyo, salvo que ya se haya escrito uno
    const file = watch('image')?.[0]
    const renames = image_url !== undefined && (isGallery || !dirtyFields.name)
    const savedName = defaultValues?.name ?? ''

    useEffect(() => {
        if (renames) setValue('name', file ? file.name.replace(/\.[^.]*$/, '') : savedName)
    }, [file, renames, savedName, setValue])

    // Preview: archivo recién elegido o, en edición, la imagen guardada
    const { coverPreview: imagePreview } = useWorkForm(watch('image'), image_url);

    const lang = useLangStore((l) => l.lang)

    return (
        <FormPanel>
            <form onSubmit={handleSubmit(onSubmit)}>
                {/* break-words: al editar, la cabecera incluye el nombre del archivo, que puede no tener espacios */}
                <h2 className="mb-10 w-fit max-w-full break-words font-bold text-title-section italic border-b-2">
                    {head}
                </h2>
                {!moderated && <UnmoderatedNotice className="-mt-6 mb-6" />}

                <MediaFields
                    DATA={DATA}
                    lang={lang}
                    imagePreview={imagePreview}
                    isGallery={isGallery}
                    register={register}
                    errors={errors}
                    submitCount={submitCount}
                />

                <ConsentTerms terms={terms} control={control} />

                {/* Enviar: deshabilitado mientras la petición está en curso (evita doble envío) */}
                <div className="mt-8 flex flex-col gap-4 justify-center items-end p-3">
                    <Button
                        type="submit"
                        disabled={processing}
                        aria-busy={processing}
                        className="rounded-md bg-mizume-tertiary hover-tint px-6 font-bold text-mizume-tertiary-foreground cursor-pointer transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-wait disabled:opacity-60"
                    >
                        {processing ? DATA.submit.processing : submitLabel}
                    </Button>
                </div>
            </form>
        </FormPanel>
    )

})

MediaForm.displayName = 'MediaForm'

export default MediaForm
