/**
 * @fileoverview Envío del formulario de post (crear y editar), con su gestor de imágenes
 */

import { PostFormHandler } from "@/core/forms/post-form";
import { isChanged, toPayload } from "@/services/PostImagesService";
import { GalleryItem } from "@/types/custom/post-gallery-types";
import { PostOutput } from "@/types/custom/post-types";
import { handleRequest } from "@/types/request";
import type { FormDataConvertible } from "@inertiajs/core";
import { useCallback, useRef, useState } from "react";

/**
 * Lo que recibe StorePost / UpdatePost.
 * - images[i][…]: la galería final, en el orden del gestor (PostGalleryService).
 * - publish_date vacía → null: borrador (en editar, quitar la fecha también se envía).
 */
const toRequest = (data: PostOutput) => ({
    title: data.title,
    description: data.description,
    publish_date: data.publish_date ?? null,
    content: data.content ?? null,
    content_locale: data.content_locale,
    work_id: data.work_id,
    author_id: data.author_id,
    images: toPayload(data.images),
    ...(data.audience ? { audience: data.audience } : {}),
    ...(data.accept_terms ? { accept_terms: data.accept_terms } : {}),
})

interface PostFormRequest {
    /** Edición: id del post y su galería inicial (para no tocarla si no cambia) */
    post?: { id: number, initialImages: GalleryItem[] }
    /** Crear: a dónde se envía (por defecto, un artículo: panel.posts.store) */
    storeUrl?: string
    /** Tras guardar (editar): la página vuelve a montar el formulario con la galería nueva */
    onSaved?: () => void
}

/**
 * Conecta PostForm con el servidor:
 * - `formRef`: acciones del formulario (errores del servidor por campo).
 * - `processing`: petición en curso; deshabilita el botón de enviar.
 * - `handleSubmit`: crear (POST panel.posts.store o `storeUrl`) o editar (PUT panel.posts.update).
 *
 * Siempre multipart (archivos: .md e imágenes) y con índices (images[0][file]): con el formato
 * por defecto de Inertia (images[][file]) PHP separaría cada campo en una imagen distinta.
 */
export default function usePostForm({ post, storeUrl, onSaved }: PostFormRequest = {}) {
    const formRef = useRef<PostFormHandler>(null);
    const [processing, setProcessing] = useState(false);

    const handleSubmit = useCallback((data: PostOutput) => {
        // Evita un segundo envío si el primero sigue en curso
        if (processing) return;

        const payload: Record<string, unknown> = toRequest(data)

        if (post) {
            // Sin cambios en el gestor, la galería no se toca (una imagen subida desde el editor se conserva)
            payload.sync_gallery = isChanged(data.images, post.initialImages)
            // Solo se desvinculan las imágenes que el formulario conocía
            payload.gallery_known = post.initialImages.flatMap((item) => item.id ?? [])
        }

        handleRequest(post ? 'update' : 'store', post ? route('panel.posts.update', post.id) : storeUrl ?? route('panel.posts.store'),
            payload as Record<string, FormDataConvertible>, {
            forceFormData: true,
            queryStringArrayFormat: 'indices',
            // Con errores, el foco va al primer campo (setServerErrors); crear redirige a editar
            preserveScroll: true,
            onStart: () => setProcessing(true),
            // 422 del FormRequest: cada mensaje va a su campo (los de images.N.* van al gestor)
            onError: (errors) => formRef.current?.setServerErrors(errors),
            onSuccess: () => onSaved?.(),
            // Éxito, error o cancelación: siempre se libera el botón
            onFinish: () => setProcessing(false),
        });
    }, [processing, post, storeUrl, onSaved]);

    return {
        formRef,
        processing,
        handleSubmit,
    }
}
