/**
 * @fileoverview Lógica reactiva de la lista de claims del backoffice (misma forma que use-backoffice-users)
 */

import { ClaimTab } from "@/constants/claims-constants";
import { ClaimFilter } from "@/types/custom/claims-types";
import { router } from "@inertiajs/react";
import { useState } from "react";

/** Solo se recarga la lista: las insignias del layout (counts) no cambian al filtrar */
const ONLY = ["paginated", "filters"]

const VISIT = { only: ONLY, preserveState: true, preserveScroll: true, replace: true }

function useClaimsIndex(filters: ClaimFilter) {

    /** string siempre: el <input value> no acepta null y filters puede llegar como {} */
    const [search, setSearch] = useState<string>(filters.search ?? "")

    /** Se inicializa desde el backend para que la pestaña no vuelva a "all" tras recargar */
    const [statusTab, setStatusTab] = useState<ClaimTab>(filters.status ?? "all")

    /** Filtro en servidor: nombre / email (?search=) y estado (?status=). undefined = no se envía */
    const onFilter = (tab: ClaimTab = statusTab) => {
        router.get(route("panel.backoffice.claims"), {
            search: search.trim() || undefined,
            status: tab === "all" ? undefined : tab,
        }, VISIT);
    }

    /** Cambiar de pestaña filtra al momento (con el texto de búsqueda actual) */
    const onTab = (tab: ClaimTab) => {
        setStatusTab(tab)
        onFilter(tab)
    }

    const onReset = () => {
        setStatusTab("all")
        setSearch("")
        router.get(route("panel.backoffice.claims"), {}, VISIT);
    }

    return { search, setSearch, statusTab, onTab, onFilter: () => onFilter(), onReset }
}

export default useClaimsIndex
