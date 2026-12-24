/**
 * @fileoverview Componentes del formulario de creación / edición de works
 */

import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import LangFields from "@/components/lang-fields"
import InputError from "@/components/input-error"
import { CATEGORY_SELECT, MEDIUM_BY_CATEGORY, WORK_FORM_TYPE, WORK_PLACEHOLDERS } from "@/constants/work-form-constants"
import { CreateWorkInput, CreateWorkOutput } from "@/types"
import FormField from "@/components/form-label"
import SearchSelect from "@/components/search-select"
import { Accordion, Dialog } from '@animate-ui/react/primitives/radix-ui';
import { useState } from "react"
import { Book, Calendar, Check, ChevronDown, ImageIcon, Languages, Library, LetterText, Pencil, Plus, Search, Tags, X, XIcon } from "lucide-react"
import { Control, Controller, FieldErrors, UseFormRegister, useController, useFormState } from "react-hook-form"
import {
    Button as AriaButton,
    ListBox,
    ListBoxItem,
    Popover,
    Select,
    SelectionIndicator,
    SelectValue,
} from '@animate-ui/react/primitives/react-aria';
import { Category, ImportedTexts, Medium, SeriesOption, Tag } from "@/types/definitions"
import { lockedNotes } from "@/lib/imported-texts"
import { IMAGE_TYPES } from "@/lib/schema-messages"
import type { AuthorLocal } from "@/pages/panel/workshop/entities/work/create"
import { WORK_DETAILS } from "@/constants/work-details-constants"
import { WorkDetailsFields, WorkLinksField } from "@/core/desktop/forms/work-details-fields"
import HelpForms from "@/components/help-forms"
import { Lang } from "@/store/lang-store"
import { Checkbox, CheckboxIndicator } from "@/components/animate-ui/primitives/radix/checkbox"
import { usePage } from "@inertiajs/react"
import { SharedData } from "@/types"

interface WorkLangFieldsProps {
    DATA: WORK_FORM_TYPE
    /** URL a mostrar en la portada: archivo elegido o portada guardada */
    coverPreview: string | null
    /** Todas las tags disponibles (Tag::all()) */
    tags: Tag[]
    /** Autores para el select: { id, name } */
    authors: AuthorLocal[]
    /** Series que ya existen, sin los universos */
    series: SeriesOption[]
    /** Ids marcados: Set para comprobar en O(1) al pintar */
    selectedTagIds: ReadonlySet<number>
    /** Marca / desmarca una tag */
    refreshTags: (tag: Tag) => void,
    lang: Lang,
    register: UseFormRegister<CreateWorkInput>
    errors: FieldErrors<CreateWorkInput>
    /** formState.submitCount: al enviar, salta a la pestaña que tenga errores */
    submitCount: number
    /** Para los campos controlados (select de categoría) */
    control: Control<CreateWorkInput, unknown, CreateWorkOutput>
    /** Textos importados en solo lectura (sinopsis en inglés) */
    imported?: ImportedTexts
}

/** Mismo marco para buscadores y selects: todos los controles del bloque miden igual */
const FIELD_FRAME = "bg-input-border rounded-md p-1"
const FIELD_CONTROL = "h-10 w-full bg-input text-input-foreground px-3 rounded-md outline-none focus-visible:ring-2 focus-visible:ring-input-focus"

/**
 * Campos traducibles del work:
 * - Título: con "Por defecto", que rellena al enviar los idiomas vacíos.
 * - Sinopsis: solo ES | EN; el idioma que falte no se copia.
 */
