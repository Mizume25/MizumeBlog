/**
 * @fileoverview Componentes del formulario público de reclamaciones (forms/claim)
 */

import AppCheckbox from "@/components/app-checkbox"
import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import FormField from "@/components/form-label"
import RequiredMark from "@/components/required-mark"
import InputError from "@/components/input-error"
import { CLAIM_FORM_TYPE, CLAIM_PLACEHOLDERS } from "@/constants/claim-form-constants"
import HelpForms from "@/components/help-forms"
import { GalleryPicker } from "@/core/desktop/forms/gallery-picker"
import { WorkGuide } from "@/core/desktop/forms/work-form-components"
import { cn } from "@/lib/utils"
import { useLangStore } from "@/store/lang-store"
import { CLAIM_TARGETS, CreateClaimInput, CreateClaimOutput } from "@/types"
import { ClaimLimits, ClaimMedia, ClaimTarget } from "@/types/custom/claims-types"
import { router } from "@inertiajs/react"
import { ExternalLink, FileText, ImageIcon, Link2, Mail, MessageSquare, Pencil, Plus, Search, Trash2, User } from "lucide-react"
import { useMemo, useState } from "react"
import { Control, FieldErrors, UseFormRegister, useController, useFieldArray, useWatch } from "react-hook-form"

const FOCUS_RING = "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
const FIELD_CLASS = "flex flex-col gap-2"
const LABEL_CLASS = "text-mizume-primary-foreground font-bold flex flex-row items-center gap-2"
const HINT_CLASS = "text-xs opacity-85"
const CARD_CLASS = "bg-mizume-primary text-mizume-primary-foreground border-mizume-secondary border-2 w-full rounded-xl flex flex-col gap-4 p-4 md:p-8"
const CARD_TITLE = "font-bold text-title-section italic border-b-2 flex items-center gap-2"

type ClaimControl = Control<CreateClaimInput, unknown, CreateClaimOutput>

interface ClaimFieldsProps {
    DATA: CLAIM_FORM_TYPE
    /** Artículos publicados que se pueden reclamar */
    posts: ClaimTarget[]
    /** Post cargado en la página (su galería es `media`); null si aún no se ha elegido */
    post: ClaimTarget | null
    /** Obras que se pueden reclamar, y la que llega elegida (?work=) */
    works: ClaimTarget[]
    work: ClaimTarget | null
    /** URL de esta web, para el ejemplo del campo de página */
    site: string
    media: ClaimMedia[]
    /** Al cambiar de post: las imágenes marcadas eran del anterior */
    onPostChange: () => void
    /** Con sesión el email es el de la cuenta: se muestra fijo */
    emailLocked: boolean
    limits: ClaimLimits
    control: ClaimControl
    register: UseFormRegister<CreateClaimInput>
    errors: FieldErrors<CreateClaimInput>
}

/**
 * Campos de la reclamación:
 * - Qué se reclama: el post (se elige aquí o llega elegido con ?post=) y, opcional, imágenes de su galería.
 * - Datos de quien reclama, mensaje y enlaces de prueba.
 */
