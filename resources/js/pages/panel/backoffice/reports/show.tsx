/**
 * panel/backoffice/reports/show: ficha de un reporte. No se edita: solo se lee y, si está
 * pendiente, se cierra como fundado o rechazado (una vez cerrado no se reabre).
 */

import { Head, Link } from "@inertiajs/react"
import { ArrowLeft } from "lucide-react"
import { DATA_BACKOFFICE } from "@/constants/backoffice-constants"
import { DATA_REPORTS } from "@/constants/reports-constants"
import { ReportResolutionCard, ReportSummaryCard, ReportTargetsCard } from "@/core/desktop/reports-show-components"
import { WorkShopMain } from "@/core/desktop/workshop-components"
import BackofficeLayout from "@/layouts/app/backoffice-layout"
import { useLangStore } from "@/store/lang-store"
import { BackofficeReportShowProps } from "@/types/custom/reports-types"

function BackofficeReportShow({ report, notesMax }: BackofficeReportShowProps) {

    const lang = useLangStore((l) => l.lang)

    const DATA = DATA_REPORTS[lang]

    return (
        <>
            <Head title={`${DATA_BACKOFFICE[lang].heads.reports} · #${report.id}`} />
            <WorkShopMain>
                <Link
                    href={route("panel.backoffice.reports")}
                    className="min-h-control rounded-md md:col-span-2 inline-flex w-fit items-center gap-2 bg-mizume-tertiary px-4 text-sm font-bold text-mizume-tertiary-foreground hover-tint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
                >
                    <ArrowLeft aria-hidden className="size-icon" />{DATA.show.back}
                </Link>

                <ReportSummaryCard report={report} DATA={DATA} lang={lang} />
                <ReportTargetsCard report={report} DATA={DATA} />
                <ReportResolutionCard report={report} notesMax={notesMax} DATA={DATA} />
            </WorkShopMain>
        </>
    )
}

BackofficeReportShow.layout = BackofficeLayout

export default BackofficeReportShow
