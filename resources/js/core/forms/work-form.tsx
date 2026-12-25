import { CreateWorkInput, CreateWorkOutput, WorkSchema } from "@/types";
import { EntityStatus, ImportedTexts, SeriesOption, Tag } from "@/types/definitions";
import { forwardRef, useCallback, useImperativeHandle, useMemo, useEffect, useRef } from "react";
import { SubmitHandler, useForm } from 'react-hook-form';
import ConfirmDuplicate from "@/components/confirm-duplicate";
import ConsentTerms from "@/components/consent-terms";
import useConsentTerms from "@/hooks/custom/forms/use-consent-terms";
import { MEDIUM_BY_CATEGORY, WORK_FORM_TYPE } from "@/constants/work-form-constants";
import { WorkLangFields } from "@/core/desktop/forms/work-form-components";
import useWorkForm from "@/hooks/custom/forms/use-works-form";
import type { AuthorLocal } from "@/pages/panel/workshop/entities/work/create";
import { applyServerErrors } from "@/lib/form-errors";
import { Lang, useLangStore } from "@/store/lang-store";
import { Button } from "@/components/animate-ui/components/buttons/button";
import { Link } from "@inertiajs/react";
import { ArrowLeft } from "lucide-react";
/**
 * @inteface Propiedades props de edit y create
 */
interface WorkFormProps {
    DATA: WORK_FORM_TYPE
    tags: Tag[];
    authors: AuthorLocal[];
    series: SeriesOption[];
    defaultValues?: Partial<CreateWorkInput>;
    onSubmit: SubmitHandler<CreateWorkOutput>;
    /** Texto del botón de enviar: lo pone cada página (WORK_PAGES) */
    submitLabel: string;
    /** Solo al editar: texto y acción del botón de borrar (la confirmación la pide la página) */
    deleteLabel?: string,
    onDelete?: () => void,
    processing?: boolean;
    cover_url?: string;
    head: string,
    status?: EntityStatus,
    /** Solo al editar una obra importada: textos en solo lectura */
    imported?: ImportedTexts,
}


interface StatusBadgeProps {
    status: EntityStatus,
    lang: Lang
}

export const StatusBadge = ({ status, lang }: StatusBadgeProps) => {

    const TEXT = {
        es: {
            verified: "Moderado",
            pending: "Sin moderar"
        },
        en: {
            verified: "Moderated",
            pending: "Unmoderated"
        },
    }

    const DATA = TEXT[lang]
    const BADGE = status === "verified" ? "bg-btn-success text-btn-success-foreground" : "bg-btn-warning text-btn-warning-foreground"
    const DOTE = status === "verified" ? "bg-btn-success" : "bg-btn-warning"


    return (
        // Ancho según el texto (Moderado / Sin moderar); shrink-0 para que no se aplaste junto al título
        <div className={`inline-flex shrink-0 items-center gap-2 h-8 px-3 rounded-full ${BADGE}`}>
            <span className={`${DOTE} size-2 rounded-full`} aria-hidden="true" />
            <small className="font-bold leading-none">{DATA[status]}</small>
        </div>
    )
}

/** Vuelta al gestor de publicaciones del taller desde la edición de obras y autores, que vive en rutas públicas (/works/{work}/edit, /authors/{author}/edit) */
export const WorkshopLink = ({ lang }: { lang: Lang }) => (
    <Link
        href={route("panel.workshop.posts")}
        className="inline-flex h-8 shrink-0 items-center gap-2 rounded-full bg-mizume-tertiary px-3 text-mizume-tertiary-foreground transition-opacity hover:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
    >
        <ArrowLeft size={16} aria-hidden="true" />
        <small className="font-bold leading-none">{lang === "es" ? "Volver al taller" : "Back to workshop"}</small>
    </Link>
)


/**
 * @interface Acciones que el formulario expone a la página (vía ref)
 */
export interface WorkFormHandler {
    /** Vuelve a los valores iniciales (tras crear con éxito) */
    resetForm: () => void;
    /** Tras guardar una edición: se queda con lo escrito y suelta el archivo, para no volver a subirlo */
    keepSaved: () => void;
    /** Pinta en cada campo los errores del FormRequest de Laravel */
    setServerErrors: (errors: Record<string, string>) => void;
}

