import { BREADCRUMBS } from "@/constants/breadcrumb-constants"
import { useLangStore } from "@/store/lang-store"
import { ROUTE } from "@/constants/routes"
import { AuthorsBrowser } from "@/core/desktop/authors-browser"
import { BlogLayout } from "@/layouts/app"
import { Route, SharedData } from "@/types"
import { AuthorFilter } from "@/types/custom/work-index-types"
import { Author, Paginated } from "@/types/definitions"
import { Head, usePage } from "@inertiajs/react"
import { AdultNotice } from "@/blocs/bloc-adult-content"

interface AuthorsIndexProps {
  paginated: Paginated<Author>,
  filters: AuthorFilter
}



function AuthorsIndex({ paginated, filters }: AuthorsIndexProps) {

  const lang = useLangStore((l) => l.lang)
  const routes: Route[] = [{ label: BREADCRUMBS[lang].authors, url: ROUTE.authors.index }]

  // Igual que role:editor en las rutas: editor o superior (auth.user es null si es invitado)
  const { auth } = usePage<SharedData>().props
  const canEdit = ["editor", "admin"].includes(auth.user?.role)

  return (
    <BlogLayout routes={routes}>
      <Head title={BREADCRUMBS[lang].authors} />
      <AdultNotice />
      <AuthorsBrowser paginated={paginated} filters={filters} canEdit={canEdit} />
    </BlogLayout>
  )
}

export default AuthorsIndex