export const WorkLangFields = ({ DATA, control, coverPreview, tags, authors, series, selectedTagIds, refreshTags, lang, imported = null, ...form }: WorkLangFieldsProps) => {
    return (
        <section className="w-full grid grid-cols-1 lg:grid-cols-2 lg:grid-rows-[auto_auto_auto] gap-3 md:gap-4 items-start">

            <div className="bg-mizume-secondary border-mizume-primary border-2 w-full h-full rounded-xl flex flex-col gap-4 p-8">
                <WorkCoverField
                    label={DATA.labels.cover}
                    preview={coverPreview}
                    register={form.register}
                    error={form.errors.cover?.message}
                />
            </div>
            {/* Título + botón de etiquetas debajo */}
            <div className="w-full flex flex-col gap-3">
                <LangFields
                    form={form}
                    fields={[
                        { name: 'title', label: DATA.labels.title, icon: Book, placeholder: WORK_PLACEHOLDERS.title, autoFocus: true },
                    ]}
                />
                <WorkTagsField DATA={DATA} control={control} tags={tags} selectedTagIds={selectedTagIds} refreshTags={refreshTags} />
            </div>
            {/* Autor, categoría, medio y fecha de publicación */}
            <LabelSelect DATA={DATA} control={control} authors={authors} series={series} register={form.register} errors={form.errors} />

            {/* Sinopsis (opcional, ES | EN) + abreviatura debajo, fuera de las pestañas: un solo valor en inglés */}
            <div className="w-full flex flex-col gap-3">
                <LangFields
                    form={form}
                    noDefault
                    fields={[
                        { name: 'sinopsi', type: 'textarea', label: DATA.labels.sinopsi, icon: Pencil, placeholder: WORK_PLACEHOLDERS.sinopsi, rows: 6, locked: lockedNotes(imported, 'sinopsi', DATA.hints.locked) },
                    ]}
                />

                <div className="w-full p-3 md:p-4 bg-mizume-fourthary rounded-xl">
                    <div className="w-full flex flex-col gap-2 bg-secondary-foreground p-4 md:p-6 rounded-md">
                        <FormField
                            type="input"
                            id="abbreviation"
                            label={DATA.labels.abbreviation}
                            icon={LetterText}
                            placeholder={WORK_PLACEHOLDERS.abbreviation}
                            maxLength={15}
                            className="flex flex-col gap-1"
                            labelClass="flex flex-row items-center gap-2 text-secondary font-bold"
                            {...form.register('abbreviation')}
                            error={form.errors.abbreviation?.message}
                        />
                    </div>
                    <WorkSynonymsField DATA={DATA} control={control} />
                    <WorkDetailsFields control={control} register={form.register} errors={form.errors} lang={lang} />
                    <WorkLinksField control={control} register={form.register} errors={form.errors} lang={lang} />
                </div>
            </div>

            {/* Guía del work + ayuda general: un solo bloque, separados por una línea */}
            <div className="w-full col-span-full flex flex-col gap-2 p-4 bg-mizume-primary text-mizume-primary-foreground rounded-xl">
                <WorkGuide guide={DATA.guide} />
                <HelpForms
                    className="border-t border-white/15 pt-2"
                    lang={lang}
                    policies={["create-work", "import-works"]}
                    notes={[DATA.hints.one_language, DATA.hints.title, DATA.hints.sinopsi, DATA.hints.abbreviation, DATA.hints.synonyms, ...WORK_DETAILS[lang].form.notes, DATA.hints.series, DATA.hints.is_adult]}
                />
            </div>
        </section>
    )
}

const MAX_SYNONYMS = 30

/** Misma comparación que el servidor (StringList::key): sin mayúsculas ni tildes */
const synonymKey = (value: string) => value.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '').replace(/\s+/g, ' ').trim()

/**
 * Títulos alternativos: se escriben de uno en uno (Intro o «Añadir») y se quitan con su «x».
 * Los repetidos no se añaden. Todos los botones son type="button": no envían el formulario.
 */
export const WorkSynonymsField = ({ DATA, control }: Pick<WorkLangFieldsProps, 'DATA' | 'control'>) => {
    const { field, fieldState } = useController({ control, name: 'synonyms' })
    const [draft, setDraft] = useState('')
    const T = DATA.synonyms
    const list = field.value ?? []
    const full = list.length >= MAX_SYNONYMS

    const add = () => {
        const value = draft.replace(/\s+/g, ' ').trim()
        if (!value || full) return
        if (!list.some((item) => synonymKey(item) === synonymKey(value))) field.onChange([...list, value])
        setDraft('')
    }

    const remove = (index: number) => field.onChange(list.filter((_, i) => i !== index))

    // Errores de la lista o de un elemento (synonyms.3: demasiado largo)
    const itemError = Array.isArray(fieldState.error) ? fieldState.error.find(Boolean)?.message : undefined
    const error = fieldState.error?.message ?? itemError

    return (
        <div className="w-full flex flex-col gap-2 bg-secondary-foreground p-4 md:p-6 rounded-md mt-3">
            <label htmlFor="synonyms-input" className="flex flex-row items-center gap-2 text-secondary font-bold">
                <Languages className="size-5" aria-hidden="true" />
                {DATA.labels.synonyms}
            </label>
            <div className="flex gap-2">
                <input
                    id="synonyms-input"
                    value={draft}
                    maxLength={150}
                    disabled={full}
                    placeholder={T.placeholder}
                    aria-describedby={full ? "synonyms-full" : undefined}
                    onChange={(e) => setDraft(e.target.value)}
                    onKeyDown={(e) => {
                        if (e.key === 'Enter') {
                            e.preventDefault()
                            add()
                        }
                    }}
                    onBlur={field.onBlur}
                    className={FIELD_CONTROL}
                />
                <button type="button" onClick={add} disabled={full || !draft.trim()} className="inline-flex shrink-0 items-center gap-1 rounded-md bg-mizume-primary px-3 text-sm font-bold text-mizume-primary-foreground disabled:opacity-50">
                    <Plus className="size-4" aria-hidden="true" />
                    {T.add}
                </button>
            </div>
            {list.length > 0 && (
                <ul className="flex flex-wrap gap-2" aria-label={DATA.labels.synonyms}>
                    {list.map((synonym, index) => (
                        <li key={`${synonym}-${index}`} className="inline-flex items-center gap-1 rounded-full bg-mizume-secondary px-3 py-1 text-sm text-mizume-secondary-foreground">
                            <span className="max-w-60 truncate" title={synonym}>{synonym}</span>
                            <button type="button" onClick={() => remove(index)} aria-label={`${T.remove} ${synonym}`} className="rounded-full p-0.5 hover:bg-black/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus">
                                <X className="size-3.5" aria-hidden="true" />
                            </button>
                        </li>
                    ))}
                </ul>
            )}
            {/* Estado, no ayuda: por qué ya no se puede añadir */}
            {full && <p id="synonyms-full" className="text-xs font-bold">{T.full}</p>}
            <InputError message={error} />
        </div>
    )
}

