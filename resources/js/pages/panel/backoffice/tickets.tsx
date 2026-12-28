/**
 * panel/backoffice/tickets: cambios de los editores en las fichas. Se entra en los pendientes,
 * por orden de llegada; se aceptan aquí mismo o desde su ficha (tickets/show).
 */

import { Head } from "@inertiajs/react"
import { Pagination } from "@/components/paginator"
import { DATA_BACKOFFICE } from "@/constants/backoffice-constants"
import { DATA_TICKETS } from "@/constants/tickets-constants"
import { TicketsTable } from "@/core/desktop/tickets-index-components"
import { WorkShopMain } from "@/core/desktop/workshop-components"
import useTicketsIndex from "@/hooks/custom/use-tickets-index"
import BackofficeLayout from "@/layouts/app/backoffice-layout"
import { PaginatedText } from "@/lib/utils"
import { useLangStore } from "@/store/lang-store"
import { BackofficeTicketsProps } from "@/types/custom/tickets-types"

function BackofficeTickets({ paginated, filters }: BackofficeTicketsProps) {

    const lang = useLangStore((l) => l.lang)

    const DATA = DATA_TICKETS[lang]

    const props = useTicketsIndex(filters)

    return (
        <>
            <Head title={DATA_BACKOFFICE[lang].heads.tickets} />
            <WorkShopMain>
                <header className="md:col-span-2 flex flex-col gap-1 rounded-2xl bg-mizume-secondary p-5 text-mizume-secondary-foreground">
                    <h1 className="text-title-page font-bold">{DATA.index.title}</h1>
                    <p className="text-sm opacity-90">{DATA.index.intro}</p>
                </header>

                <TicketsTable tickets={paginated.data} DATA={DATA} {...props} />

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

BackofficeTickets.layout = BackofficeLayout

export default BackofficeTickets
