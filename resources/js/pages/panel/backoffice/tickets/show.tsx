/**
 * panel/backoffice/tickets/show: ficha de un ticket. El cambio ya está publicado: aquí se compara
 * con lo anterior y se acepta, se corrige la ficha o se restaura lo borrado.
 */

import { Head, Link } from "@inertiajs/react"
import { ArrowLeft } from "lucide-react"
import { DATA_BACKOFFICE } from "@/constants/backoffice-constants"
import { DATA_TICKETS } from "@/constants/tickets-constants"
import { TicketChangesCard, TicketRecentCard, TicketResolutionCard, TicketSummaryCard } from "@/core/desktop/tickets-show-components"
import { WorkShopMain } from "@/core/desktop/workshop-components"
import BackofficeLayout from "@/layouts/app/backoffice-layout"
import { useLangStore } from "@/store/lang-store"
import { BackofficeTicketShowProps } from "@/types/custom/tickets-types"

function BackofficeTicketShow({ ticket, others, recent }: BackofficeTicketShowProps) {

    const lang = useLangStore((l) => l.lang)

    const DATA = DATA_TICKETS[lang]

    return (
        <>
            <Head title={`${DATA_BACKOFFICE[lang].heads.tickets} · #${ticket.id}`} />
            <WorkShopMain>
                <Link
                    href={ticket.batch ? route("panel.backoffice.tickets.batch", ticket.batch) : route("panel.backoffice.tickets")}
                    className="min-h-control rounded-md md:col-span-2 inline-flex w-fit items-center gap-2 bg-mizume-tertiary px-4 text-sm font-bold text-mizume-tertiary-foreground hover-tint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
                >
                    <ArrowLeft aria-hidden className="size-icon" />{ticket.batch ? DATA.show.backToBatch : DATA.show.back}
                </Link>

                <TicketSummaryCard ticket={ticket} DATA={DATA} />
                <TicketChangesCard ticket={ticket} DATA={DATA} lang={lang} />
                <TicketResolutionCard ticket={ticket} others={others} DATA={DATA} />
                {ticket.user && <TicketRecentCard recent={recent} DATA={DATA} />}
            </WorkShopMain>
        </>
    )
}

BackofficeTicketShow.layout = BackofficeLayout

export default BackofficeTicketShow
