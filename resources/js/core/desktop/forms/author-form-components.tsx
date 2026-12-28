/**
 * @fileoverview Componentes del formulario de creación / edición de autores
 */

import FormField from "@/components/form-label"
import HelpForms from "@/components/help-forms"
import RequiredMark from "@/components/required-mark"
import InputError from "@/components/input-error"
import LangFields from "@/components/lang-fields"
import { AUTHOR_FORM_TYPE, AUTHOR_PLACEHOLDERS } from "@/constants/author-form-constants"
import { AuthorWorksField } from "@/core/desktop/forms/author-works-field"
import { WorkGuide } from "@/core/desktop/forms/work-form-components"
import { IMAGE_TYPES } from "@/lib/schema-messages"
import { Lang } from "@/store/lang-store"
import { CreateAuthorInput, CreateAuthorOutput } from "@/types"
import { ImportedTexts, WorkLocal } from "@/types/definitions"
import { lockedNotes } from "@/lib/imported-texts"
import { Calendar, ImageIcon, PenTool, Pencil, User, Users } from "lucide-react"
import { Control, FieldErrors, UseFormRegister } from "react-hook-form"

interface AuthorFieldsProps {
    DATA: AUTHOR_FORM_TYPE
    lang: Lang
    /** URL a mostrar en la foto: archivo elegido o foto guardada */
    profilePreview: string | null
    /** Todas las obras que se pueden asociar */
    works: WorkLocal[]
    /** Para los campos controlados (obras) */
    control: Control<CreateAuthorInput, unknown, CreateAuthorOutput>
    register: UseFormRegister<CreateAuthorInput>
    errors: FieldErrors<CreateAuthorInput>
    /** formState.submitCount: al enviar, salta a la pestaña que tenga errores */
    submitCount: number
    /** Textos importados en solo lectura (descripción en inglés) */
    imported?: ImportedTexts
}

/**
 * Campos del autor:
 * - Foto e identidad: un solo valor, no se traducen.
 * - Descripción: solo ES | EN; el idioma que falte no se copia.
 * - Obras: galería con las elegidas; se eligen en un diálogo.
 */
export const AuthorFields = ({ DATA, lang, profilePreview, works, control, imported = null, ...form }: AuthorFieldsProps) => (
    <section className="w-full grid grid-cols-1 lg:grid-cols-2 gap-3 md:gap-4 items-start">

        <div className="bg-mizume-secondary border-mizume-primary border-2 w-full h-full rounded-xl flex flex-col gap-4 p-8">
            <AuthorProfileField
                label={DATA.labels.profile}
                preview={profilePreview}
                register={form.register}
                error={form.errors.profile?.message}
            />
        </div>

        <AuthorIdentityFields DATA={DATA} register={form.register} errors={form.errors} />

        <LangFields
            className="w-full col-span-full"
            form={form}
            noDefault
            fields={[
                { name: 'description', type: 'textarea', label: DATA.labels.description, icon: Pencil, placeholder: AUTHOR_PLACEHOLDERS.description, rows: 6, locked: lockedNotes(imported, 'description', DATA.hints.locked) },
            ]}
        />

        <AuthorWorksField DATA={DATA} lang={lang} works={works} control={control} />

        {/* Guía de autores + ayuda general: un solo bloque, separados por una línea (igual que en works) */}
        <div className="w-full col-span-full flex flex-col gap-2 p-4 bg-mizume-primary text-mizume-primary-foreground rounded-xl">
            <WorkGuide guide={DATA.guide} />
            <HelpForms
                className="border-t border-white/15 pt-2"
                lang={lang}
                helpText={DATA.help}
                policies={["create-author"]}
                notes={[DATA.hints.identity, DATA.hints.pseudonym, DATA.hints.birth_year, DATA.hints.description, DATA.hints.works]}
            />
        </div>
    </section>
)

type AuthorIdentityFieldsProps = Pick<AuthorFieldsProps, 'DATA' | 'register' | 'errors'>

const FIELD_CLASS = "flex flex-col gap-2"
const LABEL_CLASS = "text-mizume-primary-foreground font-bold flex flex-row items-center gap-2"

/**
 * Nombre, apellidos, seudónimo y año de nacimiento.
 * El error de "al menos uno" se muestra en `name`: con `deps`, rellenar los otros dos lo revalida.
 */
const AuthorIdentityFields = ({ DATA, register, errors }: AuthorIdentityFieldsProps) => (
    <div className="bg-mizume-primary text-mizume-primary-foreground border-mizume-secondary border-2 w-full h-full rounded-xl flex flex-col gap-4 p-4 md:p-8">
        <h3 className="font-bold text-title-section italic border-b-2">{DATA.labels.identity} <RequiredMark note="one_of" /></h3>

        <FormField
            type="input"
            id="name"
            label={DATA.labels.name}
            icon={User}
            placeholder={AUTHOR_PLACEHOLDERS.name}
            autoFocus
            className={FIELD_CLASS}
            labelClass={LABEL_CLASS}
            {...register('name')}
            error={errors.name?.message}
        />

        <FormField
            type="input"
            id="last_name"
            label={DATA.labels.last_name}
            icon={Users}
            placeholder={AUTHOR_PLACEHOLDERS.last_name}
            className={FIELD_CLASS}
            labelClass={LABEL_CLASS}
            {...register('last_name', { deps: ['name'] })}
            error={errors.last_name?.message}
        />

        <div className="flex flex-col gap-2">
            <FormField
                type="input"
                id="pseudonym"
                label={DATA.labels.pseudonym}
                icon={PenTool}
                placeholder={AUTHOR_PLACEHOLDERS.pseudonym}
                className={FIELD_CLASS}
                labelClass={LABEL_CLASS}
                {...register('pseudonym', { deps: ['name'] })}
                error={errors.pseudonym?.message}
            />
        </div>

        <div className="flex flex-col gap-2">
            {/* Sin inputMode numérico: algunos teclados móviles no incluyen el signo menos */}
            <FormField
                type="input"
                id="birth_year"
                label={DATA.labels.birth_year}
                icon={Calendar}
                placeholder={AUTHOR_PLACEHOLDERS.birth_year}
                className={FIELD_CLASS}
                labelClass={LABEL_CLASS}
                {...register('birth_year')}
                error={errors.birth_year?.message}
            />
        </div>
    </div>
)

interface AuthorProfileFieldProps {
    label: string
    preview: string | null
    register: UseFormRegister<CreateAuthorInput>
    error?: string
}

/**
 * Foto del autor: el círculo entero es el <label> del input file.
 * El input es `sr-only` (no `hidden`) para que siga siendo accesible con teclado.
 */
const AuthorProfileField = ({ label, preview, register, error }: AuthorProfileFieldProps) => (
    <div className="flex w-full min-h-64 flex-1 flex-col items-center justify-center gap-3">
        <label className="relative flex w-full max-w-72 aspect-square cursor-pointer flex-col items-center justify-center gap-2 overflow-hidden rounded-full border-4 border-dotted border-white/50 bg-white/30 transition-transform duration-150 hover:scale-105 focus-within:ring-2 focus-within:ring-input-focus">
            {preview ? (
                <img src={preview} alt={label} className="absolute inset-0 h-full w-full object-cover" />
            ) : (
                <>
                    <span className="font-bold text-mizume-primary-foreground">{label}</span>
                    <ImageIcon className="font-bold text-mizume-primary-foreground" aria-hidden="true" />
                </>
            )}
            <input type="file" accept={IMAGE_TYPES.join(',')} className="sr-only" {...register('profile')} />
        </label>
        <InputError message={error} />
    </div>
)
