/**
 * @fileoverview Buscador de la pestaña Series del taller: solo busca al pulsar «Aplicar»
 */

import { router } from "@inertiajs/react"
import { FormEvent, useState } from "react"

const ONLY = ["paginated", "filters", "flash"]

export default function useWorkshopSeries(initial: string) {
    const [search, setSearch] = useState(initial)

    const visit = (term: string) => router.get(
        route("panel.workshop.series"),
        term ? { search: term } : {},
        { only: ONLY, preserveState: true, preserveScroll: true },
    )

    const onApply = (event: FormEvent) => {
        event.preventDefault()
        visit(search.trim())
    }

    const onReset = () => {
        setSearch("")
        if (initial) visit("")
    }

    return { search, setSearch, onApply, onReset }
}