const WorkForm = forwardRef<WorkFormHandler, WorkFormProps>(({ tags, authors, series, defaultValues, onSubmit, DATA, submitLabel, deleteLabel, onDelete, processing = false, cover_url, head, status, imported = null }, ref) => {

    // Condiciones de la comunidad: solo si aún no ha aceptado la versión vigente
    const { terms, resolver } = useConsentTerms(WorkSchema)

    const {
        register,
        handleSubmit,
        formState: { errors, submitCount },
        control,
        setValue,
        reset,
        watch,
        getValues,
        setError,
    } = useForm<CreateWorkInput, unknown, CreateWorkOutput>({
        resolver,

        defaultValues: {
            title: { default: '', es: '', en: '' },
            sinopsi: { es: '', en: '' },
            abbreviation: '',
            synonyms: [],
            links: [],
            series_id: null,
            is_adult: false,
            category: 'literatura',
            medium: MEDIUM_BY_CATEGORY.literatura[0],
            tags: [],
            // Autor por defecto: el primero de la lista (ya viene ordenada por nombre desde el servidor)
            authors: authors[0] ? [authors[0].id] : [],
            ...defaultValues,
        },
    });


    // La página controla el formulario solo a través de estas acciones
    useImperativeHandle(ref, () => ({
        resetForm: () => reset(),
        keepSaved: () => reset({ ...getValues(), cover: undefined }),
        setServerErrors: (serverErrors) => applyServerErrors(serverErrors, setError),
    }), [reset, getValues, setError]);

    // Preview: archivo recién elegido o, en edición, la portada guardada
    const { coverPreview } = useWorkForm(watch('cover'), cover_url);

    // La duración son minutos en una película y horas en una novela visual: al cambiar de medio se vacía
    const medium = watch('medium');
    const lastMedium = useRef(medium);

    useEffect(() => {
        if (lastMedium.current === medium) return;
        lastMedium.current = medium;

        if (getValues('details.duration')) setValue('details.duration', '');
    }, [medium, getValues, setValue]);

    /**
     * Tags elegidas: la única fuente de verdad es el valor del formulario (ids), sin estado duplicado.
     * `selectedTagIds` (Set) permite comprobar en O(1) si una tag está marcada al pintar la lista.
     */
    const selectedTags = watch('tags');
    const selectedTagIds = useMemo(() => new Set(selectedTags ?? []), [selectedTags]);

    /**
     * Marca o desmarca una tag.
     * Lee el valor actual con getValues (no provoca render) y escribe una sola vez con setValue.
     * Solo revalida tras el primer envío, igual que el resto de campos.
     */
    const refreshTags = useCallback((tag: Tag) => {
        const current = getValues('tags') ?? [];
        const next = current.includes(tag.id)
            ? current.filter((id) => id !== tag.id)
            : [...current, tag.id];

        setValue('tags', next, { shouldDirty: true, shouldValidate: submitCount > 0 });
    }, [getValues, setValue, submitCount]);

    const lang = useLangStore((l) => l.lang)

    return (
        <div className="bg-secondary text-secondary-foreground border-border/50 mx-auto rounded-lg border p-4 shadow-lg sm:p-8 w-full max-w-7xl h-full">
            <form onSubmit={handleSubmit(onSubmit, (errors) => console.log('Errores de validación:', errors))}>
                {/* Header del formulario */}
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

                {/* Campos traducibles: título en default | es | en; sinopsis solo en es | en */}
                <WorkLangFields DATA={DATA} register={register} errors={errors} submitCount={submitCount} control={control} coverPreview={coverPreview} tags={tags} authors={authors} series={series} selectedTagIds={selectedTagIds} refreshTags={refreshTags} lang={lang} imported={imported} />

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
                    {deleteLabel !== undefined ? (
                        <Button
                            type="button"
                            onClick={onDelete}
                            disabled={processing}
                            className="rounded-md bg-btn-danger hover:bg-btn-danger/85 px-6 py-2 font-bold text-btn-danger-foreground cursor-pointer transition-opacity  focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-wait disabled:opacity-60"
                        >
                            {deleteLabel}
                        </Button>
                    ) : (
                        <>
                        </>
                    )
                    }

                </div>
            </form>
        </div>
    )

})

export default WorkForm