interface WorkGuideProps {
    guide: WORK_FORM_TYPE['guide']
    className?: string
}

/**
 * Guía propia del work: duplicados, neutralidad de la ficha y qué pasa al enviarla.
 * Mismo acordeón que HelpForms: el chevron gira con data-state del Trigger.
 */
export const WorkGuide = ({ guide, className }: WorkGuideProps) => (
    <div className={className}>
        <h3 className="px-3 pb-2 text-sm font-bold uppercase tracking-wide opacity-80">{guide.header}</h3>
        <Accordion.Root type="single" collapsible className="flex flex-col">
            {guide.sections.map((section) => (
                <Accordion.Item
                    key={section.value}
                    value={section.value}
                    className="rounded-lg border-b border-white/15 transition-colors last:border-b-0 data-[state=open]:bg-white/5"
                >
                    <Accordion.Header className="flex">
                        <Accordion.Trigger className="group flex w-full cursor-pointer items-center justify-between gap-4 rounded-lg px-3 py-3 text-left text-xl font-bold italic outline-none transition-colors hover:bg-white/10 focus-visible:ring-2 focus-visible:ring-white/60">
                            {section.header}
                            <ChevronDown
                                aria-hidden
                                className="size-5 shrink-0 transition-transform duration-300 ease-out group-data-[state=open]:rotate-180"
                            />
                        </Accordion.Trigger>
                    </Accordion.Header>
                    <Accordion.Content>
                        <div className="flex flex-col gap-3 px-3 pt-1 pb-4 text-sm leading-relaxed">
                            <ul className="flex list-disc flex-col gap-1.5 pl-5 opacity-90">
                                {section.items.map((item) => <li key={item}>{item}</li>)}
                            </ul>
                            {'example' in section && section.example && (
                                <div className="grid grid-cols-1 gap-2 md:grid-cols-2">
                                    <p className="flex gap-2 rounded-md bg-white/10 p-3">
                                        <Check aria-hidden className="mt-0.5 size-4 shrink-0 text-green-300" />
                                        <span><strong>{section.example.good_label}:</strong> {section.example.good}</span>
                                    </p>
                                    <p className="flex gap-2 rounded-md bg-white/10 p-3">
                                        <X aria-hidden className="mt-0.5 size-4 shrink-0 text-red-300" />
                                        <span><strong>{section.example.bad_label}:</strong> {section.example.bad}</span>
                                    </p>
                                </div>
                            )}
                        </div>
                    </Accordion.Content>
                </Accordion.Item>
            ))}
        </Accordion.Root>
    </div>
)

type LabelSelectProps = Pick<WorkLangFieldsProps, 'DATA' | 'control' | 'authors' | 'series' | 'register' | 'errors'>

