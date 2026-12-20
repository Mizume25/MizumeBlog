import { DATA_SERIES, SERIES_PAGES } from "@/constants/series-constants"
import SeriesForm from "@/core/forms/series-form"
import useSeriesForm from "@/hooks/custom/forms/use-series-form"
import { BlogLayout } from "@/layouts/app"
import { useLangStore } from "@/store/lang-store"
import { Route } from "@/types"
import { SeriesOption, WorkLocal } from "@/types/definitions"
import { Head } from "@inertiajs/react"

interface SeriesCreateProps {
    works: WorkLocal[],
    /** Series que ya existen (sin los universos) */
    options: SeriesOption[],
}

function SeriesCreate({ works, options }: SeriesCreateProps) {

    const { formRef, processing, onSubmit } = useSeriesForm()

    const lang = useLangStore((l) => l.lang)
    const DATA = DATA_SERIES[lang]
    const PAGE = SERIES_PAGES.create[lang]

    const routes: Route[] = [
        { label: DATA.routes.workshop, url: route("panel.workshop") },
        { label: DATA.routes.series, url: route("panel.workshop.series") },
        { label: PAGE.head, url: route("panel.series.create") },
    ]

    return (
        <BlogLayout routes={routes}>
            <Head title={PAGE.head} />
            <SeriesForm ref={formRef} DATA={DATA} lang={lang} works={works} options={options} head={PAGE.head} submitLabel={PAGE.submit} onSubmit={onSubmit} processing={processing} />
        </BlogLayout>
    )
}

export default SeriesCreate
