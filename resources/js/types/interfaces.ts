/**
 * @fileoverview Archivos de exportacion de interfaces web
 */
import { LucideIcon } from 'lucide-react';
import { User } from './definitions';
/**
 * @interface Auth
 * Sesion Autentificada
 */
export interface Auth {
    user: User;
}

/**
 * @interface BreadcrumbItem
 * Interfaz de links
 */
export interface BreadcrumbItem {
    title: string;
    href: string;
}

/**
 * @interface NavGroup
 * Nav de Items
 */
export interface NavGroup {
    title: string;
    items: NavItem[];
}

/**
 * @interface NavItem
 * Indice de de links
 */
export interface NavItem {
    title: string;
    url: string;
    icon?: LucideIcon | null;
    isActive?: boolean;
}

export interface FlashMessage {
    success?: string | null;
    error?: string | null;
    warning?: string | null;
}

export interface Terms {
    id: number,
    title: string,
    code: string,
}

/**
 * @interface
 * Datos Compartidos
 */
export interface SharedData {
    name: string;
    /** Cita al azar (HandleInertiaRequests); null si aún no hay citas */
    quote: { quote: string; title: string; author: string } | null;
    auth: Auth;
    [key: string]: unknown;
    /** Tickets sin revisar (menú del administrador); null para los demás */
    pendingTickets: number | null;
    flash: FlashMessage;
    terms: Terms[],
    /** Si puede ver las obras para adultos y, si no, por qué (User::adultAccessOf) */
    adultAccess: AdultAccess,
}

/** allowed: las ve · guest: invitado · missing: sin fecha de nacimiento · minor: menor de 18 · disabled: función apagada */
export type AdultAccess = "allowed" | "guest" | "missing" | "minor" | "disabled"

export type Reply = Comment & {
    user: User;
};

/** Opcionalidades de backgrounds  */
export type BackgroundPositionKeyword = 'top' | 'center' | 'bottom';

export type BackgroundPositionKeywordCard =
    | 'top left'
    | 'top center'
    | 'top right'
    | 'center left'
    | 'center'
    | 'center center'
    | 'center right'
    | 'bottom left'
    | 'bottom center'
    | 'bottom right';

export const BackgroundOptions = ['top', 'center', 'bottom'];

export const BackgroundOptionsCard = [
    'top left',
    'top center',
    'top right',
    'center left',
    'center',
    'center center',
    'center right',
    'bottom left',
    'bottom center',
    'bottom right',
];

