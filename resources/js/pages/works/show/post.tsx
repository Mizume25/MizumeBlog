import { BlocSectionPage } from "@/blocs/bloc-manage-info"
import { PageProgress, PostSections, PostSidebar } from "@/core/desktop/work-show-components"
import usePostEditor from "@/hooks/custom/use-post-editor"
import usePostSections from "@/hooks/custom/use-post-sections"
import WorkShowLayout, { useWorkShowSlots } from "@/layouts/app/work-show-layout"
import { useLangStore } from "@/store/lang-store"
import { DATA_WORK_SHOW } from "@/constants/work-show-constants"
import { WorkShowPostProps } from "@/types/custom/work-show-types"
import { Head } from "@inertiajs/react"
import { lazy, Suspense, useEffect, useState } from "react"
import Switch from "react-switch"
import { Button } from "@/components/animate-ui/components/buttons/button"
import { Save } from "lucide-react"

/** Carga diferida: quien solo lee el post no descarga el editor */
const PostEditor = lazy(() => import("@/core/post/PostEditor"))

/**
 * works/show/post: lectura del post por secciones.
 * Aporta al layout el índice (aside), la barra de progreso y el selector de secciones.
 */
function WorkShowPost({ work, post, build, source }: WorkShowPostProps) {

  const lang = useLangStore((l) => l.lang)

  const DATA = DATA_WORK_SHOW[lang]

  const { section, setSection, direction, onIndex, totalSections, body } = usePostSections(build)

  const { editorKey, content, setContent, dirty, saving, save } =
    usePostEditor(source, post.id, route("works.posts.content.update", [work.slug, post.id]), DATA.editor)

  /** Solo el autor recibe `source` del servidor: los demás no pueden editar */
  const isOwner = source !== null;

  /** Modo edición: solo tiene efecto si isOwner */
  const [edit, setEdit] = useState(false);

  // Inertia reutiliza la página al pasar de un post a otro: se sale del modo edición
  useEffect(() => setEdit(false), [post.id]);

  useWorkShowSlots({
    aside: <PostSidebar DATA={DATA} index={edit ? undefined : build.index} onIndex={onIndex} />,
    top: totalSections > 0 && <PageProgress section={section} total={totalSections} />,
    headerExtra: (
      <BlocSectionPage
        variant='numbers'
        className="flex min-w-0 flex-1 h-20 items-center justify-center rounded-2xl bg-mizume-fourthary py-2 px-4 @2xl:shrink-0 @2xl:min-w-56"
        lang={lang}
        key={post.id}
        sections={{ min: 1, max: totalSections }}
        value={section + 1}
        onChange={(n) => setSection(n - 1)}
        edit={edit}
      />
    ),
    headerAction: isOwner && (
      <div className="flex min-h-15 w-full items-center justify-center gap-3 rounded-xl bg-mizume-fourthary p-4">

        {/* El botón Guardar va fuera del label: un clic en él no debe activar el switch */}
        <label className="flex cursor-pointer items-center gap-3">
          <span className="hidden @md:inline text-mizume-fourthary-foreground">{DATA.editor.edit}</span>
          <Switch checked={edit} onChange={setEdit} aria-label={DATA.editor.edit} onColor="#a79101" offColor="#454545" checkedIcon={false} uncheckedIcon={false} />
        </label>

        {/* Sin depender de `edit`: al salir de la edición se puede guardar lo pendiente */}
        <Button
          type="button"
          variant={`default`}
          onClick={save}
          disabled={!dirty || saving}
          aria-busy={saving}
          aria-label={saving ? DATA.editor.saving : DATA.editor.save}
          title={dirty ? DATA.editor.unsaved : DATA.editor.save}
          className="w-10 h-10 rounded-md bg-btn-success text-btn-success-foreground hover:bg-btn-success-foreground disabled:bg-btn-success/50 "
        >
          <Save className="text-btn-success-foreground hover:text-btn-success" size={20} />
        </Button>
      </div>
    ),
  }, [build, section, lang, edit, isOwner, dirty, saving, save])

  return (
    <>
      <Head title={post.title} />
      {edit && source?.is_fallback && (
        <p role="status" className="mb-4 rounded-xl bg-btn-warning px-4 py-3 text-sm font-bold text-btn-warning-foreground">
          {DATA.editor.fallback}
        </p>
      )}
      {edit && isOwner ? (
        <Suspense fallback={<div className="min-h-96 animate-pulse rounded-xl bg-mizume-fourthary" />}>
          {/* La key incluye el idioma del contenido: cada versión monta su propio editor */}
          <PostEditor key={editorKey} value={content} onChange={setContent} lang={lang}
            dirty={dirty} saving={saving} onSave={save}
            uploadUrl={route("works.posts.media.store", [work.slug, post.id])}
          />
        </Suspense>
      ) : (
        <PostSections postId={post.id} body={body} section={section} direction={direction} />
      )

      }

    </>
  )
}

WorkShowPost.layout = WorkShowLayout

export default WorkShowPost