export const ClaimFields = ({ DATA, posts, post, works, work, site, media, onPostChange, emailLocked, limits, control, register, errors }: ClaimFieldsProps) => {
    const target = useWatch({ control, name: 'target' })
    const lang = useLangStore((l) => l.lang)

    return (
    <section className="w-full grid grid-cols-1 lg:grid-cols-2 gap-3 md:gap-4 items-start">

        <div className={cn(CARD_CLASS, "h-full")}>
            <ClaimTargetSwitch DATA={DATA} control={control} />
            {target === 'post' && (
                <ClaimPicker
                    key="post"
                    name="post_id"
                    DATA={DATA}
                    TEXT={DATA.target.posts}
                    items={posts}
                    initial={post}
                    control={control}
                    onChosen={(id) => {
                        onPostChange()
                        router.reload({ data: { post: id }, only: ['post', 'media'] })
                    }}
                />
            )}
            {target === 'work' && <ClaimPicker key="work" name="work_id" DATA={DATA} TEXT={DATA.target.works} items={works} initial={work} control={control} />}
            {target === 'url' && <ClaimUrlField DATA={DATA} site={site} register={register} error={errors.target_url?.message} />}
        </div>

        <div className={cn(CARD_CLASS, "h-full")}>
            <h3 className={CARD_TITLE}>
                <User className="size-icon-lg" aria-hidden="true" />
                {DATA.labels.claimant}
            </h3>

            <div className="flex flex-col gap-2">
                <FormField
                    type="input"
                    id="name"
                    label={DATA.labels.name}
                    mark="required"
                    icon={User}
                    placeholder={CLAIM_PLACEHOLDERS.name}
                    autoComplete="name"
                    maxLength={limits.nameMax}
                    className={FIELD_CLASS}
                    labelClass={LABEL_CLASS}
                    {...register('name')}
                    error={errors.name?.message}
                />
            </div>

            <div className="flex flex-col gap-2">
                <FormField
                    type="input"
                    id="email"
                    label={DATA.labels.email}
                    mark="required"
                    icon={Mail}
                    placeholder={CLAIM_PLACEHOLDERS.email}
                    inputMode="email"
                    autoComplete="email"
                    readOnly={emailLocked}
                    aria-readonly={emailLocked}
                    className={cn(FIELD_CLASS, emailLocked && "opacity-80")}
                    labelClass={LABEL_CLASS}
                    {...register('email')}
                    error={errors.email?.message}
                />
            </div>
        </div>

        <ClaimMessageField DATA={DATA} limits={limits} control={control} register={register} error={errors.message?.message} />

        <ClaimProofsField DATA={DATA} limits={limits} control={control} register={register} errors={errors} />

        {target === 'post' && <ClaimMediaField DATA={DATA} hasPost={post !== null} media={media} control={control} />}

        <ClaimGoodFaithField DATA={DATA} control={control} />

        <div className="w-full col-span-full flex flex-col gap-2 p-4 bg-mizume-primary text-mizume-primary-foreground rounded-xl">
            <WorkGuide guide={DATA.guide} />
            <HelpForms
                className="border-t border-white/15 pt-2"
                lang={lang}
                links={false}
                policies={["claims", "reports"]}
                helpText={DATA.help}
                notes={[
                    DATA.target.type_hints[target],
                    target === 'post' ? DATA.target.posts.hint : target === 'work' ? DATA.target.works.hint : DATA.target.url.hint,
                    DATA.hints.name,
                    emailLocked ? DATA.hints.email_account : DATA.hints.email,
                    DATA.hints.message,
                    DATA.hints.proofs,
                    ...(target === 'post' ? [DATA.hints.media] : []),
                    DATA.notice,
                ]}
            />
        </div>
    </section>
    )
}

/** Post, obra u otra página: radios con aspecto de pestañas (se cambian con las flechas) */
const ClaimTargetSwitch = ({ DATA, control }: { DATA: CLAIM_FORM_TYPE, control: ClaimControl }) => {
    const { field } = useController({ control, name: 'target' })

    return (
        <fieldset className="flex flex-col gap-2">
            <legend className="mb-2 w-full border-b-2 pb-1 font-bold text-title-section italic flex items-center gap-2">
                <FileText className="size-icon-lg" aria-hidden="true" />
                {DATA.target.title}
                <RequiredMark note="required" />
            </legend>
            <div className="flex flex-wrap gap-2">
                {CLAIM_TARGETS.map((value) => (
                    <label key={value} className={cn(
                        "min-h-control-sm inline-flex items-center justify-center cursor-pointer rounded-md px-3 text-sm font-bold transition-colors has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-input-focus",
                        field.value === value ? "bg-mizume-secondary text-mizume-secondary-foreground" : "bg-white/10 hover-tint",
                    )}>
                        <input type="radio" name={field.name} value={value} checked={field.value === value} onChange={() => field.onChange(value)} className="sr-only" />
                        {DATA.target.types[value]}
                    </label>
                ))}
            </div>
        </fieldset>
    )
}

