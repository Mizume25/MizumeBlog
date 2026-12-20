/**
 * panel/workshop/entities/post/edit: edita un post con el mismo PostForm que crear.
 * - article: con selector de obra / autor (tema actual precargado).
 * - legality y demás tipos sin tema: sin selector. Se llega desde Backoffice › Accesibilidad web o › Políticas.
 * - Gestor de imágenes: parte de la galería del post; "Restablecer" vuelve a ella.
 */

import { POST_CONSTANTS_DATA } from "@/constants/post-constants"
import PostForm from "@/core/forms/post-form"
import usePostForm from "@/hooks/custom/forms/use-post-form"
import { BlogLayout } from "@/layouts/app"
import { fromGallery } from "@/services/PostImagesService"
import { useLangStore } from "@/store/lang-store"
import { Route } from "@/types"
import { PostEditProps } from "@/types/custom/post-types"
import { Head } from "@inertiajs/react"
import { useMemo, useState } from "react"


function PostEdit({ post, minPublishLength }: PostEditProps) {

    const lang = useLangStore((l) => l.lang)

    const DATA = POST_CONSTANTS_DATA[lang]

    const article = post.type === "article"

    /** Galería guardada: punto de partida del gestor (cambia al guardar) */
    const initialImages = useMemo(() => fromGallery(post.gallery), [post.gallery])

    /**
     * Tras guardar se vuelve a montar el formulario con las props nuevas: las imágenes subidas ya
     * son de la galería (con su id) y el .md elegido se ha guardado; reenviarlos los duplicaría.
     */
    const [saved, setSaved] = useState(0)

    const { formRef, processing, handleSubmit } = usePostForm({
        post: { id: post.id, initialImages },
        onSaved: () => setSaved((n) => n + 1),
    })

    const policy = post.type === "policies"
    const head = policy ? DATA.policy.editHead : DATA.editHead
    const form = policy ? { ...DATA.form, ...DATA.policy.form } : DATA.form

    // Miga de pan: los legality y las políticas viven en el backoffice; el resto, en el taller
    const parents: Route[] = policy || post.type === "legality"
        ? [
            { label: DATA.routes.backoffice, url: route("panel.backoffice") },
            policy
                ? { label: DATA.routes.policies, url: route("panel.backoffice.policies") }
                : { label: DATA.routes.accessibility, url: route("panel.backoffice.accessibility") },
        ]
        : [
            { label: DATA.routes.workshop, url: route("panel.workshop") },
            { label: DATA.routes.posts, url: route("panel.workshop.posts") },
        ]

    const routes: Route[] = [
        ...parents,
        { label: head, url: route("panel.posts.edit", post.id) },
    ]

    return (
        <BlogLayout routes={routes}>
            <Head title={head} />
            <PostForm
                key={saved}
                ref={formRef}
                DATA={form}
                onSubmit={handleSubmit}
                processing={processing}
                head={head}
                submitLabel={DATA.form.submit.edit}
                article={article}
                policy={policy}
                editing
                showUrl={post.show_url}
                initialImages={initialImages}
                minPublishLength={minPublishLength}
                contentLength={post.content_length}
                defaultValues={{
                    title: {
                        es: post.title.es ?? '',
                        en: post.title.en ?? '',
                    },
                    description: {
                        es: post.description.es ?? '',
                        en: post.description.en ?? '',
                    },
                    publish_date: post.publish_date ?? '',
                    audience: post.audience,
                    work_id: post.work_id,
                    author_id: post.author_id,
                }}
                initialWork={post.work}
                initialAuthor={post.author}
            />
        </BlogLayout>
    )
}

export default PostEdit
