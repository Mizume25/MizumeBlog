/**
 * @fileoverview Diálogo «Buscar en Hardcover» de Crear obra: Buscar → Elegir → Confirmar → Añadir.
 *
 * El paso de confirmación enseña la obra ya convertida a nuestras fichas: qué autores y etiquetas se
 * reutilizan y cuáles se crean. El editor solo confirma categoría y medio; el resto lo vuelve a leer el servidor.
 *
 * Modal de React Aria, como PostMediaDialog: los selects son nativos y no hay conflicto con Radix.
 */

import ConfirmDuplicate from "@/components/confirm-duplicate"
import ConsentTerms from "@/components/consent-terms"
import InputError from "@/components/input-error"
import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import { EXTERNAL_IMPORT_CONSTANTS } from "@/constants/external-import-constants"
import { CATEGORY_SELECT, CATEGORY_VALUE, MEDIUM_BY_CATEGORY, WORK_FORM_CONSTANT } from "@/constants/work-form-constants"
import useExternalImport, { mediumFor } from "@/hooks/custom/use-external-import"
import { cn } from "@/lib/utils"
import { Lang } from "@/store/lang-store"
import { ExternalSearchResult, ExternalWorkPreview } from "@/types/custom/external-import-types"
import { ExternalImportInput, ExternalImportOutput } from "@/types/schemas"
import { ArrowLeft, BookOpen, ExternalLink, Search, TriangleAlert, X } from "lucide-react"
import { ReactNode, useState } from "react"
import { Dialog, Heading, Modal, ModalOverlay } from "react-aria-components"
import { UseFormReturn } from "react-hook-form"

type Texts = (typeof EXTERNAL_IMPORT_CONSTANTS)[Lang]

const FOCUS_RING = "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
const BUTTON = `rounded-md px-4 py-2 text-sm font-bold cursor-pointer transition-opacity hover:opacity-80 disabled:cursor-not-allowed disabled:opacity-50 ${FOCUS_RING}`
const PRIMARY = `${BUTTON} bg-mizume-tertiary text-mizume-tertiary-foreground`
const SECONDARY = `${BUTTON} border border-border bg-secondary text-secondary-foreground`
const FIELD = `w-full rounded-md border border-input bg-input px-3 py-2 text-sm text-input-foreground placeholder:text-input-foreground/50 ${FOCUS_RING}`
const LABEL = "text-xs font-bold uppercase tracking-wide opacity-85"

/** Botón de la página de crear obra. Abre el diálogo; el diálogo no llama a nada hasta que se busca */
export function ExternalImportButton({ lang }: { lang: Lang }) {
    const T = EXTERNAL_IMPORT_CONSTANTS[lang]
    const [open, setOpen] = useState(false)

    return (
        <div className="mx-auto mb-6 flex w-full max-w-7xl flex-col items-start justify-between gap-3 rounded-lg border border-border/50 bg-secondary p-4 text-secondary-foreground sm:flex-row sm:items-center">
            <p className="text-sm opacity-80">{T.open_hint}</p>
            <button type="button" onClick={() => setOpen(true)} className={`${PRIMARY} inline-flex shrink-0 items-center gap-2`}>
                <BookOpen className="size-4" aria-hidden="true" />
                {T.open}
            </button>
            {/* Montado solo al abrir: cerrar descarta los pasos a medias */}
            {open && <ExternalImportDialog lang={lang} onClose={() => setOpen(false)} />}
        </div>
    )
}

function ExternalImportDialog({ lang, onClose }: { lang: Lang, onClose: () => void }) {
    const T = EXTERNAL_IMPORT_CONSTANTS[lang]
    const { step, search, choose, confirm, error } = useExternalImport(T.errors)

    return (
        // Sin isDismissable: un clic fuera no descarta lo elegido
        <ModalOverlay
            isOpen
            onOpenChange={(open) => { if (!open && !confirm.processing) onClose() }}
            isKeyboardDismissDisabled={confirm.processing}
            className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm"
        >
            <Modal className="w-full max-w-4xl">
                <Dialog className="flex max-h-[90dvh] flex-col gap-4 rounded-xl bg-popover p-4 text-popover-foreground shadow-xl outline-none sm:p-6">
                    <div className="flex items-center justify-between gap-4">
                        <Heading slot="title" className="text-lg font-bold">{T.title}</Heading>
                        <button type="button" onClick={onClose} disabled={confirm.processing} aria-label={T.close} className={`rounded-md p-1 cursor-pointer opacity-85 hover:opacity-100 disabled:cursor-not-allowed disabled:opacity-30 ${FOCUS_RING}`}>
                            <X className="size-5" aria-hidden="true" />
                        </button>
                    </div>

                    {error && (
                        <p role="alert" className="flex items-start gap-2 rounded-md border border-btn-danger/40 bg-btn-danger/10 p-3 text-sm">
                            <TriangleAlert className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                            {error}
                        </p>
                    )}

                    <div className="min-h-0 flex-1 overflow-y-auto pr-1">
                        {step === "search" || !confirm.preview
                            ? <SearchStep T={T} search={search} choose={choose} />
                            : <ConfirmStep T={T} lang={lang} preview={confirm.preview} form={confirm.form} terms={confirm.terms} processing={confirm.processing} onBack={confirm.onBack} onImport={confirm.onImport} />}
                    </div>

                    {/* En otra pestaña: salir de la página descartaría los pasos a medias */}
                    <a href={route("legality.show", "service-api")} target="_blank" rel="noopener" className={`self-start rounded text-xs underline underline-offset-2 opacity-85 hover:opacity-100 ${FOCUS_RING}`}>
                        {T.service_terms} <span aria-hidden="true">↗</span>
                    </a>
                </Dialog>
            </Modal>
        </ModalOverlay>
    )
}

