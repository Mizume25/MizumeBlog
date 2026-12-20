import { PropsWithChildren } from 'react';
import { motion, useReducedMotion } from 'motion/react';

import { ENTER } from '@/lib/motion';
import { isPageTransition } from '@/lib/page-transitions';

interface PageEnterProps {
    /** Cambia con cada página (usePage().component): el contenido vuelve a entrar */
    id: string,
    className?: string,
}

/**
 * Entrada suave del contenido en los layouts que siguen montados (taller, backoffice y ficha de obra).
 * Si se llega desde otra zona de la web no hace nada: ya anima la página entera (lib/page-transitions).
 */
export const PageEnter = ({ id, className, children }: PropsWithChildren<PageEnterProps>) => {
    const reduce = useReducedMotion();

    return (
        <motion.div
            key={id}
            className={className}
            initial={reduce || isPageTransition() ? false : { opacity: 0, y: 12 }}
            animate={{ opacity: 1, y: 0 }}
            transition={ENTER}
        >
            {children}
        </motion.div>
    );
};