/** Bloque de autor + categoría + medio (dependiente de la categoría) + fecha de publicación */
const LabelSelect = ({ DATA, control, authors, series, register, errors }: LabelSelectProps) => {
    const { field: medium, fieldState: mediumState } = useController({ control, name: 'medium' })
    return (
        <div className="bg-mizume-primary border-mizume-secondary border-2 w-full h-full rounded-xl flex flex-col gap-4 p-8">
            <h3 className="text-mizume-primary-foreground font-bold text-xl italic border-b-2">{DATA.labels.author}</h3>
            <WorkAuthorsField DATA={DATA} control={control} authors={authors} />

            <h3 className="text-mizume-primary-foreground font-bold text-xl italic border-b-2">{DATA.labels.category}</h3>
            <Controller
                control={control}
                name="category"
                render={({ field, fieldState }) => (
                    <>
                        <WorkCategorySelect
                            DATA={DATA}
                            value={field.value}
                            onChange={(category) => {
                                field.onChange(category)
                                // El medio elegido no pertenece a la nueva categoría: pasa al primero de esta
                                if (!medium.value || !isMediumOf(category, medium.value)) medium.onChange(MEDIUM_BY_CATEGORY[category][0])
                            }}
                            onBlur={field.onBlur}
                            error={fieldState.error?.message}
                        />

                        <h3 className="text-mizume-primary-foreground font-bold text-xl italic border-b-2">{DATA.labels.medium}</h3>
                        <WorkMediumSelect
                            DATA={DATA}
                            category={field.value}
                            value={medium.value}
                            onChange={medium.onChange}
                            onBlur={medium.onBlur}
                            error={mediumState.error?.message}
                        />
                    </>
                )}
            />

            <FormField
                type="date"
                id="publish_date"
                label={DATA.labels.publish_date}
                icon={Calendar}
                className="flex flex-col gap-2"
                labelClass="text-mizume-primary-foreground font-bold text-xl italic border-b-2 flex flex-row items-center gap-2"
                {...register('publish_date')}
                error={errors.publish_date?.message}
            />

            {/* Las series se crean en el taller; aquí se elige una, con buscador */}
            <Controller
                control={control}
                name="series_id"
                render={({ field, fieldState }) => (
                    <SearchSelect
                        label={<><Library size={20} aria-hidden="true" /> {DATA.labels.series}</>}
                        labelClass="text-mizume-primary-foreground font-bold text-xl italic border-b-2 flex flex-row items-center gap-2"
                        options={series.map(({ id, name, parent }) => ({ id, name, hint: parent }))}
                        value={field.value ?? null}
                        onChange={field.onChange}
                        onBlur={field.onBlur}
                        error={fieldState.error?.message}
                        TEXT={DATA.select_series}
                    />
                )}
            />

            <WorkAdultField DATA={DATA} control={control} />
        </div>
    )
}

/**
 * «Obra para mayores de 18». Marcarla, cualquier editor; una vez guardada así, solo un administrador la desmarca
 * (el servidor lo comprueba igual: WorkPolicy::unmarkAdult)
 */
const WorkAdultField = ({ DATA, control }: Pick<WorkLangFieldsProps, 'DATA' | 'control'>) => {
    const { field } = useController({ control, name: 'is_adult' })
    const { defaultValues } = useFormState({ control })
    const isAdmin = usePage<SharedData>().props.auth.user?.role === 'admin'

    const locked = defaultValues?.is_adult === true && !isAdmin

    return (
        <div className="flex items-center gap-3 text-mizume-primary-foreground">
            <Checkbox
                id="is_adult"
                ref={field.ref}
                checked={field.value === true}
                disabled={locked}
                onCheckedChange={(value) => field.onChange(value === true)}
                onBlur={field.onBlur}
                className="flex size-5 shrink-0 cursor-pointer items-center justify-center rounded-sm border-2 border-current focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-not-allowed disabled:opacity-60"
            >
                <CheckboxIndicator className="size-3.5" />
            </Checkbox>
            <label htmlFor="is_adult" className="cursor-pointer font-bold">{DATA.labels.is_adult}</label>
        </div>
    )
}

type WorkTagsFieldProps = Pick<WorkLangFieldsProps, 'DATA' | 'tags' | 'selectedTagIds' | 'refreshTags'>

/** Píldora base: ancho según el texto, mismo aspecto en la tarjeta y en el diálogo */
const TAG_PILL = "inline-flex max-w-full items-center gap-1.5 rounded-full px-3 py-1 text-sm font-medium"
const FOCUS_RING = "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"

/** Minúsculas y sin tildes: "fantasia" encuentra "Fantasía" */
const normalize = (value: string) => value.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').trim()

/**
 * Campo de etiquetas: tarjeta con las elegidas (quitables con ×) + diálogo para elegirlas.
 * Cabecera y estado vacío son Dialog.Trigger del mismo Root.
 * Todos los botones son type="button" para que no envíen el formulario.
 */
