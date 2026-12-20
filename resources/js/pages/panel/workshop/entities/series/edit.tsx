import { DATA_SERIES, SERIES_PAGES } from "@/constants/series-constants"
import SeriesForm from "@/core/forms/series-form"
import useEntityDelete from "@/hooks/custom/forms/use-entity-delete"
import useSeriesForm from "@/hooks/custom/forms/use-series-form"
import { BlogLayout } from "@/layouts/app"
import { useLangStore } from "@/store/lang-store"
import { Route } from "@/types"
import { SeriesEditRecord } from "@/types/custom/series-types"
import { SeriesOption, WorkLocal } from "@/types/definitions"
import { Head } from "@inertiajs/react"

interface SeriesEditProps {
    record: SeriesEditRecord,
    works: WorkLocal[],
    /** Series que ya existen (sin los universos) */
    options: SeriesOption[],
}

function SeriesEdit({ record, works, options }: SeriesEditProps) {

    const { formRef, processing, onSubmit } = useSeriesForm(record.id)
    const { deleting, handleDelete } = useEntityDelete(route("panel.series.destroy", record.id))

    const lang = useLangStore((l) => l.lang)
    const DATA = DATA_SERIES[lang]
    const PAGE = SERIES_PAGES.edit[lang]
    const head = `${PAGE.head} ${record.name}`

    const routes: Route[] = [
        { label: DATA.routes.workshop, url: route("panel.workshop") },
        { label: DATA.routes.series, url: route("panel.workshop.series") },
        { label: head, url: route("panel.series.edit", record.id) },
    ]

    return (
        <BlogLayout routes={routes}>
            <Head title={head} />
            {/* key: otra serie u otro universo, formulario nuevo */}
            <SeriesForm key={record.id} ref={formRef} DATA={DATA} lang={lang} works={works} options={options} record={record}
                head={head} submitLabel={PAGE.submit} onSubmit={onSubmit} processing={processing || deleting}
                deleteLabel={PAGE.delete} onDelete={() => handleDelete(PAGE.confirm.title, PAGE.confirm.text)}
            />
        </BlogLayout>
    )
}

export default SeriesEdit
