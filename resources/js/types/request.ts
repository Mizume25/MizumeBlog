import type { FormDataConvertible, VisitOptions } from '@inertiajs/core';
import { router } from '@inertiajs/react';

/**
 * @fileoverview Archivo para centralizar Request de Inertia
 *
 * Todas las peticiones van por POST; `update` y `destroy` añaden `_method`
 * (PUT / DELETE) para que Laravel las enrute, también con FormData (archivos).
 *
 * Las URLs se generan con Ziggy. Las de escritura de entidades viven en el taller
 * (routes/private/entities.php, cargado dentro del grupo `panel.`):
 *   route('panel.works.store')          → POST /panel/works
 *   route('panel.works.update', slug)   → PUT  /panel/works/{work}
 */

type Method = 'store' | 'update' | 'destroy' | 'get';

const methodMap: Record<Method, string | null> = {
    store: null,
    update: 'put',
    destroy: 'delete',
    get: 'get',
};

export const handleRequest = (action: Method, url: string, data: Record<string, FormDataConvertible> | FormData = {}, options?: Partial<VisitOptions>) => {
    const spoof = methodMap[action];

    if (data instanceof FormData) {
        if (spoof) data.append('_method', spoof);
        return router.post(url, data, options);
    }

    const payload = spoof ? { ...data, _method: spoof } : data;
    return router.post(url, payload, options);
};