// --- Paso 1: buscar y elegir ---

type SearchState = ReturnType<typeof useExternalImport>["search"]
type ChooseState = ReturnType<typeof useExternalImport>["choose"]

function SearchStep({ T, search, choose }: { T: Texts, search: SearchState, choose: ChooseState }) {
    return (
        <div className="flex flex-col gap-4">
            {/* Solo con el botón (o Intro): escribir no llama a Hardcover */}
            <form
                role="search"
                onSubmit={(e) => { e.preventDefault(); search.onSearch() }}
                className="flex flex-col gap-2 sm:flex-row sm:items-end"
            >
                <label className="flex flex-1 flex-col gap-1">
                    <span className={LABEL}>{T.search.label}</span>
                    <input
                        type="search"
                        value={search.value}
                        onChange={(e) => search.setValue(e.target.value)}
                        placeholder={T.search.placeholder}
                        minLength={2}
                        maxLength={100}
                        autoFocus
                        className={FIELD}
                    />
                </label>
                <button type="submit" disabled={search.searching || search.value.trim().length < 2} aria-busy={search.searching} className={`${PRIMARY} inline-flex items-center justify-center gap-2`}>
                    <Search className="size-4" aria-hidden="true" />
                    {search.searching ? T.search.loading : T.search.submit}
                </button>
            </form>

            <div aria-live="polite">
                {search.results === null && <BlocTurtleMessage status="thinking" text={T.search.idle} imageClassName="h-20 w-20" />}
                {search.results?.length === 0 && <BlocTurtleMessage status="confused" text={T.search.empty} imageClassName="h-20 w-20" />}
                {search.results && search.results.length > 0 && (
                    <section aria-label={T.search.results}>
                        <ul className="flex flex-col gap-2">
                            {search.results.map((result) => (
                                <SearchResult key={result.id} T={T} result={result} choose={choose} />
                            ))}
                        </ul>
                    </section>
                )}
            </div>
        </div>
    )
}

function SearchResult({ T, result, choose }: { T: Texts, result: ExternalSearchResult, choose: ChooseState }) {
    const loading = choose.choosing === result.id

    return (
        <li className="flex items-center gap-3 rounded-lg border border-border/60 bg-secondary/40 p-2">
            <Cover src={result.cover} className="h-20 w-14" />
            <div className="min-w-0 flex-1">
                <p className="truncate font-bold">{result.title}</p>
                <p className="truncate text-sm opacity-80">
                    {result.authors.length > 0 ? result.authors.join(", ") : T.search.no_author}
                    {result.year && ` · ${result.year}`}
                </p>
                <div className="mt-1 flex flex-wrap items-center gap-2">
                    {result.imported
                        ? <Badge tone="warning">{T.search.imported}</Badge>
                        : result.duplicate && <Badge tone="warning">{T.search.duplicate}</Badge>}
                    <SourceLink href={result.url}>{T.search.view_source}</SourceLink>
                </div>
            </div>
            <button
                type="button"
                onClick={() => choose.onChoose(result.id)}
                disabled={choose.choosing !== null}
                aria-busy={loading}
                aria-label={`${T.search.choose}: ${result.title}`}
                className={PRIMARY}
            >
                {loading ? T.search.choosing : T.search.choose}
            </button>
        </li>
    )
}

// --- Paso 2: confirmar ---

