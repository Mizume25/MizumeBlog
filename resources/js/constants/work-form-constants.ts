import { Medium } from "@/types/definitions"

export const CATEGORY_SELECT = ["literatura", "animemanga"] as const

export type CATEGORY_VALUE = (typeof CATEGORY_SELECT)[number]

/** Medios que admite cada categoría: el select de medio solo ofrece los de la categoría elegida */
export const MEDIUM_BY_CATEGORY = {
    literatura: ["libro", "poema", "novela"],
    animemanga: ["novela_ligera", "anime", "manga", "pelicula", "novela_visual", "novela_web"],
} as const satisfies Record<CATEGORY_VALUE, readonly Medium[]>

/**
 * Ejemplos de los campos (Attack on Titan). Van por pestaña de idioma del contenido,
 * no por idioma de la interfaz: la pestaña ES muestra el ejemplo en español en cualquier UI.
 */
export const WORK_PLACEHOLDERS = {
    title: {
        default: "Attack on Titan",
        es: "Ataque a los Titanes",
        en: "Attack on Titan",
    },
    sinopsi: {
        es: "Hace más de cien años, unos gigantes llamados titanes casi exterminaron a la humanidad. Los supervivientes viven tras tres enormes murallas, hasta que un titán colosal abre una brecha en la exterior…",
        en: "Over a hundred years ago, giants known as Titans nearly wiped out humanity. The survivors live behind three enormous walls, until a Colossal Titan breaches the outermost one…",
    },
    /** La abreviatura no se traduce: siempre la forma inglesa */
    abbreviation: "AOT",
} as const

/**
 * Textos del formulario de works, compartidos por crear y editar.
 * Lo propio de cada página (cabecera, botón de enviar) va en WORK_PAGES.
 */
