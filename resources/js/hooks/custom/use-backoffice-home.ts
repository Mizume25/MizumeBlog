/**
 * @fileoverview Curación de la home (panel/backoffice/admin): lista de trabajo, guardar, resetear y automático
 */

import { PinnedWork } from "@/components/pinedlist"
import { HomeSchedule } from "@/types/custom/backoffice-types"
import { router } from "@inertiajs/react"
import { useEffect, useMemo, useState } from "react"

export const isOnHome = (w: PinnedWork) => w.home_at !== null

export const byHomeOrder = (a: PinnedWork, b: PinnedWork) => (a.home_order ?? Infinity) - (b.home_order ?? Infinity)

/** Huella de la home: ids de los destacados en su orden. Si cambia, hay cambios sin guardar */
const homeSignature = (works: PinnedWork[]) => works.filter(isOnHome).sort(byHomeOrder).map((w) => w.id).join(",")

/** Tras guardar o cambiar de modo solo se recarga la curación (la tabla de usuarios no) */
const ONLY = ["works", "homeSchedule", "counts", "flash"]

function useBackofficeHome(works: PinnedWork[], schedule: HomeSchedule) {

    /**
     * Estado inicial: las obras tal como llegaron del servidor. Resetear vuelve aquí.
     * Al guardar, el servidor envía las nuevas y este estado pasa a ser el guardado.
     */
    const initial = useMemo(() => structuredClone(works), [works])

    /** Estado temporal: lo que el usuario va cambiando hasta guardar */
    const [list, setList] = useState<PinnedWork[]>(initial)
    useEffect(() => setList(initial), [initial])

    const [saving, setSaving] = useState(false)
    const [toggling, setToggling] = useState(false)

    /** En automático la home la gestiona el sistema: no se toca a mano */
    const locked = schedule.booted

    const dirty = !locked && homeSignature(list) !== homeSignature(initial)

    /** Los no destacados conservan el orden de carga (por título) */
    const baseIndex = useMemo(() => new Map(initial.map((w, i) => [w.id, i])), [initial])

    const onReset = () => setList(initial)

    /** Guarda los destacados en su orden (ids) */
    const onSave = () => {
        if (!dirty) return
        router.put(route("panel.backoffice.home-works.update"), {
            works: list.filter(isOnHome).sort(byHomeOrder).map((w) => w.id),
        }, {
            only: ONLY,
            preserveScroll: true,
            onStart: () => setSaving(true),
            onFinish: () => setSaving(false),
        })
    }

    /**
     * Enciende / apaga el modo automático (ScheduleController).
     * Al encenderlo se descartan los cambios sin guardar: el sistema elige y la home se recarga.
     */
    const onAutomatic = () => {
        router.put(route("panel.backoffice.schedule.home-works"), {}, {
            only: ONLY,
            preserveScroll: true,
            onStart: () => setToggling(true),
            onFinish: () => setToggling(false),
        })
    }

    return { list, setList, dirty, locked, saving, toggling, baseIndex, onReset, onSave, onAutomatic }
}

export default useBackofficeHome
