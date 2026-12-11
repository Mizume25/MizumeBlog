/**
 * @fileoverview Formulario de reclamaciones. Solo se usa para enviar: no hay versión de edición
 */

import { Button } from "@/components/animate-ui/components/buttons/button";
import { CLAIM_FORM_TYPE } from "@/constants/claim-form-constants";
import { ClaimFields } from "@/core/desktop/forms/claim-form-components";
import { applyServerErrors } from "@/lib/form-errors";
import { ClaimSchema, CreateClaimInput, CreateClaimOutput } from "@/types";
import { ClaimCreateProps } from "@/types/custom/claims-types";
import { zodResolver } from "@hookform/resolvers/zod";
import { forwardRef, useImperativeHandle } from "react";
import { SubmitHandler, useForm } from "react-hook-form";

interface ClaimFormProps extends ClaimCreateProps {
    DATA: CLAIM_FORM_TYPE;
    onSubmit: SubmitHandler<CreateClaimOutput>;
    processing?: boolean;
}

/**
 * @interface Acciones que el formulario expone a la página (vía ref)
 */
export interface ClaimFormHandler {
    /** Vuelve a los valores iniciales (tras enviar con éxito) */
    resetForm: () => void;
    /** Pinta en cada campo los errores del FormRequest de Laravel */
    setServerErrors: (errors: Record<string, string>) => void;
}

const ClaimForm = forwardRef<ClaimFormHandler, ClaimFormProps>(({ DATA, posts, post, media, claimant, limits, onSubmit, processing = false }, ref) => {

    const {
        register,
        control,
        handleSubmit,
        formState: { errors },
        reset,
        setError,
        setValue,
        getValues,
    } = useForm<CreateClaimInput, unknown, CreateClaimOutput>({
        resolver: zodResolver(ClaimSchema),
        defaultValues: {
            post_id: post?.id ?? 0,
            name: claimant?.name ?? '',
            email: claimant?.email ?? '',
            message: '',
            proofs: [{ url: '' }],
            media: [],
        },
    });

    useImperativeHandle(ref, () => ({
        // Se mantiene el post elegido: lo normal es reclamar otra cosa del mismo post o salir
        resetForm: () => {
            const postId = getValues('post_id')
            reset()
            setValue('post_id', postId)
        },
        setServerErrors: (serverErrors) => applyServerErrors(serverErrors, setError),
    }), [reset, setError, getValues, setValue]);

    return (
        <div className="bg-secondary text-secondary-foreground border-border/50 mx-auto rounded-lg border p-4 shadow-lg sm:p-8 w-full max-w-7xl h-full">
            <form onSubmit={handleSubmit(onSubmit)} noValidate>
                <div className="w-full flex flex-col gap-3 mb-10">
                    <h2 className="form_title">{DATA.head}</h2>
                    <p className="max-w-3xl text-sm opacity-80">{DATA.intro}</p>
                </div>

                <ClaimFields
                    DATA={DATA}
                    posts={posts}
                    post={post}
                    media={media}
                    onPostChange={() => setValue('media', [])}
                    emailLocked={claimant !== null}
                    limits={limits}
                    control={control}
                    register={register}
                    errors={errors}
                />

                {/* Enviar: deshabilitado mientras la petición está en curso (evita doble envío) */}
                <div className="mt-8 flex flex-col gap-4 justify-center items-end p-3">
                    <Button
                        type="submit"
                        disabled={processing}
                        aria-busy={processing}
                        className="rounded-md bg-mizume-tertiary hover:bg-mizume-tertiary-foreground px-6 py-2 font-bold text-tertiary-foreground cursor-pointer transition-opacity focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-wait disabled:opacity-60"
                    >
                        {processing ? DATA.submit.processing : DATA.submit.label}
                    </Button>
                </div>
            </form>
        </div>
    )
})

ClaimForm.displayName = 'ClaimForm'

export default ClaimForm
