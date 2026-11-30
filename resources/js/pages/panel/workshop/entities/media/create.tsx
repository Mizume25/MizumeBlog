import { MEDIA_FORM_CONSTANTS, MEDIA_PAGES } from "@/constants/media-form-constants"
import MediaForm from "@/core/forms/media-form"
import useMediaCreate from "@/hooks/custom/forms/use-media-create"
import { BlogLayout } from "@/layouts/app"
import { useLangStore } from "@/store/lang-store"
import { Route } from "@/types"
import { Head } from "@inertiajs/react"


function MediaCreate() {

  // Envío: el hook guarda el ref del formulario, el estado de carga y el handler
  const { formRef, processing, handleCreate } = useMediaCreate()

  const lang = useLangStore((l) => l.lang)

  const DATA = MEDIA_FORM_CONSTANTS[lang]
  const PAGE = MEDIA_PAGES.create[lang]

  const routes: Route[] = [
    {
      label: DATA.routes.workshop,
      url: route("panel.workshop")
    },
    {
      label: DATA.routes.media,
      url: route("panel.workshop.media"),
    },
    {
      label: PAGE.head,
      url: route("panel.media.create")
    }
  ]

  return (
    <BlogLayout routes={routes}>
      <Head title={PAGE.head} />
      <MediaForm ref={formRef} DATA={DATA} onSubmit={handleCreate} processing={processing}
        head={PAGE.head} submitLabel={PAGE.submit}
      />
    </BlogLayout>
  )
}

export default MediaCreate
