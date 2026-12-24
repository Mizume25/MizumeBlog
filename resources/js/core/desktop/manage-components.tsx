/**
 * @fileoverview Componentes de manage de tags
 */

import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import { forwardRef, useImperativeHandle, useState } from "react";
import { createPortal } from "react-dom";
import { BlocSelectTabs, BlocTabs } from "@/blocs/bloc-manage-info"
import { Button } from "@/components/animate-ui/components/buttons/button"
import { Pagination } from "@/components/paginator";
import { FilterSearch } from "@/core/desktop/utils-components"
import { PaginatedText } from "@/lib/utils";
import { Lang } from "@/store/lang-store";
import { MANAGE_TABS, MANAGE_TYPE, ManageTab } from "@/constants/manage-constants";
import { Paginated, Tag, TagEditRecord } from '@/types/definitions';
import { CreateTagInput, CreateTagOutput, TagSchema } from "@/types";
import { SubmitHandler, useForm } from "react-hook-form";
import { applyServerErrors } from "@/lib/form-errors";
import ConsentTerms from "@/components/consent-terms";
import useConsentTerms from "@/hooks/custom/forms/use-consent-terms";
import UnmoderatedNotice from "@/components/unmoderated-notice";
import LangFields from "@/components/lang-fields";
import HelpForms from "@/components/help-forms";
import { WorkGuide } from "@/core/desktop/forms/work-form-components";
import { TagIcon } from "lucide-react";
import type useTagManage from "@/hooks/custom/forms/use-tag-manage";

interface ManageProps {
    paginated: Paginated<Tag>,
    lang: Lang,
    /** Textos de la página en el idioma activo */
    DATA: MANAGE_TYPE,
    /** Tag seleccionado (null si no hay tags) */
    tag: Tag | null
    setTag: (v: Tag) => void
    /** Traducciones del tag seleccionado, para el formulario de edición */
    raw: TagEditRecord | null,
    search: string,
    setSearch: (v: string) => void,
    /** Lanza la búsqueda: Enter en el buscador o botón Aplicar */
    onFilter: () => void,
    /** Vacía el buscador y quita el filtro */
    onReset: () => void,
    /** Envío de los formularios (useTagManage) */
    forms: ReturnType<typeof useTagManage>,
    /** Hueco bajo los acordeones donde el formulario activo pinta sus condiciones (portal). Lo pone ManageMain */
    consentSlot?: HTMLElement | null,
}


export const ManageMain = ({ paginated, lang, ...props }: ManageProps) => {

    // Los acordeones están fuera del formulario: las condiciones se pintan aquí con un portal
    // y siguen dentro del árbol de React del formulario (mismo control de react-hook-form)
    const [consentSlot, setConsentSlot] = useState<HTMLElement | null>(null)

    return (
        <div className="bg-mizume-secondary flex-1 flex flex-col w-full lg:p-8 rounded-2xl">
            <div className="flex-1 w-full bg-mizume-primary rounded-2xl grid grid-cols-1 lg:grid-cols-4 lg:grid-rows-[1fr_auto] gap-4 p-4 *:min-w-0">
                {/* Fila 1: index + create / edit. Fila 2: guía y ayuda a todo el ancho */}
                <ManageIndex paginated={paginated} lang={lang} {...props} consentSlot={consentSlot} />

                {/* Guía de tags + ayuda general: un solo bloque, separados por una línea (igual que en works) */}
                <div className="w-full col-span-full flex flex-col gap-2 p-4 bg-mizume-secondary text-mizume-secondary-foreground rounded-2xl">
                    <WorkGuide guide={props.DATA.guide} />
                    <HelpForms
                        className="border-t border-white/15 pt-2"
                        lang={lang}
                        helpText={props.DATA.help}
                        notes={[props.DATA.form.note, props.DATA.form.name.hint]}
                    />
                </div>

                {/* Condiciones del formulario activo (crear / editar); empty:hidden evita el hueco si ya las aceptó */}
                <div ref={setConsentSlot} className="w-full col-span-full empty:hidden" />

            </div>
        </div>
    )
}



