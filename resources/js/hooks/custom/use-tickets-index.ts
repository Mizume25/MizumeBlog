/**
 * @fileoverview Lógica reactiva de la lista de tickets del backoffice (misma forma que use-reports-index)
 */

import { TicketTab } from "@/constants/tickets-constants";
import { TicketFilter } from "@/types/custom/tickets-types";
import { router } from "@inertiajs/react";
import { useState } from "react";

/** Solo se recarga la lista: las insignias del layout (counts) no cambian al filtrar */
const VISIT = { only: ["paginated", "filters"], preserveState: true, preserveScroll: true, replace: true }

/** Valores del formulario: "" = sin filtrar */
interface TicketFormFilters {
    search: string,
    status: TicketTab,
    type: string,
    action: string,
    source: string,
    flagged: boolean,
    from: string,
    to: string,
}

const EMPTY: TicketFormFilters = { search: "", status: "pending", type: "", action: "", source: "", flagged: false, from: "", to: "" }

function useTicketsIndex(filters: TicketFilter) {

    const [values, setValues] = useState<TicketFormFilters>({
        search: filters.search ?? EMPTY.search,
        status: filters.status ?? EMPTY.status,
        type: filters.type ?? EMPTY.type,
        action: filters.action ?? EMPTY.action,
        source: filters.source ?? EMPTY.source,
        // Llega de la URL como texto: "1"
        flagged: filters.flagged === true || filters.flagged === "1",
        from: filters.from ?? EMPTY.from,
        to: filters.to ?? EMPTY.to,
    })

    /** Cambiar un filtro no pide nada al servidor: solo al pulsar Aplicar */
    const setValue = <K extends keyof TicketFormFilters>(key: K, value: TicketFormFilters[K]) =>
        setValues((v) => ({ ...v, [key]: value }))

    const onFilter = () => {
        router.get(route("panel.backoffice.tickets"), {
            search: values.search.trim() || undefined,
            status: values.status === "pending" ? undefined : values.status,
            type: values.type || undefined,
            action: values.action || undefined,
            source: values.source || undefined,
            flagged: values.flagged ? 1 : undefined,
            from: values.from || undefined,
            to: values.to || undefined,
        }, VISIT);
    }

    const onReset = () => {
        setValues(EMPTY)
        router.get(route("panel.backoffice.tickets"), {}, VISIT);
    }

    return { values, setValue, onFilter, onReset }
}

export default useTicketsIndex
