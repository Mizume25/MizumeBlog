/**
 * @fileoverview Constantes de policies (index y show)
 */

import { ORDER_TEXT, orderOptions } from "@/lib/order";

export const DATA_POLICIES_INDEX = {
    es: {
        breadcrumb: "Políticas",
        main_title: "Opciones de Filtrado",
        filter: {
            search: {
                label: "Buscador",
                placeholder: "Buscar política...",
            },
            audience: {
                label: "Dirigidas a",
                options: [{ value: "", label: "Todas" }, { value: "users", label: "Usuarios" }, { value: "editors", label: "Editores" }],
            },
            apply: "Aplicar",
            reset: "Resetear",
            orderBy: {
                title: ORDER_TEXT.es.title,
                types: orderOptions("es"),
            },
        },
        card: {
            published: "Publicada",
            by: "Por",
            noDescription: "Sin descripción",
            read: "Leer",
            audience: { users: "Para usuarios", editors: "Para editores" },
        },
        empty: "No hay políticas que coincidan con la búsqueda",
    },
    en: {
        breadcrumb: "Policies",
        main_title: "Filter Options",
        filter: {
            search: {
                label: "Search",
                placeholder: "Search policy...",
            },
            audience: {
                label: "Aimed at",
                options: [{ value: "", label: "All" }, { value: "users", label: "Users" }, { value: "editors", label: "Editors" }],
            },
            apply: "Apply",
            reset: "Reset",
            orderBy: {
                title: ORDER_TEXT.en.title,
                types: orderOptions("en"),
            },
        },
        card: {
            published: "Published",
            by: "By",
            noDescription: "No description",
            read: "Read",
            audience: { users: "For users", editors: "For editors" },
        },
        empty: "No policies match the search",
    },
}

export type DATA_POLICIES_INDEX_TYPE = typeof DATA_POLICIES_INDEX.es
