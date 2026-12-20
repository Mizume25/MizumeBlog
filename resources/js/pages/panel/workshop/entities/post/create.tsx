import { POST_CONSTANTS_DATA } from "@/constants/post-constants"
import PostForm from "@/core/forms/post-form"
import usePostForm from "@/hooks/custom/forms/use-post-form"
import { BlogLayout } from "@/layouts/app"
import { useLangStore } from "@/store/lang-store"
import { Route } from "@/types"
import { PostProps } from "@/types/custom/post-types"
import { Head } from "@inertiajs/react"


/**
 * panel/workshop/entities/post/create: crea un artículo.
 * El gestor de imágenes empieza vacío: las que se suben se ordenan y se editan antes de enviar,
 * y el .md (opcional) las cita por su nombre de archivo. Al crear se pasa a editar el post.
 */
function PostCreate({ minPublishLength }: PostProps) {

    const lang = useLangStore((l) => l.lang)

    const DATA = POST_CONSTANTS_DATA[lang]

    const { formRef, processing, handleSubmit } = usePostForm()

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
            label: DATA.head,
            url: route("panel.posts.create")
        }
    ]

    return (
        <BlogLayout routes={routes}>
            <Head title={DATA.head} />
            {/* Las props works / workTags / workSeries / authors (selectores) las lee PostArticleField con usePage */}
            <PostForm
                ref={formRef}
                DATA={DATA.form}
                onSubmit={handleSubmit}
                processing={processing}
                head={DATA.head}
                submitLabel={DATA.form.submit.create}
                minPublishLength={minPublishLength}
            />
        </BlogLayout>
    )
}

export default PostCreate
