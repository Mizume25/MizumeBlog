import { BREADCRUMBS } from "@/constants/breadcrumb-constants"
import { WORK_FORM_CONSTANT, WORK_PAGES } from "@/constants/work-form-constants"
import WorkForm from "@/core/forms/work-form"
import useEntityDelete from "@/hooks/custom/forms/use-entity-delete"
import useWorkEdit from "@/hooks/custom/forms/use-work-edit"
import { BlogLayout } from "@/layouts/app"
import { useLangStore } from "@/store/lang-store"
import { Route } from "@/types";
import { ImportedTexts, SeriesOption, Tag, WorkEditRecord } from "@/types/definitions"
import { Head } from "@inertiajs/react"
import { AuthorLocal } from "./create"

interface WorkEditProps {
  tags: Tag[],
  authors: AuthorLocal[],
  series: SeriesOption[],
  work: WorkEditRecord
  displayTitle: string,
  imported: ImportedTexts,
  /** "Y-m-d"; null = sin fecha */
  publish_date: string | null,
}

function WorkEdit({ ...props }: WorkEditProps) {

  const { tags, authors, series, work, displayTitle, publish_date, imported } = props

  // Envío: el hook guarda el ref del formulario, el estado de carga y el handler
  const { formRef, processing, handleUpdate } = useWorkEdit(work.slug);
  const { deleting, handleDelete } = useEntityDelete(route("panel.works.destroy", work.slug));

  const lang = useLangStore((l) => l.lang);

  const DATA = WORK_FORM_CONSTANT[lang]
  const PAGE = WORK_PAGES.edit[lang]

  // Sin título en el idioma activo, el que resuelve el servidor
  const head = PAGE.head + (work.title[lang] || displayTitle)

  // Se llega desde la obra (/works/{work}/edit): Obras › la obra › Editar
  const routes: Route[] = [
    { label: BREADCRUMBS[lang].works, url: route("works.index") },
    { label: work.title[lang] || displayTitle, url: route("works.show", work.slug) },
    { label: head, url: route("panel.works.edit", work.slug) },
  ]

  return (
    <BlogLayout routes={routes}>
      <Head title={head} />
      {/* La key monta un formulario nuevo por obra: así useForm aplica sus defaultValues */}
      <WorkForm key={work.id} ref={formRef} tags={tags} authors={authors} series={series} onSubmit={handleUpdate} processing={processing || deleting} DATA={DATA} head={head} submitLabel={PAGE.submit} deleteLabel={PAGE.delete} onDelete={() => handleDelete(PAGE.confirm.title, PAGE.confirm.text)}
      cover_url={work.cover_url ?? undefined}
      status={work.status}
      imported={imported}
      defaultValues={{
        title:{
          default: '',
          es: work.title.es ?? '',
          en: work.title.en ?? '',
        },
        category: work.category,
        abbreviation: work.abbreviation ?? '',
        synonyms: work.synonyms ?? [],
        details: Object.fromEntries(Object.entries(work.details ?? {}).map(([field, value]) => [field, String(value)])),
        links: work.links ?? [],
        series_id: work.series_id,
        is_adult: work.is_adult,
        authors: work.authors.map((author) => author.id),
        medium: work.medium,
        sinopsi:{
          es: work.sinopsi.es ?? '',
          en: work.sinopsi.en ?? '',
        },
        publish_date: publish_date ?? '',
        tags: work.tags.map((tag) => tag.id)
      }}

      />
    </BlogLayout>
  )
}

export default WorkEdit