export const WorkTagsField = ({ DATA, control, tags, selectedTagIds, refreshTags }: WorkTagsFieldProps & Pick<WorkLangFieldsProps, 'control'>) => {
    // field.ref va en el botón: al enviar con error, react-hook-form lleva el foco (y el scroll) hasta aquí
    const { field, fieldState } = useController({ control, name: 'tags' })
    const error = fieldState.error?.message
    const selected = tags.filter((tag) => selectedTagIds.has(tag.id))
    const T = DATA.tags_dialog

    return (
        <Dialog.Root>
            <div className={`w-full flex flex-col gap-3 rounded-2xl border-2 ${error ? 'border-red-600 dark:border-red-400' : 'border-mizume-secondary'} bg-mizume-primary p-5 text-mizume-primary-foreground`}>
                <div className="flex items-center justify-between gap-3 border-b-2 pb-1">
                    <h3 className="flex items-center gap-2 text-xl font-bold italic">
                        <Tags className="size-5" aria-hidden="true" />
                        {DATA.labels.tags}
                        <span className="rounded-full bg-mizume-secondary px-2 text-sm not-italic text-mizume-secondary-foreground">
                            {selected.length}
                        </span>
                    </h3>
                    <Dialog.Trigger ref={field.ref} type="button" aria-describedby={error ? 'work-tags-error' : undefined} className={`flex items-center gap-1.5 rounded-md bg-mizume-fourthary px-3 py-1.5 text-sm font-bold text-mizume-fourthary-foreground cursor-pointer transition-opacity hover:opacity-80 ${FOCUS_RING}`}>
                        {selected.length ? <Pencil className="size-4" aria-hidden="true" /> : <Plus className="size-4" aria-hidden="true" />}
                        {selected.length ? T.edit : T.add}
                    </Dialog.Trigger>
                </div>

                {selected.length ? (
                    <ul className="flex max-h-40 flex-wrap gap-2 overflow-y-auto p-0.5">
                        {selected.map((tag) => (
                            <li key={tag.id} className={`${TAG_PILL} bg-mizume-secondary pr-1 text-mizume-secondary-foreground`}>
                                <span className="truncate">{tag.name}</span>
                                <button
                                    type="button"
                                    onClick={() => refreshTags(tag)}
                                    aria-label={`${T.remove} ${tag.name}`}
                                    className={`rounded-full p-0.5 cursor-pointer opacity-85 transition hover:bg-black/15 hover:opacity-100 ${FOCUS_RING}`}
                                >
                                    <X className="size-3.5" aria-hidden="true" />
                                </button>
                            </li>
                        ))}
                    </ul>
                ) : (
                    <Dialog.Trigger type="button" className={`w-full rounded-lg border-2 border-dashed border-current/30 px-4 py-5 text-sm opacity-85 cursor-pointer transition hover:opacity-100 ${FOCUS_RING}`}>
                        {T.empty}
                    </Dialog.Trigger>
                )}
            </div>
            <InputError id="work-tags-error" role="alert" message={error} />

            <WorkTagsDialogContent DATA={DATA} tags={tags} selectedTagIds={selectedTagIds} refreshTags={refreshTags} />
        </Dialog.Root>
    )
}