/** Otra página de la web: su dirección */
const ClaimUrlField = ({ DATA, site, register, error }: { DATA: CLAIM_FORM_TYPE, site: string, register: UseFormRegister<CreateClaimInput>, error?: string }) => (
    <div className="flex flex-col gap-2">
        <FormField
            type="input"
            id="target_url"
            label={DATA.target.url.label}
            mark="required"
            icon={Link2}
            placeholder={`${site.replace(/\/$/, '')}/…`}
            inputMode="url"
            maxLength={255}
            className={FIELD_CLASS}
            labelClass={LABEL_CLASS}
            {...register('target_url')}
            error={error}
        />
    </div>
)

/** Declaración de buena fe (DSA, art. 16): obligatoria en todas */
const ClaimGoodFaithField = ({ DATA, control }: { DATA: CLAIM_FORM_TYPE, control: ClaimControl }) => {
    const { field, fieldState } = useController({ control, name: 'good_faith' })
    const error = fieldState.error?.message

    return (
    <div className={cn(CARD_CLASS, "col-span-full")}>
        <label className="flex items-start gap-3 cursor-pointer">
            <AppCheckbox ref={field.ref} checked={field.value} onChange={field.onChange} onBlur={field.onBlur} aria-required aria-invalid={!!error} aria-describedby={error ? 'good_faith-error' : undefined} className="mt-0.5" />
            <span className="text-sm">{DATA.good_faith} <RequiredMark /></span>
        </label>
        <div id="good_faith-error"><InputError message={error} /></div>
    </div>
    )
}

/** Minúsculas y sin tildes: "corazon" encuentra "Corazón" */
const normalize = (value: string) => value.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '').trim()

interface ClaimPickerProps {
    DATA: CLAIM_FORM_TYPE
    /** Textos del tipo: posts u obras */
    TEXT: CLAIM_FORM_TYPE['target']['posts']
    name: 'post_id' | 'work_id'
    items: ClaimTarget[]
    /** Elegido al cargar la página (?post= / ?work=) */
    initial: ClaimTarget | null
    control: ClaimControl
    /** Tras elegir otro: los posts recargan su galería */
    onChosen?: (id: number) => void
}

/**
 * Post u obra reclamados. Elegido: se muestra con "Cambiar". Sin elegir (o cambiando): buscador + lista.
 */
const ClaimPicker = ({ DATA, TEXT, name, items, initial, control, onChosen }: ClaimPickerProps) => {
    const { field, fieldState } = useController({ control, name })
    const [picking, setPicking] = useState(!items.some((item) => item.id === field.value) && initial === null)
    const [query, setQuery] = useState('')

    const selected = items.find((item) => item.id === field.value) ?? null

    const results = useMemo(() => {
        const term = normalize(query)
        return term ? items.filter((item) => normalize(`${item.title} ${item.subject ?? ''}`).includes(term)) : items
    }, [items, query])

    const choose = (id: number) => {
        setPicking(false)
        setQuery('')
        if (id === field.value) return

        field.onChange(id)
        onChosen?.(id)
    }

    return (
        <div className="flex flex-col gap-3">
            <div className="flex justify-end empty:hidden">
                {selected && !picking && (
                    <button
                        type="button"
                        onClick={() => setPicking(true)}
                        className={cn("min-h-control-sm flex items-center gap-1.5 rounded-md bg-mizume-fourthary px-3 text-sm font-bold text-mizume-fourthary-foreground cursor-pointer transition-colors hover-tint", FOCUS_RING)}
                    >
                        <Pencil className="size-icon" aria-hidden="true" />
                        {DATA.target.change}
                    </button>
                )}
            </div>

            {selected && !picking ? (
                <div className="flex flex-col gap-3">
                    <ClaimPostSummary DATA={DATA} post={selected} />
                    {selected.url && (
                        <a
                            href={selected.url}
                            target="_blank"
                            rel="noopener noreferrer"
                            className={cn("min-h-control-sm self-start flex items-center gap-1.5 rounded-md bg-mizume-secondary px-3 text-sm font-bold text-mizume-secondary-foreground transition-colors hover-tint", FOCUS_RING)}
                        >
                            <ExternalLink className="size-icon" aria-hidden="true" />
                            {TEXT.open}
                        </a>
                    )}
                </div>
            ) : (
                <div className="flex flex-col gap-2">
                    <label className="relative block">
                        <span className="sr-only">{TEXT.search}</span>
                        <Search className="pointer-events-none absolute left-2 top-1/2 size-icon -translate-y-1/2 text-mizume-secondary-foreground/60" aria-hidden="true" />
                        <input
                            type="search"
                            value={query}
                            onChange={(e) => setQuery(e.target.value)}
                            placeholder={TEXT.search}
                            className="w-full rounded-md border-mizume-primary/20 bg-mizume-secondary h-control px-2 pl-8 text-mizume-secondary-foreground placeholder:text-mizume-secondary-foreground/40"
                        />
                    </label>

                    {results.length ? (
                        <ul className="flex max-h-72 flex-col gap-1 overflow-y-auto pr-1" aria-label={TEXT.label}>
                            {results.map((item) => (
                                <li key={item.id}>
                                    <button
                                        type="button"
                                        onClick={() => choose(item.id)}
                                        aria-pressed={item.id === field.value}
                                        className={cn(
                                            "w-full rounded-md p-2 text-left cursor-pointer transition-colors hover-tint",
                                            item.id === field.value && "bg-white/15",
                                            FOCUS_RING,
                                        )}
                                    >
                                        <ClaimPostSummary DATA={DATA} post={item} compact />
                                    </button>
                                </li>
                            ))}
                        </ul>
                    ) : (
                        <BlocTurtleMessage status="dead" text={items.length ? TEXT.no_results : TEXT.none} className="p-2" size="sm" />
                    )}
                </div>
            )}

            <InputError message={fieldState.error?.message} />
        </div>
    )
}

