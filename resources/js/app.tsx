import '../css/app.css';

import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { ComponentType } from 'react';
import { createRoot } from 'react-dom/client';
import { route as routeFn } from 'ziggy-js';
import { initializeTheme } from './hooks/use-appearance';
import FlashHandler from './layouts/app/FlashHandler';
import { initAnalytics } from './lib/analytics';
import { initLinkedCovers } from './lib/linked-covers';
import { pageTransitionOptions } from './lib/page-transitions';
import { FlashMessage } from './types';

declare global {
    const route: typeof routeFn;
}

const appName = import.meta.env.VITE_APP_NAME || 'MizumeBlog';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent<ComponentType>(`./pages/${name}.tsx`, import.meta.glob<ComponentType>('./pages/**/*.tsx')),
    setup({ el, App, props }) {
        const root = createRoot(el);

        // FlashHandler (con su Toaster) vive fuera de las páginas: no se desmonta al navegar
        root.render(
            <>
                <App {...props} />
                <FlashHandler initialFlash={props.initialPage.props.flash as FlashMessage | undefined} />
            </>,
        );
    },
    progress: {
        color: '#4B5563',
    },
    // Animación entre páginas, para toda la web
    defaults: {
        visitOptions: pageTransitionOptions,
    },
});

// This will set light / dark mode on load...
initializeTheme();

// Portadas que se ven desde otra web: si no cargan, la tortuga
initLinkedCovers();

// Google Analytics: solo si el usuario aceptó las cookies de analítica
initAnalytics();
