/**
 * @fileoverview Componentes de la biografía de un autor (authors/show)
 */

import LocaleBadges from "@/components/locale-badges"
import { DATA_AUTHORS_SHOW_TYPE } from "@/constants/authors-show-constants"
import { DATA_WORK_SHOW_TYPE } from "@/constants/work-show-constants"
import { EditorVersions } from "@/core/desktop/work-show-components"
import usePostEditor from "@/hooks/custom/use-post-editor"
import { Lang } from "@/store/lang-store"
import { PostLocales, PostSource } from "@/types/definitions"
import { Link, router } from "@inertiajs/react"
import { SquarePen } from "lucide-react"
import { lazy, Suspense, useState } from "react"
import Switch from "react-switch"

/** Carga diferida: quien solo lee no descarga el editor */
const PostEditor = lazy(() => import("@/core/post/PostEditor"))

interface BiographyActionProps {
    EDITOR: DATA_WORK_SHOW_TYPE["editor"]
    lang: Lang
    locales: PostLocales
    /** Solo los editores ven el interruptor */
    canEdit: boolean
    edit: boolean
    onEdit: (edit: boolean) => void
    dirty: boolean
}

/** Idiomas con contenido (para todos) e interruptor de edición (solo editores) */
export const BiographyAction = ({ EDITOR, lang, locales, canEdit, edit, onEdit, dirty }: BiographyActionProps) => (
    <div className="flex min-h-15 w-full flex-wrap items-center justify-center gap-3 rounded-xl bg-mizume-fourthary px-2 py-3 text-mizume-fourthary-foreground @md:px-4">
        <LocaleBadges locales={locales} lang={lang} />

        {canEdit && (
            <label className="flex cursor-pointer items-center gap-3">
                <span className="hidden @md:inline @3xl:hidden @5xl:inline">{EDITOR.edit}</span>
                <Switch checked={edit} onChange={onEdit} aria-label={EDITOR.edit} onColor="#a79101" offColor="#454545" checkedIcon={false} uncheckedIcon={false} />
            </label>
        )}

        {canEdit && !edit && dirty && (
            <span role="status" className="text-xs font-bold text-btn-warning">{EDITOR.unsaved}</span>
        )}
    </div>
)

interface BiographyEditorProps {
    T: DATA_AUTHORS_SHOW_TYPE
    EDITOR: DATA_WORK_SHOW_TYPE["editor"]
    lang: Lang
    postId: number
    locales: PostLocales
    source: PostSource
    editor: ReturnType<typeof usePostEditor>
    uploadUrl: string
}

/** Editor de la biografía: aviso de contenido de la comunidad, versión ES / EN y contenido */
export const BiographyEditor = ({ T, EDITOR, lang, postId, locales, source, editor, uploadUrl }: BiographyEditorProps) => {

    const [switching, setSwitching] = useState(false)

    /** Cambia la versión que se edita sin cambiar el idioma de la web; los borradores van por versión */
    const onVersion = (locale: keyof PostLocales) => router.reload({
        only: ["source"],
        data: { edit_locale: locale },
        onStart: () => setSwitching(true),
        onFinish: () => setSwitching(false),
    })

    return (
        <>
            <div className="mb-4 flex flex-wrap items-center gap-3 rounded-xl bg-btn-info px-4 py-3 text-btn-info-foreground">
                <p className="min-w-60 flex-1 text-sm font-bold">{T.community}</p>
                <Link
                    href={route("panel.posts.edit", postId)}
                    className="flex items-center gap-2 rounded-md bg-mizume-tertiary px-4 py-2 text-sm font-bold text-mizume-tertiary-foreground transition-opacity hover:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
                >
                    <SquarePen size={16} aria-hidden="true" /> {T.form}
                </Link>
            </div>

            <EditorVersions locales={locales} current={source.locale} onSelect={onVersion} loading={switching || editor.saving} T={EDITOR.versions} />

            {source.is_fallback && source.fallback_locale && (
                <p role="status" className="mb-4 rounded-xl bg-btn-warning px-4 py-3 text-sm font-bold text-btn-warning-foreground">
                    {EDITOR.fallback(source.fallback_locale, source.locale)}
                </p>
            )}

            <Suspense fallback={<div className="min-h-96 animate-pulse rounded-xl bg-mizume-fourthary" />}>
                {/* La key incluye el idioma del contenido: cada versión monta su propio editor */}
                <PostEditor key={editor.editorKey} value={editor.content} onChange={editor.setContent} lang={lang}
                    dirty={editor.dirty} saving={editor.saving} onSave={editor.save} uploadUrl={uploadUrl}
                />
            </Suspense>
        </>
    )
}
