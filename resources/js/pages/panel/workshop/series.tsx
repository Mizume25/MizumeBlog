/**
 * panel/workshop/series: universos y series, con buscador y acceso a crear y editar
 */

import { Head } from "@inertiajs/react"
import { DATA_SERIES } from "@/constants/series-constants"
import { DATA_WORKSHOP } from "@/constants/workshop-constants"
import { SeriesFilter, SeriesGrid } from "@/core/desktop/workshop-series-components"
import { WorkShopPostsMain } from "@/core/desktop/workshop-components"
import useWorkshopSeries from "@/hooks/custom/use-workshop-series"
import WorkShopLayout from "@/layouts/app/workshop-layout"
import { useLangStore } from "@/store/lang-store"
import { WorkShopSeriesProps } from "@/types/custom/series-types"

function WorkShopSeries({ paginated, filters }: WorkShopSeriesProps) {

    const lang = useLangStore((l) => l.lang)
    const filter = useWorkshopSeries(filters.search ?? "")

    return (
        <>
            <Head title={DATA_WORKSHOP[lang].heads.series} />
            <WorkShopPostsMain>
                <SeriesFilter {...filter} TEXT={DATA_SERIES[lang].index} />
                <SeriesGrid paginated={paginated} filtered={Boolean(filters.search)} lang={lang} TEXT={DATA_SERIES[lang].index} />
            </WorkShopPostsMain>
        </>
    )
}

WorkShopSeries.layout = WorkShopLayout

export default WorkShopSeries