interface ConfirmStepProps {
    T: Texts
    lang: Lang
    preview: ExternalWorkPreview
    form: UseFormReturn<ExternalImportInput, unknown, ExternalImportOutput>
    terms: ReturnType<typeof useExternalImport>["confirm"]["terms"]
    processing: boolean
    onBack: () => void
    onImport: () => void
}

function ConfirmStep({ T, lang, preview, form, terms, processing, onBack, onImport }: ConfirmStepProps) {
    const WORK = WORK_FORM_CONSTANT[lang]
    const { register, watch, setValue, control, formState: { errors } } = form
    const category = watch("category") as CATEGORY_VALUE

    return (
        <form onSubmit={(e) => { e.preventDefault(); onImport() }} className="flex flex-col gap-5">
            <div className="flex flex-col gap-2">
                <button type="button" onClick={onBack} disabled={processing} className={`${SECONDARY} inline-flex w-fit items-center gap-2`}>
                    <ArrowLeft className="size-4" aria-hidden="true" />
                    {T.confirm.back}
                </button>
                <p className="text-sm opacity-80">{T.confirm.intro}</p>
            </div>

            {preview.imported && (
                <div role="alert" className="flex items-start gap-2 rounded-md border border-yellow-500/50 bg-yellow-500/10 p-3 text-sm">
                    <TriangleAlert className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                    <p>
                        {preview.imported.trashed ? T.confirm.imported_trashed : T.confirm.imported}{" "}
                        {preview.imported.trashed
                            ? <span className="font-bold">{preview.imported.title}</span>
                            : <a href={route("works.show", preview.imported.slug)} className="font-bold underline">{preview.imported.title}</a>}
                    </p>
                </div>
            )}

            {preview.is_volume && (
                <div role="note" className="flex items-start gap-2 rounded-md border border-yellow-500/50 bg-yellow-500/10 p-3 text-sm">
                    <TriangleAlert className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                    <p>{T.confirm.volume}</p>
                </div>
            )}

            {preview.duplicates.length > 0 && (
                <div role="note" className="flex items-start gap-2 rounded-md border border-yellow-500/50 bg-yellow-500/10 p-3 text-sm">
                    <TriangleAlert className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                    <div>
                        <p className="font-bold">{T.confirm.duplicates}</p>
                        <ul className="mt-1 list-disc pl-5">
                            {preview.duplicates.map((work) => (
                                <li key={work.id}>
                                    {work.trashed
                                        ? <>{work.title} {T.confirm.in_trash}</>
                                        : <a href={route("works.show", work.slug)} target="_blank" rel="noopener" className="underline">{work.title}</a>}
                                </li>
                            ))}
                        </ul>
                    </div>
                </div>
            )}

            <Section title={T.confirm.work}>
                <div className="grid gap-4 sm:grid-cols-[8rem_1fr]">
                    <div className="flex flex-col gap-2">
                        <Cover src={preview.cover} className="h-44 w-32" />
                        <p className="text-xs opacity-85">
                            {!preview.cover ? T.confirm.missing_cover : preview.copy_cover ? T.confirm.copy_cover : T.confirm.no_cover}
                        </p>
                    </div>
                    <dl className="grid gap-3 sm:grid-cols-2">
                        <Field label={T.confirm.title}><dd className="font-bold">{preview.title}</dd></Field>
                        <Field label={T.confirm.date}><dd>{preview.publish_date ?? T.confirm.no_date}</dd></Field>

                        {!preview.category && <p className="text-sm font-bold sm:col-span-2">{T.confirm.choose_medium}</p>}

                        {/* Categoría y medio: los propone el tipo de Hardcover y los confirma el editor */}
                        <label className="flex flex-col gap-1">
                            <span className={LABEL}>{T.confirm.category}</span>
                            <select
                                {...register("category", {
                                    onChange: (e) => setValue("medium", mediumFor(e.target.value as CATEGORY_VALUE, watch("medium"))),
                                })}
                                className={FIELD}
                            >
                                {CATEGORY_SELECT.map((value) => <option key={value} value={value}>{WORK.select.options[value]}</option>)}
                            </select>
                            <InputError message={errors.category?.message} />
                        </label>
                        <label className="flex flex-col gap-1">
                            <span className={LABEL}>{T.confirm.medium}</span>
                            <select {...register("medium")} className={FIELD}>
                                {MEDIUM_BY_CATEGORY[category ?? "literatura"].map((value) => <option key={value} value={value}>{WORK.select_medium.options[value]}</option>)}
                            </select>
                            <InputError message={errors.medium?.message} />
                        </label>

                        <Field label={T.confirm.sinopsi} className="sm:col-span-2">
                            <dd lang="en" className="max-h-40 overflow-y-auto whitespace-pre-line text-sm">{preview.sinopsi ?? T.confirm.no_sinopsi}</dd>
                        </Field>
                    </dl>
                </div>
            </Section>

            <Section title={T.confirm.authors}>
                {preview.authors.length === 0
                    ? <p className="text-sm">{T.confirm.no_authors}</p>
                    : (
                        <ul className="flex flex-col gap-2">
                            {preview.authors.map((author) => (
                                <li key={author.external_id} className="flex flex-wrap items-center gap-2 text-sm">
                                    <span className="font-bold">{author.existing?.display_name ?? author.name}</span>
                                    {author.birth_year && <span className="opacity-85">({author.birth_year})</span>}
                                    <Badge tone={author.existing ? "neutral" : "new"}>{author.existing ? T.confirm.existing : T.confirm.new}</Badge>
                                </li>
                            ))}
                        </ul>
                    )}
            </Section>

            <Section title={T.confirm.tags}>
                {preview.tags.length === 0
                    ? <p className="text-sm">{T.confirm.no_tags}</p>
                    : (
                        <ul className="flex flex-wrap gap-2">
                            {preview.tags.map((tag) => (
                                <li key={tag.name} className="inline-flex items-center gap-2 rounded-full border border-border px-3 py-1 text-sm">
                                    {tag.existing?.name ?? tag.name}
                                    <Badge tone={tag.existing ? "neutral" : "new"}>{tag.existing ? T.confirm.existing : T.confirm.new_tag}</Badge>
                                </li>
                            ))}
                        </ul>
                    )}
            </Section>

            {preview.synonyms.length > 0 && (
                <Section title={T.confirm.synonyms}>
                    <p lang="" className="text-sm">{preview.synonyms.join(' · ')}</p>
                </Section>
            )}

            {preview.content_warnings.length > 0 && (
                <Section title={T.confirm.warnings}>
                    <p className="text-xs opacity-85">{T.confirm.warnings_hint}</p>
                    <ul lang="en" className="flex flex-wrap gap-2">
                        {preview.content_warnings.map((warning) => (
                            <li key={warning}><Badge tone="warning">{warning}</Badge></li>
                        ))}
                    </ul>
                </Section>
            )}

            <SourceLink href={preview.url}>{T.confirm.source}</SourceLink>

            <ConfirmDuplicate control={control} />
            <ConsentTerms terms={terms} control={control} />

            <div className="flex justify-end">
                <button type="submit" disabled={processing || preview.imported !== null} aria-busy={processing} className={PRIMARY}>
                    {processing ? T.confirm.processing : T.confirm.submit}
                </button>
            </div>
        </form>
    )
}

