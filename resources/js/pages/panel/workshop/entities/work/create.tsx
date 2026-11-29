import { WORK_FORM_CONSTANT, WORK_PAGES } from "@/constants/work-form-constants"
import WorkForm from "@/core/forms/work-form"
import useWorkCreate from "@/hooks/custom/forms/use-works-create"
import { BlogLayout } from "@/layouts/app"
import { useLangStore } from "@/store/lang-store"
import { Route } from "@/types"
import { Tag } from "@/types/definitions"
import { Head } from "@inertiajs/react"



export type AuthorLocal =  {
    id: number,
    name: string
}

interface WorkCreateProps {
    tags: Tag[],
    authors: AuthorLocal[]
}

const routes: Route[] = [
    {
        label: "Workshop",
        url: route("panel.workshop")
    },
    {
        label: "Publicaciones",
        url: route("panel.workshop.posts"),
    },
    {
        label: "Create Work",
        url: route("panel.works.create")
    }
]



function WorkCreate({ ...props} : WorkCreateProps) {


    const { tags, authors } = props

    // Envío: el hook guarda el ref del formulario, el estado de carga y el handler
    const { formRef, processing, handleCreate } = useWorkCreate();

    const lang = useLangStore((l) => l.lang);

    const DATA = WORK_FORM_CONSTANT[lang]
    const PAGE = WORK_PAGES.create[lang]

    return (
        <BlogLayout routes={routes}>
            <Head title={PAGE.head} />
            <WorkForm ref={formRef} tags={tags} authors={authors} onSubmit={handleCreate} processing={processing} DATA={DATA} head={PAGE.head} submitLabel={PAGE.submit}  />
        </BlogLayout>
    )
}

export default WorkCreate