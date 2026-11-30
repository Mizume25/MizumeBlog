/**
 * @fileoverview Lógica reactiva de los filtros de la mediateca
 */

import { MediaFilter, MediaTypeValue } from "@/constants/media-constants";
import { router } from "@inertiajs/react";
import { useState } from "react";

const OPTIONS = { preserveState: true, preserveScroll: true, replace: true }

/**
 * Estado de los filtros, sin decidir cómo se buscan las imágenes:
 * la página navega (useMediaLibrary) y el diálogo del editor pide JSON (usePostMediaLibrary).
 */
export function useMediaFilters(filters: Partial<MediaFilter> = {}) {

    /** Se inicializan desde el backend para conservar los filtros tras recargar */
    const [type, setType] = useState<MediaTypeValue>(filters.type ?? "all");

    /** string siempre: el <input value> no acepta null y filters puede llegar como {} */
    const [search_name, setSearchName] = useState<string>(filters.search_name ?? "");
    const [search_artist, setSearchArtist] = useState<string>(filters.search_artist ?? "");

    /** La URL devuelve el id como texto; las opciones del select usan números */
    const [work, setWork] = useState<number | null>(filters.work ? Number(filters.work) : null);

    /** Parámetros para el servidor. undefined = no se envía ("all" no existe en el enum MediaType) */
    const params: { type?: string, search_name?: string, search_artist?: string, work?: number } = {
        type: type === "all" ? undefined : type,
        search_name: search_name.trim() || undefined,
        search_artist: search_artist.trim() || undefined,
        work: work ?? undefined,
    }

    const clear = () => {
        setType("all")
        setSearchName("")
        setSearchArtist("")
        setWork(null)
    }

    return {
        fields: {
            type,
            setType,
            search_name,
            setSearchName,
            search_artist,
            setSearchArtist,
            work,
            setWork,
        },
        params,
        clear,
    }
}

/** Filtros de la página de la mediateca: cada búsqueda es una visita de Inertia */
export function useMediaLibrary(filters: MediaFilter) {

    const { fields, params, clear } = useMediaFilters(filters)

    const onFilter = () => router.get(route("panel.workshop.media"), params, OPTIONS)

    const onReset = () => {
        clear()
        router.get(route("panel.workshop.media"), {}, OPTIONS);
    }

    return {
        ...fields,
        onFilter,
        onReset,
    }
}