/** Título del post y su obra o autor */
const ClaimPostSummary = ({ DATA, post, compact = false }: { DATA: CLAIM_FORM_TYPE, post: ClaimTarget, compact?: boolean }) => (
    <span className="flex flex-col gap-0.5">
        <span className={cn("font-bold", compact ? "text-sm" : "text-lg")}>{post.title}</span>
        {post.subject && (
            <span className={cn("opacity-80", compact ? "text-xs" : "text-sm")}>
                {post.article_type && <span className="font-bold">{DATA.target.ARTICLE_LABELS[post.article_type]}: </span>}
                {post.subject}
            </span>
        )}
    </span>
)

interface ClaimMessageFieldProps {
    DATA: CLAIM_FORM_TYPE
    limits: ClaimLimits
    control: ClaimControl
    register: UseFormRegister<CreateClaimInput>
    error?: string
}

/** Mensaje libre con contador: el mínimo obliga a explicar algo más que "es mío" */
const ClaimMessageField = ({ DATA, limits, control, register, error }: ClaimMessageFieldProps) => {
    const length = (useWatch({ control, name: 'message' }) ?? '').trim().length

    return (
        <div className={cn(CARD_CLASS, "col-span-full")}>
            <FormField
                type="textarea"
                id="message"
                label={DATA.labels.message}
                mark="required"
                icon={MessageSquare}
                rows={7}
                maxLength={limits.messageMax}
                aria-describedby="message-hint"
                className={FIELD_CLASS}
                labelClass={LABEL_CLASS}
                {...register('message')}
                error={error}
            />
            <div id="message-hint" className="flex justify-end">
                <p className={cn(HINT_CLASS, "tabular-nums", length < limits.messageMin && "font-bold opacity-100")} aria-live="polite">
                    {length} / {limits.messageMin}–{limits.messageMax} {DATA.chars}
                </p>
            </div>
        </div>
    )
}

type ClaimProofsFieldProps = Pick<ClaimFieldsProps, 'DATA' | 'limits' | 'control' | 'register' | 'errors'>

