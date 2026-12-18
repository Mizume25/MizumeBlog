/**
 * @fileoverview Ficha de un reporte del backoffice (panel/backoffice/reports/show): solo lectura + cierre.
 * Reutiliza las piezas de la ficha de claims (Section, PostRow, MediaTile, RemovedMediaList).
 */

import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import { DATA_REPORTS_TYPE, REPORT_REASON_TEXT } from "@/constants/reports-constants"
import { MediaTile, MUTED, PostRow, RemovedMediaList, Section } from "@/core/desktop/claims-show-components"
import { ReportReasonBadge, ReportStatusBadge } from "@/core/desktop/reports-index-components"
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
 * - pendiente → notas + Fundado / Rechazar (con confirmación)
 * - cerrado   → quién, cuándo y sus notas (solo lectura: no se reabre)
 */
export const ReportResolutionCard = ({ report, notesMax, DATA }: ReportResolutionCardProps) => {
    const TEXT = DATA.show.resolution
    const { notes, setNotes, error, processing, close } = useReportResolve(report.id)

    if (!report.reviewable) {
        return (
            <Section title={TEXT.title} className="md:col-span-2">
                <ReportStatusBadge status={report.status} DATA={DATA} />
                <p className="text-sm">{TEXT.resolvedBy} <strong>{report.resolver?.name ?? "—"}</strong> {TEXT.resolvedAt} {report.resolved_at ?? "—"}</p>
                <p className="whitespace-pre-line break-words">{report.resolution_notes || <span className={MUTED}>{TEXT.noNotes}</span>}</p>
            </Section>
        )
    }

    const confirm = (c: { title: string, text: string }, ok: string) => ({ ...c, ok, cancel: TEXT.cancel })

    return (
        <Section title={TEXT.title} className="md:col-span-2">
            <p className={MUTED}>{TEXT.hint}</p>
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
                aria-invalid={error ? true : undefined}
                aria-describedby={error ? "report-notes-error" : undefined}
                className="w-full rounded-md bg-input p-3 text-input-foreground placeholder:text-input-placeholder outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
            />
            <div className="flex justify-between gap-2 text-xs">
                <span id="report-notes-error" role="alert" className="font-semibold text-btn-danger">{error}</span>
                <span className="opacity-80">{notes.length}/{notesMax}</span>
            </div>
            <div className="grid grid-cols-2 gap-3">
                <button
                    type="button"
                    disabled={processing}
                    onClick={() => close("resolve", confirm(TEXT.confirmResolve, TEXT.resolve))}
                    className="flex min-h-12 cursor-pointer items-center justify-center gap-2 rounded-2xl bg-btn-success font-bold text-btn-success-foreground hover:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <Check aria-hidden className="size-5" />{TEXT.resolve}
                </button>
                <button
                    type="button"
                    disabled={processing}
                    onClick={() => close("reject", confirm(TEXT.confirmReject, TEXT.reject))}
                    className="flex min-h-12 cursor-pointer items-center justify-center gap-2 rounded-2xl bg-btn-danger font-bold text-btn-danger-foreground hover:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <X aria-hidden className="size-5" />{TEXT.reject}
                </button>
            </div>
        </Section>
    )
}
