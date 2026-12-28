/**
 * @fileoverview Diálogo «Importar CSV» de Crear obra: Subir → Revisar → Crear.
 *
 * Revisar enseña, fila a fila, la obra ya convertida: qué autores y etiquetas se reutilizan y cuáles se crean,
 * las obras parecidas y los errores. Con un solo error no se puede crear nada: se corrige el archivo.
 * Modal de React Aria, como el de Hardcover.
 */
import RequiredMark from "@/components/required-mark"
import ConfirmDuplicate from "@/components/confirm-duplicate"
import ConsentTerms from "@/components/consent-terms"
import { WORK_CSV_CONSTANTS } from "@/constants/work-csv-constants"
import { WORK_FORM_CONSTANT } from "@/constants/work-form-constants"
import useWorkCsv from "@/hooks/custom/use-work-csv"
import { cn } from "@/lib/utils"
import { Lang } from "@/store/lang-store"
import { CsvPreview, CsvWorkRow } from "@/types/custom/work-csv-types"
import { Category, Medium } from "@/types/definitions"
import { ArrowLeft, ChevronDown, Download, FileSpreadsheet, TriangleAlert, Upload, X } from "lucide-react"
import { ReactNode, useState } from "react"
import { Dialog, Heading, Modal, ModalOverlay } from "react-aria-components"

type Texts = (typeof WORK_CSV_CONSTANTS)[Lang]
type ConfirmState = ReturnType<typeof useWorkCsv>["confirm"]
type UploadState = ReturnType<typeof useWorkCsv>["upload"]

const FOCUS_RING = "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
const BUTTON = `min-h-control inline-flex items-center justify-center rounded-md px-4 text-sm font-bold cursor-pointer transition-colors hover-tint disabled:cursor-not-allowed disabled:opacity-50 ${FOCUS_RING}`
const PRIMARY = `${BUTTON} bg-mizume-tertiary text-mizume-tertiary-foreground`
const SECONDARY = `${BUTTON} border border-border bg-secondary text-secondary-foreground`
const LABEL = "text-xs font-bold uppercase tracking-wide opacity-85"

/** Botón de la página de crear obra. El diálogo no llama a nada hasta que se pulsa Revisar */
export function WorkCsvButton({ lang, maxRows, template }: { lang: Lang, maxRows: number, template: string }) {
    const T = WORK_CSV_CONSTANTS[lang]
    const [open, setOpen] = useState(false)

    return (
        <div className="mx-auto mb-6 flex w-full max-w-page flex-col items-start justify-between gap-3 rounded-lg border border-border/50 bg-secondary p-4 text-secondary-foreground sm:flex-row sm:items-center">
            <p className="text-sm opacity-80">{T.open_hint}</p>
            <div className="flex shrink-0 flex-wrap items-center gap-2">
                <TemplateLink T={T} href={template} />
                <button type="button" onClick={() => setOpen(true)} className={`${PRIMARY} inline-flex items-center gap-2`}>
                    <FileSpreadsheet className="size-icon" aria-hidden="true" />
                    {T.open}
                </button>
            </div>
            {/* Montado solo al abrir: cerrar descarta la revisión */}
            {open && <WorkCsvDialog lang={lang} maxRows={maxRows} template={template} onClose={() => setOpen(false)} />}
        </div>
    )
}

function WorkCsvDialog({ lang, maxRows, template, onClose }: { lang: Lang, maxRows: number, template: string, onClose: () => void }) {
    const T = WORK_CSV_CONSTANTS[lang]
    const { step, upload, confirm, error } = useWorkCsv(T.errors)
    const busy = confirm.processing || upload.reading

    return (
        // Sin isDismissable: un clic fuera no descarta la revisión
        <ModalOverlay
            isOpen
            onOpenChange={(open) => { if (!open && !busy) onClose() }}
            isKeyboardDismissDisabled={busy}
            className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm"
        >
            <Modal className="w-full max-w-5xl">
                <Dialog className="flex max-h-[90dvh] flex-col gap-4 rounded-xl bg-popover p-panel text-popover-foreground shadow-xl outline-none">
                    <div className="flex items-center justify-between gap-4">
                        <Heading slot="title" className="text-title-block font-bold">{T.title}</Heading>
                        <button type="button" onClick={onClose} disabled={busy} aria-label={T.close} className={`rounded-md p-1 cursor-pointer opacity-85 hover:opacity-100 hover-tint disabled:cursor-not-allowed disabled:opacity-30 ${FOCUS_RING}`}>
                            <X className="size-icon-lg" aria-hidden="true" />
                        </button>
                    </div>

                    {error && (
                        <p role="alert" className="flex items-start gap-2 rounded-md border border-btn-danger/40 bg-btn-danger/10 p-3 text-sm">
                            <TriangleAlert className="mt-0.5 size-icon shrink-0" aria-hidden="true" />
                            {error}
                        </p>
                    )}

                    <div className="min-h-0 flex-1 overflow-y-auto pr-1">
                        {step === "upload" || !confirm.preview
                            ? <UploadStep T={T} upload={upload} maxRows={maxRows} template={template} />
                            : <PreviewStep T={T} lang={lang} preview={confirm.preview} confirm={confirm} />}
                    </div>
                </Dialog>
            </Modal>
        </ModalOverlay>
    )
}

