/**
 * panel/backoffice/tickets/batch: una importación por CSV. Todas sus obras son un solo ticket:
 * se acepta entera desde aquí o se abre cada obra en su ficha (tickets/show).
 */

import { Head, Link } from "@inertiajs/react"
import { ArrowLeft } from "lucide-react"
import { DATA_BACKOFFICE } from "@/constants/backoffice-constants"
import { DATA_TICKETS } from "@/constants/tickets-constants"
import { TicketBatchSummaryCard, TicketBatchWorksCard } from "@/core/desktop/tickets-batch-components"
import { WorkShopMain } from "@/core/desktop/workshop-components"
import BackofficeLayout from "@/layouts/app/backoffice-layout"
import { useLangStore } from "@/store/lang-store"
import { BackofficeTicketBatchProps } from "@/types/custom/tickets-types"

function BackofficeTicketBatch({ batch, tickets }: BackofficeTicketBatchProps) {

    const lang = useLangStore((l) => l.lang)

    const DATA = DATA_TICKETS[lang]

    return (
        <>
            <Head title={`${DATA_BACKOFFICE[lang].heads.tickets} · ${DATA.batch.name}`} />
            <WorkShopMain>
                <Link
                    href={route("panel.backoffice.tickets")}
                    className="min-h-control rounded-md md:col-span-2 inline-flex w-fit items-center gap-2 bg-mizume-tertiary px-4 text-sm font-bold text-mizume-tertiary-foreground hover-tint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
                >
                    <ArrowLeft aria-hidden className="size-icon" />{DATA.show.back}
                </Link>

                <TicketBatchSummaryCard batch={batch} DATA={DATA} />
                <TicketBatchWorksCard tickets={tickets} DATA={DATA} />
            </WorkShopMain>
        </>
    )
}

BackofficeTicketBatch.layout = BackofficeLayout

export default BackofficeTicketBatch
