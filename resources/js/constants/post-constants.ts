/**
 * @fileoverview Constantes de post
 */

export const POST_CONSTANTS_DATA = {
    es: {
        head: "Crear Publicación",
        editHead: "Editar Publicación",
        /** Políticas (backoffice): el mismo formulario, sin tema. `form` sustituye los textos que hablan de artículos */
        policy: {
            head: "Crear Política",
            editHead: "Editar Política",
            form: {
                placeholders: {
                    title: "Normas de los comentarios",
                    description: "Resumen breve que se muestra en la lista de políticas.",
                },
                show: {
                    label: "Ver política",
                    hint: "Abre la página de la política.",
                    unpublished: "",
                },
                help: "Este formulario sirve para crear y editar las políticas de la web. El contenido se sube como archivo .md, uno por idioma: si falta un idioma, se muestra el otro. La dirección de la página sale del título al crearla y no cambia después.",
            },
        },
        form: {
            labels: {
                title: "Título",
                description: "Descripción",
                publish_date: "Fecha de publicación",
                content: "Contenido (.md)",
            },
            /** Solo políticas */
            audience: {
                label: "Dirigida a",
                options: [{ value: "users", label: "Usuarios" }, { value: "editors", label: "Editores" }],
                hint: "Las políticas para usuarios las ve todo el mundo. Las de editores solo salen en la lista a editores y administradores.",
            },
            placeholders: {
                title: "Mi lectura de Ataque a los Titanes",
                description: "Resumen breve que se muestra en las listas y al compartir el post.",
            },
            hints: {
                draft: "La publicación se crea como borrador. Después escribes su contenido y le pones fecha para publicarla.",
                publish_date: "Vacía = borrador. Con una fecha futura queda programado hasta ese día.",
                content: "Solo archivos .md, de hasta 5 MB.",
                contentEdit: "Si no eliges archivo, se conserva el contenido actual.",
                drop: "Elige un archivo .md",
                change: "Cambiar archivo",
            },
            note: "El título es obligatorio al menos en un idioma. La descripción es opcional.",
            show: {
                label: "Ver post",
                hint: "Abre el post para ver cómo queda y editar su contenido.",
                unpublished: "Aún no está publicado: solo su autor puede verlo y editar su contenido.",
            },
            submit: {
                create: "Crear",
                edit: "Guardar",
                processing: "Guardando...",
            },
            delete: "Borrar",
            article: {
                title: "Tema del artículo",
                hint: "Un artículo trata sobre una obra o sobre un autor, nunca sobre ambos.",
                empty: "Todavía no has elegido el tema",
                work: "Elegir obra",
                author: "Elegir autor",
                change: "Cambiar",
                remove: "Quitar",
                choose: "Elegir",
                loading: "Cargando...",
                kind_work: "Obra",
                kind_author: "Autor",
                community: "La biografía de un autor es de la comunidad: se asocia a la administración, puede editarla cualquier editor y los cambios se revisan.",
                pending: "Ficha sin moderar",
                work_dialog: {
                    title: "Elegir obra",
                    description: "Filtra y selecciona la obra. Solo aparecen las obras sobre las que todavía no has escrito.",
                    none: "Selecciona una obra de la lista",
                },
                author_dialog: {
                    title: "Elegir autor",
                    description: "Filtra y selecciona el autor. Solo aparecen los autores que todavía no tienen artículo.",
                    empty: "No hay autores sin biografía",
                },
            },
            guide: {
                header: "Antes de publicar",
                sections: [
                    {
                        value: "subject",
                        header: "¿Sobre qué escribes?",
                        items: [
                            "Un artículo trata sobre una obra o sobre un autor, nunca sobre los dos.",
                            "Solo puedes escribir un artículo por obra.",
                            "Cada autor tiene una única biografía: si ya la tiene, no aparece en la lista. Edítala desde su página.",
                            "Si la obra o el autor no existen, crea antes su ficha. Una ficha sin moderar ya se puede usar.",
                        ],
                    },
                    {
                        value: "own",
                        header: "Tu publicación y la ficha",
                        items: [
                            "La publicación es tuya: solo tú puedes editarla.",
                            "Tu opinión y tu análisis van aquí, sin límite de extensión.",
                            "Escribir sobre una obra o un autor no te da permisos sobre su ficha.",
                        ],
                        example: {
                            good_label: "Aquí sí",
                            good: "El final me pareció precipitado: en el último arco se cierran demasiadas tramas a la vez.",
                            bad_label: "En la ficha no",
                            bad: "Cambiar la sinopsis de la obra para añadir tu valoración.",
                        },
                    },
                    {
                        value: "after",
                        header: "¿Cuándo se publica?",
                        items: [
                            "Al crearla queda siempre como borrador. La fecha se pone después, al editarla.",
                            "Con una fecha futura, queda programada hasta ese día.",
                        ],
                    },
                ],
            },
            /** Texto del acordeón Ayuda (HelpForms) en estas páginas */
            help: "Este formulario sirve para crear y editar publicaciones. Es obligatorio el título y, en los artículos, elegir el tema: una obra o un autor. El contenido se sube como archivo .md. Si necesitas ayuda con otras entidades o con el manejo de su interfaz, consulta estos enlaces.",
        },
        routes: {
            workshop: "Taller",
            posts: "Publicaciones",
            head: "Publicación",
            backoffice: "Backoffice",
            accessibility: "Accesibilidad web",
            policies: "Políticas",
        }
    },
    en: {
        head: "Create Post",
        editHead: "Edit Post",
        /** Políticas (backoffice): el mismo formulario, sin tema. `form` sustituye los textos que hablan de artículos */
        policy: {
            head: "Create Policy",
            editHead: "Edit Policy",
            form: {
                placeholders: {
                    title: "Comment rules",
                    description: "Short summary shown in the list of policies.",
                },
                show: {
                    label: "View policy",
                    hint: "Opens the policy page.",
                    unpublished: "",
                },
                help: "This form is used to create and edit the site policies. The content is uploaded as a .md file, one per language: if a language is missing, the other one is shown. The page address comes from the title when it is created and does not change afterwards.",
            },
        },
        form: {
            labels: {
                title: "Title",
                description: "Description",
                publish_date: "Publish date",
                content: "Content (.md)",
            },
            /** Policies only */
            audience: {
                label: "Aimed at",
                options: [{ value: "users", label: "Users" }, { value: "editors", label: "Editors" }],
                hint: "Policies for users are visible to everyone. Those for editors are only listed for editors and administrators.",
            },
            placeholders: {
                title: "My reading of Attack on Titan",
                description: "Short summary shown in lists and when sharing the post.",
            },
            hints: {
                draft: "The post is created as a draft. Then you write its content and set a date to publish it.",
                publish_date: "Empty = draft. With a future date it stays scheduled until that day.",
                content: "Only .md files, up to 5 MB.",
                contentEdit: "If you don't choose a file, the current content is kept.",
                drop: "Choose a .md file",
                change: "Change file",
            },
            note: "The title is required in at least one language. The description is optional.",
            show: {
                label: "View post",
                hint: "Opens the post to see how it looks and edit its content.",
                unpublished: "Not published yet: only its author can view it and edit its content.",
            },
            submit: {
                create: "Create",
                edit: "Save",
                processing: "Saving...",
            },
            delete: "Delete",
            article: {
                title: "Article subject",
                hint: "An article is about a work or about an author, never both.",
                empty: "You haven't chosen the subject yet",
                work: "Choose work",
                author: "Choose author",
                change: "Change",
                remove: "Remove",
                choose: "Choose",
                loading: "Loading...",
                kind_work: "Work",
                kind_author: "Author",
                community: "An author's biography belongs to the community: it is linked to the administration, any editor can edit it and changes are reviewed.",
                pending: "Unmoderated entry",
                work_dialog: {
                    title: "Choose work",
                    description: "Filter and select the work. Only works you haven't written about yet are shown.",
                    none: "Select a work from the list",
                },
                author_dialog: {
                    title: "Choose author",
                    description: "Filter and select the author. Only authors without an article yet are shown.",
                    empty: "There are no authors without a biography",
                },
            },
            guide: {
                header: "Before publishing",
                sections: [
                    {
                        value: "subject",
                        header: "What are you writing about?",
                        items: [
                            "An article is about a work or about an author, never both.",
                            "You can only write one article per work.",
                            "Each author has a single biography: if they already have one, they don't appear in the list. Edit it from their page.",
                            "If the work or the author doesn't exist, create its entry first. An unmoderated entry can already be used.",
                        ],
                    },
                    {
                        value: "own",
                        header: "Your post and the entry",
                        items: [
                            "The post is yours: only you can edit it.",
                            "Your opinion and analysis go here, with no length limit.",
                            "Writing about a work or an author gives you no permissions over its entry.",
                        ],
                        example: {
                            good_label: "Here, yes",
                            good: "The ending felt rushed to me: the last arc closes too many plotlines at once.",
                            bad_label: "Not in the entry",
                            bad: "Changing the work's synopsis to add your own review.",
                        },
                    },
                    {
                        value: "after",
                        header: "When is it published?",
                        items: [
                            "When you create it, it is always a draft. You set the date afterwards, when editing it.",
                            "With a future date, it stays scheduled until that day.",
                        ],
                    },
                ],
            },
            /** Texto del acordeón Ayuda (HelpForms) en estas páginas */
            help: "This form is used to create and edit posts. The title is required and, in articles, the subject (a work or an author). The content is uploaded as a .md file. If you need help with other entities or with using their interface, check these links.",
        },
        routes: {
            workshop: "Workshop",
            posts: "Posts",
            head: "Post",
            backoffice: "Backoffice",
            accessibility: "Web accessibility",
            policies: "Policies",
        }
    }
}

export type POST_DATA_TYPE = typeof POST_CONSTANTS_DATA.es

