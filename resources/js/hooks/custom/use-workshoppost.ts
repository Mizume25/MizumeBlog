/**
 * @fileoverview Logica reactiva de worpshop pestaña post
 */

import { WORKSHOP_POST_ORDER_TYPE, WORKSHOP_POST_TABS_TYPE } from "@/constants/workshop-constants";
import { WorkShopPostsFilter } from "@/types/custom/workshop-types";
import { router } from "@inertiajs/react";
import { useState } from "react";


function WorkShopPostHok(filter: WorkShopPostsFilter) {

    /** string siempre: el <input value> no acepta null y filter puede llegar como {} */
    const [search, setSearch] = useState<string>(filter.search ?? "")

    /** Se inicializa desde el backend para que la pestaña no vuelva a "all" tras recargar */
    const [postTab, setPostTab] = useState<WORKSHOP_POST_TABS_TYPE>(filter.status ?? "all");

    /** Orden de la tabla: se inicializa desde el backend para que no vuelva a "recent" tras recargar */
    const [order, setOrder] = useState<WORKSHOP_POST_ORDER_TYPE>(filter.order ?? "recent")

    /** Orden aplicado en el servidor: si el elegido es distinto, Aplicar ordena en vez de filtrar */
    const applied: WORKSHOP_POST_ORDER_TYPE = filter.order ?? "recent"

    const visit = (params: Record<string, string | undefined>) =>
        router.get(route("panel.workshop.posts"), params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });

    /** "recent" es el orden por defecto: no se envía para dejar la URL limpia */
    const orderParam = (o: WORKSHOP_POST_ORDER_TYPE) => o === "recent" ? undefined : o

    /**
     * Nada se aplica al elegirlo: búsqueda, estado y orden se envían con el botón Aplicar.
     * - Si se ha cambiado el orden: se ordena y se quita el filtrado (búsqueda y estado se limpian).
     * - Si no: se filtra por título (?search=) y estado (?status=) manteniendo el orden aplicado.
     */
    const onFilter = () => {
        if (order !== applied) {
            setSearch("")
            setPostTab("all")
            visit({ order: orderParam(order) })
            return
        }

        visit({
            search: search.trim() || undefined,
            status: postTab === "all" ? undefined : postTab,
            order: orderParam(order),
        })
    }

    const onReset = () => {
        setPostTab("all")
        setSearch("")
        setOrder("recent")
        visit({})
    }

    return {
        search,
        setSearch,
        onFilter,
        postTab,
        setPostTab,
        order,
        setOrder,
        onReset
    }
}

export default WorkShopPostHok
