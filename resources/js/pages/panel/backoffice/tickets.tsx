/**
 * panel/backoffice/tickets: tickets. Pendiente de implementar.
 * Cuando exista, BackofficeController añadirá su prop igual que el taller (PanelController).
 */

import { Head } from "@inertiajs/react"
import { DATA_BACKOFFICE } from "@/constants/backoffice-constants"
import { BackofficePending } from "@/core/desktop/backoffice-components"
import { WorkShopMain } from "@/core/desktop/workshop-components"
import BackofficeLayout from "@/layouts/app/backoffice-layout"
import { useLangStore } from "@/store/lang-store"
import { BackofficeTicketsProps } from "@/types/custom/backoffice-types"

// eslint-disable-next-line @typescript-eslint/no-unused-vars
function BackofficeTickets(_: BackofficeTicketsProps) {

    const lang = useLangStore((l) => l.lang)

    const DATA = DATA_BACKOFFICE[lang]

    return (
        <>
            <Head title={DATA.heads.tickets} />
            <WorkShopMain>
                <BackofficePending text={DATA.pending} />
            </WorkShopMain>
        </>
    )
}

BackofficeTickets.layout = BackofficeLayout

export default BackofficeTickets
