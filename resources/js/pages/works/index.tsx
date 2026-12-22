import { BREADCRUMBS } from "@/constants/breadcrumb-constants"
import { BlogLayout } from "@/layouts/app"
import { SeriesFilterOption, Tag, WorkRecord } from "@/types/definitions"
import { useLangStore } from "@/store/lang-store"
import { WorkFilters } from "@/types/custom/work-index-types"
import { DATA_WORK_INDEX } from "@/constants/work-index-constants"
import { Paginated } from "@/types/definitions"
import { Button } from '@/components/ui/button';
import { Notebook, Edit2 } from "lucide-react"
import { Route, SharedData } from "@/types"
import { ROUTE } from "@/constants/routes"
import { Head, router, usePage } from "@inertiajs/react"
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


  const { auth } = usePage<SharedData>().props;

  // Editor o administrador, como WorkPolicy::update. Las obras para adultos ya no salen a quien no puede verlas
  const canEdit = ["editor", "admin"].includes(auth.user?.role ?? "")

  const DATA = DATA_WORK_INDEX[lang]


  return (
    <BlogLayout routes={routes}>
      <Head title={DATA.head} />
      <WorksBrowser
        paginated={paginated}
        tags={tags}
        filters={filters}
        series={series}
        actions={(selectWork) => selectWork !== null && (
          <>
            {/* Ver: siempre que haya un work seleccionado */}
            <Button className="col-span-full w-full bg-btn-info text-btn-info-foreground cursor-pointer text-md py-6" onClick={() => router.get(route("works.show", selectWork.slug))}>
              <Notebook />
              {lang === "es" ? `Ver ${selectWork.title}` : `Show ${selectWork.title}`}
            </Button>

            {/* Editar: work seleccionado y usuario editor o administrador (auth.user es null si es invitado) */}
            {canEdit && (
              <Button className="col-span-full w-full bg-mizume-tertiary text-mizume-tertiary-foreground cursor-pointer text-md py-6" onClick={() => router.get(route("panel.works.edit", selectWork.slug))}>
                <Edit2 />
                {lang === "es" ? `Editar ${selectWork.title}` : `Edit ${selectWork.title}`}
              </Button>
            )}
          </>
        )}
      />
    </BlogLayout>
  )
}

export default WorksIndex
