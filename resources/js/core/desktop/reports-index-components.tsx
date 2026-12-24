/**
 * @fileoverview Lista de reportes del backoffice (panel/backoffice/reports).
 * Misma estructura que la de claims: filtros, tabla en tablet/desktop y tarjetas en mobile.
 */

import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import { BlocSelectTabs, BlocTabs } from "@/blocs/bloc-manage-info"
import { Button } from "@/components/animate-ui/components/buttons/button"
import { DATA_REPORTS_TYPE, REPORT_REASON_TEXT, REPORT_REASONS, REPORT_TABS, ReportOutcomeType, ReportReasonType, ReportStatusType } from "@/constants/reports-constants"
import { FilterSearch } from "@/core/desktop/utils-components"
import type useReportsIndex from "@/hooks/custom/use-reports-index"
import { Lang } from "@/store/lang-store"
import { ReportListItem, ReportOutcomeFields } from "@/types/custom/reports-types"
import { Link } from "@inertiajs/react"
import { Eye, Filter, Images, RotateCcwIcon } from "lucide-react"

const badge = "text-[11px] font-bold px-2 py-1 rounded-full border whitespace-nowrap"

const STATUS_CSS: Record<ReportStatusType, string> = {
    pending: "text-btn-warning-foreground bg-btn-warning border-btn-warning",
    resolved: "text-btn-success-foreground bg-btn-success border-btn-success",
    rejected: "text-btn-danger-foreground bg-btn-danger border-btn-danger",
}

export const ReportStatusBadge = ({ status, DATA }: { status: ReportStatusType, DATA: DATA_REPORTS_TYPE }) => (
    <span className={`${badge} ${STATUS_CSS[status]}`}>{DATA.STATUS_LABELS[status]}</span>
)

export const ReportReasonBadge = ({ reason, lang }: { reason: ReportReasonType, lang: Lang }) => (
    <span className={`${badge} text-accent-foreground bg-accent border-accent`}>{REPORT_REASON_TEXT[lang][reason].label}</span>
)

const OUTCOME_CSS: Record<ReportOutcomeType, string> = {
    corrected: "text-btn-success-foreground bg-btn-success border-btn-success",
    author_action: "text-btn-warning-foreground bg-btn-warning border-btn-warning",
    withdrawn: "text-btn-danger-foreground bg-btn-danger border-btn-danger",
}

/** Resultado de un reporte fundado. Nada si está pendiente o rechazado */
export const ReportOutcomeBadge = ({ outcome, DATA }: { outcome: ReportOutcomeType | null, DATA: DATA_REPORTS_TYPE }) => (
    outcome ? <span className={`${badge} ${OUTCOME_CSS[outcome]}`}>{DATA.OUTCOME_LABELS[outcome]}</span> : null
)

/** Plazo del autor: cuándo avisó o hasta cuándo tiene */
export const ReportDeadline = ({ report, overdue = false, DATA }: { report: ReportOutcomeFields, overdue?: boolean, DATA: DATA_REPORTS_TYPE }) => {
    if (report.outcome !== "author_action") return null

    return (
        <span className="text-[11px]">
            {report.author_done_at
                ? `${DATA.deadline.done} ${report.author_done_at}`
                : `${DATA.deadline.until} ${report.author_due_at ?? "—"}`}
            {overdue && <strong> · {DATA.deadline.overdue}</strong>}
        </span>
    )
}

const ReportView = ({ report, DATA }: { report: ReportListItem, DATA: DATA_REPORTS_TYPE }) => (
    <Link
        href={route("panel.backoffice.reports.show", report.id)}
        title={DATA.index.view}
        aria-label={`${DATA.index.view}: #${report.id}`}
        className="size-9 md:size-8 shrink-0 flex items-center justify-center border border-border rounded bg-btn-info text-btn-info-foreground transition-colors hover:bg-btn-info-foreground hover:text-btn-info focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
    >
        <Eye size={16} aria-hidden />
    </Link>
)

/** Título del post y número de imágenes señaladas */
const ReportTarget = ({ report, DATA }: { report: ReportListItem, DATA: DATA_REPORTS_TYPE }) => (
    <span className="flex min-w-0 flex-col gap-0.5 text-mizume-primary-foreground">
        <span title={report.post_title ?? undefined} className="max-w-[16rem] xl:max-w-sm truncate text-sm font-semibold">
            {report.post_title ?? DATA.index.noPost}
        </span>
        {report.media_count > 0 && (
            <span className="inline-flex items-center gap-1 text-[11px]"><Images aria-hidden className="size-3.5" />{report.media_count} {DATA.index.media}</span>
        )}
    </span>
)

type ReportsTableProps = ReturnType<typeof useReportsIndex> & {
    reports: ReportListItem[],
    DATA: DATA_REPORTS_TYPE,
    lang: Lang,
}

