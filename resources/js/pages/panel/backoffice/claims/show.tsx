/**
 * panel/backoffice/claims/show: ficha de una reclamación. No se edita: solo se lee y, si está
 * en revisión, se acepta o se rechaza (una vez resuelta no se reabre).
 */

import { Head, Link } from "@inertiajs/react"
import { ArrowLeft } from "lucide-react"
import { DATA_BACKOFFICE } from "@/constants/backoffice-constants"
import { DATA_CLAIMS } from "@/constants/claims-constants"
import { ClaimantCard, ClaimMediaCard, ClaimMessageCard, ClaimPostsCard, ClaimResolutionCard } from "@/core/desktop/claims-show-components"
import { WorkShopMain } from "@/core/desktop/workshop-components"
import BackofficeLayout from "@/layouts/app/backoffice-layout"
import { useLangStore } from "@/store/lang-store"
import { BackofficeClaimShowProps } from "@/types/custom/claims-types"

function BackofficeClaimShow({ claim, notesMax }: BackofficeClaimShowProps) {

    const lang = useLangStore((l) => l.lang)

    const DATA = DATA_CLAIMS[lang]

    return (
        <>
            <Head title={`${DATA_BACKOFFICE[lang].heads.claims} · ${claim.name}`} />
            <WorkShopMain>
                <Link
                    href={route("panel.backoffice.claims")}
                    className="md:col-span-2 inline-flex w-fit items-center gap-2 rounded-full bg-mizume-tertiary px-4 py-2 text-sm font-bold text-mizume-tertiary-foreground hover:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
                >
                    <ArrowLeft aria-hidden className="size-4" />{DATA.show.back}
                </Link>

                <ClaimantCard claim={claim} DATA={DATA} />
                <ClaimMessageCard claim={claim} DATA={DATA} />
                <ClaimPostsCard posts={claim.posts} DATA={DATA} />
                <ClaimMediaCard media={claim.media} removed={claim.removed_media} DATA={DATA} />
                <ClaimResolutionCard claim={claim} notesMax={notesMax} DATA={DATA} />
            </WorkShopMain>
        </>
    )
}

BackofficeClaimShow.layout = BackofficeLayout

export default BackofficeClaimShow
