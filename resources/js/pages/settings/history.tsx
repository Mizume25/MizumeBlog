import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import { TurtleService } from "@/custom/services"
import { PROFILE_DATA } from "@/constants/profile-constants"
import { useLangStore } from "@/store/lang-store"
import { BlogLayout } from "@/layouts/app";
import SettingsLayout from "@/layouts/settings/layout"
import { confirmDelete, Route, SharedData } from "@/types"
import { Head, router, usePage } from "@inertiajs/react";
import { CalendarDays, ChevronDown, ChevronFirst, ChevronLast, ChevronUp, MessageSquare, Star, Tag, Trash2 } from "lucide-react";
import { useMemo, useState } from "react"
import { CommentRecord, Post, Reply } from "@/types/definitions";

/**
 * settings/history: historial de comentarios del usuario agrupados por post.
 * `comments` llega resuelto del servidor (ProfileController@history) con su `post` y `replies.user`.
 * Los borrados responden con back() y solo se vuelve a pedir la prop `comments`.
 */

/** Props que se recargan tras borrar */
const RELOAD = ['comments', 'flash']

/** Imagen fija que representa al post */

type PostGroup = {
    post: Post
    comments: CommentRecord[]
}

interface HistoryProps {
    comments: CommentRecord[]
}

interface NavProps {
    goPrev: () => void
    goNext: () => void
    index: number
    total: number
}

/**
 * Borrar un comentario
 * @param id Comentario
 */
const onDelete = (id: number) => {
    const { title, text } = PROFILE_DATA[useLangStore.getState().lang].history.confirm.one

    confirmDelete(
        title,
        text,
        () => router.delete(route('comments.destroy', id), {
            only: RELOAD,
            preserveScroll: true,
        })
    );
}

/**
 * Borrar todos los comentarios del usuario en un post
 * @param post_id Post
 */
const onDeletePost = (post_id: number) => {
    const { title, text } = PROFILE_DATA[useLangStore.getState().lang].history.confirm.post

    confirmDelete(
        title,
        text,
        () => router.delete(route('comments.destroyByPost', post_id), {
            only: RELOAD,
            preserveScroll: true,
        })
    )
}

/**
 * Borrar todos los comentarios del usuario
 */
const onDeleteAll = () => {
    const { title, text } = PROFILE_DATA[useLangStore.getState().lang].history.confirm.all

    confirmDelete(
        title,
        text,
        () => router.delete(route('comments.deleteAll'), {
            only: RELOAD,
            preserveScroll: true,
        })
    )
}

/**
 * Agrupa los comentarios por post manteniendo el orden (más recientes primero)
 */
function groupByPost(comments: CommentRecord[]): PostGroup[] {
    const map = new Map<number, PostGroup>()

    for (const comment of comments) {
        if (!comment.post) continue
        if (!map.has(comment.post_id)) map.set(comment.post_id, { post: comment.post, comments: [] })
        map.get(comment.post_id)!.comments.push(comment)
    }

    return [...map.values()]
}

/**
 * Navegación entre posts (móvil): horizontal
 */
function NavMobile({ goPrev, goNext, index, total }: NavProps) {
    const lang = useLangStore((l) => l.lang)
    const DATA = PROFILE_DATA[lang].history

    return (
        <div className="lg:hidden flex items-center gap-2">
            <button
                onClick={goPrev}
                aria-label={DATA.prev}
                className="cursor-pointer rounded-full p-1 hover:bg-card-hover hover:text-card-foreground transition-colors"
            >
                <ChevronFirst className="size-icon-lg" />
            </button>
            <span className="text-xs font-medium">{index + 1}/{total}</span>
            <button
                onClick={goNext}
                aria-label={DATA.next}
                className="cursor-pointer rounded-full p-1 hover:bg-card-hover hover:text-card-foreground transition-colors"
            >
                <ChevronLast className="size-icon-lg" />
            </button>
        </div>
    )
}

/**
 * Navegación entre posts (escritorio): vertical
 */
function NavDesktop({ goPrev, goNext, index, total }: NavProps) {
    const lang = useLangStore((l) => l.lang)
    const DATA = PROFILE_DATA[lang].history

    return (
        <div className="hidden lg:flex w-16 shrink-0 flex-col items-center justify-center gap-4 border-l border-card-border bg-card-muted text-card-muted-foreground">
            <button
                onClick={goPrev}
                aria-label={DATA.prev}
                className="cursor-pointer rounded-full p-2 hover:bg-card-header transition-colors"
            >
                <ChevronUp className="size-icon-lg" />
            </button>
            <span className="text-xs font-medium">{index + 1}/{total}</span>
            <button
                onClick={goNext}
                aria-label={DATA.next}
                className="cursor-pointer rounded-full p-2 hover:bg-card-header transition-colors"
            >
                <ChevronDown className="size-icon-lg" />
            </button>
        </div>
    )
}

/**
 * Tortuga que representa al post con su título y propiedades
 */
