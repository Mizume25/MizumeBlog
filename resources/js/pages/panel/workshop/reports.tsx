/**
 * panel/workshop/reports: reportes sobre los posts del editor. Solo para saber qué revisar:
 * los cierra un administrador (panel/backoffice/reports), que elige el resultado y puede dejar un mensaje. No dice quién reportó ni enseña su mensaje.
 */

import { Head, Link } from "@inertiajs/react"
import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import HelpLink from "@/components/help-link"
import { Pagination } from "@/components/paginator"
import { DATA_REPORTS, REPORT_REASON_TEXT } from "@/constants/reports-constants"
import { DATA_WORKSHOP } from "@/constants/workshop-constants"
import { ReportDeadline, ReportOutcomeBadge, ReportReasonBadge, ReportStatusBadge } from "@/core/desktop/reports-index-components"
import { WorkShopMain } from "@/core/desktop/workshop-components"
import useReportDone from "@/hooks/custom/use-report-done"
import WorkShopLayout from "@/layouts/app/workshop-layout"
import { PaginatedText } from "@/lib/utils"
import { useLangStore } from "@/store/lang-store"
import { WorkShopReportsProps } from "@/types/custom/workshop-types"

const LINK = "rounded font-semibold underline underline-offset-2 hover-tint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"

function WorkShopReports({ paginated }: WorkShopReportsProps) {

    const lang = useLangStore((l) => l.lang)
    const DATA = DATA_REPORTS[lang]
    const TEXT = DATA.workshop
    const { sending, done } = useReportDone()

    return (
        <>
            <Head title={DATA_WORKSHOP[lang].heads.reports} />
            <WorkShopMain>
                <header className="md:col-span-2 flex flex-col gap-1 rounded-2xl bg-mizume-secondary p-5 text-mizume-secondary-foreground">
                    <h1 className="text-title-page font-bold">{TEXT.title}</h1>
                    <p className="text-sm opacity-90">
                        {TEXT.intro}{" "}
                        <HelpLink href={route("policies.show", "reports")} className={LINK}>{TEXT.rules}</HelpLink>
                    </p>
                </header>

                {paginated.data.length === 0 ? (
                    <div className="md:col-span-2 rounded-2xl bg-mizume-secondary">
                        <BlocTurtleMessage status="smile" text={TEXT.empty} className="text-mizume-secondary-foreground" />
                    </div>
                ) : (
                    <ul className="md:col-span-2 flex flex-col gap-3">
                        {paginated.data.map((report) => (
                            <li key={report.id} className="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-mizume-secondary p-4 text-mizume-secondary-foreground">
                                <div className="flex min-w-0 flex-1 basis-60 flex-col gap-1">
                                    <span className="break-words font-bold">{report.post?.title ?? DATA.index.noPost}</span>
                                    <span className="text-xs">
                                        {REPORT_REASON_TEXT[lang][report.reason].hint} {report.created_at}
                                        {report.media_count > 0 && ` · ${report.media_count} ${DATA.index.media}`}
                                    </span>
                                    <span className="flex flex-wrap gap-1 pt-1">
                                        <ReportReasonBadge reason={report.reason} lang={lang} />
                                        <ReportStatusBadge status={report.status} DATA={DATA} />
                                        <ReportOutcomeBadge outcome={report.outcome} DATA={DATA} />
                                    </span>
                                    {report.outcome && <p className="pt-1 text-sm">{TEXT.outcomes[report.outcome]}</p>}
                                    <ReportDeadline report={report} DATA={DATA} />
                                    {report.author_message && (
                                        <div className="mt-1 rounded-lg bg-mizume-primary p-3 text-sm text-mizume-primary-foreground">
                                            <p className="font-bold">{TEXT.message}</p>
                                            <p className="whitespace-pre-line break-words">{report.author_message}</p>
                                        </div>
                                    )}
                                </div>
                                {report.post?.edit_url && (
                                    <Link href={report.post.edit_url} className={LINK}>{TEXT.review}</Link>
                                )}
                                {report.can_mark_done && (
                                    <button
                                        type="button"
                                        disabled={sending !== null}
                                        onClick={() => done(report.id, { ...TEXT.confirmDone, ok: TEXT.done })}
                                        className="min-h-control-sm inline-flex items-center justify-center rounded-md cursor-pointer bg-btn-success px-3 text-sm font-bold text-btn-success-foreground hover-tint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        {TEXT.done}
                                    </button>
                                )}
                            </li>
                        ))}
                    </ul>
                )}

                <div className="md:col-span-2">
                    <Pagination
                        prevUrl={paginated.prev_page_url}
                        nextUrl={paginated.next_page_url}
                        current={paginated.current_page}
                        last={paginated.last_page}
                        labels={PaginatedText[lang]}
                        spanClass='text-sm font-bold text-mizume-primary-foreground'
                    />
                </div>
            </WorkShopMain>
        </>
    )
}

WorkShopReports.layout = WorkShopLayout

export default WorkShopReports
