/**
 * panel/backoffice/claims: claims (autores que reclaman su ficha). Pendiente de implementar.
 * Cuando exista, BackofficeController añadirá su prop igual que el taller (PanelController).
 */

import { Head } from "@inertiajs/react"
import { DATA_BACKOFFICE } from "@/constants/backoffice-constants"
import { BackofficePending } from "@/core/desktop/backoffice-components"
import { WorkShopMain } from "@/core/desktop/workshop-components"
import BackofficeLayout from "@/layouts/app/backoffice-layout"
import { useLangStore } from "@/store/lang-store"
import { BackofficeClaimsProps } from "@/types/custom/backoffice-types"

// eslint-disable-next-line @typescript-eslint/no-unused-vars
function BackofficeClaims(_: BackofficeClaimsProps) {

    const lang = useLangStore((l) => l.lang)

    const DATA = DATA_BACKOFFICE[lang]

    return (
        <>
            <Head title={DATA.heads.claims} />
            <WorkShopMain>
                <BackofficePending text={DATA.pending} />
            </WorkShopMain>
        </>
    )
}

BackofficeClaims.layout = BackofficeLayout

export default BackofficeClaims
