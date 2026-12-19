/**
 * @fileoverview Layout persistente del backoffice (solo administradores).
 *
 * Igual que WorkShopLayout: las páginas panel/backoffice/{admin,tickets,reports,claims,requests,accessibility,policies} lo declaran
 * con `Page.layout = BackofficeLayout`. Inertia lo mantiene montado mientras se navega entre ellas:
 * la cabecera de pestañas y su indicador no se reinician; solo cambia {children}.
 *
 * Inertia le pasa las mismas props que a la página (BackofficeContextProps): de ahí salen
 * los `counts` de las insignias.
 */

import { PropsWithChildren, useEffect } from 'react';
import { router, usePage } from '@inertiajs/react';
import { motion, useReducedMotion } from 'motion/react';

import { BlogLayout } from '@/layouts/app';
import { DATA_BACKOFFICE } from '@/constants/backoffice-constants';
import { BackofficeHeader } from '@/core/desktop/backoffice-components';
import { useLangStore } from '@/store/lang-store';
import { Route } from '@/types';
import { BackofficeContextProps, BackofficeTab } from '@/types/custom/backoffice-types';

/* ───────────────────────────── Pestañas ───────────────────────────── */

/** Página de Inertia → pestaña activa */
const COMPONENT_TAB: Record<string, BackofficeTab> = {
    'panel/backoffice/admin': 'admin',
    'panel/backoffice/tickets': 'tickets',
    'panel/backoffice/tickets/show': 'tickets',
    'panel/backoffice/reports': 'reports',
    'panel/backoffice/reports/show': 'reports',
    'panel/backoffice/claims': 'claims',
    'panel/backoffice/claims/show': 'claims',
    'panel/backoffice/requests': 'requests',
    'panel/backoffice/accessibility': 'accessibility',
    'panel/backoffice/policies': 'policies',
};

/** Pestaña → ruta de Laravel */
const TAB_ROUTE: Record<BackofficeTab, string> = {
    admin: 'panel.backoffice',
    tickets: 'panel.backoffice.tickets',
    reports: 'panel.backoffice.reports',
    claims: 'panel.backoffice.claims',
    requests: 'panel.backoffice.requests',
    accessibility: 'panel.backoffice.accessibility',
    policies: 'panel.backoffice.policies',
};

/* ───────────────────────────── Layout ───────────────────────────── */

export default function BackofficeLayout({ children, counts }: PropsWithChildren<BackofficeContextProps>) {

    const lang = useLangStore((l) => l.lang);

    const { component } = usePage();

    const reduce = useReducedMotion();

    const DATA = DATA_BACKOFFICE[lang];

    const active = COMPONENT_TAB[component] ?? 'admin';

    const onTab = (tab: BackofficeTab) => {
        if (tab !== active) router.visit(route(TAB_ROUTE[tab]), { preserveScroll: true });
    };

    /**
     * Prefetch de las otras pestañas: cambiar de pestaña sale de caché (sin petición).
     * Durante 30 s se sirve tal cual; hasta 1 min se sirve y se revalida en segundo plano.
     */
    useEffect(() => {
        (Object.keys(TAB_ROUTE) as BackofficeTab[])
            .filter((tab) => tab !== active)
            .forEach((tab) => router.prefetch(
                route(TAB_ROUTE[tab]),
                { method: 'get' },
                { cacheFor: ['30s', '1m'] },
            ));
    }, [active]);

    const routes: Route[] = [
        { label: DATA.root, url: route(TAB_ROUTE.admin) },
        ...(active !== 'admin' ? [{ label: DATA.TAB_LABELS[active], url: route(TAB_ROUTE[active]) }] : []),
    ];

    return (
        <BlogLayout routes={routes}>
            <BackofficeHeader labels={DATA.TAB_LABELS} value={active} onChange={onTab} counts={counts} />

            {/* Entrada suave de cada vista; el layout (y su estado) no se toca */}
            <motion.div
                key={component}
                className="w-full"
                initial={reduce ? false : { opacity: 0, y: 12 }}
                animate={{ opacity: 1, y: 0 }}
                transition={{ duration: 0.3, ease: [0.22, 1, 0.36, 1] }}
            >
                {children}
            </motion.div>
        </BlogLayout>
    );
}
