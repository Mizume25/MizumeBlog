/**
 * @fileoverview Posts destacados del taller (panel/workshop/posts): tarjeta con el contador y diálogo
 * con una PinnedList. Nada se guarda hasta pulsar "Aplicar cambios" (ver useFeaturedPosts).
 */

import { Pin, RotateCcw, Save, TriangleAlert } from "lucide-react"
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogTrigger } from "@/components/ui/dialog"
import PinnedList, { PinnedPostItem } from "@/components/pinedlist"
import { DATA_WORKSHOP_FEATURED_TYPE } from "@/constants/workshop-constants"
import useFeaturedPosts from "@/hooks/custom/use-featured-posts"
import { cn } from "@/lib/utils"
import { FeaturedPost, FeaturedSummary } from "@/types/custom/workshop-types"

const BTN = "min-h-control-sm rounded-md flex items-center justify-center gap-2 border-2 border-black px-4 text-sm font-bold shadow-[3px_3px_0px_0px_rgba(0,0,0,1)] transition-transform enabled:cursor-pointer enabled:hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:opacity-40 disabled:shadow-none"

/* Funciones estables: PinnedList las usa como dependencias de useMemo */
const isPinned = (post: FeaturedPost) => post.featured_at !== null
const setPinned = (post: FeaturedPost, pinned: boolean): FeaturedPost => ({ ...post, featured_at: pinned ? new Date().toISOString() : null })
const getId = (post: FeaturedPost) => post.id
const getLabel = (post: FeaturedPost) => post.title
const getSearchText = (post: FeaturedPost) => `${post.title} ${post.subject ?? ""}`
const renderItem = (post: FeaturedPost) => <PinnedPostItem post={post} />

interface FeaturedPostsPanelProps {
    summary: FeaturedSummary
    posts: FeaturedPost[] | undefined
    TEXT: DATA_WORKSHOP_FEATURED_TYPE
    className?: string
}

/** Tarjeta entre las métricas y la tabla: cuántos destacados usa y el botón que abre el diálogo */
export function FeaturedPostsPanel({ summary, posts, TEXT, className }: FeaturedPostsPanelProps) {
    const f = useFeaturedPosts(summary, posts)

    return (
        <section aria-labelledby="featured-title" className={cn("mb-5 flex flex-col gap-4 rounded-2xl bg-mizume-secondary p-5 text-mizume-secondary-foreground sm:flex-row sm:items-center sm:justify-between", className)}>
            <div className="flex items-start gap-3">
                <Pin aria-hidden className="mt-1 size-6 shrink-0" />
                <div>
                    <h2 id="featured-title" className="text-title-block font-bold">
                        {TEXT.title} <span className="text-sm font-normal opacity-80">· {summary.used} / {summary.quota}</span>
                    </h2>
                    <p className="text-sm opacity-90">{TEXT.description}</p>
                </div>
            </div>

            <Dialog open={f.open} onOpenChange={f.onOpenChange}>
                <DialogTrigger asChild>
                    <button type="button" className={`${BTN} bg-mizume-tertiary text-mizume-tertiary-foreground`}>
                        <Pin aria-hidden className="size-icon" /> {TEXT.open}
                    </button>
                </DialogTrigger>

                <DialogContent className="flex max-h-[90vh] flex-col overflow-hidden sm:max-w-5xl">
                    <DialogHeader>
                        <DialogTitle>{TEXT.dialog.title}</DialogTitle>
                        <DialogDescription>{TEXT.dialog.description}</DialogDescription>
                    </DialogHeader>

                    <p className="text-sm font-bold">{TEXT.dialog.counter}: {f.selected} / {summary.quota}</p>

                    {f.isOver && (
                        <p role="status" className="flex items-start gap-2 rounded-xl border-2 border-black bg-muted p-3 text-sm text-muted-foreground">
                            <TriangleAlert aria-hidden className="mt-0.5 size-icon shrink-0" /> {TEXT.dialog.over(summary.quota)}
                        </p>
                    )}

                    {f.loading || posts === undefined ? (
                        <p role="status" className="py-8 text-center text-muted-foreground">{TEXT.dialog.loading}</p>
                    ) : (
                        <div aria-busy={f.processing} className="min-h-0 flex-1 overflow-y-auto pr-1 md:max-h-[60vh]">
                            <PinnedList<FeaturedPost>
                                items={f.list}
                                onItemsChange={f.setList}
                                getId={getId}
                                isPinned={isPinned}
                                setPinned={setPinned}
                                renderItem={renderItem}
                                getLabel={getLabel}
                                getSearchText={getSearchText}
                                labels={TEXT.list}
                                // Móvil: destacados primero; md+: no destacados a la izquierda, destacados a la derecha
                                className="grid gap-6 md:grid-cols-2"
                                pinnedClassName="order-1 md:order-2"
                                unpinnedClassName="order-2 md:order-1"
                            />
                        </div>
                    )}

                    <div className="flex flex-wrap items-center justify-end gap-2 border-t border-border pt-4">
                        <p role="status" className="mr-auto text-sm text-muted-foreground">{f.dirty && TEXT.dialog.dirty}</p>
                        <button type="button" disabled={!f.dirty || f.processing} onClick={f.onReset} className={`${BTN} bg-secondary text-secondary-foreground`}>
                            <RotateCcw aria-hidden className="size-icon" /> {TEXT.dialog.reset}
                        </button>
                        <button type="button" disabled={!f.canApply} onClick={f.onApply} className={`${BTN} bg-btn-success text-btn-success-foreground`}>
                            <Save aria-hidden className="size-icon" /> {f.processing ? TEXT.dialog.applying : TEXT.dialog.apply}
                        </button>
                    </div>
                </DialogContent>
            </Dialog>
        </section>
    )
}