/** Enlaces de prueba: de 1 al máximo. Siempre queda al menos una fila */
const ClaimProofsField = ({ DATA, limits, control, register, errors }: ClaimProofsFieldProps) => {
    const { fields, append, remove } = useFieldArray({ control, name: 'proofs' })

    // Error de la lista (mínimo, máximo, repetidos): zod o servidor ("proofs.0" sube a "proofs")
    const listError = errors.proofs?.message ?? errors.proofs?.root?.message

    return (
        <div className={cn(CARD_CLASS, "col-span-full")}>
            <div className="flex flex-col gap-2">
                <div className="flex flex-wrap items-center justify-between gap-3 border-b-2 pb-1">
                    <h3 className="font-bold text-title-section italic flex items-center gap-2">
                        <Link2 className="size-icon-lg" aria-hidden="true" />
                        {DATA.labels.proofs}
                        <RequiredMark note="required" />
                        <span className="rounded-full bg-mizume-secondary px-2 text-sm not-italic text-mizume-secondary-foreground">
                            {fields.length} / {limits.proofsMax}
                        </span>
                    </h3>
                    <button
                        type="button"
                        onClick={() => append({ url: '' })}
                        disabled={fields.length >= limits.proofsMax}
                        className={cn("min-h-control-sm flex items-center gap-1.5 rounded-md bg-mizume-fourthary px-3 text-sm font-bold text-mizume-fourthary-foreground cursor-pointer transition-colors hover-tint disabled:cursor-not-allowed disabled:opacity-40", FOCUS_RING)}
                    >
                        <Plus className="size-icon" aria-hidden="true" />
                        {DATA.proofs.add}
                    </button>
                </div>
            </div>

            <ul className="flex flex-col gap-3">
                {fields.map((field, i) => (
                    <li key={field.id} className="flex flex-col gap-1">
                        <div className="flex items-center gap-2">
                            <label htmlFor={`proof-${i}`} className="sr-only">{`${DATA.proofs.label} ${i + 1}`}</label>
                            <input
                                id={`proof-${i}`}
                                type="url"
                                inputMode="url"
                                placeholder={CLAIM_PLACEHOLDERS.proof}
                                maxLength={limits.urlMax}
                                aria-invalid={!!errors.proofs?.[i]?.url}
                                className="w-full rounded-md border-mizume-primary/20 bg-mizume-secondary h-control px-2 text-mizume-secondary-foreground placeholder:text-mizume-secondary-foreground/40"
                                {...register(`proofs.${i}.url` as const)}
                            />
                            <button
                                type="button"
                                onClick={() => remove(i)}
                                disabled={fields.length <= 1}
                                aria-label={`${DATA.proofs.remove} ${i + 1}`}
                                title={DATA.proofs.remove}
                                className={cn("flex size-control-sm shrink-0 items-center justify-center rounded-md bg-btn-danger text-mizume-tertiary-foreground cursor-pointer transition-opacity hover:bg-btn-danger-foreground disabled:cursor-not-allowed disabled:opacity-40", FOCUS_RING)}
                            >
                                <Trash2 className="size-icon" aria-hidden="true" />
                            </button>
                        </div>
                        <InputError message={errors.proofs?.[i]?.url?.message} />
                    </li>
                ))}
            </ul>

            <InputError message={listError} />
        </div>
    )
}

type ClaimMediaFieldProps = Pick<ClaimFieldsProps, 'DATA' | 'media' | 'control'> & { hasPost: boolean }

/** Imágenes de la galería del post: se marcan / desmarcan pulsando. Sin galería, solo un aviso */
const ClaimMediaField = ({ DATA, hasPost, media, control }: ClaimMediaFieldProps) => {
    const { field, fieldState } = useController({ control, name: 'media' })

    const value = field.value ?? []

    return (
        <div className={cn(CARD_CLASS, "col-span-full")}>
            <div className="flex flex-col gap-2">
                <h3 className={CARD_TITLE}>
                    <ImageIcon className="size-icon-lg" aria-hidden="true" />
                    {DATA.labels.media}
                    {media.length > 0 && (
                        <span className="rounded-full bg-mizume-secondary px-2 text-sm not-italic text-mizume-secondary-foreground">
                            {value.length} {DATA.media.selected}
                        </span>
                    )}
                </h3>
                {/* Estado, no ayuda: por qué no hay imágenes que marcar */}
                {media.length === 0 && <p className={HINT_CLASS}>{hasPost ? DATA.hints.no_media : DATA.hints.no_post}</p>}
            </div>

            {media.length > 0 && <GalleryPicker media={media} value={value} onChange={field.onChange} labels={DATA.media} />}

            <InputError message={fieldState.error?.message} />
        </div>
    )
}
