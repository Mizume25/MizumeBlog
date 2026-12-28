/**
 * panel/backoffice/reports: reportes de moderación de toda la web (solo lectura).
 * Se cierran desde su ficha (reports/show). Los pendientes salen primero.
 */

import { Head } from "@inertiajs/react"
import { Pagination } from "@/components/paginator"
import { DATA_BACKOFFICE } from "@/constants/backoffice-constants"
import { DATA_REPORTS } from "@/constants/reports-constants"
import { ReportsTable } from "@/core/desktop/reports-index-components"
import { WorkShopMain } from "@/core/desktop/workshop-components"
import useReportsIndex from "@/hooks/custom/use-reports-index"
import BackofficeLayout from "@/layouts/app/backoffice-layout"
import { PaginatedText } from "@/lib/utils"
import { useLangStore } from "@/store/lang-store"
import { BackofficeReportsProps } from "@/types/custom/reports-types"

function BackofficeReports({ paginated, filters }: BackofficeReportsProps) {

    const lang = useLangStore((l) => l.lang)

    const DATA = DATA_REPORTS[lang]

    const props = useReportsIndex(filters)

    return (
        <>
            <Head title={DATA_BACKOFFICE[lang].heads.reports} />
            <WorkShopMain>
                <header className="md:col-span-2 flex flex-col gap-1 rounded-2xl bg-mizume-secondary p-5 text-mizume-secondary-foreground">
                    <h1 className="text-title-page font-bold">{DATA.index.title}</h1>
                    <p className="text-sm opacity-90">{DATA.index.intro}</p>
                </header>

                <ReportsTable reports={paginated.data} DATA={DATA} lang={lang} {...props} />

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

BackofficeReports.layout = BackofficeLayout

export default BackofficeReports
