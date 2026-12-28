/**
 * @fileoverview Campo "tema del artículo": una obra o un autor, elegidos en un diálogo que
 * reutiliza el navegador de works.index (WorksBrowser) o de authors.index (AuthorsBrowser).
 *
 * Los datos llegan por partial reload sobre la propia página (props works / workTags / authors,
 * Inertia::optional en PostController): al abrir, filtrar o paginar solo se recargan esas props
 * y preserveState mantiene lo escrito en el formulario.
 */

import RequiredMark from "@/components/required-mark"
import InputError from "@/components/input-error"
import { Button } from '@/components/ui/button'
import { POST_DATA_TYPE } from "@/constants/post-constants"
import { AuthorsBrowser } from "@/core/desktop/authors-browser"
import { WorksBrowser } from "@/core/desktop/works-browser"
import { PostInput, PostOutput, PostProps } from "@/types/custom/post-types"
import { Author, WorkRecord } from "@/types/definitions"
import { Dialog } from '@animate-ui/react/primitives/radix-ui'
import { router, usePage } from "@inertiajs/react"
import { BookOpen, Check, Feather, UserRound, X } from "lucide-react"
import { ReactNode, useState } from "react"
import { Control, useController } from "react-hook-form"

const FOCUS_RING = "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
const TRIGGER = `min-h-control-sm flex items-center gap-1.5 rounded-md bg-mizume-fourthary px-3 text-sm font-bold text-mizume-fourthary-foreground cursor-pointer transition-colors hover-tint ${FOCUS_RING}`

const WORK_PROPS = ['works', 'workTags', 'workSeries']
const AUTHOR_PROPS = ['authors']

/** Mismo criterio que display_name en el backend */
const authorName = (a: Author) => a.pseudonym || [a.name, a.last_name].filter(Boolean).join(" ")

type ArticleText = POST_DATA_TYPE['form']['article']

interface PostArticleFieldProps {
    T: ArticleText
    control: Control<PostInput, unknown, PostOutput>
    /** En edición: lo que ya tenía el post, para pintarlo sin abrir el diálogo */
    initialWork?: WorkRecord | null
    initialAuthor?: Author | null
    /** En edición el tema no cambia de tipo: una biografía es siempre la de su autor y un post de obra no pasa a serlo */
    editing?: boolean
}

export const PostArticleField = ({ T, control, initialWork = null, initialAuthor = null, editing = false }: PostArticleFieldProps) => {

    const { field: workField, fieldState } = useController({ control, name: 'work_id' })
    const { field: authorField } = useController({ control, name: 'author_id' })

    /** Biografía ya creada: es de la comunidad y su autor no se puede cambiar */
    const fixed = editing && initialAuthor !== null

    // El formulario solo guarda ids; el objeto se guarda aquí para pintar la tarjeta
    const [work, setWork] = useState<WorkRecord | null>(initialWork)
    const [author, setAuthor] = useState<Author | null>(initialAuthor)

    // Elegir uno quita el otro: un artículo es de una obra o de un autor (CHECK en BD)
    const chooseWork = (w: WorkRecord) => {
        setWork(w); setAuthor(null)
        workField.onChange(w.id); authorField.onChange(null)
    }
    const chooseAuthor = (a: Author) => {
        setAuthor(a); setWork(null)
        authorField.onChange(a.id); workField.onChange(null)
    }
    const clear = () => {
        setWork(null); setAuthor(null)
        workField.onChange(null); authorField.onChange(null)
    }

    return (
        <div className="w-full col-span-full flex flex-col gap-4 rounded-xl border-2 border-mizume-secondary bg-mizume-primary p-5 text-mizume-primary-foreground">
            <div className="flex flex-col gap-2">
                <div className="flex flex-wrap items-center justify-between gap-3 border-b-2 pb-1">
                    <h3 className="flex items-center gap-2 text-title-section font-bold italic">
                        <Feather className="size-icon-lg" aria-hidden="true" />
                        {T.title}
                        <RequiredMark note="required" />
                    </h3>
                    {!fixed && <div className="flex flex-wrap gap-2">
                        <WorkPickerDialog T={T} selected={work} onChoose={chooseWork}>
                            <BookOpen className="size-icon" aria-hidden="true" />
                            {work ? T.change : T.work}
                        </WorkPickerDialog>
                        {!editing && <AuthorPickerDialog T={T} selected={author} onChoose={chooseAuthor}>
                            <UserRound className="size-icon" aria-hidden="true" />
                            {author ? T.change : T.author}
                        </AuthorPickerDialog>}
                    </div>}
                </div>
                {author && <p role="status" className="text-sm font-bold">{T.community}</p>}
            </div>

            {work || author ? (
                <div className="flex items-center gap-4 rounded-lg bg-mizume-secondary/40 p-3">
                    <div className="shrink-0 size-20 overflow-hidden rounded-lg bg-white flex items-center justify-center">
                        {(work?.cover_url ?? author?.profile_url) && (
                            <img src={(work?.cover_url ?? author?.profile_url)!} alt="" className="size-full object-cover" />
                        )}
                    </div>
                    <div className="flex min-w-0 flex-1 flex-col gap-1">
                        <span className="text-xs font-bold uppercase opacity-85">{work ? T.kind_work : T.kind_author}</span>
                        <span className="truncate text-lg font-bold">{work ? work.title : authorName(author!)}</span>
                        {(work ?? author)!.status === "pending" && (
                            <span className="w-fit rounded-full bg-btn-danger px-2 text-xs font-bold text-btn-danger-foreground">{T.pending}</span>
                        )}
                    </div>
                    {!fixed && <button
                        type="button"
                        onClick={clear}
                        aria-label={T.remove}
                        className={`rounded-full bg-black/70 p-1.5 text-white cursor-pointer transition-colors hover:bg-btn-danger ${FOCUS_RING}`}
                    >
                        <X className="size-icon" aria-hidden="true" />
                    </button>}
                </div>
            ) : (
                <p className="rounded-lg border-2 border-dashed border-current/30 px-4 py-6 text-center text-sm opacity-85">{T.empty}</p>
            )}

            <InputError message={fieldState.error?.message} />
        </div>
    )
}


