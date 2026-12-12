import { Head } from "@inertiajs/react"
import { BREADCRUMBS } from "@/constants/breadcrumb-constants"
import { useLangStore } from "@/store/lang-store"
import { BlogLayout } from "@/layouts/app"
import { Route } from "@/types"

function RequestRole() {

  const lang = useLangStore((l) => l.lang)

  const routes: Route[] = [
    {
      label: BREADCRUMBS[lang].request_role,
      url: route("forms.request"),
    }
  ]

  return (
    <BlogLayout routes={routes}>
      <Head title={BREADCRUMBS[lang].request_role} />

    </BlogLayout>
  )
}

export default RequestRole