function PostCover({ post, total }: { post: Post, total: number }) {
    const lang = useLangStore((l) => l.lang)
    const DATA = PROFILE_DATA[lang].history

    return (
        <div className="flex lg:w-60 shrink-0 lg:flex-col items-center gap-3 p-4 bg-card-header text-card-header-foreground">
            <img src={TurtleService.logo} alt="" className="w-16 lg:w-32 h-auto object-contain" />

            <div className="flex min-w-0 flex-col gap-2 lg:items-center">
                <h3 className="capitalize font-bold text-sm lg:text-base lg:text-center break-words">
                    {post.title}
                </h3>

                {/** Propiedades del post */}
                <div className="flex flex-wrap gap-1.5 lg:justify-center text-micro">
                    {post.type && (
                        <span className="flex items-center gap-1 rounded-full bg-card-muted px-2 py-0.5 text-card-muted-foreground capitalize">
                            <Tag className="size-icon-sm" /> {DATA.types[post.type]}
                        </span>
                    )}
                    {post.featured_at && (
                        <span className="flex items-center gap-1 rounded-full bg-card-muted px-2 py-0.5 text-card-muted-foreground">
                            <Star className="size-icon-sm" /> {DATA.featured}
                        </span>
                    )}
                </div>

                <div className="flex flex-col gap-1 text-micro opacity-80 lg:items-center">
                    {post.publish_date && (
                        <span className="flex items-center gap-1">
                            <CalendarDays className="size-icon-sm" /> {post.publish_date}
                        </span>
                    )}
                    <span className="flex items-center gap-1">
                        <MessageSquare className="size-icon-sm" /> {total} {total === 1 ? DATA.comments.one : DATA.comments.many}
                    </span>
                </div>

                {post.description && (
                    <p className="hidden lg:block line-clamp-4 text-xs text-center opacity-80 break-words">
                        {post.description}
                    </p>
                )}
            </div>
        </div>
    )
}

/**
 * Respuesta de otro usuario a un comentario propio
 */
function ReplyItem({ reply }: { reply: Reply }) {
    const lang = useLangStore((l) => l.lang)
    const DATA = PROFILE_DATA[lang].history

    return (
        <div className="ml-6 flex flex-col gap-0.5 rounded-lg border-l-2 border-item-border bg-card-muted px-3 py-2 text-card-muted-foreground">
            <div className="flex justify-between gap-2 text-micro">
                <span className="font-bold">{reply.user?.name ?? DATA.user}</span>
                <span className="opacity-85">{reply.publish_date}</span>
            </div>
            <p className="text-xs break-words">{reply.description}</p>
        </div>
    )
}

/**
 * Comentario propio con sus respuestas
 */
function CommentItem({ comment }: { comment: CommentRecord }) {
    const lang = useLangStore((l) => l.lang)
    const DATA = PROFILE_DATA[lang].history

    return (
        <div className="flex flex-col gap-2">
            <div className="flex items-start justify-between gap-3 rounded-2xl border border-card-border bg-item px-4 py-2 text-card-foreground hover:bg-item-hover transition-colors">
                <div className="min-w-0 flex-1">
                    <span className="text-micro text-item-foreground">{comment.publish_date}</span>
                    <p className="break-words">🐢 {comment.description}</p>
                </div>
                <button
                    type="button"
                    title={DATA.delete}
                    onClick={() => onDelete(comment.id)}
                    className="size-control-sm rounded-md cursor-pointer flex shrink-0 items-center justify-center bg-btn-danger text-btn-danger-foreground hover-tint transition-colors"
                >
                    <Trash2 className="size-icon-sm" />
                </button>
            </div>

            {comment.replies?.map((reply) => <ReplyItem key={reply.id} reply={reply} />)}
        </div>
    )
}

function History({ comments }: HistoryProps) {

    const { auth } = usePage<SharedData>().props;

    const lang = useLangStore((l) => l.lang)
    const DATA = PROFILE_DATA[lang].history

    const groups = useMemo(() => groupByPost(comments), [comments])

    const [index, setIndex] = useState(0);

    /** Si se borra el último grupo visible, se cae al último disponible */
    const current = Math.min(index, Math.max(groups.length - 1, 0))

    const goPrev = () => setIndex(current === 0 ? groups.length - 1 : current - 1)

    const goNext = () => setIndex(current === groups.length - 1 ? 0 : current + 1)

    const routes: Route[] = [
        { label: auth.user.name, url: route("profile.edit") },
    ]

    const group = groups[current]

    return (
        <BlogLayout routes={routes}>
            <Head title={DATA.title} />
            <SettingsLayout>
                {group ? (
                    <div className="w-full overflow-hidden rounded-xl border border-card-border">

                        {/** Barra de acciones */}
                        <div className="flex items-center justify-between gap-3 p-3 bg-card-header text-card-header-foreground">
                            <NavMobile goPrev={goPrev} goNext={goNext} index={current} total={groups.length} />
                            <div className="ms-auto flex items-center gap-2">
                                <button
                                    onClick={() => onDeletePost(group.post.id)}
                                    className="min-h-control-sm inline-flex items-center justify-center rounded-md cursor-pointer px-3 text-xs border border-btn-danger text-btn-danger-foreground bg-btn-danger/70 transition-transform duration-150 hover:-translate-y-0.5"
                                >
                                    {DATA.delete_post}
                                </button>
                                <button
                                    onClick={onDeleteAll}
                                    className="min-h-control-sm inline-flex items-center justify-center rounded-md cursor-pointer px-3 text-xs bg-btn-danger text-btn-danger-foreground transition-transform duration-150 hover:-translate-y-0.5"
                                >
                                    {DATA.delete_all}
                                </button>
                            </div>
                        </div>

                        <div className="flex flex-col lg:flex-row bg-card text-card-foreground lg:h-100">
                            <PostCover post={group.post} total={group.comments.length} />

                            {/** Comentarios del post */}
                            <div className="flex-1 min-w-0 flex flex-col gap-3 p-4 overflow-y-auto max-h-100">
                                {group.comments.map((comment) => (
                                    <CommentItem key={comment.id} comment={comment} />
                                ))}
                            </div>

                            <NavDesktop goPrev={goPrev} goNext={goNext} index={current} total={groups.length} />
                        </div>
                    </div>
                ) : (
                    <BlocTurtleMessage status="dead" text={DATA.empty} className="text-mizume-primary-foreground" textClassName="text-xl font-bold" />
                )}
            </SettingsLayout>
        </BlogLayout>
    )
}

export default History
