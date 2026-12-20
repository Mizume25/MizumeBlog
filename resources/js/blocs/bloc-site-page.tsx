/**
 * @fileoverview Lector de una página fija del sitio (textos legales y community).
 * Los administradores la escriben aquí mismo, con el editor de los posts (AboutController envía `source` solo a ellos).
 * Debe ir DENTRO de BlogLayout.
 */

import { BlocPostReader } from "@/blocs/bloc-post-reader"
import { DATA_WORK_SHOW } from "@/constants/work-show-constants"
import { ReaderAction, ReaderEditor } from "@/core/desktop/authors-show-components"
import usePostEditor from "@/hooks/custom/use-post-editor"
import { useLangStore } from "@/store/lang-store"
import { PostBuild, PostLocales, PostRecord, PostSource } from "@/types/definitions"
import { useEffect, useState } from "react"

export interface SitePageProps {
    post: PostRecord
    build: PostBuild
    /** Idiomas con contenido */
    locales: PostLocales
    /** Contenido para el editor; null si quien mira no es administrador */
    source: PostSource | null
}

export const BlocSitePage = ({ post, build, locales, source }: SitePageProps) => {

    const lang = useLangStore((l) => l.lang)
    const EDITOR = DATA_WORK_SHOW[lang].editor

    const editor = usePostEditor(source, post.id, route("site-pages.content.update", post.id), EDITOR)

    const [edit, setEdit] = useState(false)

    // Inertia reutiliza la página al pasar de un texto legal a otro: se sale del modo edición
    useEffect(() => setEdit(false), [post.id])

    return (
        <BlocPostReader
            post={post}
            build={build}
            action={source && (
                <ReaderAction EDITOR={EDITOR} lang={lang} locales={locales} canEdit edit={edit} onEdit={setEdit} dirty={editor.dirty} />
            )}
            editor={edit && source && (
                <ReaderEditor EDITOR={EDITOR} lang={lang} locales={locales} source={source} editor={editor} title={post.title}
                    uploadUrl={route("site-pages.media.store", post.id)} />
            )}
        />
    )
}
