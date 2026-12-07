import { MANAGE_CONSTANTS } from "@/constants/manage-constants"
import { ManageMain } from "@/core/desktop/manage-components"
import useManage from "@/hooks/custom/useManage"
import useTagManage from "@/hooks/custom/forms/use-tag-manage"
import { BlogLayout } from "@/layouts/app"
import { useLangStore } from "@/store/lang-store"
import { Route } from "@/types"
import { Paginated, Tag, TagEditRecord } from "@/types/definitions"
import { Head } from "@inertiajs/react"

export type TagFilter = { search: string | null }


interface ManageProps {
  paginated: Paginated<Tag>,
  raws: TagEditRecord[],
  filter: TagFilter
}


function Manage({ paginated, raws, filter }: ManageProps) {

  const lang = useLangStore((l) => l.lang)

  const DATA = MANAGE_CONSTANTS[lang]

  const { tag, setTag, raw, search, setSearch, onFilter, onReset } = useManage(paginated.data, raws, filter)

  // Envío: refs de los formularios, estado de carga y handlers de crear / editar / borrar
  const forms = useTagManage(raw?.id ?? null)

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
      label: DATA.routes.manage,
      url: route("panel.tags.manage")
    }
  ]

  return (
    <BlogLayout routes={routes}>
      <Head title={DATA.head} />
      <ManageMain paginated={paginated} lang={lang} DATA={DATA} tag={tag} setTag={setTag} raw={raw}
        search={search} setSearch={setSearch} onFilter={onFilter} onReset={onReset}
        forms={forms}
      />
    </BlogLayout>
  )
}

export default Manage
