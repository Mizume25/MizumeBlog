import { Lang } from '@/store/lang-store';
import { Accordion } from '@animate-ui/react/primitives/radix-ui';
import { Link } from '@inertiajs/react';
import { ArrowUpRight, ChevronDown } from 'lucide-react';



/**
 * Textos de la ayuda. «Formularios» enlaza a las páginas de creación del taller.
 */
const TEXT = {
    es: {
        help: {
            header: "Ayuda",
            text: "Para crear o editar una obra tienes este formulario. Sus únicos campos obligatorios son: título, autor, categoría, medio y etiqueta.",
        },
        utils: {
            header: "Formularios",
            text: "Aquí tienes los enlaces directos para crear las fichas que te falten.",
            forms: {
                work: "Crear una obra",
                tag: "Crear una etiqueta",
                author: "Crear un autor o autora",
                series: "Crear una serie o universo",
                post: "Crear una publicación",
            },
        },
    },
    en: {
        help: {
            header: "Help",
            text: "Use this form to create or edit a work. Its only required fields are: title, author, category, medium and tag.",
        },
        utils: {
            header: "Forms",
            text: "Here are the direct links to create any entries you are missing.",
            forms: {
                work: "Create a work",
                tag: "Create a tag",
                author: "Create an author",
                series: "Create a series or universe",
                post: "Create a post",
            },
        },
    },
}

/** Políticas de database/recipes que se pueden enlazar desde la ayuda (code → título) */
const POLICIES = {
    "comments": { es: "Normas de los comentarios", en: "Comment rules" },
    "reports": { es: "Cómo funcionan los reportes", en: "How reports work" },
    "claims": { es: "Cómo funcionan las reclamaciones", en: "How claims work" },
    "editor-request": { es: "Requisitos para ser editor", en: "Requirements to become an editor" },
    "create-post": { es: "Normas de las publicaciones", en: "Rules for posts" },
    "create-work": { es: "Normas de las obras", en: "Rules for works" },
    "create-author": { es: "Normas de los autores", en: "Rules for authors" },
    "create-imagen": { es: "Normas de las imágenes", en: "Rules for images" },
    "series": { es: "Normas de las series y universos", en: "Rules for series and universes" },
    "import-works": { es: "Normas para importar obras", en: "Rules for importing works" },
} as const

export type HelpPolicy = keyof typeof POLICIES

const HELP_LINK = "flex items-center justify-between gap-2 rounded-md bg-white/10 px-3 py-2 text-sm outline-none transition-colors hover-tint focus-visible:ring-2 focus-visible:ring-white/60"

/** Páginas de creación del taller, en el orden de TEXT.utils.forms. En otra pestaña: el formulario a medias no se pierde */
const FORM_ROUTES = {
    work: "panel.works.create",
    tag: "panel.tags.manage",
    author: "panel.authors.create",
    series: "panel.series.create",
    post: "panel.posts.create",
} as const


interface HelpFormsProps {
    className: string,
    lang: Lang,
    /** Texto del acordeón Ayuda propio de la página (sin indicar: el de works) */
    helpText?: string
    /** Explicaciones cortas de los campos: van aquí, nunca bajo el campo */
    notes?: string[]
    /** Normas relacionadas, como enlaces en «Ayuda». Se abren en otra pestaña: no se pierde lo escrito */
    policies?: HelpPolicy[]
    /** Sección «Formularios»: solo para editores. Los formularios públicos la quitan */
    links?: boolean
}

export default function HelpForms({ className, lang, helpText, notes = [], policies = [], links = true }: HelpFormsProps) {

    const { help , utils } = TEXT[lang]

    const sections = [
        { value: 'help', header: help.header, text: helpText ?? help.text, notes, links: policies.map((code) => ({ label: POLICIES[code][lang], url: route("policies.show", code), external: true })) },
        ...(links ? [{
            value: 'utils',
            header: utils.header,
            text: utils.text,
            notes: [],
            links: (Object.keys(FORM_ROUTES) as Array<keyof typeof FORM_ROUTES>).map((key) => ({ label: utils.forms[key], url: route(FORM_ROUTES[key]), external: true })),
        }] : []),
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
                            <Accordion.Trigger className="group flex w-full cursor-pointer items-center justify-between gap-4 rounded-lg px-3 py-3 text-left text-title-section font-bold italic outline-none transition-colors hover-tint focus-visible:ring-2 focus-visible:ring-white/60">
                                {section.header}
                                <ChevronDown
                                    aria-hidden
                                    className="size-icon-lg shrink-0 transition-transform duration-300 ease-out group-data-[state=open]:rotate-180"
                                />
                            </Accordion.Trigger>
                        </Accordion.Header>
                        <Accordion.Content>
                            <div className="flex flex-col gap-3 px-3 pt-1 pb-4">
                                <p className="text-sm leading-relaxed opacity-90">{section.text}</p>
                                {section.notes.length > 0 && (
                                    <ul className="flex list-disc flex-col gap-1 pl-5 text-sm leading-relaxed opacity-90">
                                        {section.notes.map((note) => <li key={note}>{note}</li>)}
                                    </ul>
                                )}
                                {section.links.length > 0 && <ul className="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                                    {section.links.map((link) => {
                                        const content = (
                                            <>
                                                <span>{link.label}</span>
                                                <ArrowUpRight aria-hidden className="size-icon shrink-0 opacity-70" />
                                            </>
                                        )

                                        // Otra pestaña con un <a> normal: el Link de Inertia haría la visita en esta
                                        return (
                                            <li key={link.label}>
                                                {link.external ? (
                                                    <a href={link.url} target="_blank" rel="noopener noreferrer" className={HELP_LINK}>{content}</a>
                                                ) : (
                                                    <Link href={link.url} className={HELP_LINK}>{content}</Link>
                                                )}
                                            </li>
                                        )
                                    })}
                                </ul>}
                            </div>
                        </Accordion.Content>
                    </Accordion.Item>
                ))}
            </Accordion.Root>
        </div>
    )
}