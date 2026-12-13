import { MEDIA_FORM_CONSTANTS, MEDIA_PAGES } from "@/constants/media-form-constants"
import MediaForm from "@/core/forms/media-form"
import useMediaEdit from "@/hooks/custom/forms/use-media-edit"
import { BlogLayout } from "@/layouts/app"
import { useLangStore } from "@/store/lang-store"
import { Route } from "@/types"
import { MediaEditRecord } from "@/types/definitions"
import { Head } from "@inertiajs/react"


interface MediaEditProps {
  media: MediaEditRecord,
}


function MediaEdit({ media }: MediaEditProps) {

  // Envío: el hook guarda el ref del formulario, el estado de carga y el handler
  const { formRef, processing, handleUpdate } = useMediaEdit(media.id)

  const lang = useLangStore((l) => l.lang)

  const DATA = MEDIA_FORM_CONSTANTS[lang]
  const PAGE = MEDIA_PAGES.edit[lang]

  const head = `${PAGE.head} ${media.name}`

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
      label: head,
      url: route("panel.media.edit", media.id)
    }
  ]

  return (
    <BlogLayout routes={routes}>
      <Head title={head} />
      {/* La key monta un formulario nuevo por imagen: así useForm aplica sus defaultValues */}
      <MediaForm key={media.id} ref={formRef} DATA={DATA} onSubmit={handleUpdate} processing={processing}
        head={head} submitLabel={PAGE.submit}
        image_url={media.original_url} isGallery={media.is_gallery} moderated={media.moderated}
        defaultValues={{
          name: media.name,
          alt: {
            es: media.alt.es ?? '',
            en: media.alt.en ?? '',
          },
          credit: {
            artist: media.credit?.artist ?? '',
            social: media.credit?.social ?? '',
          },
        }}
      />
    </BlogLayout>
  )
}

export default MediaEdit