const ManageIndex = ({ ...props }: ManageProps) => {


    const { tag, setTag, paginated, lang } = props

    return (
        <>
        <div className="bg-primary-foreground lg:col-span-2 rounded-2xl p-4 flex flex-col gap-4">
            {/* Bloque de filtrado */}
            <section className="grid grid-cols-1 lg:grid-cols-12 gap-4 items-end p-4 bg-secondary rounded-2xl">
                <ManageFilter {...props} />
            </section>

            {/* Sección de etiquetas */}
            <section className="flex-1 p-4 bg-secondary rounded-2xl ">
                {paginated.data.length === 0 && <BlocTurtleMessage status="dead" text={props.DATA.list.empty} />}
                <div className="grid grid-cols-1 lg:grid-cols-4 gap-4">


                    {paginated.data.map((t) => (
                        <Badge key={t.id} tag={t} selectTag={tag} setTag={setTag} />
                    ))}


                </div>
            </section>

            <div className="col-span-full">
                <Pagination
                    prevUrl={paginated.prev_page_url}
                    nextUrl={paginated.next_page_url}
                    current={paginated.current_page}
                    last={paginated.last_page}
                    labels={PaginatedText[lang]}
                    // raws debe ir con su página: sin él, el formulario de edición no encuentra el tag
                    only={['paginated', 'raws']}
                    spanClass='text-sm font-bold text-mizume-primary-foreground'
                />
            </div>
        </div>
        <ManagePanel {...props} />
        </>
    )
}



/**
 * Panel lateral: pestañas Create | Edit.
 * BlocTabs en escritorio, BlocSelectTabs en móvil (mismo valor).
 */
const ManagePanel = ({ raw, DATA, forms, consentSlot }: ManageProps) => {

    const [tab, setTab] = useState<ManageTab>('create')

    const { createRef, editRef, processing, handleCreate, handleUpdate, handleDelete } = forms

    return (
        <div className="lg:col-span-2 bg-mizume-secondary rounded-2xl p-4 flex flex-col gap-4">
            <div className="h-16 w-full">
                <BlocTabs
                    className="hidden md:block h-full bg-secondary rounded-sm font-bold"
                    tabClassName="text-secondary-foreground"
                    indicatorClassName="bg-secondary-foreground"
                    tabs={MANAGE_TABS}
                    labels={DATA.tabs}
                    value={tab}
                    onChange={setTab}
                />

                <BlocSelectTabs
                    className="md:hidden h-full flex items-center"
                    tabs={MANAGE_TABS}
                    labels={DATA.tabs}
                    value={tab}
                    onChange={setTab}
                />
            </div>

            <div className="flex-1 bg-primary-foreground rounded-2xl p-4">
                {/* La key monta un formulario nuevo por pestaña y por tag: así useForm aplica sus defaultValues */}
                {tab === "create" ? (
                    <TagForm
                        key="create"
                        ref={createRef}
                        DATA={DATA.form}
                        onSubmit={handleCreate}
                        submitLabel={DATA.create.submit}
                        processingLabel={DATA.create.processing}
                        processing={processing}
                        consentSlot={consentSlot}
                    />
                ) : raw !== null ? (
                    <TagForm
                        key={`edit-${raw.id}`}
                        ref={editRef}
                        DATA={DATA.form}
                        onSubmit={handleUpdate}
                        submitLabel={DATA.edit.submit}
                        processingLabel={DATA.edit.processing}
                        processing={processing}
                        consentSlot={consentSlot}
                        deleteLabel={DATA.edit.delete}
                        onDelete={() => handleDelete(DATA.edit.confirm.title, DATA.edit.confirm.text)}
                        defaultValues={{
                            name: {
                                default: "",
                                es: raw.name.es ?? "",
                                en: raw.name.en ?? "",
                            }
                        }}
                    />
                ) : (
                    <p className="text-center font-bold italic p-4">{DATA.edit.empty}</p>
                )}
            </div>
        </div>
    )
}



const ManageFilter = ({ DATA, search, setSearch, onFilter, onReset }: ManageProps) => {

    return (
        <>
            <div className="lg:col-span-8 flex flex-col gap-2 min-w-0">
                <h3 className="text-secondary-foreground ps-3">{DATA.filter.title}</h3>
                <FilterSearch
                    search={search}
                    onFilter={onFilter}
                    setSearch={setSearch}
                    content="bg-input-border rounded-md p-1"
                    inputClass="w-full bg-input text-input-foreground placeholder:text-input-placeholder p-2 rounded-md outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
                    placeholder={DATA.filter.placeholder}
                />
            </div>

            <div className="lg:col-span-4 grid grid-cols-2 gap-2">
                <Button
                    variant={"default"}
                    className="w-full p-2 bg-btn-success text-btn-success-foreground"
                    onClick={onFilter}
                >
                    {DATA.filter.apply}
                </Button>
                <Button
                    variant={"default"}
                    className="w-full p-2 bg-btn-danger text-btn-danger-foreground"
                    onClick={onReset}
                >
                    {DATA.filter.reset}
                </Button>
            </div>
        </>
    )
}