export function ReportsTable({ reports, DATA, lang, search, setSearch, onFilter, statusTab, onTab, reason, onReason, awaiting, onAwaiting, onReset }: ReportsTableProps) {
    const TEXT = DATA.index

    const reporterName = (report: ReportListItem) => report.reporter?.name ?? TEXT.deletedUser

    return (
        <div className="@container md:col-span-2 bg-mizume-primary border border-border rounded-xl overflow-hidden shadow-sm">

            {/* Filtros: buscador | estado | motivo | aplicar | reset */}
            <div className="grid grid-cols-2 items-center gap-3 px-4 py-3 @2xl:px-5 @2xl:py-4 @2xl:grid-cols-[16rem_minmax(0,1fr)_auto_auto] @5xl:grid-cols-[18rem_minmax(0,1fr)_12rem_auto_auto] border-b border-border bg-gradient-to-r from-accent/40 to-transparent">
                <div className="col-span-2 @2xl:col-span-1 h-16 flex flex-col justify-center bg-mizume-fourthary p-2 rounded-2xl">
                    <div className="w-full bg-mizume-primary text-mizume-primary rounded-2xl">
                        <FilterSearch
                            search={search}
                            onFilter={onFilter}
                            setSearch={setSearch}
                            content="bg-input-border rounded-md p-1"
                            inputClass="w-full bg-input text-input-foreground placeholder:text-input-placeholder p-2 rounded-md outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
                            placeholder={TEXT.search}
                        />
                    </div>
                </div>

                <div className="col-span-2 @2xl:col-span-1 min-w-0">
                    <BlocTabs
                        tabs={REPORT_TABS}
                        labels={TEXT.TAB_LABELS}
                        value={statusTab}
                        onChange={onTab}
                        className="hidden @5xl:flex w-full flex-row h-16 items-center rounded-2xl bg-mizume-fourthary px-4 py-2"
                    />
                    <BlocSelectTabs
                        tabs={REPORT_TABS}
                        labels={TEXT.TAB_LABELS}
                        value={statusTab}
                        onChange={onTab}
                        className="@5xl:hidden w-full"
                    />
                </div>

                <label className="col-span-2 @2xl:col-span-4 @5xl:col-span-1 bg-input-border rounded-md p-1">
                    <span className="sr-only">{TEXT.reasonFilter}</span>
                    <select
                        value={reason}
                        onChange={(e) => onReason(e.target.value as ReportReasonType | "")}
                        className="h-10 w-full rounded-md bg-input px-2 text-input-foreground outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
                    >
                        <option value="">{TEXT.allReasons}</option>
                        {REPORT_REASONS.map((r) => <option key={r} value={r}>{REPORT_REASON_TEXT[lang][r].label}</option>)}
                    </select>
                </label>

                <label className="col-span-2 @2xl:col-span-4 @5xl:order-last @5xl:col-span-5 flex w-fit cursor-pointer items-center gap-2 text-sm font-semibold text-mizume-primary-foreground">
                    <input type="checkbox" checked={awaiting} onChange={(e) => onAwaiting(e.target.checked)} className="size-4 shrink-0 cursor-pointer" />
                    {TEXT.awaiting}
                </label>

                <Button className="w-full bg-btn-success text-btn-success-foreground hover:bg-btn-success-foreground hover:text-btn-success" onClick={onFilter}>
                    <Filter />
                    {TEXT.apply}
                </Button>
                <Button className="w-full bg-btn-danger text-btn-danger-foreground hover:bg-btn-danger-foreground hover:text-btn-danger" onClick={onReset}>
                    <RotateCcwIcon />
                    {TEXT.reset}
                </Button>
            </div>

            {reports.length === 0 && (
                <BlocTurtleMessage status="dead" text={TEXT.empty} className="text-mizume-primary-foreground" />
            )}

            {/* Tablet/desktop: tabla */}
            {reports.length > 0 && (
                <div className="hidden md:block overflow-x-auto">
                    <table className="w-full text-left border-collapse">
                        <thead className="bg-accent/20 text-[10px] uppercase tracking-widest text-muted-foreground border-b border-border">
                            <tr>
                                {TEXT.header.map((h) => <th key={h} className="px-4 xl:px-5 py-3 font-semibold whitespace-nowrap">{h}</th>)}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border/50">
                            {reports.map((report) => (
                                <tr key={report.id} className="hover:bg-accent/20 transition-colors">
                                    <td className="px-4 xl:px-5 py-4"><ReportReasonBadge reason={report.reason} lang={lang} /></td>
                                    <td className="px-4 xl:px-5 py-4"><ReportTarget report={report} DATA={DATA} /></td>
                                    <td className="px-4 xl:px-5 py-4">
                                        <p className="max-w-[12rem] truncate text-sm font-semibold text-mizume-primary-foreground">{reporterName(report)}</p>
                                        {report.reporter && <p className="max-w-[12rem] truncate text-[11px] font-light text-mizume-primary-foreground">{report.reporter.email}</p>}
                                    </td>
                                    <td className="px-4 xl:px-5 py-4">
                                        <span className="flex flex-col items-start gap-1 text-mizume-primary-foreground">
                                            <ReportStatusBadge status={report.status} DATA={DATA} />
                                            <ReportOutcomeBadge outcome={report.outcome} DATA={DATA} />
                                            <ReportDeadline report={report} overdue={report.overdue} DATA={DATA} />
                                        </span>
                                    </td>
                                    <td className="px-4 xl:px-5 py-4 text-sm font-light whitespace-nowrap text-mizume-primary-foreground">{report.created_at}</td>
                                    <td className="px-4 xl:px-5 py-4"><ReportView report={report} DATA={DATA} /></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}

            {/* Mobile: tarjetas */}
            <ul className="md:hidden divide-y divide-border/50">
                {reports.map((report) => (
                    <li key={report.id} className="flex items-center gap-3 px-4 py-3">
                        <div className="min-w-0 flex-1 flex flex-col gap-1.5">
                            <ReportTarget report={report} DATA={DATA} />
                            <p className="truncate text-[11px] font-light text-mizume-primary-foreground">{reporterName(report)} · {report.created_at}</p>
                            <span className="flex flex-wrap gap-1">
                                <ReportReasonBadge reason={report.reason} lang={lang} />
                                <ReportStatusBadge status={report.status} DATA={DATA} />
                                <ReportOutcomeBadge outcome={report.outcome} DATA={DATA} />
                            </span>
                            <span className="text-mizume-primary-foreground"><ReportDeadline report={report} overdue={report.overdue} DATA={DATA} /></span>
                        </div>
                        <ReportView report={report} DATA={DATA} />
                    </li>
                ))}
            </ul>
        </div>
    )
}
