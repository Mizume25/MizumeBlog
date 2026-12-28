/**
 * @fileoverview Ficha de un reporte del backoffice (panel/backoffice/reports/show): solo lectura + cierre.
 * Reutiliza las piezas de la ficha de claims (Section, PostRow, MediaTile, RemovedMediaList).
 */

import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import { AUTHOR_MESSAGE_MAX, DATA_REPORTS_TYPE, REPORT_OUTCOMES, REPORT_REASON_TEXT } from "@/constants/reports-constants"
import { MediaTile, MUTED, PostRow, RemovedMediaList, Section } from "@/core/desktop/claims-show-components"
import { ReportDeadline, ReportOutcomeBadge, ReportReasonBadge, ReportStatusBadge } from "@/core/desktop/reports-index-components"
import useReportResolve from "@/hooks/custom/forms/use-report-resolve"
import { Lang } from "@/store/lang-store"
import { ReportRecord } from "@/types/custom/reports-types"
import { Check, X } from "lucide-react"

interface ReportCardProps {
    report: ReportRecord,
    DATA: DATA_REPORTS_TYPE,
    lang: Lang,
}

/** Quién reporta, por qué, cuándo y el mensaje */
export const ReportSummaryCard = ({ report, DATA, lang }: ReportCardProps) => {
    const TEXT = DATA.show

    return (
        <Section title={TEXT.reason}>
            <div className="flex flex-wrap items-center gap-2">
                <ReportReasonBadge reason={report.reason} lang={lang} />
                <ReportStatusBadge status={report.status} DATA={DATA} />
            </div>
            <p className={MUTED}>{REPORT_REASON_TEXT[lang][report.reason].hint}</p>
            <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm">
                <dt className="font-semibold">{TEXT.reporter}</dt>
                <dd className="break-all">
                    {report.user
                        ? <>{report.user.name} · <a href={`mailto:${report.user.email}`} className="underline underline-offset-2">{report.user.email}</a></>
                        : TEXT.deletedUser}
                </dd>
                <dt className="font-semibold">{TEXT.received}</dt>
                <dd>{report.created_at}</dd>
            </dl>
            <h3 className="mt-2 font-bold">{TEXT.message}</h3>
            <p className="whitespace-pre-line break-words">{report.message}</p>
        </Section>
    )
}

/** Post e imágenes señalados (las borradas después, solo su copia) */
export const ReportTargetsCard = ({ report, DATA }: Omit<ReportCardProps, "lang">) => {
    const TEXT = DATA.show
    const mediaTotal = report.media.length + report.removed_media.length

    return (
        <Section title={TEXT.posts}>
            {report.posts.length === 0 ? <BlocTurtleMessage status="dead" text={TEXT.noPosts} className="p-2" imageClassName="h-20 w-20" /> : (
                <ul className="flex flex-col gap-2">{report.posts.map((post) => <PostRow key={post.id} post={post} DATA={DATA} />)}</ul>
            )}

            <h3 className="mt-2 font-bold">{TEXT.media} ({mediaTotal})</h3>
            {mediaTotal === 0 && <BlocTurtleMessage status="dead" text={TEXT.noMedia} className="p-2" imageClassName="h-20 w-20" />}
            {report.media.length > 0 && (
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    {report.media.map((m) => <MediaTile key={m.id} media={m} DATA={DATA} />)}
                </div>
            )}
            <RemovedMediaList removed={report.removed_media} labels={{ title: TEXT.removed, removedAt: TEXT.removedAt, credit: TEXT.credit }} />
        </Section>
    )
}

interface ReportResolutionCardProps {
    report: ReportRecord,
    notesMax: number,
    DATA: DATA_REPORTS_TYPE,
}

/**
 * - pendiente → resultado, mensaje para el autor y notas internas + Fundado / Rechazar (con confirmación)
 * - cerrado   → quién, cuándo, el resultado, el mensaje y las notas (solo lectura: no se reabre)
 */
