/**
 * @fileoverview Editor de contenido con sus avisos (usePostEditor): borrador sin guardar de otra visita,
 * guardado fallido, conflicto, falta de conexión, descargar y versiones anteriores.
 * Lo usan works/show/post, authors/show, legality/show y community/show.
 */

import { DATA_WORK_SHOW_TYPE } from "@/constants/work-show-constants"
import { PostEditorState } from "@/hooks/custom/use-post-editor"
import { downloadMarkdown } from "@/lib/post-drafts"
import { cn } from "@/lib/utils"
import { withoutMarks } from "@/lib/remark-post-layout"
import { Lang } from "@/store/lang-store"
import { apiFetch } from "@/types/api"
import { Copy, Download, History, Info, RotateCcw, Trash2, X } from "lucide-react"
import { lazy, Suspense, useEffect, useState } from "react"
import { Button, Dialog, DialogTrigger, Heading, Popover } from "react-aria-components"
import { toast } from "sonner"

/** Carga diferida: quien solo lee no descarga el editor */
const PostEditor = lazy(() => import("@/core/post/PostEditor"))

type PanelTexts = DATA_WORK_SHOW_TYPE["editor"]["panel"]

/** Versión anterior del contenido (PostContentController::versions) */
interface ContentVersion {
    id: string
    saved_at: string
    content: string
}

interface PostEditorPanelProps {
    editor: PostEditorState
    T: PanelTexts
    lang: Lang
    /** Versión que se edita: puede ser otra que la de la web */
    locale: string
    /** Nombre del archivo al descargar */
    title: string
    /** POST a la galería del post */
    uploadUrl: string
}

const FOCUS = "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
const BUTTON = `min-h-control-sm flex cursor-pointer items-center gap-1.5 rounded-md px-3 text-xs font-bold transition-colors hover-tint disabled:cursor-wait disabled:opacity-60 ${FOCUS}`
/** Botones del pie del editor */
const TOOL = "flex cursor-pointer items-center gap-1.5 rounded-md px-2.5 py-1.5 text-md-muted transition-colors hover-tint aria-expanded:bg-md-accent/25 aria-expanded:text-md-text"
const PREVIEW = "max-h-72 overflow-auto rounded-md border border-border bg-mizume-fourthary p-3 text-xs whitespace-pre-wrap break-words text-mizume-fourthary-foreground"

const dateTime = (date: string | Date, lang: Lang) =>
    new Date(date).toLocaleString(lang, { day: "numeric", month: "long", hour: "2-digit", minute: "2-digit" })

const fileName = (title: string, locale: string) =>
    `${title.normalize("NFD").replace(/[^\w\s-]/g, "").trim().replace(/\s+/g, "-").toLowerCase() || "post"}-${locale}`

const words = (content: string) => withoutMarks(content).trim().split(/\s+/).filter(Boolean).length

const isOnline = () => navigator.onLine

