/**
 * @fileoverview Formulario de post, compartido por crear y editar
 */

import { AppSelectField } from "@/components/app-select";
import { Button } from "@/components/animate-ui/components/buttons/button";
import FormField from "@/components/form-label";
import { POST_DATA_TYPE } from "@/constants/post-constants";
import { PostArticleField } from "@/core/desktop/forms/post-article-field";
import { WorkGuide } from "@/core/desktop/forms/work-form-components";
import HelpForms from "@/components/help-forms";
import { useLangStore } from "@/store/lang-store";
import { Author, WorkRecord } from "@/types/definitions";
import { applyServerErrors } from "@/lib/form-errors";
import { PolicySchema, PostInput, PostOutput, PostSchema, StandalonePostSchema } from "@/types/custom/post-types";
import ConsentTerms from "@/components/consent-terms";
import useConsentTerms from "@/hooks/custom/forms/use-consent-terms";
import useFileText from "@/hooks/custom/use-file-text";
import LangFields from "@/components/lang-fields";
import { PostContentField } from "@/core/desktop/forms/post-content-field";
import { PostContentImages } from "@/core/desktop/forms/post-content-images";
import PostGalleryManager from "@/core/post/PostGalleryManager";
import { POST_GALLERY_CONSTANTS } from "@/constants/post-gallery-constants";
import { GalleryItem } from "@/types/custom/post-gallery-types";
import { AlignLeft, CalendarDays, Eye, Pencil, Users } from "lucide-react";
import { Link } from "@inertiajs/react";
import { forwardRef, useImperativeHandle } from "react";
import { Controller, SubmitHandler, useForm } from "react-hook-form";
import FormPanel from "@/components/form-panel";

const FIELD_CLASS = "flex flex-col gap-2"

/** Referencia estable: el gestor compara con ella para "Restablecer" */
const NO_IMAGES: GalleryItem[] = []
/** Primera fecha de publicación posible (Post::MIN_PUBLISH_DATE) */
const MIN_PUBLISH_DATE = '2025-01-01'
const LABEL_CLASS = "text-mizume-primary-foreground font-bold flex flex-row items-center gap-2"

/** Botón azul "Ver": mismo color que el ojo de la tabla de posts (btn-info) */
const SHOW_BTN = "min-h-control flex items-center gap-2 rounded-md border border-border bg-btn-info px-4 font-bold text-btn-info-foreground transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"

/**
 * @interface Propiedades comunes de create y edit
 */
interface PostFormProps {
    /** Textos del formulario en el idioma activo */
    DATA: POST_DATA_TYPE['form'];
    defaultValues?: Partial<PostInput>;
    onSubmit: SubmitHandler<PostOutput>;
    head: string;
    submitLabel: string;
    /** Solo en edición: texto y acción del botón de borrar */
    deleteLabel?: string;
    onDelete?: () => void;
    processing?: boolean;
    /** Solo en edición: obra o autor actuales, para pintar el tema sin abrir el diálogo */
    initialWork?: WorkRecord | null;
    initialAuthor?: Author | null;
    /**
     * true (por defecto): artículo, con selector de obra / autor obligatorio.
     * false: post sin tema (legality, policies, community): sin selector ni regla de obra / autor.
     */
    article?: boolean;
    /** Política: pide a quién va dirigida (sin artículo) */
    policy?: boolean;
    /** Edición: el .md es opcional (sin archivo se conserva el contenido actual) */
    editing?: boolean;
    /**
     * Edición: vista pública del post (botón azul "Ver"). null = aún no se puede ver
     * (botón desactivado); undefined = sin botón (crear).
     */
    showUrl?: string | null;
    /** Gestor de imágenes: vacío al crear, la galería del post al editar */
    initialImages?: GalleryItem[];
    /** Post::MIN_PUBLISH_LENGTH (aviso junto a la fecha) */
    minPublishLength?: number;
    /** Editar: caracteres de texto que ya tiene el contenido */
    contentLength?: number;
}

/**
 * @interface Acciones que el formulario expone a la página (vía ref)
 */
