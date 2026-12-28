/**
 * @fileoverview Citas del backoffice (panel/backoffice/admin): tarjeta con el botón y diálogo
 * donde se listan, crean, editan y borran. Las citas son texto libre (no se ligan a works).
 */

import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import { forwardRef, useImperativeHandle, useMemo, useRef, useState } from "react"
import { useForm } from "react-hook-form"
import { zodResolver } from "@hookform/resolvers/zod"
import { Pencil, Plus, Quote as QuoteIcon, Search, Trash2 } from "lucide-react"
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogTrigger } from "@/components/ui/dialog"
import RequiredMark from "@/components/required-mark"
import InputError from "@/components/input-error"
import { DATA_BACKOFFICE_QUOTES_TYPE } from "@/constants/backoffice-constants"
import useBackofficeQuotes, { QuoteFormHandler } from "@/hooks/custom/forms/use-backoffice-quotes"
import { applyServerErrors } from "@/lib/form-errors"
import { cn } from "@/lib/utils"
import { Lang } from "@/store/lang-store"
import { QuoteRecord } from "@/types/custom/backoffice-types"
import { QuoteInput, QuoteOutput, QuoteSchema } from "@/types/schemas"

const BTN = "min-h-control-sm rounded-md flex items-center justify-center gap-2 border-2 border-black px-4 text-sm font-bold shadow-[3px_3px_0px_0px_rgba(0,0,0,1)] transition-transform enabled:cursor-pointer enabled:hover:-translate-y-0.5 disabled:opacity-40 disabled:shadow-none"
const FIELD = "w-full rounded-md bg-input px-3 py-2 text-input-foreground placeholder:text-input-placeholder outline-none focus-visible:ring-2 focus-visible:ring-input-focus"

/** Sin tildes ni mayúsculas: "Garcia" encuentra "García" */
const normalize = (text: string) => text.normalize("NFD").replace(/\p{Diacritic}/gu, "").toLowerCase().trim()

/** Texto de la cita en el idioma activo; si falta, el otro */
const quoteText = (q: QuoteRecord, lang: Lang) => q.quote[lang] || q.quote.es || q.quote.en || ""

interface QuotesPanelProps {
    count: number
    quotes: QuoteRecord[] | undefined
    lang: Lang
    TEXT: DATA_BACKOFFICE_QUOTES_TYPE
    className?: string
}

/** Tarjeta bajo la curación de la home: cuántas citas hay y el botón que abre el diálogo */
export function QuotesPanel({ count, quotes, lang, TEXT, className }: QuotesPanelProps) {
    const form = useRef<QuoteFormHandler>(null)
    const q = useBackofficeQuotes(quotes, form)

    return (
        <section aria-labelledby="quotes-title" className={cn("flex flex-col gap-4 rounded-2xl bg-mizume-secondary p-5 text-mizume-secondary-foreground sm:flex-row sm:items-center sm:justify-between", className)}>
            <div className="flex items-start gap-3">
                <QuoteIcon aria-hidden className="mt-1 size-6 shrink-0" />
                <div>
                    <h2 id="quotes-title" className="text-title-block font-bold">{TEXT.title} <span className="text-sm font-normal opacity-80">· {TEXT.count(count)}</span></h2>
                    <p className="text-sm opacity-90">{TEXT.description}</p>
                </div>
            </div>

            <Dialog open={q.open} onOpenChange={q.onOpenChange}>
                <DialogTrigger asChild>
                    <button type="button" className={`${BTN} bg-mizume-tertiary text-mizume-tertiary-foreground`}>
                        <QuoteIcon className="size-icon" /> {TEXT.open}
                    </button>
                </DialogTrigger>

                <DialogContent className="flex max-h-[90vh] flex-col overflow-hidden sm:max-w-5xl">
                    <DialogHeader>
                        <DialogTitle>{TEXT.dialog.title}</DialogTitle>
                        <DialogDescription>{TEXT.dialog.description}</DialogDescription>
                    </DialogHeader>

                    <div className="grid min-h-0 flex-1 gap-6 overflow-y-auto md:grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)]">
                        <QuotesList
                            quotes={quotes}
                            loading={q.loading}
                            selectedId={q.selectedId}
                            onSelect={q.setSelectedId}
                            lang={lang}
                            TEXT={TEXT}
                        />

                        {/* key: al cambiar de cita (o a "nueva") el formulario se monta con sus valores */}
                        <QuoteForm
                            key={q.selected?.id ?? "new"}
                            ref={form}
                            quote={q.selected}
                            processing={q.processing}
                            onSubmit={q.onSubmit}
                            onNew={() => q.setSelectedId(null)}
                            onDelete={() => q.onDelete(TEXT.form.confirm.title, TEXT.form.confirm.text)}
                            TEXT={TEXT}
                        />
                    </div>
                </DialogContent>
            </Dialog>
        </section>
    )
}

interface QuotesListProps {
    quotes: QuoteRecord[] | undefined
    loading: boolean
    selectedId: number | null
    onSelect: (id: number) => void
    lang: Lang
    TEXT: DATA_BACKOFFICE_QUOTES_TYPE
}

