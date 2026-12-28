/**
 * panel/backoffice/claims: lista de reclamaciones de posts e imágenes (solo lectura).
 * Se resuelven desde su ficha (claims/show). Las que esperan revisión salen primero.
 */

import { Head } from "@inertiajs/react"
import { Pagination } from "@/components/paginator"
import { DATA_BACKOFFICE } from "@/constants/backoffice-constants"
import { DATA_CLAIMS } from "@/constants/claims-constants"
import { ClaimsTable } from "@/core/desktop/claims-index-components"
import { WorkShopMain } from "@/core/desktop/workshop-components"
import useClaimsIndex from "@/hooks/custom/use-claims-index"
import BackofficeLayout from "@/layouts/app/backoffice-layout"
import { PaginatedText } from "@/lib/utils"
import { useLangStore } from "@/store/lang-store"
import { BackofficeClaimsProps } from "@/types/custom/claims-types"

function BackofficeClaims({ paginated, filters }: BackofficeClaimsProps) {

    const lang = useLangStore((l) => l.lang)

    const DATA = DATA_CLAIMS[lang]

    const props = useClaimsIndex(filters)

    return (
        <>
            <Head title={DATA_BACKOFFICE[lang].heads.claims} />
            <WorkShopMain>
                <header className="md:col-span-2 flex flex-col gap-1 rounded-2xl bg-mizume-secondary p-5 text-mizume-secondary-foreground">
                    <h1 className="text-title-page font-bold">{DATA.index.title}</h1>
                    <p className="text-sm opacity-90">{DATA.index.intro}</p>
                </header>

                <ClaimsTable claims={paginated.data} DATA={DATA} {...props} />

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

BackofficeClaims.layout = BackofficeLayout

export default BackofficeClaims
