/**
 * @fileoverview Textos de las obras para mayores de 18: aviso fijo de las listas, etiqueta «+18»
 * y página de contenido no disponible (age-restricted). Ver .claude/plans/ultimate/09-contenido-adultos.md
 */

export const DATA_ADULT_CONTENT = {
    es: {
        badge: "+18",
        badgeLabel: "Obra para mayores de 18",
        // Fijo mientras la consulta esté limitada, no solo cuando se oculta algo: así no delata si existe lo que se busca
        notice: {
            minor: "Al ser menor de edad, se han limitado las consultas a obras con contenido explícito.",
            guest: "Las obras con contenido explícito solo se muestran a usuarios registrados mayores de edad. Crea una cuenta para ver todo el contenido.",
            missing: "Completa tu fecha de nacimiento para ver todas las obras.",
        },
        actions: {
            register: "Crear cuenta",
            login: "Iniciar sesión",
            complete: "Completar",
        },
        page: {
            head: "Contenido no disponible",
            title: "Contenido no disponible para tu edad",
            minor: "Este contenido es para mayores de 18 años.",
            guest: "Este contenido solo se muestra a usuarios registrados mayores de edad.",
            missing: "Completa tu fecha de nacimiento en tu cuenta para saber si puedes verlo.",
            disabled: "Este contenido no está disponible.",
            back: "Volver al inicio",
        },
    },
    en: {
        badge: "18+",
        badgeLabel: "Work for adults (18+)",
        notice: {
            minor: "As you are under 18, searches for works with explicit content have been limited.",
            guest: "Works with explicit content are only shown to registered users aged 18 or over. Create an account to see all content.",
            missing: "Add your date of birth to see all works.",
        },
        actions: {
            register: "Create account",
            login: "Log in",
            complete: "Add it",
        },
        page: {
            head: "Content not available",
            title: "Content not available for your age",
            minor: "This content is for people aged 18 or over.",
            guest: "This content is only shown to registered users aged 18 or over.",
            missing: "Add your date of birth to your account to find out whether you can see it.",
            disabled: "This content is not available.",
            back: "Back to home",
        },
    },
} as const

export type DATA_ADULT_CONTENT_TYPE = typeof DATA_ADULT_CONTENT.es
