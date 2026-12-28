import { router } from '@inertiajs/react';
import { type ClassValue, clsx } from 'clsx';
import { extendTailwindMerge } from 'tailwind-merge';


/** Tamaños propios de app.css (@theme). Sin esto, `text-micro` se toma por un color y se pierde al lado de otro */
const twMerge = extendTailwindMerge({
    extend: {
        theme: {
            text: ['title-page', 'title-section', 'title-block', 'micro'],
            spacing: ['control-sm', 'control', 'control-lg', 'icon-sm', 'icon', 'icon-lg', 'row', 'panel'],
            container: ['page', 'cell', 'cell-sm'],
        },
    },
});

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}


/**
 * Formato de date
 * @param iso 
 * @returns 
 */
export function formatDate(iso: string): string {
  const [year, month, day] = iso.slice(0, 10).split("-");
  return `${day}/${month}/${year}`;
}


export const CURRENT_YEAR = new Date().getFullYear();

/**
 * Fecha y hora actual (se evalúa en cada llamada)
 * @returns Date del momento
 */
export const now = (): Date => new Date();

export const PaginatedText = {
    es: { prev: 'Anterior', next: 'Siguiente', page: 'Página' },
    en: { prev: 'Previous', next: 'Next', page: 'Page' },
}

export const goBack = () => {
  if (window.history.length > 1) window.history.back();
  else router.visit(route('main'));
};
/** Orden genérico de listados (ValueOrder, orderOptions, sortByOrder...) */
export * from './order';

/** Propiedades de una ficha sin las vacías (null, texto vacío o lista vacía): no se enseña ni su etiqueta ni un guion */
export const withoutEmpty = (data: Record<string, unknown>): Record<string, unknown> =>
    Object.fromEntries(Object.entries(data).filter(([, value]) =>
        Array.isArray(value) ? value.length > 0 : value !== null && value !== undefined && value !== ''
    ))