export const ReportResolutionCard = ({ report, notesMax, DATA }: ReportResolutionCardProps) => {
    const TEXT = DATA.show.resolution
    const { notes, setNotes, outcome, setOutcome, authorMessage, setAuthorMessage, errors, processing, close } = useReportResolve(report.id)

    if (!report.reviewable) {
        return (
            <Section title={TEXT.title} className="md:col-span-2">
                <div className="flex flex-wrap items-center gap-2">
                    <ReportStatusBadge status={report.status} DATA={DATA} />
                    <ReportOutcomeBadge outcome={report.outcome} DATA={DATA} />
                    <ReportDeadline report={report} overdue={report.overdue} DATA={DATA} />
                </div>
                <p className="text-sm">{TEXT.resolvedBy} <strong>{report.resolver?.name ?? "—"}</strong> {TEXT.resolvedAt} {report.resolved_at ?? "—"}</p>
                {report.author_message && (
                    <>
                        <h3 className="font-bold">{TEXT.authorMessage}</h3>
                        <p className="whitespace-pre-line break-words">{report.author_message}</p>
                    </>
                )}
                <h3 className="font-bold">{TEXT.notes}</h3>
                <p className="whitespace-pre-line break-words">{report.resolution_notes || <span className={MUTED}>{TEXT.noNotes}</span>}</p>
            </Section>
        )
    }

    const confirm = (c: { title: string, text: string }, ok: string) => ({ ...c, ok, cancel: TEXT.cancel })

    return (
        <Section title={TEXT.title} className="md:col-span-2">
            <p className={MUTED}>{TEXT.hint}</p>

            <fieldset className="flex flex-col gap-2">
                <legend className="mb-2 font-semibold">{TEXT.outcome}</legend>
                {REPORT_OUTCOMES.map((option) => (
                    <label key={option} className="flex w-fit cursor-pointer items-center gap-2 text-sm">
                        <input
                            type="radio"
                            name="report-outcome"
                            checked={outcome === option}
                            onChange={() => setOutcome(option)}
                            className="size-4 shrink-0 cursor-pointer"
                        />
                        {TEXT.outcomes[option]}
                    </label>
                ))}
                <span role="alert" className="text-xs font-semibold text-btn-danger">{errors.outcome}</span>
            </fieldset>

            <label htmlFor="report-author-message" className="font-semibold">
                {TEXT.authorMessage} <span className="text-xs font-normal opacity-80">({TEXT.authorMessageHint})</span>
            </label>
            <textarea
                id="report-author-message"
                value={authorMessage}
                onChange={(e) => setAuthorMessage(e.target.value)}
                maxLength={AUTHOR_MESSAGE_MAX}
                rows={4}
                placeholder={TEXT.authorPlaceholder}
                aria-invalid={errors.author_message ? true : undefined}
                aria-describedby={errors.author_message ? "report-author-message-error" : undefined}
                className="min-h-28 w-full rounded-md bg-input p-3 text-input-foreground placeholder:text-input-placeholder outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
            />
            <div className="flex justify-between gap-2 text-xs">
                <span id="report-author-message-error" role="alert" className="font-semibold text-btn-danger">{errors.author_message}</span>
                <span className="opacity-80">{authorMessage.length}/{AUTHOR_MESSAGE_MAX}</span>
            </div>

            <label htmlFor="report-notes" className="font-semibold">
                {TEXT.notes} <span className="text-xs font-normal opacity-80">({TEXT.notesHint})</span>
            </label>
            <textarea
                id="report-notes"
                value={notes}
                onChange={(e) => setNotes(e.target.value)}
                maxLength={notesMax}
                rows={4}
                placeholder={TEXT.placeholder}
                aria-invalid={errors.notes ? true : undefined}
                aria-describedby={errors.notes ? "report-notes-error" : undefined}
                className="min-h-28 w-full rounded-md bg-input p-3 text-input-foreground placeholder:text-input-placeholder outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
            />
            <div className="flex justify-between gap-2 text-xs">
                <span id="report-notes-error" role="alert" className="font-semibold text-btn-danger">{errors.notes}</span>
                <span className="opacity-80">{notes.length}/{notesMax}</span>
            </div>
            <div className="grid grid-cols-2 gap-3">
                <button
                    type="button"
                    disabled={processing}
                    onClick={() => close("resolve", confirm(TEXT.confirmResolve, TEXT.resolve))}
                    className="flex min-h-12 cursor-pointer items-center justify-center gap-2 rounded-2xl bg-btn-success font-bold text-btn-success-foreground hover-tint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <Check aria-hidden className="size-5" />{TEXT.resolve}
                </button>
                <button
                    type="button"
                    disabled={processing}
                    onClick={() => close("reject", confirm(TEXT.confirmReject, TEXT.reject))}
                    className="flex min-h-12 cursor-pointer items-center justify-center gap-2 rounded-2xl bg-btn-danger font-bold text-btn-danger-foreground hover-tint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <X aria-hidden className="size-5" />{TEXT.reject}
                </button>
            </div>
        </Section>
    )
}