function PostEditorPanel({ editor, T, lang, locale, title, uploadUrl }: PostEditorPanelProps) {

    const { recovery, error } = editor

    const [online, setOnline] = useState(isOnline)
    const [history, setHistory] = useState(false)

    useEffect(() => {
        const update = () => setOnline(isOnline())
        window.addEventListener("online", update)
        window.addEventListener("offline", update)

        return () => {
            window.removeEventListener("online", update)
            window.removeEventListener("offline", update)
        }
    }, [])

    const download = (content: string) => downloadMarkdown(content, fileName(title, locale))

    const copy = (content: string) => navigator.clipboard.writeText(content)
        .then(() => toast.success(T.copied), () => toast.error(T.copyError))

    // Antes que el editor: lo que se escribiera ahora pisaría el borrador anterior
    if (recovery) {
        return (
            <section role="alert" className="rounded-xl bg-btn-warning p-4 text-btn-warning-foreground">
                <h2 className="font-bold">{T.recovery.title(dateTime(recovery.savedAt, lang))}</h2>
                <p className="mt-1 text-sm">{T.recovery.text}</p>
                <pre className={cn(PREVIEW, "mt-3")}>{recovery.content}</pre>
                <div className="mt-3 flex flex-wrap gap-2">
                    <button type="button" onClick={editor.recover} className={cn(BUTTON, "bg-btn-success text-btn-success-foreground")}>
                        <RotateCcw className="size-icon-sm" aria-hidden="true" /> {T.recovery.recover}
                    </button>
                    <button type="button" onClick={() => download(recovery.content)} className={cn(BUTTON, "bg-btn-info text-btn-info-foreground")}>
                        <Download className="size-icon-sm" aria-hidden="true" /> {T.download}
                    </button>
                    <button type="button" onClick={() => window.confirm(T.recovery.confirm) && editor.discard()} className={cn(BUTTON, "bg-btn-danger text-btn-danger-foreground")}>
                        <Trash2 className="size-icon-sm" aria-hidden="true" /> {T.recovery.discard}
                    </button>
                </div>
            </section>
        )
    }

    const onLoad = (content: string) => {
        if (editor.dirty && !window.confirm(T.history.confirm)) return
        editor.replace(content)
        setHistory(false)
    }

    return (
        <>
            {!online && <p role="status" className="mb-4 rounded-xl bg-btn-warning px-4 py-3 text-sm font-bold text-btn-warning-foreground">{T.offline}</p>}
            {editor.unstored && <p role="alert" className="mb-4 rounded-xl bg-btn-danger px-4 py-3 text-sm font-bold text-btn-danger-foreground">{T.unstored}</p>}

            {/* No se cierra solo: el texto aún no está guardado */}
            {error && (
                <section role="alert" className="mb-4 rounded-xl bg-btn-danger p-4 text-btn-danger-foreground">
                    <div className="flex items-start justify-between gap-3">
                        <p className="text-sm font-bold">{error.message}</p>
                        <button type="button" onClick={editor.dismissError} aria-label={T.close} title={T.close} className={cn("cursor-pointer rounded-md p-1", FOCUS)}>
                            <X className="size-icon" aria-hidden="true" />
                        </button>
                    </div>

                    {error.conflict && (
                        <div className="mt-3 grid gap-3 md:grid-cols-2">
                            {[[T.conflict.mine, editor.content], [T.conflict.saved, error.conflict.content]].map(([label, content]) => (
                                <div key={label} className="min-w-0">
                                    <h3 className="mb-1 text-xs font-bold">{label}</h3>
                                    <pre className={PREVIEW}>{content}</pre>
                                </div>
                            ))}
                        </div>
                    )}

                    <div className="mt-3 flex flex-wrap gap-2">
                        {error.conflict ? (
                            <>
                                <button type="button" onClick={editor.keepMine} disabled={editor.saving} className={cn(BUTTON, "bg-btn-success text-btn-success-foreground")}>
                                    {T.conflict.keep}
                                </button>
                                <button type="button" onClick={() => window.confirm(T.conflict.confirm) && editor.takeSaved()} className={cn(BUTTON, "bg-btn-warning text-btn-warning-foreground")}>
                                    {T.conflict.use}
                                </button>
                            </>
                        ) : (
                            <button type="button" onClick={editor.save} disabled={editor.saving} className={cn(BUTTON, "bg-btn-success text-btn-success-foreground")}>
                                <RotateCcw className="size-icon-sm" aria-hidden="true" /> {T.retry}
                            </button>
                        )}
                        <button type="button" onClick={() => copy(editor.content)} className={cn(BUTTON, "bg-btn-info text-btn-info-foreground")}>
                            <Copy className="size-icon-sm" aria-hidden="true" /> {T.copy}
                        </button>
                        <button type="button" onClick={() => download(editor.content)} className={cn(BUTTON, "bg-btn-info text-btn-info-foreground")}>
                            <Download className="size-icon-sm" aria-hidden="true" /> {T.download}
                        </button>
                    </div>
                </section>
            )}

            <Suspense fallback={<div className="min-h-96 animate-pulse rounded-xl bg-mizume-fourthary" />}>
                <PostEditor key={editor.editorKey} value={editor.content} onChange={editor.setContent} lang={lang}
                    dirty={editor.dirty} saving={editor.saving} onSave={editor.save} uploadUrl={uploadUrl}
                    info={<EditorInfo T={T.info} />}
                    tools={
                        <>
                            {editor.savedAt && (
                                <span className="px-2.5 py-1.5">{T.savedAt(editor.savedAt.toLocaleTimeString(lang, { hour: "2-digit", minute: "2-digit" }))}</span>
                            )}
                            <button type="button" onClick={() => download(editor.content)} className={TOOL}>
                                <Download className="size-icon-sm" aria-hidden="true" /> {T.download}
                            </button>
                            <button type="button" aria-expanded={history} onClick={() => setHistory((open) => !open)} className={TOOL}>
                                <History className="size-icon-sm" aria-hidden="true" /> {T.history.title}
                            </button>
                        </>
                    }
                />
            </Suspense>

            {/* La key vuelve a pedirlas al guardar o cambiar de idioma */}
            {history && <PreviousVersions key={`${locale}:${editor.savedAt?.getTime()}`} postId={editor.postId} locale={locale} lang={lang} T={T.history} onLoad={onLoad} />}
        </>
    )
}