export interface PostFormHandler {
    /** Vuelve a los valores iniciales (tras crear con éxito) */
    resetForm: () => void;
    /** Pinta en cada campo los errores del FormRequest de Laravel */
    setServerErrors: (errors: Record<string, string>) => void;
}

const PostForm = forwardRef<PostFormHandler, PostFormProps>(({ DATA, defaultValues, onSubmit, head, submitLabel, deleteLabel, onDelete, processing = false, initialWork, initialAuthor, article = true, policy = false, editing = false, showUrl, initialImages = NO_IMAGES, minPublishLength, contentLength }, ref) => {

    const lang = useLangStore((l) => l.lang)
    const G = POST_GALLERY_CONSTANTS[lang]

    // Condiciones de post_create: en cada post. En edición el controlador no las envía y no se pintan
    const { terms, resolver } = useConsentTerms(article ? PostSchema : policy ? PolicySchema : StandalonePostSchema)

    const {
        register,
        control,
        handleSubmit,
        formState: { errors, submitCount },
        reset,
        watch,
        setError,
        setValue,
    } = useForm<PostInput, unknown, PostOutput>({
        resolver,

        defaultValues: {
            title: { es: '', en: '' },
            description: { es: '', en: '' },
            publish_date: '',
            work_id: null,
            author_id: null,
            content_locale: lang,
            images: initialImages,
            ...defaultValues,
        },
    });

    // La página controla el formulario solo a través de estas dos acciones
    useImperativeHandle(ref, () => ({
        resetForm: () => reset(),
        setServerErrors: (serverErrors) => applyServerErrors(serverErrors, setError),
    }), [reset, setError]);

    const markdown = useFileText(watch('content')?.[0])

    // Un artículo nuevo nace como borrador: la fecha se pone al editarlo, cuando ya tiene contenido
    const dated = editing || policy

    return (
        <FormPanel>
            <form onSubmit={handleSubmit(onSubmit)}>
                <div className="w-full flex flex-row flex-wrap justify-between items-center gap-4 mb-10">
                    <h2 className="form_title">
                        {head}
                    </h2>

                    {/* Ver el post: allí se edita su contenido (editor de la vista pública) */}
                    {showUrl !== undefined && (showUrl ? (
                        <Link
                            href={showUrl}
                            title={DATA.show.hint}
                            className={`${SHOW_BTN} hover:bg-btn-info-foreground hover:text-btn-info`}
                        >
                            <Eye className="size-icon" /> {DATA.show.label}
                        </Link>
                    ) : (
                        <span aria-disabled="true" title={DATA.show.unpublished} className={`${SHOW_BTN} cursor-not-allowed opacity-50`}>
                            <Eye className="size-icon" /> {DATA.show.label}
                        </span>
                    ))}
                </div>

                {/* Título y descripción: traducibles, pestañas ES | EN */}
                <LangFields
                    form={{ register, errors, submitCount }}
                    noDefault
                    fields={[
                        { name: 'title', label: DATA.labels.title, icon: Pencil, placeholder: DATA.placeholders.title, autoFocus: true, required: true },
                        { name: 'description', label: DATA.labels.description, type: 'textarea', rows: 3, icon: AlignLeft, placeholder: DATA.placeholders.description },
                    ]}
                />

                {/* Fecha de publicación + contenido .md (en móvil, apilados) */}
                <div className={`mt-6 grid grid-cols-1 gap-4 ${dated ? "md:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]" : ""}`}>
                    {dated && <div className="w-full flex flex-col gap-2 p-4 bg-mizume-primary text-mizume-primary-foreground rounded-xl">
                        <FormField
                            type="date"
                            id="publish_date"
                            // Post::MIN_PUBLISH_DATE. El navegador no debe frenar una fecha anterior ya guardada
                            min={defaultValues?.publish_date && defaultValues.publish_date < MIN_PUBLISH_DATE ? undefined : MIN_PUBLISH_DATE}
                            label={DATA.labels.publish_date}
                            icon={CalendarDays}
                            className={FIELD_CLASS}
                            labelClass={LABEL_CLASS}
                            {...register('publish_date')}
                            error={errors.publish_date?.message}
                        />
                        {policy && (
                            <AppSelectField
                                control={control}
                                name="audience"
                                label={DATA.audience.label}
                                required
                                icon={Users}
                                className={FIELD_CLASS}
                                labelClass={LABEL_CLASS}
                                options={DATA.audience.options}
                            />
                        )}
                    </div>}

                    <PostContentField
                        T={DATA}
                        registration={register('content')}
                        files={watch('content')}
                        error={errors.content?.message}
                        locale={watch('content_locale')}
                        onLocale={(locale) => setValue('content_locale', locale, { shouldDirty: true })}
                        localeLabel={G.contentLocale}
                        locales={{ es: "Español (ES)", en: "English (EN)" }}
                    >
                        {/* Imágenes del .md que no están en el gestor: se quitarán al guardar */}
                        <PostContentImages T={G} text={markdown} items={watch('images')} />
                    </PostContentField>
                </div>

                {/* Gestor de imágenes: se envía con el formulario, en el orden de la lista */}
                <div className="mt-6">
                    <Controller
                        name="images"
                        control={control}
                        render={({ field }) => (
                            <PostGalleryManager
                                lang={lang}
                                value={field.value}
                                onChange={field.onChange}
                                initial={initialImages}
                                markdown={markdown}
                                error={errors.images?.message}
                            />
                        )}
                    />
                </div>

                {article && (
                    <div className="mt-6">
                        <PostArticleField T={DATA.article} control={control} initialWork={initialWork} initialAuthor={initialAuthor} editing={editing} />
                    </div>
                )}

                {/* Guía de publicaciones + ayuda: un solo bloque, separados por una línea (igual que en works y authors).
                    La guía solo en artículos (habla de elegir obra / autor); la ayuda de los campos, en todos */}
                <div className="mt-6 w-full flex flex-col gap-2 p-4 bg-mizume-primary text-mizume-primary-foreground rounded-xl">
                    {article && <WorkGuide guide={DATA.guide} />}
                    <HelpForms
                        className={article ? "border-t border-white/15 pt-2" : ""}
                        lang={lang}
                        helpText={DATA.help}
                        policies={article ? ["create-post"] : []}
                        notes={[
                            DATA.note,
                            dated ? DATA.hints.publish_date : DATA.hints.draft,
                            ...(policy ? [DATA.audience.hint] : []),
                            // Regla de publicación: con poco texto solo borrador o programado (lo comprueba el servidor)
                            ...(minPublishLength !== undefined
                                ? [`${G.publish(minPublishLength)}${contentLength !== undefined ? ` ${G.publishCurrent(contentLength, minPublishLength)}` : ""}`]
                                : []),
                            `${DATA.hints.content}${editing ? ` ${DATA.hints.contentEdit}` : ""}`,
                            G.unusedNote,
                            ...(article ? [DATA.article.hint] : []),
                        ]}
                    />
                </div>

                <ConsentTerms terms={terms} control={control} />

                {/* Enviar: deshabilitado mientras la petición está en curso (evita doble envío) */}
                <div className="mt-8 flex flex-row gap-4 justify-end items-end p-3">
                    <Button
                        type="submit"
                        disabled={processing}
                        aria-busy={processing}
                        className="rounded-md bg-mizume-tertiary hover-tint px-6 font-bold text-mizume-tertiary-foreground cursor-pointer transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-wait disabled:opacity-60"
                    >
                        {processing ? DATA.submit.processing : submitLabel}
                    </Button>
                    {deleteLabel !== undefined && (
                        <Button
                            type="button"
                            onClick={onDelete}
                            disabled={processing}
                            aria-busy={processing}
                            className="rounded-md bg-btn-danger hover-tint px-6 font-bold text-btn-danger-foreground cursor-pointer transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-wait disabled:opacity-60"
                        >
                            {deleteLabel}
                        </Button>
                    )}
                </div>
            </form>
        </FormPanel>
    )

})

PostForm.displayName = 'PostForm'

export default PostForm
