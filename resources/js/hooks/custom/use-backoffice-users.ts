/**
 * @fileoverview Lógica reactiva de la tabla de usuarios del backoffice (misma forma que use-workshoppost)
 */

import { BackofficeUserTab } from "@/constants/backoffice-constants";
import { BackofficeUserFilter } from "@/types/custom/backoffice-types";
import { router } from "@inertiajs/react";
import { useState } from "react";

/** Solo se recargan los usuarios: la curación de la home (works) conserva su estado */
const ONLY = ["users", "userFilter"]

function useBackofficeUsers(filter: BackofficeUserFilter) {

    /** string siempre: el <input value> no acepta null y filter puede llegar como {} */
    const [search, setSearch] = useState<string>(filter.search ?? "")

    /** Se inicializa desde el backend para que la pestaña no vuelva a "all" tras recargar */
    const [roleTab, setRoleTab] = useState<BackofficeUserTab>(filter.role ?? "all")

    /** Filtro en servidor: nombre / email (?search=) y rol (?role=). undefined = no se envía */
    const onFilter = () => {
        router.get(route("panel.backoffice"), {
            search: search.trim() || undefined,
            role: roleTab === "all" ? undefined : roleTab,
        }, {
            only: ONLY,
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }

    const onReset = () => {
        setRoleTab("all")
        setSearch("")
        router.get(route("panel.backoffice"), {}, {
            only: ONLY,
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }

    return {
        search,
        setSearch,
        onFilter,
        roleTab,
        setRoleTab,
        onReset,
    }
}

export default useBackofficeUsers