/**
 * Abre el diálogo y pide solo `only` a la URL actual, con la query vacía:
 * cada apertura empieza sin filtros y no arrastra los del otro diálogo (ambos usan `search`).
 */
const usePickerDialog = (only: string[]) => {
    const [open, setOpen] = useState(false)
    const url = usePage().url.split('?')[0]

    const onOpenChange = (value: boolean) => {
        setOpen(value)
        if (value) router.get(url, {}, { only, preserveState: true, preserveScroll: true, replace: true })
    }

    return { open, setOpen, onOpenChange, url }
}

interface PickerDialogProps<V> {
    T: ArticleText
    selected: V | null
    onChoose: (value: V) => void
    /** Contenido del botón que abre el diálogo */
    children: ReactNode
}

const WorkPickerDialog = ({ T, selected, onChoose, children }: PickerDialogProps<WorkRecord>) => {
    const { works, workTags, workSeries } = usePage<PostProps & Record<string, unknown>>().props
    const { open, setOpen, onOpenChange, url } = usePickerDialog(WORK_PROPS)

    return (
        <Dialog.Root open={open} onOpenChange={onOpenChange}>
            <Dialog.Trigger type="button" className={TRIGGER}>{children}</Dialog.Trigger>
            <PickerContent title={T.work_dialog.title} description={T.work_dialog.description}>
                {works && workTags && workSeries ? (
                    <WorksBrowser
                        paginated={works}
                        tags={workTags}
                        series={workSeries}
                        filters={{}}
                        options={{ url, only: WORK_PROPS, initialSelect: selected }}
                        preserveState
                        actions={(selectWork) => (
                            <Button
                                type="button"
                                disabled={selectWork === null}
                                className="h-control-lg rounded-md col-span-full w-full bg-mizume-tertiary text-mizume-tertiary-foreground cursor-pointer text-base"
                                onClick={() => { if (selectWork) { onChoose(selectWork); setOpen(false) } }}
                            >
                                <Check />
                                {selectWork ? `${T.choose} ${selectWork.title}` : T.work_dialog.none}
                            </Button>
                        )}
                    />
                ) : <p className="py-10 text-center opacity-85">{T.loading}</p>}
            </PickerContent>
        </Dialog.Root>
    )
}

const AuthorPickerDialog = ({ T, selected, onChoose, children }: PickerDialogProps<Author>) => {
    const { authors } = usePage<PostProps & Record<string, unknown>>().props
    const { open, setOpen, onOpenChange, url } = usePickerDialog(AUTHOR_PROPS)

    return (
        <Dialog.Root open={open} onOpenChange={onOpenChange}>
            <Dialog.Trigger type="button" className={TRIGGER}>{children}</Dialog.Trigger>
            <PickerContent title={T.author_dialog.title} description={T.author_dialog.description}>
                {authors ? (
                    <AuthorsBrowser
                        paginated={authors}
                        filters={{}}
                        options={{ url, only: AUTHOR_PROPS }}
                        preserveState
                        selectedId={selected?.id ?? null}
                        emptyText={T.author_dialog.empty}
                        cardActions={(a) => (
                            <button
                                type="button"
                                onClick={() => { onChoose(a); setOpen(false) }}
                                aria-label={`${T.choose} ${authorName(a)}`}
                                className={`min-h-control rounded-md flex flex-1 items-center justify-center gap-2 px-4 text-sm font-bold cursor-pointer transition-colors hover-tint bg-mizume-tertiary text-mizume-tertiary-foreground ${FOCUS_RING}`}
                            >
                                <Check aria-hidden className="size-icon shrink-0" />
                                {T.choose}
                            </button>
                        )}
                    />
                ) : <p className="py-10 text-center opacity-85">{T.loading}</p>}
            </PickerContent>
        </Dialog.Root>
    )
}

interface PickerContentProps {
    title: string
    description: string
    children: ReactNode
}

/** Mismo marco que el diálogo de obras del formulario de autores, pero más ancho y con scroll */
const PickerContent = ({ title, description, children }: PickerContentProps) => (
    <Dialog.Portal>
        <Dialog.Overlay className="fixed inset-0 z-50 bg-black/50 backdrop-blur-sm" />
        {/* Centrado con inset + m-auto (sin translate): la animación de animate-ui usa transform */}
        <Dialog.Content className="fixed inset-0 z-50 m-auto flex h-fit max-h-[90vh] w-[calc(100%-2rem)] max-w-page flex-col overflow-hidden rounded-xl bg-popover text-popover-foreground shadow-xl outline-none">
            {/* El scroll va dentro: en el marco taparía sus esquinas redondeadas */}
            <div className="flex min-h-0 flex-col gap-4 overflow-y-auto p-panel">
            <div className="flex items-start justify-between gap-4">
                <div className="flex flex-col gap-1.5">
                    <Dialog.Title className="text-title-block font-bold">{title}</Dialog.Title>
                    <Dialog.Description className="text-sm opacity-85">{description}</Dialog.Description>
                </div>
                <Dialog.Close className={`rounded-full p-1.5 cursor-pointer transition-colors hover-tint ${FOCUS_RING}`}>
                    <X className="size-icon-lg" aria-hidden="true" />
                </Dialog.Close>
            </div>
            {children}
            </div>
        </Dialog.Content>
    </Dialog.Portal>
)
