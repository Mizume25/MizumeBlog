import { WorkRecord } from "@/types/definitions";
import { useEffect, useMemo, useState } from "react";
import { AdultFilter, CategorySelect, MEDIUM_VALUES_TYPE, WorkFilters } from "@/types/custom/work-index-types"
import { DATA_WORK_INDEX_TYPE } from "@/constants/work-index-constants";
import { router } from "@inertiajs/react";
import type { RequestPayload } from "@inertiajs/core";
import { dateTime, ORDER_DEFAULT, sortByOrder, ValueOrder } from "@/lib/order";
import { useLangStore } from "@/store/lang-store";




/**
 * Opciones para reutilizar el filtrado fuera de works.index (p. ej. el selector de obra de Crear Post)
 */
export interface WorkIndexOptions {
    /** Ruta a la que se envían los filtros. Por defecto works.index */
    url?: string
    /** Props que se recargan (partial reload). Sin valor: se recarga toda la página */
    only?: string[]
    /** Obra seleccionada al montar. Sin valor: la primera de la lista y se reajusta al filtrar */
    initialSelect?: WorkRecord | null
}

/**
 * Hook de funcio Principal del hook
 */
export function useWorkIndex(works: WorkRecord[], DATA: DATA_WORK_INDEX_TYPE, filters: WorkFilters, options: WorkIndexOptions = {}) {

    const url = options.url ?? route('works.index');

    const visit = (query: RequestPayload) => router.get(url, query, {
        only: options.only,
        preserveState: true,
        preserveScroll: true,
        replace: true
    });


    const [category, setCategory] = useState<CategorySelect>((filters.category ?? DATA.values.category) as CategorySelect)

    const [medium, setMedium] = useState<MEDIUM_VALUES_TYPE>(filters.medium ?? "todos");

    const [search, setSearch] = useState(filters.search ?? "");



    /** Opciones de medium disponibles según la categoría */
    const getMediumOptions = (c: CategorySelect) =>
        c === "literatura" ? DATA.LITERATURA_VALUES
            : c === "animemanga" ? DATA.ANIMEMANGA_VALUES
                : DATA.SELECT_VALUES;

    const mediumOptions = getMediumOptions(category);

    const [selectTags, setSelectTags] = useState<number[]>(filters.tags?.map(Number) ?? DATA.values.tags);

    // Serie o universo. La URL lo trae como texto
    const [seriesId, setSeriesId] = useState<number | null>(filters.series ? Number(filters.series) : null);

    // Filtro para adultos: solo lo ve quien puede verlas (el servidor lo ignora a los demás)
    const [adult, setAdult] = useState<AdultFilter>(filters.adult ?? "all");

    const [orderBy, setOrderBy] = useState<ValueOrder>(ORDER_DEFAULT);

    const lang = useLangStore((l) => l.lang);

    const [orderRevert, setOrderRevert] = useState(false);


    const onFilter = () => {
        const query = {
            search: search.trim() || undefined,
            category: category === "todos" ? undefined : category,
            medium: medium === "todos" ? undefined : medium,
            tags: selectTags,
            series: seriesId ?? undefined,
            adult: adult === "all" ? undefined : adult,
        }

        visit(query);
    }

    const onTag = (id: number, checked: boolean) => {
        setSelectTags((prev) =>
            checked ? [...prev, id] : prev.filter((t) => t !== id)
        );
    }



    // Si el medium elegido no pertenece a la nueva categoría, se vuelve a "todos"
    const onCategory = (c: CategorySelect) => {
        setCategory(c);
        if (!getMediumOptions(c).includes(medium)) setMedium("todos");
    }


    const Works = useMemo(() => sortByOrder(works, orderBy, {
        date: (w) => dateTime(w.publish_date),
        alpha: (w) => w.title,
    }, lang, orderRevert), [orderBy, orderRevert, works, lang])


    // Con initialSelect (selector) no se elige ninguna sola y la elegida se conserva aunque se filtre o pagine
    const autoSelect = options.initialSelect === undefined;

    const [selectWork, setSelectWork] = useState<WorkRecord | null>(
        autoSelect ? Works[0] ?? null : options.initialSelect ?? null
    );

    // Al filtrar o paginar: mantiene la obra si sigue en la lista, si no pasa a la primera (o null sin resultados)
    useEffect(() => {
        if (!autoSelect) return;
        setSelectWork((prev) => Works.find((w) => w.id === prev?.id) ?? Works[0] ?? null);
    }, [Works, autoSelect]);

    const onWork = (id: number) => {
        const work = Works.find((w) => w.id === id);
        if(work === undefined) return;
        setSelectWork(work)

    }



    const onReset = () => {
        setCategory(DATA.values.category as CategorySelect)
        setMedium("todos");
        setSearch("");
        setSeriesId(null);
        setAdult("all");
        setSelectTags(DATA.values.tags);
        setOrderBy(ORDER_DEFAULT);
        setOrderRevert(false);


        visit({});

    }

    return {
        Works,
        medium,
        setMedium,
        mediumOptions,
        category,
        setCategory,
        onCategory,
        onFilter,
        onReset,
        selectTags,
        setSelectTags,
        onTag,
        seriesId,
        setSeriesId,
        adult,
        setAdult,
        orderBy,
        setOrderBy,
        orderRevert,
        setOrderRevert,
        search,
        setSearch,
        selectWork,
        setSelectWork,
        onWork
    }


}