/** Contenido del diálogo: buscador + píldoras conmutables (aria-pressed) + Limpiar / Listo */
const WorkTagsDialogContent = ({ DATA, tags, selectedTagIds, refreshTags }: WorkTagsFieldProps) => {
    const [query, setQuery] = useState('')
    const T = DATA.tags_dialog
    const q = normalize(query)
    const visible = q ? tags.filter((tag) => normalize(tag.name).includes(q)) : tags

    // refreshTags lee getValues en cada llamada: se puede encadenar sin perder cambios
    const clear = () => tags.forEach((tag) => selectedTagIds.has(tag.id) && refreshTags(tag))

    return (
        <Dialog.Portal>
            <Dialog.Overlay className="fixed inset-0 z-50 bg-black/50 backdrop-blur-sm" />
            {/* Centrado con inset + m-auto (sin translate): la animación de animate-ui usa transform */}
            <Dialog.Content
                onCloseAutoFocus={() => setQuery('')}
                className="fixed inset-0 z-50 m-auto flex h-fit max-h-[85vh] w-[calc(100%-2rem)] max-w-3xl flex-col gap-4 rounded-xl bg-popover p-6 text-popover-foreground shadow-xl outline-none"
            >
                <div className="flex flex-col gap-1.5 pr-8">
                    <Dialog.Title className="text-lg font-bold">{T.title}</Dialog.Title>
                    <Dialog.Description className="text-sm opacity-85">{T.description}</Dialog.Description>
                </div>

                <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <div className={`${FIELD_FRAME} flex-1`}>
                        <div className="relative">
                            <Search className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 opacity-85" aria-hidden="true" />
                            <input
                                type="search"
                                value={query}
                                onChange={(e) => setQuery(e.target.value)}
                                placeholder={T.search}
                                aria-label={T.search}
                                className={`${FIELD_CONTROL} pl-9`}
                            />
                        </div>
                    </div>
                    <span className="shrink-0 text-sm opacity-85" aria-live="polite">
                        {selectedTagIds.size} {T.selected}
                    </span>
                </div>

                {/* Solo la lista hace scroll; cabecera y botones quedan fijos */}
                <div className="min-h-24 flex-1 overflow-y-auto p-1">
                    {visible.length ? (
                        <div className="flex flex-wrap gap-2">
                            {visible.map((tag) => {
                                const checked = selectedTagIds.has(tag.id)
                                return (
                                    <button
                                        key={tag.id}
                                        type="button"
                                        aria-pressed={checked}
                                        onClick={() => refreshTags(tag)}
                                        className={`${TAG_PILL} border-2 cursor-pointer transition-colors ${FOCUS_RING} ${checked
                                            ? 'border-mizume-secondary bg-mizume-secondary text-mizume-secondary-foreground'
                                            : 'border-current/20 hover:border-mizume-secondary'}`}
                                    >
                                        {checked
                                            ? <Check className="size-4 shrink-0" aria-hidden="true" />
                                            : <Tags className="size-4 shrink-0 opacity-85" aria-hidden="true" />}
                                        <span className="truncate">{tag.name}</span>
                                    </button>
                                )
                            })}
                        </div>
                    ) : (
                        <BlocTurtleMessage status="dead" text={tags.length ? T.no_results : T.no_tags} />
                    )}
                </div>

                <div className="flex items-center justify-between gap-2 border-t border-current/10 pt-4">
                    <button
                        type="button"
                        onClick={clear}
                        disabled={!selectedTagIds.size}
                        className={`rounded-md px-4 py-2 text-sm font-bold cursor-pointer opacity-85 transition hover:opacity-100 disabled:cursor-not-allowed disabled:opacity-30 ${FOCUS_RING}`}
                    >
                        {T.clear}
                    </button>
                    <Dialog.Close type="button" className={`rounded-md bg-mizume-fourthary px-4 py-2 font-bold text-mizume-fourthary-foreground cursor-pointer hover:opacity-80 ${FOCUS_RING}`}>
                        {T.close}
                    </Dialog.Close>
                </div>

                <Dialog.Close type="button" aria-label={T.close} className={`absolute top-4 right-4 rounded-md p-1 cursor-pointer opacity-85 hover:opacity-100 ${FOCUS_RING}`}>
                    <XIcon className="size-4" aria-hidden="true" />
                </Dialog.Close>
            </Dialog.Content>
        </Dialog.Portal>
    )
}

interface WorkCoverFieldProps {
    label: string
    /** URL a mostrar: archivo elegido o portada guardada; null = hueco vacío */
    preview: string | null
    register: UseFormRegister<CreateWorkInput>
    error?: string
}

/**
 * Portada del work: el recuadro entero es el <label> del input file.
 * El input es `sr-only` (no `hidden`) para que siga siendo accesible con teclado.
 */
export const WorkCoverField = ({ label, preview, register, error }: WorkCoverFieldProps) => (
    // Ocupa todo el alto del padre (flex-1); el ancho sale de la proporción de carátula (2:3) y va centrado
    <div className="flex w-full min-h-64 flex-1 flex-col items-center gap-1">
        <label className="relative flex h-full max-w-full aspect-2/3 cursor-pointer flex-col items-center justify-center gap-2 overflow-hidden rounded-2xl border-4 border-dotted border-white/50 bg-white/30 transition-transform duration-150 hover:scale-105 focus-within:ring-2 focus-within:ring-input-focus">
            {preview ? (
                <img src={preview} alt={label} className="absolute inset-0 h-full w-full object-cover" />
            ) : (
                <>
                    <span className="font-bold text-mizume-primary-foreground">{label}</span>
                    <ImageIcon className="font-bold text-mizume-primary-foreground" aria-hidden="true" />
                </>
            )}
            <input type="file" accept={IMAGE_TYPES.join(',')} className="sr-only" {...register('cover')} />
        </label>
        <InputError message={error} />
    </div>
)

/** ¿El medio pertenece a la categoría? */
const isMediumOf = (category: Category, medium: Medium) =>
    (MEDIUM_BY_CATEGORY[category] as readonly Medium[]).includes(medium)

interface WorkMediumSelectProps {
    DATA: WORK_FORM_TYPE
    /** Categoría elegida: decide qué medios se ofrecen */
    category?: Category
    value?: Medium
    onChange: (medium: Medium) => void
    onBlur?: () => void
    error?: string
}

/**
 * Select del medio del work, filtrado por categoría (MEDIUM_BY_CATEGORY). Controlado.
 * Sin placeholder: si el valor no es de la categoría, se muestra el primer medio de esta.
 */
