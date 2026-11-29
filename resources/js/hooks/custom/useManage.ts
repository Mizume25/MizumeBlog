/**
 * @fileoverview Archivo de Estado para manage de Tag
 */

import { TagFilter } from "@/pages/panel/workshop/entities/tag/manage";
import { Tag, TagEditRecord } from "@/types/definitions";
import { router } from "@inertiajs/react";
import { useState } from "react";

/**
 * Tag seleccionado y su registro de edición.
 * Solo se guarda el id: `tag` y `raw` se derivan de las props, así siguen al día
 * cuando el servidor las recarga (paginación, cambio de idioma).
 *
 * @param tags Tags de la página actual (nombre ya resuelto al idioma)
 * @param raws Los mismos tags con todas sus traducciones
 * @param filter Filtro aplicado por el servidor ({} si no hay ninguno)
 */
export default function useManage(tags: Tag[], raws: TagEditRecord[], filter: TagFilter) {

    const [selectedId, setSelectedId] = useState<number | null>(null);

    /** string siempre: el <input value> no acepta null y filter puede llegar como {} */
    const [search, setSearch] = useState<string>(filter.search ?? "");

    // Sin selección, o si el tag ya no está en la página: el primero (null si no hay)
    const tag = tags.find((t) => t.id === selectedId) ?? tags[0] ?? null;

    const raw = raws.find((r) => r.id === tag?.id) ?? null;

    const setTag = (v: Tag) => setSelectedId(v.id);

    /** Búsqueda por nombre en servidor (?search=). undefined = no se envía */
    const onFilter = () => {
        router.get(
            route("panel.tags.manage"), { search: search.trim() || undefined },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true
            }
        );
    }

    /** Vacía el buscador y vuelve a pedir todos los tags */
    const onReset = () => {
        setSearch("");

        router.get(
            route("panel.tags.manage"), {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true
            }
        );
    }

    return {
        tag,
        setTag,
        raw,
        search,
        setSearch,
        onFilter,
        onReset,
    }
}
