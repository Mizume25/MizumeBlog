import { AUTHOR_FORM_CONSTANTS, AUTHOR_PAGES } from "@/constants/author-form-constants"
import AuthorForm from "@/core/forms/author-form"
import useEntityDelete from "@/hooks/custom/forms/use-entity-delete"
import useAuthorEdit from "@/hooks/custom/forms/use-author-edit"
import { BlogLayout } from "@/layouts/app"
import { useLangStore } from "@/store/lang-store"
import { Route } from "@/types"
import { AuthorEditRecord, WorkLocal } from "@/types/definitions"
import { Head } from "@inertiajs/react"


interface AuthorEditProps {
  author: AuthorEditRecord,
  works: WorkLocal[],
  /** Seudónimo o, si no tiene, nombre y apellidos */
  displayName: string,
}


function AuthorEdit({ author, works, displayName }: AuthorEditProps) {

  // Envío: el hook guarda el ref del formulario, el estado de carga y el handler
  const { formRef, processing, handleUpdate } = useAuthorEdit(author.slug)
  const { deleting, handleDelete } = useEntityDelete(route("panel.authors.destroy", author.slug))

  const lang = useLangStore((l) => l.lang)

  const DATA = AUTHOR_FORM_CONSTANTS[lang]
  const PAGE = AUTHOR_PAGES.edit[lang]

  const head = `${PAGE.head} ${displayName}`

  const routes: Route[] = [
    {
      label: DATA.routes.workshop,
      url: route("panel.workshop")
    },
    {
      label: DATA.routes.posts,
      url: route("panel.workshop.posts"),
    },
    {
      label: head,
      url: route("panel.authors.edit", author.slug)
    }
  ]

  return (
    <BlogLayout routes={routes}>
      <Head title={head} />
      {/* La key monta un formulario nuevo por autor: así useForm aplica sus defaultValues */}
      <AuthorForm key={author.id} ref={formRef} DATA={DATA} works={works} onSubmit={handleUpdate} processing={processing || deleting}
        head={head} submitLabel={PAGE.submit} deleteLabel={PAGE.delete} onDelete={() => handleDelete(PAGE.confirm.title, PAGE.confirm.text)}
        profile_url={author.profile_url}
        status={author.status}
        defaultValues={{
          name: author.name ?? '',
          last_name: author.last_name ?? '',
          pseudonym: author.pseudonym ?? '',
          // El input trabaja con texto; el schema lo convierte a número
          birth_year: author.birth_year?.toString() ?? '',
          description: {
            es: author.description.es ?? '',
            en: author.description.en ?? '',
          },
          works: author.works,
        }}
      />
    </BlogLayout>
  )
}

export default AuthorEdit