export const WorkMediumSelect = ({ DATA, category = CATEGORY_SELECT[0], value, onChange, onBlur, error }: WorkMediumSelectProps) => {
    const options: readonly Medium[] = MEDIUM_BY_CATEGORY[category]
    const selected = value && options.includes(value) ? value : options[0]

    return (
        <div className="flex flex-col gap-1">
            <Select
                aria-label={DATA.select_medium.title}
                value={selected}
                onChange={(key) => key && onChange(key as Medium)}
                onBlur={onBlur}
                isInvalid={!!error}
                className={FIELD_FRAME}
            >
                <AriaButton className={`${FIELD_CONTROL} flex cursor-pointer items-center justify-between gap-2 text-left capitalize`}>
                    <SelectValue className="truncate" />
                    <ChevronDown className="size-4 shrink-0" aria-hidden="true" />
                </AriaButton>
                <Popover placement="bottom start" offset={4} className="w-(--trigger-width)">
                    <ListBox className="bg-popover text-popover-foreground p-2 rounded-xl">
                        {options.map((key) => (
                            <ListBoxItem key={key} id={key} textValue={DATA.select_medium.options[key]} className="capitalize outline-none py-2 bg-popover cursor-pointer text-item-foreground flex flex-row-reverse justify-center items-center data-focused:bg-item-hover data-selected:text-item-active-foreground">
                                {DATA.select_medium.options[key]}
                                <SelectionIndicator animation="pop">✓</SelectionIndicator>
                            </ListBoxItem>
                        ))}
                    </ListBox>
                </Popover>
            </Select>
            <InputError message={error} />
        </div>
    )
}

interface WorkCategorySelectProps {
    DATA: WORK_FORM_TYPE
    value?: Category
    onChange: (category: Category) => void
    onBlur?: () => void
    error?: string
}

/**
 * Select de la categoría del work (literatura | animemanga). Controlado.
 *
 * @example
 * <Controller control={control} name="category" render={({ field, fieldState }) => (
 *     <WorkCategorySelect DATA={DATA} value={field.value} onChange={field.onChange} onBlur={field.onBlur} error={fieldState.error?.message} />
 * )} />
 */
export const WorkCategorySelect = ({ DATA, value, onChange, onBlur, error }: WorkCategorySelectProps) => (
    <div className="flex flex-col gap-1">
        <Select
            aria-label={DATA.select.title}
            value={value ?? CATEGORY_SELECT[0]}
            onChange={(key) => key && onChange(key as Category)}
            onBlur={onBlur}
            isInvalid={!!error}
            className={FIELD_FRAME}
        >
            <AriaButton className={`${FIELD_CONTROL} flex cursor-pointer items-center justify-between gap-2 text-left capitalize`}>
                <SelectValue className="truncate" />
                <ChevronDown className="size-4 shrink-0" aria-hidden="true" />
            </AriaButton>
            <Popover placement="bottom start" offset={4} className="w-(--trigger-width)">
                <ListBox className="bg-popover text-popover-foreground p-2 rounded-xl">
                    {CATEGORY_SELECT.map((key) => (
                        <ListBoxItem key={key} id={key} textValue={DATA.select.options[key]} className="capitalize outline-none py-2 bg-popover cursor-pointer text-item-foreground flex flex-row-reverse justify-center items-center data-focused:bg-item-hover data-selected:text-item-active-foreground">
                            {DATA.select.options[key]}
                            <SelectionIndicator animation="pop">✓</SelectionIndicator>
                        </ListBoxItem>
                    ))}
                </ListBox>
            </Popover>
        </Select>
        <InputError message={error} />
    </div>
)

/** Máximo de autores por work (igual que zList(..., 1, 10) en WorkSchema) */
const MAX_AUTHORS = 10

type WorkAuthorsFieldProps = Pick<WorkLangFieldsProps, 'DATA' | 'control' | 'authors'>

/**
 * Lista de autores del work (campo `authors: number[]`).
 * Un select por autor; "Añadir autor" abre otro con el primer autor aún no elegido.
 * Cada select desactiva los autores ya elegidos en los demás, así no se repiten.
 * El primero no se puede quitar: el work necesita al menos un autor.
 */
