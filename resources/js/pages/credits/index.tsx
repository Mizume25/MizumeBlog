/**
 * credits/index: con qué se ha construido MizumeBlog (/credits). Son menciones, no patrocinios.
 */
import { DATA_CREDITS_INDEX } from "@/constants/credits-index-constants"
import { ROUTE } from "@/constants/routes"
import { CreditsGrid, CreditsNotice } from "@/core/desktop/credits-index-components"
import { BlogLayout } from "@/layouts/app"
import { useLangStore } from "@/store/lang-store"
import { Route } from "@/types"
import { Head } from "@inertiajs/react"

function CreditIndex() {
    const lang = useLangStore((l) => l.lang)
    const DATA = DATA_CREDITS_INDEX[lang]

    const routes: Route[] = [
        {
            label: DATA.breadcrumb,
            url: ROUTE.credits.index,
        },
    ]

    return (
        <BlogLayout routes={routes}>
            <Head title={DATA.breadcrumb} />
            <div className="mx-auto min-h-full w-full max-w-7xl space-y-5 rounded-xl bg-mizume-primary p-4 text-mizume-primary-foreground sm:p-6">
                <header className="space-y-2 text-center">
                    <h1 className="form_title mx-auto text-center">{DATA.title}</h1>
                    <p className="mx-auto max-w-2xl leading-relaxed">{DATA.intro}</p>
                </header>

                <CreditsNotice notice={DATA.notice} />
                <CreditsGrid data={DATA} />
            </div>
        </BlogLayout>
    )
}

export default CreditIndex
