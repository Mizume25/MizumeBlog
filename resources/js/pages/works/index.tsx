import { BREADCRUMBS } from "@/constants/breadcrumb-constants"
import { BlogLayout } from "@/layouts/app"
import { SeriesFilterOption, Tag, WorkRecord } from "@/types/definitions"
import { useLangStore } from "@/store/lang-store"
import { WorkFilters } from "@/types/custom/work-index-types"
import { DATA_WORK_INDEX } from "@/constants/work-index-constants"
import { Paginated } from "@/types/definitions"
import { Route } from "@/types"
import { ROUTE } from "@/constants/routes"
import { Head } from "@inertiajs/react"
import { WorksBrowser } from "@/core/desktop/works-browser"


interface WorksIndexProps {
  paginated: Paginated<WorkRecord>,
  tags: Tag[],
  filters: WorkFilters,
  /** Series y universos con obras, para el filtro */
  series: SeriesFilterOption[]
}



function WorksIndex({ paginated, tags, filters, series }: WorksIndexProps) {


  const lang = useLangStore((l) => l.lang)

  const routes: Route[] = [{ label: BREADCRUMBS[lang].works, url: ROUTE.work.index }]


  const DATA = DATA_WORK_INDEX[lang]


  return (
    <BlogLayout routes={routes}>
      <Head title={DATA.head} />
      <WorksBrowser
        paginated={paginated}
        tags={tags}
        filters={filters}
        series={series}
        openWork
      />
    </BlogLayout>
  )
}

export default WorksIndex
