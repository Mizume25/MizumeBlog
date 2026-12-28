import FormField from '@/components/form-label'
import LangTabs, { LANG_NAMES, LANG_TYPES, orderLangTabs } from '@/components/lang-tabs'
import { useLangStore } from '@/store/lang-store'
import { type LucideIcon } from 'lucide-react'
import { useEffect, useState } from 'react'
import { FieldError, FieldErrors, FieldValues, get, Path, UseFormRegister } from 'react-hook-form'

/** Un campo dentro de las pestañas. Se registra como `${name}.${idioma}` */
export interface LangFieldConfig<T extends FieldValues> {
    name: Path<T>
    label: string
    type?: 'input' | 'textarea'
    icon?: LucideIcon
    /** Texto común o uno por pestaña: { es: 'Ataque a los Titanes', en: 'Attack on Titan' } */
    placeholder?: string | Partial<Record<LANG_TYPES, string>>
    autoFocus?: boolean
    /** Obligatorio al menos en un idioma */
    required?: boolean
    /** Alto inicial del textarea en líneas (sin indicar: 2, el del navegador) */
    rows?: number
    /** Idiomas en solo lectura, con su nota: { en: 'Texto de Hardcover: no se cambia' } (textos importados) */
    locked?: Partial<Record<LANG_TYPES, string>>
}

interface LangFieldsProps<T extends FieldValues> {
    /** Lo necesario de useForm */
    form: {
        register: UseFormRegister<T>
        errors: FieldErrors<T>
        /** formState.submitCount: al enviar, salta a la pestaña que tenga errores */
        submitCount: number
    }
    /** Campos que comparten estas pestañas */
    fields: LangFieldConfig<T>[]
    /** Quita la pestaña "Por defecto": solo ES | EN */
    noDefault?: boolean
    /** Ancho de la pestaña en escritorio (clase completa de Tailwind) */
    tabsWidth?: string
    className?: string
}

const LABEL_CLASS = 'flex flex-row items-center gap-2 text-secondary font-bold'

/**
 * Grupo de campos traducibles con pestañas de idioma.
 * Empieza en el idioma de la interfaz, que además va primero; "Por defecto" va al final.
 * Los valores de la pestaña oculta se conservan (react-hook-form no desregistra).
 *
 * @example
 * <LangFields form={form} fields={[
 *     { name: 'title', label: 'Título', icon: Book, placeholder: 'Naruto' },
 * ]} />
 *
 * Sin textos de ayuda bajo los campos: van en el acordeón Ayuda del formulario (HelpForms `notes`).
 */
function LangFields<T extends FieldValues>({ form, fields, noDefault = false, tabsWidth, className }: LangFieldsProps<T>) {

    const { register, errors, submitCount } = form
    const uiLang = useLangStore((l) => l.lang)
    const tabs = orderLangTabs(uiLang, noDefault)
    const [tab, setTab] = useState<LANG_TYPES>(uiLang)

    // Si cambia el idioma de la interfaz (partial reload, el componente sigue montado), vuelve a su pestaña
    useEffect(() => { setTab(uiLang) }, [uiLang])

    const pathOf = (name: Path<T>, lang: LANG_TYPES) => `${name}.${lang}` as Path<T>

    /** Nº de campos con error en un idioma, para la insignia de su pestaña */
    const errorCount = (lang: LANG_TYPES) => fields.filter((f) => get(errors, pathOf(f.name, lang))).length

    const badges = Object.fromEntries(
        tabs.map((l) => [l, errorCount(l) || undefined])
    ) as Partial<Record<LANG_TYPES, number>>

    // Al enviar: si la pestaña activa no tiene errores y otra sí, se cambia a esa
    useEffect(() => {
        if (submitCount === 0 || errorCount(tab) > 0) return
        const withErrors = tabs.find((l) => errorCount(l) > 0)
        if (withErrors) setTab(withErrors)
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [submitCount])

    return (
        <div className={className ?? 'w-full'}>
            {/* Móvil: pestaña a todo el ancho (select). Escritorio: pestaña estrecha pegada al panel */}
            <div className={`w-full ${tabsWidth ?? (noDefault ? 'md:w-45' : 'md:w-72')} h-15 bg-mizume-fourthary flex flex-row justify-center items-center p-3 md:p-4 rounded-t-xl`}>
                <LangTabs className="h-full w-full" tabs={tabs} value={tab} onChange={setTab} badges={badges} />
            </div>

            <div className="w-full h-auto p-3 md:p-4 flex flex-col gap-3 bg-mizume-fourthary rounded-b-xl md:rounded-tr-xl">
                {fields.map(({ name, label, type = 'input', icon, placeholder, autoFocus, rows, locked, required }) => {
                    const path = pathOf(name, tab)
                    const lockedNote = locked?.[tab]
                    const control = {
                        className: 'flex flex-col gap-1',
                        labelClass: LABEL_CLASS,
                        label: `${label} · ${LANG_NAMES[uiLang][tab]}`,
                        icon,
                        mark: required ? 'one_language' as const : undefined,
                        placeholder: typeof placeholder === 'string' ? placeholder : placeholder?.[tab],
                        autoFocus,
                        id: `${name}-${tab}`,
                        /** "default" no es un código de idioma válido para el atributo lang */
                        lang: tab === 'default' ? undefined : tab,
                        // Error del idioma o, si no, el de grupo (ningún idioma tiene valor)
                        error: (get(errors, path) as FieldError | undefined)?.message ?? (get(errors, name) as FieldError | undefined)?.message,
                        ...register(path),
                        // readOnly y no disabled: el valor se sigue enviando y el servidor comprueba que no cambia
                        readOnly: !!lockedNote,
                        'aria-readonly': !!lockedNote || undefined,
                        'aria-describedby': lockedNote ? `${name}-${tab}-locked` : undefined,
                    }

                    return (
                        <div key={name} className="w-full flex flex-col gap-2 bg-secondary-foreground p-4 md:p-6 rounded-md">
                            {type === 'textarea'
                                ? <FormField key={path} type="textarea" rows={rows} {...control} />
                                : <FormField key={path} type="input" {...control} />}
                            {lockedNote && <p id={`${name}-${tab}-locked`} className="text-xs font-bold text-secondary">{lockedNote}</p>}
                        </div>
                    )
                })}

            </div>
        </div>
    )
}

export default LangFields