interface BadgeProps {
    tag: Tag,
    selectTag: Tag | null,
    setTag: (v: Tag) => void,
}
const Badge = ({ tag, selectTag, setTag }: BadgeProps) => {

    const CHECKED = selectTag?.id === tag.id ? "bg-card-foreground text-card hover:bg-accent-foreground hover:text-accent" : "bg-card text-card-foreground hover:bg-accent hover:text-accent-foreground"

    return (
        <div className={`font-bold italic p-4 rounded-2xl w-full min-w-0 wrap-anywhere cursor-pointer duration-300 transition-transform hover:scale-105 text-center ${CHECKED}`}
        onClick={() => setTag(tag)}
        >
            {tag.name}
            {tag.status === "pending" && <UnmoderatedNotice compact className="ms-2 align-middle" />}
        </div>
    )
}

/**
 * @inteface Propiedades props de edit y create
 */
interface TagFormProps {
    /** Textos del campo, comunes a crear y editar */
    DATA: MANAGE_TYPE['form'];
    defaultValues?: Partial<CreateTagInput>;
    onSubmit: SubmitHandler<CreateTagOutput>;
    submitLabel: string;
    /** Texto del botón mientras la petición está en curso */
    processingLabel: string;
    /** Solo en edición: texto y acción del botón de borrar */
    deleteLabel?: string,
    onDelete?: () => void,
    processing?: boolean;
    /** Hueco bajo los acordeones (ManageMain) donde se pintan las condiciones */
    consentSlot?: HTMLElement | null;
}

/**
 * @interface Acciones que el formulario expone a la página (vía ref)
 */
export interface TagFormHandler {
    /** Vuelve a los valores iniciales (tras crear con éxito) */
    resetForm: () => void;
    /** Pinta en cada campo los errores del FormRequest de Laravel */
    setServerErrors: (errors: Record<string, string>) => void;
}

const TagForm = forwardRef<TagFormHandler, TagFormProps>(({ DATA, defaultValues, onSubmit, submitLabel, processingLabel, deleteLabel, onDelete, processing = false, consentSlot }, ref) => {

    // Condiciones de la comunidad (crear y editar): tras aceptarlas en un envío, back() trae
    // needsCommunityTerms = false y desaparecen de ambas pestañas
    const { terms, resolver } = useConsentTerms(TagSchema)

    const {
        register,
        control,
        handleSubmit,
        formState: { errors, submitCount },
        reset,
        setError,
    } = useForm<CreateTagInput, unknown, CreateTagOutput>({
        resolver,

        defaultValues: {
            name: { default: "", es: "", en: "" },
            ...defaultValues,
        },
    });


    // La página controla el formulario solo a través de estas dos acciones
    useImperativeHandle(ref, () => ({
        resetForm: () => reset(),
        setServerErrors: (serverErrors) => applyServerErrors(serverErrors, setError),
    }), [reset, setError]);

  
    const form = { register, errors, submitCount }

    return (
        <div className="bg-secondary text-secondary-foreground border-border/50 mx-auto rounded-lg border p-4 shadow-lg sm:p-8 w-full max-w-7xl h-full">
            <form onSubmit={handleSubmit(onSubmit, (errors) => console.log('Errores de validación:', errors))}>
                {/* Header del formulario */}
                {/* Sin alto fijo: título y badge se centran entre sí; en móvil el badge baja de línea */}
                <div className="w-full flex flex-row flex-wrap justify-between items-center gap-4 mb-10">
                    <h2 className="form_title">
                        {submitLabel}
                    </h2>
                </div>

                 <LangFields
                    form={form}
                    fields={[
                        { name: 'name', label: DATA.name.label, icon: TagIcon, placeholder: DATA.name.placeholder, autoFocus: true },
                    ]}
                />

                {/* Debajo de los acordeones, como en el resto de formularios. El portal mueve solo el DOM:
                    los checkbox siguen siendo de este formulario y su error sale al enviar */}
                {consentSlot && createPortal(
                    <ConsentTerms
                        terms={terms}
                        control={control}
                        className="mt-0 bg-mizume-secondary text-mizume-secondary-foreground rounded-2xl"
                    />,
                    consentSlot,
                )}

                {/* Enviar: deshabilitado mientras la petición está en curso (evita doble envío) */}
                <div className="mt-8 flex flex-row gap-4 justify-end items-end p-3">
                    <Button
                        type="submit"
                        disabled={processing}
                        aria-busy={processing}
                        className="rounded-md bg-mizume-tertiary hover:bg-mizume-tertiary/85 px-6 py-2 font-bold text-mizume-tertiary-foreground cursor-pointer transition-opacity  focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-wait disabled:opacity-60"
                    >
                        {processing ? processingLabel : submitLabel}
                    </Button>
                    {deleteLabel !== undefined ? (
                        <Button
                            type="button"
                            onClick={onDelete}
                            disabled={processing}
                            aria-busy={processing}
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
