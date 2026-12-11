/**
 * @fileoverview Lógica reactiva de la lista de reportes del backoffice (misma forma que use-claims-index)
 */

import { ReportReasonType, ReportTab } from "@/constants/reports-constants";
import { ReportFilter } from "@/types/custom/reports-types";
import { router } from "@inertiajs/react";
import { useState } from "react";

/** Solo se recarga la lista: las insignias del layout (counts) no cambian al filtrar */
const VISIT = { only: ["paginated", "filters"], preserveState: true, preserveScroll: true, replace: true }

function useReportsIndex(filters: ReportFilter) {

    const [search, setSearch] = useState<string>(filters.search ?? "")

    const [statusTab, setStatusTab] = useState<ReportTab>(filters.status ?? "all")

    /** "" = todos los motivos */
    const [reason, setReason] = useState<ReportReasonType | "">(filters.reason ?? "")

    /**
     * Filtro en servidor: ?search=, ?status=, ?reason=. undefined = no se envía.
     * Pestaña y motivo solo se eligen: se filtra al pulsar Aplicar (igual que la tabla de usuarios)
     */
    const onFilter = () => {
        router.get(route("panel.backoffice.reports"), {
            search: search.trim() || undefined,
            status: statusTab === "all" ? undefined : statusTab,
            reason: reason || undefined,
        }, VISIT);
    }

    const onReset = () => {
        setStatusTab("all")
        setReason("")
        setSearch("")
        router.get(route("panel.backoffice.reports"), {}, VISIT);
    }

    return { search, setSearch, statusTab, onTab: setStatusTab, reason, onReason: setReason, onFilter, onReset }
}

export default useReportsIndex