/** Lista con buscador (en cliente: texto en los dos idiomas, obra y autor) */
function QuotesList({ quotes, loading, selectedId, onSelect, lang, TEXT }: QuotesListProps) {
    const [query, setQuery] = useState("")

    const visible = useMemo(() => {
        const term = normalize(query)
        if (!term || !quotes) return quotes ?? []
        return quotes.filter((q) => normalize(`${q.quote.es ?? ""} ${q.quote.en ?? ""} ${q.source_title} ${q.source_author}`).includes(term))
    }, [quotes, query])

    if (loading || quotes === undefined) {
        return <p role="status" className="py-8 text-center">{TEXT.list.loading}</p>
    }

    return (
        <div className="flex min-h-0 flex-col gap-3">
            {quotes.length > 0 && (
                <div className="relative">
                    <Search aria-hidden className="pointer-events-none absolute left-3 top-1/2 size-icon -translate-y-1/2 opacity-85" />
                    <input type="search" value={query} onChange={(e) => setQuery(e.target.value)} placeholder={TEXT.list.search} aria-label={TEXT.list.search} className={`${FIELD} pl-9`} />
                </div>
            )}

            {quotes.length === 0 && <BlocTurtleMessage status="dead" text={TEXT.list.empty} />}
            {quotes.length > 0 && visible.length === 0 && <BlocTurtleMessage status="dead" text={TEXT.list.noResults} />}

            <ul className="flex flex-col gap-2 overflow-y-auto pr-1 md:max-h-[60vh]">
                {visible.map((q) => (
                    <li key={q.id}>
                        <button
                            type="button"
                            aria-pressed={q.id === selectedId}
                            onClick={() => onSelect(q.id)}
                            className={cn(
                                "flex w-full items-start gap-3 rounded-xl border-2 p-3 text-left transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus",
                                q.id === selectedId ? "border-black bg-mizume-fourthary text-mizume-fourthary-foreground" : "border-transparent bg-card text-card-foreground hover:border-black/40"
                            )}
                        >
                            <Pencil aria-hidden className="mt-1 size-icon shrink-0 opacity-85" />
                            <span className="min-w-0">
                                <span className="line-clamp-2 italic">«{quoteText(q, lang)}»</span>
                                <span className="mt-1 block text-xs opacity-80">{q.source_author} · {q.source_title}</span>
                            </span>
                        </button>
                    </li>
                ))}
            </ul>
        </div>
    )
}

interface QuoteFormProps {
    quote: QuoteRecord | null
    processing: boolean
    onSubmit: (data: QuoteOutput) => void
    onNew: () => void
    onDelete: () => void
    TEXT: DATA_BACKOFFICE_QUOTES_TYPE
}

/** Crear (quote = null) o editar la cita elegida. Un solo formulario: cambia con la selección */
const QuoteForm = forwardRef<QuoteFormHandler, QuoteFormProps>(({ quote, processing, onSubmit, onNew, onDelete, TEXT }, ref) => {
    const T = TEXT.form
    const editing = quote !== null

    const { register, handleSubmit, reset, setError, formState: { errors } } = useForm<QuoteInput, unknown, QuoteOutput>({
        resolver: zodResolver(QuoteSchema),
        defaultValues: {
            quote: { es: quote?.quote.es ?? "", en: quote?.quote.en ?? "" },
            source_title: quote?.source_title ?? "",
            source_author: quote?.source_author ?? "",
        },
    })

    useImperativeHandle(ref, () => ({
        resetForm: () => reset({ quote: { es: "", en: "" }, source_title: "", source_author: "" }),
        setServerErrors: (serverErrors) => applyServerErrors(serverErrors, setError),
    }), [reset, setError])

    // El error del objeto (ningún idioma) va en quote; el de cada idioma, en quote.es / quote.en
    const quoteError = errors.quote?.message ?? errors.quote?.root?.message

    return (
        <form onSubmit={handleSubmit(onSubmit)} className="flex flex-col gap-4 rounded-xl bg-card p-4 text-card-foreground" noValidate>
            <div className="flex items-center justify-between gap-2">
                <h3 className="text-base font-bold">{editing ? T.edit : T.create}</h3>
                {editing && (
                    <button type="button" onClick={onNew} className={`${BTN} bg-secondary text-secondary-foreground`}>
                        <Plus className="size-icon" /> {T.new}
                    </button>
                )}
            </div>

            <fieldset className="flex flex-col gap-3">
                <legend className="mb-1 text-sm font-bold">{T.quote.label} <RequiredMark note="one_language" /> <span className="font-normal opacity-85">· {T.quote.hint}</span></legend>
                {(["es", "en"] as const).map((locale) => (
                    <div key={locale} className="flex flex-col gap-1">
                        <label htmlFor={`quote-${locale}`} className="text-xs font-bold uppercase tracking-wide opacity-80">{T.quote[locale]}</label>
                        <textarea id={`quote-${locale}`} rows={3} placeholder={T.quote.placeholder} className={FIELD} aria-invalid={Boolean(errors.quote?.[locale])} {...register(`quote.${locale}`)} />
                        <InputError message={errors.quote?.[locale]?.message} />
                    </div>
                ))}
                <InputError message={quoteError} />
            </fieldset>

            <div className="grid gap-3 sm:grid-cols-2">
                {(["source_title", "source_author"] as const).map((name) => (
                    <div key={name} className="flex flex-col gap-1">
                        <label htmlFor={`quote-${name}`} className="text-sm font-bold">{T[name].label} <RequiredMark /></label>
                        <input id={`quote-${name}`} aria-required placeholder={T[name].placeholder} className={FIELD} aria-invalid={Boolean(errors[name])} {...register(name)} />
                        <InputError message={errors[name]?.message} />
                    </div>
                ))}
            </div>

            <div className="flex flex-wrap gap-2">
                <button type="submit" disabled={processing} className={`${BTN} flex-1 bg-btn-success text-btn-success-foreground`}>
                    {processing ? T.saving : editing ? T.save : T.add}
                </button>
                {editing && (
                    <button type="button" disabled={processing} onClick={onDelete} className={`${BTN} bg-btn-danger text-btn-danger-foreground`}>
                        <Trash2 className="size-icon" /> {T.delete}
                    </button>
                )}
            </div>
        </form>
    )
})

QuoteForm.displayName = "QuoteForm"
