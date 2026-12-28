import { BlocSectionPage } from "@/blocs/bloc-manage-info"
import PostEditorPanel from "@/core/post/PostEditorPanel"
import { EditorVersions, PageProgress, PostSections, PostSidebar } from "@/core/desktop/work-show-components"
import usePostEditor from "@/hooks/custom/use-post-editor"
import usePostSections from "@/hooks/custom/use-post-sections"
import WorkShowLayout, { useWorkShowSlots } from "@/layouts/app/work-show-layout"
import { useLangStore } from "@/store/lang-store"
import { DATA_WORK_SHOW } from "@/constants/work-show-constants"
import { WorkShowPostProps } from "@/types/custom/work-show-types"
import { Head, Link, router } from "@inertiajs/react"
import { Images, SquarePen } from "lucide-react"
import { useEffect, useState } from "react"
import Switch from "react-switch"
import LocaleBadges from "@/components/locale-badges"
import { PostLocales } from "@/types/definitions"



/**
 * works/show/post: lectura del post por secciones.
 * Aporta al layout el índice (aside), la barra de progreso y el selector de secciones.
 */
function WorkShowPost({ work, post, build, locales, source }: WorkShowPostProps) {

  const lang = useLangStore((l) => l.lang)

  const DATA = DATA_WORK_SHOW[lang]

  const { isMobile, section, setSection, direction, onIndex, totalSections, body } = usePostSections(build)

  const editor = usePostEditor(source, post.id, route("works.posts.content.update", [work.slug, post.id]), DATA.editor)

  const { dirty, saving } = editor

  /** Solo el autor recibe `source` del servidor: los demás no pueden editar */
  const isOwner = source !== null;

  /** Modo edición: solo tiene efecto si isOwner */
  const [edit, setEdit] = useState(false);

  // Inertia reutiliza la página al pasar de un post a otro: se sale del modo edición
  useEffect(() => setEdit(false), [post.id]);

  /** Sin publicar (borrador o programado): solo llega aquí su autor (WorkPostController::context) */
  const unpublished = !post.publish_date || post.publish_date.slice(0, 10) > new Date().toISOString().slice(0, 10);

  /**
   * Cambia la versión que se edita (ES / EN) sin cambiar el idioma de la web.
   * ?edit_locale queda en la URL: las recargas tras guardar siguen en la misma versión.
   * Los borradores van por versión (usePostEditor): lo escrito en la otra no se pierde.
   */
  const [switching, setSwitching] = useState(false);

  const onVersion = (locale: keyof PostLocales) => router.reload({
    only: ["source"],
    data: { edit_locale: locale },
    onStart: () => setSwitching(true),
    onFinish: () => setSwitching(false),
  })

  useWorkShowSlots({
    aside: <PostSidebar DATA={DATA} index={edit ? undefined : build.index} onIndex={onIndex} />,
    top: !isMobile && totalSections > 0 && <PageProgress section={section} total={totalSections} />,
    notice: isOwner && unpublished && (
      <p role="status" className="mb-4 rounded-xl bg-btn-info px-4 py-3 text-sm font-bold text-btn-info-foreground">{DATA.editor.draft}</p>
    ),
    // En móvil no hay selector: el contenido va en cascada (max-md:hidden evita el parpadeo inicial)
    headerExtra: !isMobile && (
      <BlocSectionPage
        variant='numbers'
        className="max-md:hidden flex h-20 w-full min-w-0 items-center justify-center rounded-2xl bg-mizume-fourthary p-2 @3xl:px-4"
        lang={lang}
        key={post.id}
        sections={{ min: 1, max: totalSections }}
        value={section + 1}
        onChange={(n) => setSection(n - 1)}
        edit={edit}
      />
    ),
    // Idiomas con contenido: para todos. El switch de edición, solo para el autor
    headerAction: (
      <div className="flex min-h-15 w-full flex-wrap items-center justify-center gap-3 rounded-xl bg-mizume-fourthary px-2 py-3 text-mizume-fourthary-foreground @md:px-4">

        <LocaleBadges locales={locales} lang={lang} />

        {isOwner && (
          <label className="flex cursor-pointer items-center gap-3">
            <span className="hidden @xl:inline @3xl:hidden @5xl:inline">{DATA.editor.edit}</span>
            <Switch checked={edit} onChange={setEdit} aria-label={DATA.editor.edit} onColor="#a79101" offColor="#454545" checkedIcon={false} uncheckedIcon={false} />
          </label>
        )}

        {/* Formulario del post (título, fecha, imágenes…) */}
        {isOwner && (
          <Link
            href={route("panel.posts.edit", post.id)}
            title={DATA.editor.form}
            aria-label={DATA.editor.form}
            className="size-control-sm flex shrink-0 items-center justify-center rounded-md bg-mizume-tertiary text-mizume-tertiary-foreground transition-colors hover-tint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
          >
            <SquarePen className="size-icon" aria-hidden="true" />
          </Link>
        )}

        {/* Guardar está solo en la barra del editor. Fuera de la edición, avisa de lo pendiente (el borrador se conserva) */}
        {isOwner && !edit && dirty && (
          <span role="status" className="text-xs font-bold text-btn-warning">{DATA.editor.unsaved}</span>
        )}
      </div>
    ),
  }, [build, section, isMobile, lang, edit, isOwner, unpublished, dirty, locales, post.id])

  return (
    <>
      <Head title={post.title} />
      {/* Gestor de imágenes del post: está en su formulario (ordenar, alt, reemplazar, quitar) */}
      {edit && isOwner && (
        <div className="mb-4 flex justify-end">
          <Link
            href={`${route("panel.posts.edit", post.id)}#post-images`}
            title={DATA.editor.imagesHint}
            className="min-h-control flex items-center gap-2 rounded-md bg-mizume-tertiary px-4 text-sm font-bold text-mizume-tertiary-foreground transition-colors hover-tint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
          >
            <Images className="size-icon" aria-hidden="true" /> {DATA.editor.images}
          </Link>
        </div>
      )}
      {/* Versión que se edita: la que falta se crea desde aquí (+ ES / + EN) */}
      {edit && source && (
        <EditorVersions locales={locales} current={source.locale} onSelect={onVersion} loading={switching || saving} T={DATA.editor.versions} />
      )}
      {edit && source?.is_fallback && source.fallback_locale && (
        <p role="status" className="mb-4 rounded-xl bg-btn-warning px-4 py-3 text-sm font-bold text-btn-warning-foreground">
          {DATA.editor.fallback(source.fallback_locale, source.locale)}
        </p>
      )}
      {edit && source ? (
        <PostEditorPanel editor={editor} T={DATA.editor.panel} lang={lang} locale={source.locale} title={post.title}
          uploadUrl={route("works.posts.media.store", [work.slug, post.id])} />
      ) : (
        <PostSections postId={post.id} body={body} section={section} direction={direction} />
      )

      }

    </>
  )
}

WorkShowPost.layout = WorkShowLayout

export default WorkShowPost