// --- Paso 1: subir ---

function UploadStep({ T, upload, maxRows, template }: { T: Texts, upload: UploadState, maxRows: number, template: string }) {
    return (
        <form onSubmit={(e) => { e.preventDefault(); upload.onPreview() }} className="flex flex-col gap-4">
            <div className="flex flex-col gap-2">
                <label htmlFor="csv-file" className={LABEL}>{T.upload.label} <RequiredMark note="required" /></label>
                <label
                    htmlFor="csv-file"
                    className="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed border-border p-6 text-center transition-colors hover-tint has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-input-focus"
                >
                    <Upload className="size-6 opacity-85" aria-hidden="true" />
                    <span className="text-sm font-bold">{upload.file?.name ?? T.upload.choose}</span>
                    <input
                        id="csv-file"
                        type="file"
                        accept=".csv,text/csv"
                        onChange={(e) => upload.setFile(e.target.files?.[0] ?? null)}
                        className="sr-only"
                    />
                </label>
            </div>

            <div className="flex flex-wrap items-center justify-between gap-3">
                <TemplateLink T={T} href={template} />
                <button type="submit" disabled={!upload.file || upload.reading} aria-busy={upload.reading} className={PRIMARY}>
                    {upload.reading ? T.upload.loading : T.upload.submit}
                </button>
            </div>

            {/* Las explicaciones, plegadas: nada de texto bajo el campo */}
            <details className="group rounded-lg border border-border/60">
                <summary className={`flex cursor-pointer list-none items-center justify-between gap-4 rounded-lg px-4 py-3 font-bold hover-tint ${FOCUS_RING}`}>
                    {T.upload.help}
                    <ChevronDown className="size-icon-lg shrink-0 transition-transform group-open:rotate-180" aria-hidden="true" />
                </summary>
                <div className="flex flex-col gap-3 px-4 pb-4 text-sm">
                    <ul className="flex list-disc flex-col gap-1 pl-5 opacity-90">
                        <li>{T.upload.hint(maxRows)}</li>
                        <li>{T.upload.language}</li>
                        <li>{T.upload.images}</li>
                    </ul>
                    <dl className="grid gap-x-4 gap-y-1 sm:grid-cols-[auto_1fr]">
                        {T.upload.columns.map(([column, text]) => (
                            <div key={column} className="contents">
                                <dt className="font-mono text-xs font-bold">{column}</dt>
                                <dd className="opacity-80">{text}</dd>
                            </div>
                        ))}
                    </dl>
                </div>
            </details>
        </form>
    )
}

// --- Paso 2: revisar y crear ---

function PreviewStep({ T, lang, preview, confirm }: { T: Texts, lang: Lang, preview: CsvPreview, confirm: ConfirmState }) {
    const { control } = confirm.form
    const withErrors = preview.rows.filter((row) => row.errors.length > 0).length

    return (
        <form onSubmit={confirm.onImport} className="flex flex-col gap-4">
            <button type="button" onClick={confirm.onBack} disabled={confirm.processing} className={`${SECONDARY} inline-flex w-fit items-center gap-2`}>
                <ArrowLeft className="size-icon" aria-hidden="true" />
                {T.preview.back}
            </button>

            {preview.rows.length > 0 && (
                <p className="text-sm font-bold" aria-live="polite">
                    {T.preview.summary(preview.total, preview.new_authors.length, preview.new_tags.length)}
                </p>
            )}

            {withErrors > 0 && <Note tone="danger">{T.preview.invalid}</Note>}
            {preview.valid && preview.has_duplicates && <Note tone="warning">{T.preview.duplicates}</Note>}

            {preview.rows.length > 0 && (
                <ol className="flex flex-col gap-2" aria-label={T.title}>
                    {preview.rows.map((row) => <CsvRow key={row.row} T={T} lang={lang} row={row} />)}
                </ol>
            )}

            {preview.valid && (
                <>
                    <p className="text-xs opacity-85">{T.preview.tickets}</p>
                    <ConfirmDuplicate control={control} />
                    <ConsentTerms terms={confirm.terms} control={control} />
                    <div className="flex justify-end">
                        <button type="submit" disabled={confirm.processing} aria-busy={confirm.processing} className={PRIMARY}>
                            {confirm.processing ? T.preview.processing : T.preview.submit(preview.total)}
                        </button>
                    </div>
                </>
            )}
        </form>
    )
}

