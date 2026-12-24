/**
 * @fileoverview Textos es/en y enlaces de credits/index
 */
import { BookOpen, Cloud, Database, Gamepad2, KeyRound, LucideIcon, Sparkles, Tv } from "lucide-react"

export type CreditId = "hardcover" | "anilist" | "vndb" | "animateUi" | "google" | "cloudflare" | "aws"

interface CreditSource {
    id: CreditId
    name: string
    url: string
    /** Icono genérico, no el logo de la marca: aquí solo se citan (AniList no se usa con su logo) */
    icon: LucideIcon
}

export const CREDITS: CreditSource[] = [
    { id: "hardcover", name: "Hardcover", url: "https://hardcover.app", icon: BookOpen },
    { id: "anilist", name: "AniList", url: "https://anilist.co", icon: Tv },
    { id: "vndb", name: "VNDB", url: "https://vndb.org", icon: Gamepad2 },
    { id: "animateUi", name: "Animate UI", url: "https://animate-ui.com", icon: Sparkles },
    { id: "google", name: "Google", url: "https://developers.google.com", icon: KeyRound },
    { id: "cloudflare", name: "Cloudflare", url: "https://www.cloudflare.com", icon: Cloud },
    { id: "aws", name: "Amazon Web Services", url: "https://aws.amazon.com/sdk-for-php/", icon: Database },
]

const es = {
    breadcrumb: "Créditos",
    title: "Créditos y menciones",
    intro: "MizumeBlog se ha construido con la ayuda de estos proyectos y servicios. Gracias a quienes los hacen posibles.",
    notice: {
        title: "Esto no es un patrocinio",
        text: "Esta página solo cuenta cómo se ha construido MizumeBlog. Ninguno de estos proyectos o servicios nos patrocina, colabora con nosotros ni nos respalda. Sus nombres y marcas pertenecen a sus titulares.",
        link: "Cómo usamos los servicios externos",
        licenses: "Licencias del código que usa la web",
    },
    visit: "Visitar",
    newTab: "(se abre en otra pestaña)",
    items: {
        hardcover: { role: "Datos de libros", text: "Catálogo que consultan los editores para crear fichas de libros." },
        anilist: { role: "Datos de anime y manga", text: "Base de datos para las fichas de anime, manga y novelas ligeras, y origen de sus portadas." },
        vndb: { role: "Datos de novelas visuales", text: "Base de datos para las fichas de novelas visuales, disponible bajo la Open Database License." },
        animateUi: { role: "Interfaz", text: "Librería de componentes animados: botones, menús, diálogos y la barra lateral." },
        google: { role: "Acceso, copias y estadísticas", text: "Inicio de sesión, copias en Google Drive para editores y Google Analytics, si lo aceptas." },
        cloudflare: { role: "Correo", text: "Reenvía a nuestro buzón los mensajes que llegan al correo de contacto." },
        aws: { role: "Herramientas de desarrollo", text: "Su SDK para PHP es una de las librerías incluidas en el proyecto." },
    } as Record<CreditId, { role: string; text: string }>,
}

const en: typeof es = {
    breadcrumb: "Credits",
    title: "Credits and mentions",
    intro: "MizumeBlog was built with the help of these projects and services. Thank you to everyone who makes them possible.",
    notice: {
        title: "This is not a sponsorship",
        text: "This page only explains how MizumeBlog was built. None of these projects or services sponsors, partners with or endorses us. Their names and trademarks belong to their owners.",
        link: "How we use external services",
        licenses: "Licences of the code used by the site",
    },
    visit: "Visit",
    newTab: "(opens in a new tab)",
    items: {
        hardcover: { role: "Book data", text: "Catalogue our editors consult to create book entries." },
        anilist: { role: "Anime and manga data", text: "Database for anime, manga and light novel entries, and the source of their covers." },
        vndb: { role: "Visual novel data", text: "Database for visual novel entries, made available under the Open Database License." },
        animateUi: { role: "Interface", text: "Library of animated components: buttons, menus, dialogs and the sidebar." },
        google: { role: "Sign-in, backups and statistics", text: "Sign-in, Google Drive backups for editors and Google Analytics, if you accept it." },
        cloudflare: { role: "Email", text: "Forwards messages sent to our contact address to our mailbox." },
        aws: { role: "Development tools", text: "Its SDK for PHP is one of the libraries included in the project." },
    },
}

export const DATA_CREDITS_INDEX = { es, en }
export type DATA_CREDITS_INDEX_TYPE = typeof es
