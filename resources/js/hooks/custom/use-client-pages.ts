/**
 * @fileoverview Paginación en el cliente de una lista que ya está entera en memoria (sin peticiones).
 * La usa el filtro de etiquetas del índice de obras: de 6 en 6 con flechas.
 */

import { useState } from "react"

/**
 * - `visible`: los elementos de la página actual.
 * - `page` (desde 0) y `last` (número de páginas, mínimo 1).
 * - `prev` / `next`: cambian de página sin salirse de los extremos.
 *
 * `resetKey`: cuando cambia (otra página de obras trae otras etiquetas), se vuelve a la primera página.
 * Si la lista solo se acorta (se marca una etiqueta), se queda en la misma página, o en la última si ya no existe.
 */
export default function useClientPages<T>(items: readonly T[], size: number, resetKey: unknown) {
    const [state, setState] = useState({ key: resetKey, page: 0 })

    const last = Math.max(1, Math.ceil(items.length / size))
    // Sin efectos: la página se deriva de la clave y se ajusta al tamaño actual de la lista
    const page = state.key === resetKey ? Math.min(state.page, last - 1) : 0

    const go = (to: number) => setState({ key: resetKey, page: Math.min(Math.max(to, 0), last - 1) })

    return {
        visible: items.slice(page * size, page * size + size),
        page,
        last,
        prev: () => go(page - 1),
        next: () => go(page + 1),
    }
}
