/**
 * panel/workshop/entities/post/edit: edita un post con el mismo PostForm que crear.
 * - article: con selector de obra / autor (tema actual precargado).
 * - legality y demás tipos sin tema: sin selector. Se llega desde Backoffice › Accesibilidad web.
 */

import { POST_CONSTANTS_DATA } from "@/constants/post-constants"
import PostForm from "@/core/forms/post-form"
import { BlogLayout } from "@/layouts/app"
import { useLangStore } from "@/store/lang-store"
import { Route } from "@/types"
import { PostEditProps, PostOutput } from "@/types/custom/post-types"
import { Head } from "@inertiajs/react"


function PostEdit({ post }: PostEditProps) {

    const lang = useLangStore((l) => l.lang)

    const DATA = POST_CONSTANTS_DATA[lang]

    const article = post.type === "article"

    // Miga de pan: los legality viven en el backoffice; el resto, en el taller
    const parents: Route[] = post.type === "legality"
        ? [
            { label: DATA.routes.backoffice, url: route("panel.backoffice") },
            { label: DATA.routes.accessibility, url: route("panel.backoffice.accessibility") },
        ]
        : [
            { label: DATA.routes.workshop, url: route("panel.workshop") },
            { label: DATA.routes.posts, url: route("panel.workshop.posts") },
        ]

    const routes: Route[] = [
        ...parents,
        { label: DATA.editHead, url: route("panel.posts.edit", post.id) },
    ]

    // TODO: falta la ruta panel.posts.update en el controlador; cuando exista, enviar aquí
    const handleEdit = (values: PostOutput) => {
        console.info('post:edit', post.id, values)
    }

    return (
        <BlogLayout routes={routes}>
            <Head title={DATA.editHead} />
            <PostForm
                DATA={DATA.form}
                onSubmit={handleEdit}
                head={DATA.editHead}
                submitLabel={DATA.form.submit.edit}
                article={article}
                editing
                showUrl={post.show_url}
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