// --- Piezas ---

function Section({ title, children }: { title: string, children: ReactNode }) {
    return (
        <section className="flex flex-col gap-3 rounded-lg border border-border/60 p-4">
            <h3 className="font-bold">{title}</h3>
            {children}
        </section>
    )
}

function Field({ label, children, className }: { label: string, children: ReactNode, className?: string }) {
    return (
        <div className={cn("flex flex-col gap-1", className)}>
            <dt className={LABEL}>{label}</dt>
            {children}
        </div>
    )
}

const BADGE_TONES = {
    new: "bg-mizume-tertiary text-mizume-tertiary-foreground",
    neutral: "border border-border opacity-80",
    warning: "bg-yellow-500/20 text-popover-foreground",
} as const

function Badge({ tone, children }: { tone: keyof typeof BADGE_TONES, children: ReactNode }) {
    return <span className={cn("rounded-full px-2 py-0.5 text-xs font-bold", BADGE_TONES[tone])}>{children}</span>
}

/** Portada desde el servidor de Hardcover. Si se copia (copy_cover), lo hace el servidor al añadir */
function Cover({ src, className }: { src: string | null, className?: string }) {
    const [failed, setFailed] = useState(false)

    if (!src || failed) {
        return (
            <div className={cn("flex shrink-0 items-center justify-center rounded bg-muted", className)} aria-hidden="true">
                <BookOpen className="size-5 opacity-50" />
            </div>
        )
    }

    return <img src={src} alt="" loading="lazy" referrerPolicy="no-referrer" onError={() => setFailed(true)} className={cn("shrink-0 rounded object-cover", className)} />
}

function SourceLink({ href, children }: { href: string, children: ReactNode }) {
    return (
        <a href={href} target="_blank" rel="noopener noreferrer" className={`inline-flex w-fit items-center gap-1 text-xs underline opacity-80 hover:opacity-100 ${FOCUS_RING}`}>
            {children}
            <ExternalLink className="size-3" aria-hidden="true" />
        </a>
    )
}
