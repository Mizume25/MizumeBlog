/**
 * @fileoverview Diálogo de destacados del taller: copia de trabajo, Aplicar cambios y Resetear
 */

import type { FeaturedPost, FeaturedSummary } from "@/types/custom/workshop-types";
import { handleRequest } from "@/types/request";
import { router } from "@inertiajs/react";
import { useState } from "react";
import { toast } from "sonner";

/** Tras aplicar: la lista, el contador, la tabla de posts (su marca) y el aviso */
const ONLY = ["featuredPosts", "featured", "paginated", "flash"]

const pinnedIds = (posts: FeaturedPost[]) => posts.filter((p) => p.featured_at !== null).map((p) => p.id).sort((a, b) => a - b)

/** Huella de la lista del servidor (posts y cuáles están destacados) */
const signature = (posts: FeaturedPost[] | undefined) => posts ? `${posts.map((p) => p.id).join(",")}|${pinnedIds(posts).join(",")}` : null

/**
 * - Fijar y quitar solo cambia la copia local: la única petición que guarda es onApply, con la selección completa.
 * - Se puede superar el límite mientras se edita (p. ej. para cambiar uno por otro); lo que no se puede es aplicar.
 * - Si el servidor lo rechaza no cambia nada allí y aquí se conserva la selección, para corregirla.
 * - Cerrar el diálogo no pierde los cambios: solo se pide la lista de nuevo si no hay nada pendiente.
 */
export default function useFeaturedPosts(summary: FeaturedSummary, posts: FeaturedPost[] | undefined) {
    const [open, setOpen] = useState(false)
    const [loading, setLoading] = useState(false)
    const [processing, setProcessing] = useState(false)

    /** Copia de trabajo: se rehace solo si cambia lo guardado en el servidor */
    const [list, setLocal] = useState<FeaturedPost[]>(posts ?? [])
    const [seen, setSeen] = useState(signature(posts))
    const current = signature(posts)
    if (current !== seen) {
        setSeen(current)
        setLocal(posts ?? [])
    }

    const ids = pinnedIds(list)
    const saved = pinnedIds(posts ?? [])
    const dirty = ids.join(",") !== saved.join(",")

    const isOver = ids.length > summary.quota

    const canApply = dirty && !isOver && !processing

    const onOpenChange = (next: boolean) => {
        setOpen(next)
        if (next && !dirty) {
            router.reload({ only: ["featuredPosts", "featured"], onStart: () => setLoading(true), onFinish: () => setLoading(false) })
        }
    }

    /** PinnedList → onItemsChange. Mientras se guarda no se edita */
    const setList = (next: FeaturedPost[]) => {
        if (!processing) setLocal(next)
    }

    const onReset = () => setLocal(posts ?? [])

    const onApply = () => {
        if (!canApply) return

        handleRequest("update", route("panel.posts.featured.update"), { posts: ids }, {
            only: ONLY,
            preserveState: true,
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
            onError: (errors) => toast.error(Object.values(errors)[0]),
        })
    }

    return { open, onOpenChange, loading, processing, list, setList, selected: ids.length, dirty, isOver, canApply, onReset, onApply }
}
