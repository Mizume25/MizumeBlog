/**
 * Archivo de Apis utilizadas
 *
 * El build del post y los comentarios ya no pasan por aquí: son props de Inertia
 * de las páginas works/show/* (ver WorkPostController y WorkShowLayout).
 */


/**
 * Token CSRF. La cookie XSRF-TOKEN se renueva en cada respuesta; el <meta> es solo el de la primera
 * carga y caduca al iniciar sesión sin recargar, así que solo se usa si no hay cookie.
 */
function getCsrfHeader(): Record<string, string> {
    const cookie = document.cookie.split('; ').find((c) => c.startsWith('XSRF-TOKEN='))?.slice('XSRF-TOKEN='.length);
    if (cookie) return { 'X-XSRF-TOKEN': decodeURIComponent(cookie) };

    return { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '' };
}

/** Error del servidor. En un 422, `errors` trae el primer mensaje de cada campo; `data`, la respuesta entera */
export class ApiError extends Error {
    constructor(message: string, public status: number, public errors?: Record<string, string>, public data?: Record<string, unknown>) {
        super(message);
    }
}

const firstErrors = (errors?: Record<string, string[]>) =>
    errors && Object.fromEntries(Object.entries(errors).map(([field, messages]) => [field, messages[0]]));

/** Igual que apiFetch, para respuestas que son un archivo */
export async function apiBlob(url: string, body: Record<string, unknown>): Promise<Blob> {
    const response = await fetch(url, {
        method: 'POST',
        body: JSON.stringify(body),
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', ...getCsrfHeader() },
    });

    if (!response.ok) {
        const data = await response.json().catch(() => ({}));
        throw new ApiError(data.message ?? `Error ${response.status}`, response.status, firstErrors(data.errors));
    }

    return response.blob();
}

/** Fetch Api Principal */
export async function apiFetch(url: string, options: RequestInit = {}) {
    const response = await fetch(url, {
        ...options,
        headers: {
            // Con FormData el navegador pone su propio Content-Type (multipart con boundary)
            ...(options.body instanceof FormData ? {} : { 'Content-Type': 'application/json' }),
            // Laravel responde JSON (401/422...) en vez de redirigir con HTML
            'Accept': 'application/json',
            ...getCsrfHeader(),
            ...options.headers,
        },
    });

    let data;
    try {
        data = await response.json();
    } catch {
        // 413: petición demasiado grande. La corta el servidor web antes de llegar a Laravel
        if (response.status === 413) throw new ApiError('Petición demasiado grande', 413);
        // La respuesta no es JSON (probablemente página de error HTML de Laravel)
        throw new Error(`Error ${response.status}: respuesta no válida del servidor`);
    }

    if (!response.ok) {
        throw new ApiError(data.message ?? 'Error en la petición', response.status, firstErrors(data.errors), data);
    }

    return data;
}


/**  
export const artworkApi = {
    getAvailable: (postId: number | undefined, artworkId: number | undefined) => {
        if (postId == null || artworkId == null) {
            return Promise.reject(new Error('Faltan datos para obtener las imágenes disponibles'));
        }

        return apiFetch(`/api/post/${postId}/artwork/${artworkId}`);
    },

    replaceImage: (postId: number | undefined, imageId: number | undefined, artworkImageId: number | undefined) => {
        if (postId == null || imageId == null || artworkImageId == null) {
            return Promise.reject(new Error('Faltan datos para reemplazar la imagen'));
        }

        return apiFetch(`/api/post/${postId}/replace/${imageId}`, {
            method: 'PUT',
            body: JSON.stringify({ artwork_image_id: artworkImageId }),
        });
    },

    associateImage: (postId: number | undefined, artworkImageId: number | undefined, key: string) => {
        if (postId == null || artworkImageId == null || !key.trim()) {
            return Promise.reject(new Error('Faltan datos para asociar la imagen'));
        }

        return apiFetch(`/api/post/${postId}/associate/${artworkImageId}`, {
            method: 'POST',
            body: JSON.stringify({ key }),
        });
    },

    syncWorks: (postId: number | undefined, workIds: number[]) => {
        if (postId == null) {
            return Promise.reject(new Error('Falta el id del post para sincronizar obras'));
        }

        return apiFetch(`/api/post/${postId}/symlink`, {
            method: 'PUT',
            body: JSON.stringify({ works: workIds.map((id) => ({ id })) }),
        });
    },
    getPendingKeys: (postId: number | undefined) => {
        if (postId == null) {
            return Promise.reject(new Error('Falta el id del post'));
        }
        return apiFetch(`/api/post/${postId}/pendingKeys`);
    },
    associateMultipleImages: (postId: number | undefined, payload: { key: string; artwork_image_id: number }[]) => {
        if (postId == null || payload.length === 0) {
            return Promise.reject(new Error('Faltan datos para asociar las imágenes'));
        }

        return apiFetch(`/api/post/${postId}/associate/bulk`, {
            method: 'POST',
            body: JSON.stringify({ associations: payload }),
        });
    },
};

export const configApi = {
    updateHome: (postId: number | undefined, home: string) => {
        if (postId == null) return Promise.reject(new Error('Debes elegir un post a modificar'));

        return apiFetch(`/api/post/${postId}/format/home`, {
            method: 'PUT',
            body: JSON.stringify({ home: home }),
        });
    },
    updateAccent: (postId: number | undefined, accent: string) => {
        if (postId == null) return Promise.reject(new Error('Debes elegir un post a modificar'));

        return apiFetch(`/api/post/${postId}/format/accent`, {
            method: 'PUT',
            body: JSON.stringify({ accent: accent }),
        });
    },
    updateArticle: (postId: number | undefined, article: ArticleConfig) => {
        if (postId == null) return Promise.reject(new Error('Debes elegir un post a modificar'));

        return apiFetch(`/api/post/${postId}/format/article`, {
            method: 'PUT',
            body: JSON.stringify({
                height: article.height,
                position: article.position,
            }),
        });
    },
    updateCard: (postId: number | undefined, card: string) => {
        if (postId == null) return Promise.reject(new Error('Debes elegir un post a modificar'));

        return apiFetch(`/api/post/${postId}/format/card`, {
            method: 'PUT',
            body: JSON.stringify({
                card: card,
            }),
        });
    },
};
*/