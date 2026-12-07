/**
 * @fileoverview Envío de los formularios de manage de Tag (crear, editar y borrar)
 */

import { TagFormHandler } from "@/core/desktop/manage-components";
import { confirmDelete, CreateTagOutput } from "@/types";
import { handleRequest } from "@/types/request";
import type { VisitOptions } from "@inertiajs/core";
import { useCallback, useRef, useState } from "react";

/**
 * Conecta los formularios de la página manage con el servidor:
 * - `createRef` / `editRef`: acciones de cada formulario (reset y errores del servidor).
 * - `processing`: petición en curso; deshabilita los botones (evita doble envío).
 * - `handleCreate`: POST a `panel.tags.store`; si va bien, limpia el formulario.
 * - `handleUpdate`: PUT (spoof `_method`) a `panel.tags.update`.
 * - `handleDelete`: DELETE (spoof `_method`) a `panel.tags.destroy`, tras confirmar con `confirmDelete`.
 *
 * Todo vuelve a la misma página (back()): `preserveState` mantiene la pestaña abierta
 * y `preserveScroll` la posición.
 *
 * @param tagId Id del tag seleccionado (route model binding de `{tag}`); null si no hay
 */
export default function useTagManage(tagId: number | null) {
    const createRef = useRef<TagFormHandler>(null);
    const editRef = useRef<TagFormHandler>(null);
    const [processing, setProcessing] = useState(false);

    /** Opciones comunes: estado de carga y misma página */
    const visit = useCallback((options: Partial<VisitOptions> = {}): Partial<VisitOptions> => ({
        preserveState: true,
        preserveScroll: true,
        onStart: () => setProcessing(true),
        // Éxito, error o cancelación: siempre se liberan los botones
        onFinish: () => setProcessing(false),
        ...options,
    }), []);

    const handleCreate = useCallback((data: CreateTagOutput) => {
        if (processing) return;

        handleRequest('store', route('panel.tags.store'), data, visit({
            // 422 del FormRequest: cada mensaje va a su campo
            onError: (errors) => createRef.current?.setServerErrors(errors),
            onSuccess: () => createRef.current?.resetForm(),
        }));
    }, [processing, visit]);

    const handleUpdate = useCallback((data: CreateTagOutput) => {
        if (processing || tagId === null) return;

        handleRequest('update', route('panel.tags.update', tagId), data, visit({
            onError: (errors) => editRef.current?.setServerErrors(errors),
            // En edición no se resetea: el formulario ya muestra los valores guardados
        }));
    }, [processing, tagId, visit]);

    /**
     * @param title Título del aviso de confirmación (idioma activo)
     * @param text Texto del aviso de confirmación (idioma activo)
     */
    const handleDelete = useCallback((title: string, text: string) => {
        if (processing || tagId === null) return;

        // Sin datos: el tag va en la URL. Al volver, useManage selecciona el primero de la página
        confirmDelete(title, text, () =>
            handleRequest('destroy', route('panel.tags.destroy', tagId), {}, visit())
        );
    }, [processing, tagId, visit]);

    return {
        createRef,
        editRef,
        processing,
        handleCreate,
        handleUpdate,
        handleDelete,
    }
}
