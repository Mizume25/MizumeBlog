/**
 * @fileoverview Componentes del formulario de creación / edición de imágenes
 */

import FormField from "@/components/form-label"
import HelpForms from "@/components/help-forms"
import RequiredMark from "@/components/required-mark"
import InputError from "@/components/input-error"
import LangFields from "@/components/lang-fields"
import { MEDIA_FORM_TYPE, MEDIA_PLACEHOLDERS } from "@/constants/media-form-constants"
import { WorkGuide } from "@/core/desktop/forms/work-form-components"
import { IMAGE_TYPES } from "@/lib/schema-messages"
import { Lang } from "@/store/lang-store"
import { CreateMediaInput } from "@/types"
import { AtSign, Captions, ImageIcon, Palette, Tag } from "lucide-react"
import { FieldErrors, UseFormRegister } from "react-hook-form"

interface MediaFieldsProps {
    DATA: MEDIA_FORM_TYPE
    lang: Lang
    /** URL a mostrar: archivo elegido o imagen guardada */
    imagePreview: string | null
    register: UseFormRegister<CreateMediaInput>
    errors: FieldErrors<CreateMediaInput>
    /** De la galería de un post: no se puede cambiar el nombre */
    isGallery: boolean
    /** formState.submitCount: al enviar, salta a la pestaña que tenga errores */
    submitCount: number
}

/**
 * Campos de la imagen:
 * - Archivo: lo único obligatorio (solo al crear).
 * - Nombre y créditos: un solo valor, no se traducen.
 * - Texto alternativo: solo ES | EN; el idioma que falte no se copia.
 */
export const MediaFields = ({ DATA, lang, imagePreview, isGallery, ...form }: MediaFieldsProps) => (
    <section className="w-full grid grid-cols-1 lg:grid-cols-2 gap-3 md:gap-4 items-start">

        <div className="bg-mizume-secondary text-mizume-secondary-foreground border-mizume-primary border-2 w-full h-full rounded-xl flex flex-col gap-4 p-4 md:p-8">
            <MediaImageField
                label={DATA.labels.image}
                preview={imagePreview}
                register={form.register}
                error={form.errors.image?.message}
            />
        </div>

        <MediaDetailsFields DATA={DATA} isGallery={isGallery} register={form.register} errors={form.errors} />

        <LangFields
            className="w-full col-span-full"
            form={form}
            noDefault
            fields={[
                { name: 'alt', type: 'textarea', label: DATA.labels.alt, icon: Captions, placeholder: MEDIA_PLACEHOLDERS.alt, rows: 3 },
            ]}
        />

        {/* Guía de imágenes + ayuda general: un solo bloque, separados por una línea (igual que en works) */}
        <div className="w-full col-span-full flex flex-col gap-2 p-4 bg-mizume-primary text-mizume-primary-foreground rounded-xl">
            <WorkGuide guide={DATA.guide} />
            <HelpForms
                className="border-t border-white/15 pt-2"
                lang={lang}
                helpText={DATA.help}
                policies={["create-imagen"]}
                notes={[DATA.hints.image, DATA.hints.details, DATA.hints.name, DATA.hints.social, DATA.hints.alt]}
            />
        </div>
    </section>
)

type MediaDetailsFieldsProps = Pick<MediaFieldsProps, 'DATA' | 'register' | 'errors' | 'isGallery'>

const FIELD_CLASS = "flex flex-col gap-2"
const LABEL_CLASS = "text-mizume-primary-foreground font-bold flex flex-row items-center gap-2"
const HINT_CLASS = "text-xs opacity-85"

/** Nombre, artista y red social o web: todos opcionales */
const MediaDetailsFields = ({ DATA, register, errors, isGallery }: MediaDetailsFieldsProps) => (
    <div className="bg-mizume-primary text-mizume-primary-foreground border-mizume-secondary border-2 w-full h-full rounded-xl flex flex-col gap-4 p-4 md:p-8">
        <h3 className="font-bold text-title-section italic border-b-2">{DATA.labels.details}</h3>

        <div className="flex flex-col gap-2">
            <FormField
                type="input"
                id="name"
                label={DATA.labels.name}
                icon={Tag}
                placeholder={MEDIA_PLACEHOLDERS.name}
                className={FIELD_CLASS}
                labelClass={LABEL_CLASS}
                {...register('name')}
                readOnly={isGallery}
                error={errors.name?.message}
            />
            {/* Estado, no ayuda: por qué el nombre no se puede cambiar */}
            {isGallery && <p className={HINT_CLASS}>{DATA.hints.gallery}</p>}
        </div>

        <FormField
            type="input"
            id="credit-artist"
            label={DATA.labels.artist}
            icon={Palette}
            placeholder={MEDIA_PLACEHOLDERS.artist}
            className={FIELD_CLASS}
            labelClass={LABEL_CLASS}
            {...register('credit.artist')}
            error={errors.credit?.artist?.message}
        />

        <div className="flex flex-col gap-2">
            <FormField
                type="input"
                id="credit-social"
                label={DATA.labels.social}
                icon={AtSign}
                placeholder={MEDIA_PLACEHOLDERS.social}
                className={FIELD_CLASS}
                labelClass={LABEL_CLASS}
                {...register('credit.social')}
                error={errors.credit?.social?.message}
            />
        </div>
    </div>
)

interface MediaImageFieldProps {
    label: string
    preview: string | null
    register: UseFormRegister<CreateMediaInput>
    error?: string
}

/**
 * Imagen: el recuadro entero es el <label> del input file.
 * object-contain: hay portadas, retratos y paisajes, así que se muestra completa, sin recortar.
 * El input es `sr-only` (no `hidden`) para que siga siendo accesible con teclado.
 */
const MediaImageField = ({ label, preview, register, error }: MediaImageFieldProps) => (
    <div className="flex w-full flex-1 flex-col items-center justify-center gap-3">
        <label className="relative flex w-full min-h-80 flex-1 cursor-pointer flex-col items-center justify-center gap-2 overflow-hidden rounded-xl border-4 border-dotted border-white/50 bg-white/30 transition-colors duration-150 hover-tint focus-within:ring-2 focus-within:ring-input-focus">
            {preview ? (
                <img src={preview} alt={label} className="absolute inset-0 h-full w-full object-contain" />
            ) : (
                <>
                    <span className="font-bold text-mizume-primary-foreground">{label} <RequiredMark note="required" /></span>
                    <ImageIcon className="font-bold text-mizume-primary-foreground" aria-hidden="true" />
                </>
            )}
            <input type="file" accept={IMAGE_TYPES.join(',')} className="sr-only" {...register('image')} />
        </label>
        <InputError message={error} />
    </div>
)
