import { BREADCRUMBS } from "@/constants/breadcrumb-constants"
import { WORK_FORM_CONSTANT, WORK_PAGES } from "@/constants/work-form-constants"
import WorkForm from "@/core/forms/work-form"
import useWorkEdit from "@/hooks/custom/forms/use-work-edit"
import { BlogLayout } from "@/layouts/app"
import { useLangStore } from "@/store/lang-store"
import { Route } from "@/types";
import { Tag, WorkEditRecord } from "@/types/definitions"
import { Head } from "@inertiajs/react"
import { AuthorLocal } from "./create"

interface WorkEditProps {
  tags: Tag[],
  authors: AuthorLocal[],
  work: WorkEditRecord
  displayTitle: string,
  publish_date: string,
}

function WorkEdit({ ...props }: WorkEditProps) {

  const { tags, authors, work, displayTitle, publish_date } = props

  // Envío: el hook guarda el ref del formulario, el estado de carga y el handler
  const { formRef, processing, handleUpdate } = useWorkEdit(work.slug);

  const lang = useLangStore((l) => l.lang);

  const DATA = WORK_FORM_CONSTANT[lang]
  const PAGE = WORK_PAGES.edit[lang]

  const routes: Route[] = [
    { label: BREADCRUMBS[lang].workshop, url: route("panel.workshop") },
    { label: BREADCRUMBS[lang].posts, url: route("panel.workshop.posts") },
    // Sin título en el idioma activo, el que resuelve el servidor
    { label: PAGE.head + (work.title[lang] || displayTitle), url: route("panel.works.edit", work.slug) },
  ]

  const head  = PAGE.head + work.title[lang]

  

  return (
    <BlogLayout routes={routes}>
      <Head title={PAGE.head} />
      <WorkForm ref={formRef} tags={tags} authors={authors} onSubmit={handleUpdate} processing={processing} DATA={DATA} head={head} submitLabel={PAGE.submit} deleteLabel={PAGE.delete}
      cover_url={work.cover_url ?? undefined}
      status={work.status}
      defaultValues={{
        title:{
          es: work.title.es ?? '',
          en: work.title.en ?? '',
        },
        category: work.category,
        abbreviation: work.abbreviation ?? '',
        authors: work.authors.map((author) => author.id),
        medium: work.medium,
        sinopsi:{
          es: work.sinopsi.es,
          en: work.sinopsi.en
        },
        publish_date: publish_date ?? '',
        tags: work.tags.map((tag) => tag.id)
      }}

      />
    </BlogLayout>
  )
}

export default WorkEdit