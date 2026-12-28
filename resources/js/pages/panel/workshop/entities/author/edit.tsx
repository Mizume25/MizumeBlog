import { AUTHOR_FORM_CONSTANTS, AUTHOR_PAGES } from "@/constants/author-form-constants"
import { BREADCRUMBS } from "@/constants/breadcrumb-constants"
import AuthorForm from "@/core/forms/author-form"
import useEntityDelete from "@/hooks/custom/forms/use-entity-delete"
import useAuthorEdit from "@/hooks/custom/forms/use-author-edit"
import { BlogLayout } from "@/layouts/app"
import { useLangStore } from "@/store/lang-store"
import { Route } from "@/types"
import { AuthorEditRecord, ImportedTexts, WorkLocal } from "@/types/definitions"
import { Head, Link } from "@inertiajs/react"


interface AuthorEditProps {
  author: AuthorEditRecord,
  works: WorkLocal[],
  /** Seudónimo o, si no tiene, nombre y apellidos */
  displayName: string,
  /** Su biografía; null si aún no la tiene */
  articleId: number | null,
  imported: ImportedTexts,
}


function AuthorEdit({ author, works, displayName, articleId, imported }: AuthorEditProps) {

  // Envío: el hook guarda el ref del formulario, el estado de carga y el handler
  const { formRef, processing, handleUpdate } = useAuthorEdit(author.slug)
  const { deleting, handleDelete } = useEntityDelete(route("panel.authors.destroy", author.slug))

  const lang = useLangStore((l) => l.lang)

  const DATA = AUTHOR_FORM_CONSTANTS[lang]
  const PAGE = AUTHOR_PAGES.edit[lang]

  const head = `${PAGE.head} ${displayName}`

  // Se llega desde el autor (/authors/{author}/edit): Autores › el autor › Editar
  const routes: Route[] = [
    { label: BREADCRUMBS[lang].authors, url: route("authors.index") },
    { label: displayName, url: route("authors.show", author.slug) },
    { label: head, url: route("panel.authors.edit", author.slug) },
  ]

  return (
    <BlogLayout routes={routes}>
      <Head title={head} />
      {/* Biografía: un único post por autor, de la comunidad. Se edita en el formulario de posts */}
      <div className="mx-auto mb-4 flex w-full max-w-page flex-wrap items-center justify-between gap-3 rounded-lg bg-mizume-primary px-4 py-3 text-mizume-primary-foreground">
        <p className="min-w-60 flex-1 text-sm">{articleId ? PAGE.article.edit.text : PAGE.article.create.text}</p>
        <Link
          href={articleId ? route("panel.posts.edit", articleId) : route("panel.posts.create")}
          className="min-h-control inline-flex items-center justify-center rounded-md bg-mizume-tertiary px-4 text-sm font-bold text-mizume-tertiary-foreground transition-colors hover-tint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
        >
          {articleId ? PAGE.article.edit.link : PAGE.article.create.link}
        </Link>
      </div>
      {/* La key monta un formulario nuevo por autor: así useForm aplica sus defaultValues */}
      <AuthorForm key={author.id} ref={formRef} DATA={DATA} works={works} onSubmit={handleUpdate} processing={processing || deleting}
        head={head} submitLabel={PAGE.submit} deleteLabel={PAGE.delete} onDelete={() => handleDelete(PAGE.confirm.title, PAGE.confirm.text)}
        profile_url={author.profile_url}
        imported={imported}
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
