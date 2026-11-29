import { Lang } from '@/store/lang-store';
import { Accordion } from '@animate-ui/react/primitives/radix-ui';
import { ArrowUpRight, ChevronDown } from 'lucide-react';



const TEXT = {
    es: {
        help: {
            header: "Ayuda",
            text: "Para la creacion/edicion de entidades Obra. Tienes este formulario cuyos campos necesarios unicamente son: Titulo, Autor , Categoria, Medio, Etiqueta. Si necesita ayuda con la creacion y/o edicion de work consulta la serie de links anexados para creacion/edicion de las diferentes entidades asi como el manejo de la interfaz de cada una",
            links: [
                {
                    label: "Creacion/Edicion de una Obra",
                    url: "#"
                },
                {
                    label: "Creacion/Edicion de un Tag",
                    url: "#"
                },
                {
                    label: "Creacion/Edicion de una Autor",
                    url: "#"
                },
                {
                    label: "Creacion/Edicion de una Publicacion",
                    url: "#"
                },
            ]
        },
        utils: {
            header: "Formularios",
            text: "Te anexamos directamente la linea de links para la creacion de entidades que te falten.",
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
                    label: "Crear una Publicacion",
                    url: "#",
                },
            }
        }
    },
    en: {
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
}


interface HelpFormsProps {
    className: string,
    lang: Lang,
    /** Texto del acordeón Ayuda propio de la página (sin indicar: el de works) */
    helpText?: string
}

export default function HelpForms({ className, lang, helpText }: HelpFormsProps) {

    const { help , utils } = TEXT[lang]

    const sections = [
        { value: 'help', header: help.header, text: helpText ?? help.text, links: help.links },
        { value: 'utils', header: utils.header, text: utils.text, links: Object.values(utils.forms) },
    ]

    return (
        <div className={className}>
            <Accordion.Root type="single" collapsible className="flex flex-col">
                {sections.map((section) => (
                    <Accordion.Item
                        key={section.value}
                        value={section.value}
                        className="rounded-lg border-b border-white/15 transition-colors last:border-b-0 data-[state=open]:bg-white/5"
                    >
                        <Accordion.Header className="flex">
                            <Accordion.Trigger className="group flex w-full cursor-pointer items-center justify-between gap-4 rounded-lg px-3 py-3 text-left text-xl font-bold italic outline-none transition-colors hover:bg-white/10 focus-visible:ring-2 focus-visible:ring-white/60">
                                {section.header}
                                <ChevronDown
                                    aria-hidden
                                    className="size-5 shrink-0 transition-transform duration-300 ease-out group-data-[state=open]:rotate-180"
                                />
                            </Accordion.Trigger>
                        </Accordion.Header>
                        <Accordion.Content>
                            <div className="flex flex-col gap-3 px-3 pt-1 pb-4">
                                <p className="text-sm leading-relaxed opacity-90">{section.text}</p>
                                <ul className="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                                    {section.links.map((link) => (
                                        <li key={link.label}>
                                            <a
                                                href={link.url}
                                                className="flex items-center justify-between gap-2 rounded-md bg-white/10 px-3 py-2 text-sm outline-none transition-colors hover:bg-white/20 focus-visible:ring-2 focus-visible:ring-white/60"
                                            >
                                                <span>{link.label}</span>
                                                <ArrowUpRight aria-hidden className="size-4 shrink-0 opacity-70" />
                                            </a>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        </Accordion.Content>
                    </Accordion.Item>
                ))}
            </Accordion.Root>
        </div>
    )
}