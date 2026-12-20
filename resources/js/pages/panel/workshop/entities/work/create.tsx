import { BREADCRUMBS } from "@/constants/breadcrumb-constants"
import { WORK_FORM_CONSTANT, WORK_PAGES } from "@/constants/work-form-constants"
import { ExternalImportButton } from "@/core/desktop/external-import-components"
import { WorkCsvButton } from "@/core/desktop/work-csv-components"
import WorkForm from "@/core/forms/work-form"
import useWorkCreate from "@/hooks/custom/forms/use-works-create"
import { BlogLayout } from "@/layouts/app"
import { useLangStore } from "@/store/lang-store"
import { Route } from "@/types"
import { ExternalSource } from "@/types/custom/external-import-types"
import { SeriesOption, Tag } from "@/types/definitions"
import { Head } from "@inertiajs/react"



export type AuthorLocal =  {
    id: number,
    name: string
}

interface WorkCreateProps {
    tags: Tag[],
    authors: AuthorLocal[],
    series: SeriesOption[],
    /** Servicios encendidos de los que se puede traer la obra (WorkController::create) */
    importSources: ExternalSource[]
    /** Obras por CSV (CsvWorkImportService::MAX_ROWS) */
    csvMaxRows: number
    /** URL de la plantilla (public/Plantilla.csv) */
    csvTemplate: string
}

function WorkCreate({ ...props} : WorkCreateProps) {


    const { tags, authors, series, importSources, csvMaxRows, csvTemplate } = props

    // Envío: el hook guarda el ref del formulario, el estado de carga y el handler
    const { formRef, processing, handleCreate } = useWorkCreate();

    const lang = useLangStore((l) => l.lang);

    const DATA = WORK_FORM_CONSTANT[lang]
    const PAGE = WORK_PAGES.create[lang]

    const routes: Route[] = [
        { label: BREADCRUMBS[lang].workshop, url: route("panel.workshop") },
        { label: BREADCRUMBS[lang].posts, url: route("panel.workshop.posts") },
        { label: PAGE.head, url: route("panel.works.create") },
    ]

    return (
        <BlogLayout routes={routes}>
            <Head title={PAGE.head} />
            {importSources.length > 0 && <ExternalImportButton lang={lang} sources={importSources} />}
            <WorkCsvButton lang={lang} maxRows={csvMaxRows} template={csvTemplate} />
            <WorkForm ref={formRef} tags={tags} authors={authors} series={series} onSubmit={handleCreate} processing={processing} DATA={DATA} head={PAGE.head} submitLabel={PAGE.submit}  />
        </BlogLayout>
    )
}

export default WorkCreate