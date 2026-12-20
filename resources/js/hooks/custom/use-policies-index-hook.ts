/**
 * @fileoverview Filtrado y orden de policies/index
 */

import { dateTime, ORDER_DEFAULT, sortByOrder, ValueOrder } from "@/lib/order";
import { useLangStore } from "@/store/lang-store";
import { PolicyAudience } from "@/types/definitions";
import { PolicyFilter, PolicyListItem } from "@/types/custom/policies-index-types";
import type { RequestPayload } from "@inertiajs/core";
import { router } from "@inertiajs/react";
import { useMemo, useState } from "react";

export function usePoliciesIndex(policies: PolicyListItem[], filters: PolicyFilter) {

    const lang = useLangStore((l) => l.lang);

    const [search, setSearch] = useState(filters.search ?? "");

    /** "" = todas */
    const [audience, setAudience] = useState<PolicyAudience | "">(filters.audience ?? "");

    const [orderBy, setOrderBy] = useState<ValueOrder>(ORDER_DEFAULT);

    const [orderRevert, setOrderRevert] = useState(false);

    // La búsqueda va al servidor (pagina); el orden se aplica sobre la página actual
    const visit = (query: RequestPayload) => router.get(route("policies.index"), query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });

    const Policies = useMemo(() => sortByOrder(policies, orderBy, {
        date: (p) => dateTime(p.publish_date),
        alpha: (p) => p.title,
    }, lang, orderRevert), [policies, orderBy, orderRevert, lang]);

    const onFilter = () => visit({ search: search.trim() || undefined, audience: audience || undefined });

    const onReset = () => {
        setSearch("");
        setAudience("");
        setOrderBy(ORDER_DEFAULT);
        setOrderRevert(false);
        visit({});
    };

    return {
        search,
        setSearch,
        audience,
        setAudience,
        orderBy,
        setOrderBy,
        setOrderRevert,
        onFilter,
        onReset,
        Policies,
    };
}