const WorkAuthorsField = ({ DATA, control, authors }: WorkAuthorsFieldProps) => {
    const { field, fieldState } = useController({ control, name: 'authors' })
    const selected: number[] = field.value ?? []

    const nextFree = authors.find((author) => !selected.includes(author.id))
    const canAdd = !!nextFree && selected.length < MAX_AUTHORS

    const update = (ids: number[]) => field.onChange(ids)

    return (
        <div className="flex flex-col gap-2">
            {authors.length === 0 && selected.length === 0 && <BlocTurtleMessage status="dead" text={DATA.select_author.empty} className="p-2" imageClassName="h-20 w-20" />}

            {selected.map((authorId, index) => (
                <div key={`${index}-${authorId}`} className="flex items-start gap-2">
                    <div className="flex-1">
                        <WorkAuthorSelect
                            DATA={DATA}
                            authors={authors}
                            value={authorId}
                            disabledIds={selected.filter((id) => id !== authorId)}
                            onChange={(id) => update(selected.map((current, i) => (i === index ? id : current)))}
                            onBlur={field.onBlur}
                        />
                    </div>
                    {index > 0 && (
                        <button
                            type="button"
                            aria-label={DATA.select_author.remove}
                            title={DATA.select_author.remove}
                            onClick={() => update(selected.filter((_, i) => i !== index))}
                            className="h-12 w-12 shrink-0 flex items-center justify-center rounded-md bg-input text-input-foreground cursor-pointer hover:opacity-80"
                        >
                            <X className="size-4" aria-hidden="true" />
                        </button>
                    )}
                </div>
            ))}

            <button
                type="button"
                disabled={!canAdd}
                onClick={() => nextFree && update([...selected, nextFree.id])}
                className="self-start flex items-center gap-2 px-3 py-2 rounded-md bg-input text-input-foreground cursor-pointer hover:opacity-80 disabled:cursor-not-allowed disabled:opacity-50"
            >
                <Plus className="size-4" aria-hidden="true" />
                {DATA.select_author.add}
            </button>

            <InputError message={fieldState.error?.message} />
        </div>
    )
}

interface WorkAuthorSelectProps {
    DATA: WORK_FORM_TYPE
    /** Autores disponibles: { id, name } con name = display_name (seudónimo o nombre + apellido) */
    authors: AuthorLocal[]
    /** Id del autor elegido; undefined = sin elegir (se muestra el placeholder) */
    value?: number
    /** Autores elegidos en otros selects: se muestran pero no se pueden elegir */
    disabledIds?: number[]
    onChange: (authorId: number) => void
    onBlur?: () => void
    error?: string
}

/**
 * Select del autor del work. Controlado; el valor es el id del autor.
 * Por defecto, el primer autor de la lista (igual que categoría); el placeholder solo se ve si no hay autores.
 *
 * @example
 * <Controller control={control} name="author" render={({ field, fieldState }) => (
 *     <WorkAuthorSelect DATA={DATA} authors={authors} value={field.value} onChange={field.onChange} onBlur={field.onBlur} error={fieldState.error?.message} />
 * )} />
 */
export const WorkAuthorSelect = ({ DATA, authors, value, disabledIds, onChange, onBlur, error }: WorkAuthorSelectProps) => (
    <div className="flex flex-col gap-1">
        <Select
            aria-label={DATA.select_author.title}
            placeholder={DATA.select_author.placeholder}
            value={value ?? authors[0]?.id ?? null}
            disabledKeys={disabledIds}
            onChange={(key) => key != null && onChange(Number(key))}
            onBlur={onBlur}
            isInvalid={!!error}
            isDisabled={authors.length === 0}
            className={FIELD_FRAME}
        >
            <AriaButton className={`${FIELD_CONTROL} flex cursor-pointer items-center justify-between gap-2 text-left data-disabled:cursor-not-allowed data-disabled:opacity-60`}>
                <SelectValue className="truncate data-placeholder:opacity-60">
                    {({ isPlaceholder, defaultChildren }) =>
                        isPlaceholder && authors.length === 0 ? DATA.select_author.empty : defaultChildren
                    }
                </SelectValue>
                <ChevronDown className="size-4 shrink-0" aria-hidden="true" />
            </AriaButton>
            <Popover placement="bottom start" offset={4} className="w-(--trigger-width)">
                {/* Puede haber muchos autores: la lista hace scroll */}
                <ListBox className="bg-popover text-popover-foreground p-2 rounded-xl max-h-64 overflow-y-auto">
                    {authors.map((author) => (
                        <ListBoxItem key={author.id} id={author.id} textValue={author.name} className="outline-none py-2 bg-popover cursor-pointer text-item-foreground flex flex-row-reverse justify-center items-center data-focused:bg-item-hover data-selected:text-item-active-foreground data-disabled:opacity-40 data-disabled:cursor-not-allowed">
                            {author.name}
                            <SelectionIndicator animation="pop">✓</SelectionIndicator>
                        </ListBoxItem>
                    ))}
                </ListBox>
            </Popover>
        </Select>
        <InputError message={error} />
    </div>
)