/** Una fila: obra, tipo y fecha; autores y etiquetas (nuevos / reutilizados); lo opcional; parecidas y errores */
function CsvRow({ T, lang, row }: { T: Texts, lang: Lang, row: CsvWorkRow }) {
    const W = WORK_FORM_CONSTANT[lang]
    const failed = row.errors.length > 0
    const category = W.select.options[row.category as Category] ?? row.category
    const medium = W.select_medium.options[row.medium as Medium] ?? row.medium

    return (
        <li className={cn("flex flex-col gap-2 rounded-lg border p-3", failed ? "border-btn-danger/60 bg-btn-danger/5" : "border-border/60")}>
            <div className="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                <span className={LABEL}>{T.preview.row} {row.row}</span>
                <span className="font-bold" lang={row.locale}>{row.title ?? "—"}</span>
                <span className="text-sm opacity-80">
                    {[category, medium].filter(Boolean).join(" · ")}
                    {" · "}{row.publish_date ?? T.preview.no_date}
                </span>
            </div>

            <div className="grid gap-2 text-sm sm:grid-cols-2">
                <Chips label={T.preview.authors}>
                    {row.authors.map((a) => <Chip key={a.name} isNew={!a.existing} T={T} newLabel={T.preview.new_author}>{a.name}</Chip>)}
                </Chips>
                <Chips label={T.preview.tags}>
                    {row.tags.map((t) => <Chip key={t.name} isNew={!t.existing} T={T} newLabel={T.preview.new}>{t.name}</Chip>)}
                </Chips>
            </div>

            <p className="text-xs opacity-80">
                {T.preview.language(row.locale)} · {row.sinopsi ? T.preview.sinopsi : T.preview.no_sinopsi}
            </p>

            {row.duplicates.length > 0 && (
                <p className="flex items-start gap-1.5 text-xs font-bold">
                    <TriangleAlert className="mt-0.5 size-icon-sm shrink-0 text-btn-warning" aria-hidden="true" />
                    {T.preview.similar}: {row.duplicates.join(", ")}
                </p>
            )}

            {failed && (
                <div className="text-sm">
                    <p className="sr-only">{T.preview.errors}</p>
                    <ul className="list-disc pl-5 text-btn-danger">
                        {row.errors.map((e) => <li key={e}>{e}</li>)}
                    </ul>
                </div>
            )}
        </li>
    )
}

// --- Piezas ---

/** Descarga directa de public/Plantilla.csv (download: el navegador la guarda, no la abre) */
function TemplateLink({ T, href }: { T: Texts, href: string }) {
    return (
        <a href={href} download="Plantilla.csv" className={`${SECONDARY} inline-flex items-center gap-2`}>
            <Download className="size-icon" aria-hidden="true" />
            {T.upload.template}
        </a>
    )
}

function Chips({ label, children }: { label: string, children: ReactNode }) {
    return (
        <div className="flex flex-col gap-1">
            <span className={LABEL}>{label}</span>
            <ul className="flex flex-wrap gap-1.5">{children}</ul>
        </div>
    )
}

/** Nuevo = se creará con la obra; si no, se reutiliza la ficha que ya existe */
function Chip({ isNew, newLabel, T, children }: { isNew: boolean, newLabel: string, T: Texts, children: ReactNode }) {
    return (
        <li className={cn("max-w-full wrap-anywhere rounded-2xl px-2 py-0.5 text-xs font-bold", isNew ? "bg-mizume-tertiary text-mizume-tertiary-foreground" : "border border-border")}>
            {children}
            <span className="sr-only"> ({isNew ? newLabel : T.preview.existing})</span>
            {isNew && <span aria-hidden="true"> · {newLabel}</span>}
        </li>
    )
}

function Note({ tone, children }: { tone: "danger" | "warning", children: ReactNode }) {
    return (
        <p role="note" className={cn(
            "flex items-start gap-2 rounded-md border p-3 text-sm",
            tone === "danger" ? "border-btn-danger/40 bg-btn-danger/10" : "border-yellow-500/50 bg-yellow-500/10",
        )}>
            <TriangleAlert className="mt-0.5 size-icon shrink-0" aria-hidden="true" />
            {children}
        </p>
    )
}
