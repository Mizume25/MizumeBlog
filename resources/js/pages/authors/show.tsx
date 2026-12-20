import { Head } from '@inertiajs/react'
import { useEffect, useState } from 'react'
import { BREADCRUMBS } from '@/constants/breadcrumb-constants'
import { DATA_AUTHORS_SHOW } from '@/constants/authors-show-constants'
import { DATA_WORK_SHOW } from '@/constants/work-show-constants'
import { BiographyNotice, ReaderAction, ReaderEditor } from '@/core/desktop/authors-show-components'
import usePostEditor from '@/hooks/custom/use-post-editor'
import { useLangStore } from '@/store/lang-store'
import UnmoderatedNotice from '@/components/unmoderated-notice'
import { BlocPostReader } from '@/blocs/bloc-post-reader'
import { BlogLayout } from '@/layouts/app'
import { Route } from '@/types'
import { Author, PostBuild, PostLocales, PostRecord, PostSource } from '@/types/definitions'


interface AuthorsShowProps {
    post: PostRecord,
    build: PostBuild,
    author: Author
    /** Idiomas con contenido */
    locales: PostLocales
    /** Contenido para el editor; null si quien mira no es editor */
    source: PostSource | null
}


function AuthorsShow({ post, build, author, locales, source }: AuthorsShowProps) {

    const lang = useLangStore((l) => l.lang)

    const name = author.name ?? author.last_name ?? author.pseudonym ?? "¿ ... ?"

    const T = DATA_AUTHORS_SHOW[lang]
    const EDITOR = DATA_WORK_SHOW[lang].editor

    const editor = usePostEditor(source, post.id, route("authors.content.update", author.slug), EDITOR)

    const [edit, setEdit] = useState(false)

    // Inertia reutiliza la página al pasar de un autor a otro: se sale del modo edición
    useEffect(() => setEdit(false), [post.id])

    /** Sin publicar: solo llegan aquí los editores */
    const unpublished = !post.publish_date || post.publish_date.slice(0, 10) > new Date().toISOString().slice(0, 10)

    const routes: Route[] = [
        {
            label: BREADCRUMBS[lang].authors,
            url: route("authors.index")
        },
        {
            label: name,
            url: route("authors.show", author.slug)
        }
    ]

    return (
        <BlogLayout routes={routes}>
            <Head title={name} />
            <BlocPostReader
                post={post}
                build={build}
                header={
                    <>
                        {author.status === "pending" && <UnmoderatedNotice />}
                        {unpublished && (
                            <p role="status" className="rounded-xl bg-btn-info px-4 py-3 text-sm font-bold text-btn-info-foreground">{T.draft}</p>
                        )}
                    </>
                }
                action={
                    <ReaderAction EDITOR={EDITOR} lang={lang} locales={locales} canEdit={source !== null}
                        edit={edit} onEdit={setEdit} dirty={editor.dirty} />
                }
                editor={edit && source && (
                    <ReaderEditor EDITOR={EDITOR} lang={lang} locales={locales} source={source} editor={editor} title={post.title}
                        uploadUrl={route("authors.media.store", author.slug)} notice={<BiographyNotice T={T} postId={post.id} />} />
                )}
            />
        </BlogLayout>
    )
}

export default AuthorsShow