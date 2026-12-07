import { ROUTE } from "@/constants/routes"
import { AuthorsBrowser } from "@/core/desktop/authors-browser"
import { BlogLayout } from "@/layouts/app"
import { Route, SharedData } from "@/types"
import { AuthorFilter } from "@/types/custom/work-index-types"
import { Author, Paginated } from "@/types/definitions"
import { usePage } from "@inertiajs/react"

const routes: Route[] = [
  {
    label: "Authors",
    url: ROUTE.authors.index
  }
]

interface AuthorsIndexProps {
  paginated: Paginated<Author>,
  filters: AuthorFilter
}



function AuthorsIndex({ paginated, filters }: AuthorsIndexProps) {

  // Igual que role:editor en las rutas: editor o superior (auth.user es null si es invitado)
  const { auth } = usePage<SharedData>().props
  const canEdit = ["editor", "admin"].includes(auth.user?.role)

  return (
    <BlogLayout routes={routes}>
      <AuthorsBrowser paginated={paginated} filters={filters} canEdit={canEdit} />
    </BlogLayout>
  )
}

export default AuthorsIndex