export const WORK_FORM_CONSTANT = {
    es: {
        labels: {
            title: "Título",
            sinopsi: "Sinopsis",
            abbreviation: "Abreviatura",
            synonyms: "Títulos alternativos",
            category: "Categoría",
            medium: "Medio",
            publish_date: "Fecha de publicación",
            series: "Serie",
            is_adult: "Obra para mayores de 18",
            cover: "Portada",
            tags: "Etiquetas",
            author: "Autores",
        },
        tags_dialog: {
            title: "Etiquetas",
            description: "Elige las etiquetas que describen la obra.",
            close: "Listo",
            edit: "Editar",
            add: "Añadir",
            empty: "Aún no has elegido etiquetas",
            search: "Buscar etiqueta…",
            no_results: "Ninguna etiqueta coincide con la búsqueda",
            no_tags: "Todavía no hay etiquetas",
            selected: "seleccionadas",
            remove: "Quitar",
            clear: "Limpiar",
        },
        hints: {
            one_language: "Al menos un idioma",
            title: "Solo títulos oficiales o conocidos; no lo traduzcas tú.",
            sinopsi: "Descripción neutra de la obra; tu opinión va en el post.",
            abbreviation: "Opcional. Siempre en inglés, la que usa la comunidad (Attack on Titan → AOT).",
            locked: (source: string) => `Texto de ${source}: no se cambia. Escribe la sinopsis en español en su pestaña.`,
            synonyms: "Opcional. Otros nombres con los que se conoce la obra, en cualquier idioma: el buscador la encuentra por todos. Escribe uno y pulsa Intro.",
            is_adult: "Obra para mayores de 18: márcala si tiene contenido sexual explícito. Se oculta, con sus posts y sus autores, a los menores y a quien no ha iniciado sesión. Nunca subas imágenes ni textos explícitos. Desmarcarla solo puede un administrador.",
            series: "Serie: opcional. Une las obras de una misma historia y sus adaptaciones: la novela visual, el manga y el anime de Umineko van en la serie «Umineko». Si no está en la lista, créala en el taller, en la pestaña Series. Las temporadas y los volúmenes no son obras aparte.",
        },
        synonyms: {
            placeholder: "Shingeki no Kyojin",
            add: "Añadir",
            remove: "Quitar",
            full: "Ya hay 30 títulos alternativos: quita alguno para añadir otro.",
        },
        select: {
            title: "Categoría",
            options: {
                literatura: "Literatura",
                animemanga: "Anime / Manga",
            } satisfies Record<CATEGORY_VALUE, string>,
        },
        select_series: { placeholder: "Sin serie", search: "Buscar por nombre…", empty: "Ninguna serie con ese nombre", clear: "Quitar la serie" },
        select_medium: {
            title: "Medio",
            options: {
                libro: "Libro",
                poema: "Poesía",
                novela: "Novela",
                novela_ligera: "Novela ligera",
                anime: "Anime",
                manga: "Manga",
                pelicula: "Película",
                novela_visual: "Novela visual",
                novela_web: "Novela web",
            } satisfies Record<Medium, string>,
        },
        select_author: {
            title: "Autor",
            placeholder: "Elige un autor",
            empty: "No hay autores registrados",
            add: "Añadir autor",
            remove: "Quitar autor",
        },
        submit: {
            processing: "Guardando…",
        },
        guide: {
            header: "Antes de publicar la obra",
            sections: [
                {
                    value: "duplicates",
                    header: "¿Ya existe esta obra?",
                    items: [
                        "Busca la obra por su título, su abreviatura (ej. «Konosuba») o su nombre original antes de crearla.",
                        "Si al guardar te preguntamos «¿te refieres a…?», revisa la sugerencia: puede que la ficha ya exista.",
                        "Si ya existe, úsala para tu publicación en lugar de crear una nueva.",
                        "El manga, el anime y la novela visual de una misma historia son obras distintas: crea la que falte y ponles la misma serie.",
                    ],
                },
                {
                    value: "neutral",
                    header: "Cómo escribir la ficha",
                    items: [
                        "La ficha describe la obra de forma neutra: título, sinopsis, categoría, medio, autores y etiquetas.",
                        "Nada de opiniones ni primera persona en la sinopsis («me encantó», «es la mejor…»).",
                        "Tu opinión y tu análisis van en tu publicación, sin límite de extensión.",
                    ],
                    example: {
                        good_label: "Bien",
                        good: "Un estudiante muere y despierta en otro mundo, donde descubre que puede volver atrás en el tiempo cada vez que muere.",
                        bad_label: "Evita",
                        bad: "Una obra increíble que me hizo llorar; la mejor del género, sin duda.",
                    },
                },
                {
                    value: "after",
                    header: "¿Qué pasa al enviarla?",
                    items: [
                        "La ficha se publica al momento con el aviso «sin moderar», hasta que la revise un administrador.",
                        "Mientras tanto ya puedes escribir publicaciones sobre ella.",
                        "La ficha es de la comunidad: haberla creado no te da permisos sobre ella.",
                        "Cualquier cambio posterior también se aplica al momento, deja un ticket y vuelve a mostrar el aviso.",
                    ],
                },
            ],
        },
        accordion: {
            help: {
                header: "Ayuda",
                text: "Para crear o editar una obra tienes este formulario, cuyos únicos campos obligatorios son: título, autor, categoría, medio y etiqueta. Si necesitas ayuda, consulta los enlaces de abajo: explican cómo crear y editar cada entidad y cómo manejar su interfaz.",
                links: [
                    {
                        label: "Creación/Edición de una Obra",
                        url: "#"
                    },
                    {
                        label: "Creación/Edición de un Tag",
                        url: "#"
                    },
                    {
                        label: "Creación/Edición de un Autor",
                        url: "#"
                    },
                    {
                        label: "Creación/Edición de una Publicación",
                        url: "#"
                    },
                ]
            },
            utils: {
                header: "Formularios",
                text: "Aquí tienes los enlaces directos para crear las entidades que te falten.",
                forms: {
                    work: {
                        label: "Crear una Obra",
                        url: "#",
                    },
                    tag: {
                        label: "Crear un Tag",
                        url: "#",
                    },
                    author: {
                        label: "Crear un Autor/ra",
                        url: "#",
                    },
                    post: {
                        label: "Crear una Publicación",
                        url: "#",
                    },
                }
            }
        }
    },
    en: {
        labels: {
            title: "Title",
            sinopsi: "Synopsis",
            abbreviation: "Abbreviation",
            synonyms: "Alternative titles",
            category: "Category",
            medium: "Medium",
            publish_date: "Publish date",
            series: "Series",
            is_adult: "Work for adults (18+)",
            cover: "Cover",
            tags: "Tags",
            author: "Autores",
        },
        tags_dialog: {
            title: "Tags",
            description: "Choose the tags that describe the work.",
            close: "Done",
            edit: "Edit",
            add: "Add",
            empty: "You haven't chosen any tags yet",
            search: "Search tag…",
            no_results: "No tags match your search",
            no_tags: "There are no tags yet",
            selected: "selected",
            remove: "Remove",
            clear: "Clear",
        },
        hints: {
            one_language: "At least one language",
            title: "Only official or well-known titles; don't translate it yourself.",
            sinopsi: "Neutral description of the work; your opinion goes in the post.",
            abbreviation: "Optional. Always in English, the one the community uses (Attack on Titan → AOT).",
            locked: (source: string) => `Text from ${source}: it cannot be changed. Write the Spanish synopsis in its tab.`,
            synonyms: "Optional. Other names the work is known by, in any language: search finds it by all of them. Type one and press Enter.",
            is_adult: "Work for adults (18+): tick it if it has explicit sexual content. It is hidden, with its posts and authors, from minors and from anyone not logged in. Never upload explicit images or texts. Only an administrator can untick it.",
            series: "Series: optional. It links the works of one story and its adaptations: the Umineko visual novel, manga and anime all go in the “Umineko” series. If it is not on the list, create it in the workshop, on the Series tab. Seasons and volumes are not separate works.",
        },
        synonyms: {
            placeholder: "Shingeki no Kyojin",
            add: "Add",
            remove: "Remove",
            full: "There are already 30 alternative titles: remove one to add another.",
        },
        select: {
            title: "Category",
            options: {
                literatura: "Literature",
                animemanga: "Anime / Manga",
            } satisfies Record<CATEGORY_VALUE, string>,
        },
        select_series: { placeholder: "No series", search: "Search by name…", empty: "No series with that name", clear: "Remove the series" },
        select_medium: {
            title: "Medium",
            options: {
                libro: "Book",
                poema: "Poetry",
                novela: "Novel",
                novela_ligera: "Light novel",
                anime: "Anime",
                manga: "Manga",
                pelicula: "Movie",
                novela_visual: "Visual novel",
                novela_web: "Web novel",
            } satisfies Record<Medium, string>,
        },
        select_author: {
            title: "Author",
            placeholder: "Choose an author",
            empty: "No authors registered",
            add: "Add author",
            remove: "Remove author",
        },
        submit: {
            processing: "Saving…",
        },
        guide: {
            header: "Before publishing the work",
            sections: [
                {
                    value: "duplicates",
                    header: "Does this work already exist?",
                    items: [
                        "Search for the work by its title, abbreviation (e.g. “Konosuba”) or original name before creating it.",
                        "If we ask “did you mean…?” when saving, check the suggestion: the entry may already exist.",
                        "If it exists, use it for your post instead of creating a new one.",
                        "The manga, anime and visual novel of one story are different works: create the missing one and give them the same series.",
                    ],
                },
                {
                    value: "neutral",
                    header: "How to write the entry",
                    items: [
                        "The entry describes the work neutrally: title, synopsis, category, medium, authors and tags.",
                        "No opinions or first person in the synopsis (“I loved it”, “it's the best…”).",
                        "Your opinion and analysis go in your post, with no length limit.",
                    ],
                    example: {
                        good_label: "Good",
                        good: "A student dies and wakes up in another world, where he discovers he can go back in time every time he dies.",
                        bad_label: "Avoid",
                        bad: "An amazing work that made me cry; easily the best of its genre.",
                    },
                },
                {
                    value: "after",
                    header: "What happens after submitting?",
                    items: [
                        "The entry is published right away with the “unmoderated” notice, until an administrator reviews it.",
                        "Meanwhile, you can already write posts about it.",
                        "The entry belongs to the community: creating it gives you no permissions over it.",
                        "Any later change is also applied right away, leaves a ticket and shows the notice again.",
                    ],
                },
            ],
        },
        accordion: {
            help: {
                header: "Help",
                text: "To create/edit Work entities, use this form where the only required fields are: Title, Author, Category, Medium, and Tag. If you need help creating and/or editing a work, check the attached links for creating/editing the different entities as well as how to use each interface.",
                links: [
                    {
                        label: "Creating/Editing a Work",
                        url: "#"
                    },
                    {
                        label: "Creating/Editing a Tag",
                        url: "#"
                    },
                    {
                        label: "Creating/Editing an Author",
                        url: "#"
                    },
                    {
                        label: "Creating/Editing a Publication",
                        url: "#"
                    }
                ]
            },
            utils: {
                header: "Forms",
                text: "We have directly attached the list of links for creating any entities you may be missing.",
                forms: {
                    work: {
                        label: "Create a Work",
                        url: "#",
                    },
                    tag: {
                        label: "Create a Tag",
                        url: "#",
                    },
                    author: {
                        label: "Create an Author",
                        url: "#",
                    },
                    post: {
                        label: "Create a Post",
                        url: "#",
                    },
                }
            }
        }
    },
}

export type WORK_FORM_TYPE = typeof WORK_FORM_CONSTANT.en

/** Textos propios de cada página que usa el formulario: cabecera y botón de enviar */
export const WORK_PAGES = {
    create: {
        es: { head: "Crear obra", submit: "Crear obra", },
        en: { head: "Create work", submit: "Create work" },
    },
    edit: {
        es: { head: "Editar ", submit: "Guardar cambios", delete: "Borrar obra", confirm: { title: "¿Borrar esta obra?", text: "Dejará de verse en la web. Un administrador puede restaurarla desde su ticket." } },
        en: { head: "Edit ", submit: "Save changes", delete: "Delete work", confirm: { title: "Delete this work?", text: "It will no longer be shown on the site. An administrator can restore it from its ticket." } },
    },
} as const
