import { AUTHOR_FORM_CONSTANTS, AUTHOR_PAGES } from "@/constants/author-form-constants"
import AuthorForm from "@/core/forms/author-form"
import useAuthorCreate from "@/hooks/custom/forms/use-author-create"
import { BlogLayout } from "@/layouts/app"
import { useLangStore } from "@/store/lang-store"
import { Route } from "@/types"
import { WorkLocal } from "@/types/definitions"
import { Head } from "@inertiajs/react"


interface AuthorCreateProps {
  works: WorkLocal[],
}


function AuthorCreate({ works }: AuthorCreateProps) {

  // Envío: el hook guarda el ref del formulario, el estado de carga y el handler
  const { formRef, processing, handleCreate } = useAuthorCreate()

  const lang = useLangStore((l) => l.lang)

  const DATA = AUTHOR_FORM_CONSTANTS[lang]
  const PAGE = AUTHOR_PAGES.create[lang]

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
      label: PAGE.head,
      url: route("panel.authors.create")
    }
  ]

  return (
    <BlogLayout routes={routes}>
      <Head title={PAGE.head} />
      <AuthorForm ref={formRef} DATA={DATA} works={works} onSubmit={handleCreate} processing={processing}
        head={PAGE.head} submitLabel={PAGE.submit}
      />
    </BlogLayout>
  )
}

export default AuthorCreate