/** Flota sobre el editor: abrirla no mueve el contenido */
const EditorInfo = ({ T }: { T: PanelTexts["info"] }) => (
    <DialogTrigger>
        <Button aria-label={T.label} className={cn("size-control-sm flex shrink-0 cursor-pointer items-center justify-center rounded-md bg-btn-info text-btn-info-foreground hover-tint", FOCUS)}>
            <Info className="size-icon-lg" aria-hidden="true" />
        </Button>
        <Popover placement="bottom end" className="w-md max-w-[calc(100vw-1rem)] overflow-y-auto rounded-xl border-2 border-btn-info bg-mizume-fourthary text-mizume-fourthary-foreground shadow-xl">
            <Dialog className="p-4 outline-none">
                <Heading slot="title" className="mb-2 font-bold">{T.title}</Heading>
                <ul className="flex list-disc flex-col gap-1 pl-5 text-sm leading-relaxed">
                    {T.items.map((item) => <li key={item}>{item}</li>)}
                </ul>
            </Dialog>
        </Popover>
    </DialogTrigger>
)

interface PreviousVersionsProps {
    postId: number
    locale: string
    lang: Lang
    T: PanelTexts["history"]
    onLoad: (content: string) => void
}

/** Últimas versiones guardadas de este idioma. Cargar una no la guarda: pasa al editor como un cambio más */
const PreviousVersions = ({ postId, locale, lang, T, onLoad }: PreviousVersionsProps) => {

    const [versions, setVersions] = useState<ContentVersion[] | null>(null)
    const [failed, setFailed] = useState(false)

    useEffect(() => {
        let active = true

        apiFetch(route("posts.versions", { post: postId, locale })).then(
            (data) => { if (active) setVersions(data.versions) },
            () => { if (active) setFailed(true) },
        )

        return () => { active = false }
    }, [postId, locale])

    return (
        <section aria-label={T.title} className="mt-4 rounded-xl bg-mizume-fourthary p-4 text-mizume-fourthary-foreground">
            <h2 className="mb-3 font-bold">{T.title}</h2>

            {!versions?.length && <p role="status" className="text-sm">{failed ? T.error : versions ? T.empty : T.loading}</p>}

            <ul className="flex flex-col gap-2">
                {versions?.map((version) => (
                    <li key={version.id} className="rounded-lg border border-border p-3">
                        <details>
                            <summary className={cn("cursor-pointer text-sm font-bold", FOCUS)}>
                                {dateTime(version.saved_at, lang)} · {T.words(words(version.content))}
                            </summary>
                            <pre className={cn(PREVIEW, "my-3")}>{version.content}</pre>
                            <button type="button" onClick={() => onLoad(version.content)} className={cn(BUTTON, "bg-btn-info text-btn-info-foreground")}>
                                <RotateCcw className="size-icon-sm" aria-hidden="true" /> {T.load}
                            </button>
                        </details>
                    </li>
                ))}
            </ul>
        </section>
    )
}

export default PostEditorPanel
