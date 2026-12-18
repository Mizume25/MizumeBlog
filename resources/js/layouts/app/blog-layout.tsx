import { ReactNode } from 'react';
import {
    BlogSidebar
} from '@/layouts/app'
import { Route } from '@/types';
import { CookieBanner } from '@/components/cookie-banner';
import { LangSwitchOverlay } from '@/components/lang-switch-overlay';

/**
 * Props de Layout
 */
export interface LayoutProps {
    children?: ReactNode,
    routes: Route[],
}

function BlogLayout({ children , routes }: LayoutProps) {
    return (
        <>
            {/* Propio y traducido; «Configurar cookies» del pie lo vuelve a abrir (lib/analytics) */}
            <CookieBanner />
            <LangSwitchOverlay />
            <BlogSidebar routes={routes}>
                {children}
            </ BlogSidebar>
        </>
    );
}

export default BlogLayout;
