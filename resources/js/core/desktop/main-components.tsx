/**
 * Componentes de main.tsx
 *
 * La home muestra OBRAS destacadas por el admin (no posts): el carrusel (izquierda) elige una obra
 * y la ficha (derecha) la presenta y enlaza a su índice works/{slug}, donde se ven sus posts destacados.
 */
import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import React from 'react'
import { Link } from '@inertiajs/react'
import { MotionCarousel } from '@/components/animate-ui/components/community/motion-carousel';
import { EmblaOptionsType } from 'embla-carousel';
import { Author, WorkRecord } from '@/types/definitions';
import { ArrowRight } from 'lucide-react'
import UnmoderatedNotice from '@/components/unmoderated-notice';
import { cn, formatDate, withoutEmpty } from '@/lib/utils';
import { BlogItems, type DATA_ENTITIES_TYPE } from '@/core/desktop/utils-components';
import { Lang } from '@/store/lang-store';
import { WORK_FORM_CONSTANT } from '@/constants/work-form-constants';

/**
 *  Interfaces necesarias para la pagina
 */
/** Tipo de Secciones */
export type SectionProps = "left" | "right"

/** Interfaz de Blog Section Prop */
export interface BlogSectionProps {
  variant: SectionProps,
  works: WorkRecord[]
  /** Obra seleccionada en el carrusel (null si la home no tiene obras) */
  work: WorkRecord | null,
  changeWork: (work: WorkRecord) => void
  ENTITIES: DATA_ENTITIES_TYPE,
  lang: Lang,
}

/** Interfaz de Blog props */
export interface BlogCarouselProps {
  works: WorkRecord[]
  changeWork: (work: WorkRecord) => void
}

/**
 * Props de la página main (HomeController).
 *
 * works: obras activadas por el admin para la home, en su orden (Work::onHome()).
 * Cada una con `tags` y `authors` cargados; la portada sale de `cover_url` (no hace falta `media`).
 */
export interface MainProps {
  works: WorkRecord[],
}

/**
 * Contenido hechos prop
 */
export interface BlogContentProps {
  children: React.ReactNode
}

/** Textos propios de la home */
const MAIN_TEXT = {
  es: {
    featured: "Ver sus destacados",
    empty: "Todavía no hay obras destacadas.",
    emptyHint: "Explora todas las obras",
  },
  en: {
    featured: "See featured posts",
    empty: "There are no featured works yet.",
    emptyHint: "Browse all works",
  },
}


/** Contenedor Superior */
export const BlogWidgetWrap = ({ children }: BlogContentProps) => {
  return (
    <div className="grid w-full auto-rows-min grid-cols-1 gap-2 sm:grid-cols-3 sm:gap-4" >
      {children}
    </div>
  )
}

/**
 * Contenedor Inferior
 * Sin max-w-page a propósito: ocupa el mismo ancho que BlogWidgetWrap
 * @param param0
 * @returns
 */
export const BlogMain = ({ children }: BlogContentProps) => {
  return (
    <>
      <div className="flex w-full min-w-0 min-h-85 flex-col-reverse items-stretch justify-center gap-4 rounded-xl bg-mizume-secondary p-4 text-mizume-secondary-foreground lg:flex-row lg:items-center" >
        {children}
      </div>
    </>
  )
}


/** Nombre visible de un author (mismo criterio que Author::display_name en el backend) */
const authorName = (author: Author): string =>
  author.pseudonym || [author.name, author.last_name].filter(Boolean).join(" ")


interface BlogSectionWorkProps {
  work: WorkRecord,
  ENTITIES: DATA_ENTITIES_TYPE,
  lang: Lang,
}

/**
 * Ficha de la obra seleccionada: datos, tags, sinopsis y acceso a su índice de destacados.
 * Los campos se listan de forma explícita: los nuevos campos del modelo no aparecen solos.
 * @xl mide BlogSection (@container), no la ventana: con el sidebar abierto la ficha es mucho más estrecha.
 */
const BlogSectionWork = ({ work, ENTITIES, lang }: BlogSectionWorkProps) => {

  const TEXT = MAIN_TEXT[lang]
  const LABELS = ENTITIES.work
  const sinopsi = work.sinopsi?.trim()

  const info = withoutEmpty({
    category: work.category,
    medium: WORK_FORM_CONSTANT[lang].select_medium.options[work.medium],
    publish_date: work.publish_date,
    authors: work.authors ?? [],
    // Fecha de verificación de la ficha; sin ella, ya lo avisa UnmoderatedNotice en la cabecera
    verified_at: work.verified_at,
  })

  return (
    <div className="flex h-full w-full flex-col gap-4 p-3 sm:p-4">

      {/* Cabecera: título, aviso de ficha pendiente y acceso al índice de la obra */}
      <div className="flex w-full flex-col items-center justify-between gap-3 rounded-2xl bg-mizume-primary p-3 sm:p-4 @xl:flex-row @xl:gap-4">
        <div className="flex min-w-0 flex-col items-center gap-1 @xl:items-start">
          {/* Sobre crema: su propio color, no el blanco con sombra de .title */}
          <h2 className="min-w-0 w-full truncate text-center text-title-section font-bold tracking-tight text-mizume-primary-foreground @xl:text-start">
            {work.title}
          </h2>
          {work.status === "pending" && <UnmoderatedNotice />}
        </div>

        <Link
          href={route('works.show', work.slug)}
          prefetch
          className="flex shrink-0 items-center gap-2 rounded-xl bg-mizume-tertiary px-4 py-2 text-sm font-semibold text-mizume-tertiary-foreground transition-transform duration-300 hover:scale-105"
        >
          {TEXT.featured}
          <ArrowRight className="size-icon" />
        </Link>
      </div>


      <div className="flex w-full flex-1 flex-col gap-4 rounded-2xl bg-mizume-primary p-3 text-mizume-primary-foreground sm:p-4 @xl:flex-row @xl:gap-0 @xl:p-6">

        {/* Datos + tags. Sin sinopsis ocupan todo el bloque, sin la línea que los separa de ella */}
        <div className={cn(
          "flex w-full min-w-0 flex-col gap-3 @xl:justify-start @xl:gap-5",
          sinopsi && "border-b-2 border-mizume-primary-foreground/60 pb-4 @xl:w-1/2 @xl:border-b-0 @xl:border-r-2 @xl:pb-0 @xl:pr-6",
        )}>
          <BlogItems
            data={info}
            formatKey={(key) => (LABELS as Record<string, string>)[key] ?? key}
            formatValue={(value, key) => {
              if ((key === 'publish_date' || key === 'verified_at') && typeof value === 'string') return formatDate(value)
              if (key === 'authors' && Array.isArray(value)) {
                return (value as Author[]).map(authorName).filter(Boolean).join(', ')
              }
              return String(value).replaceAll('_', ' ')
            }}
            keyClass="text-sm capitalize @xl:text-lg"
            labelClass="justify-self-start break-words rounded-lg bg-tag px-2 py-1 text-sm capitalize text-tag-foreground @xl:px-3 @xl:text-base"
          />

          {work.tags?.length > 0 && (
            <div className="flex flex-wrap gap-2">
              <p className="w-full text-sm capitalize @xl:text-lg">{LABELS.tags}:</p>

              {work.tags.map((tag) => (
                <span
                  key={tag.id}
                  className="max-w-full wrap-anywhere rounded-lg bg-tag px-2 py-1 text-xs text-tag-foreground @xl:px-3 @xl:text-sm"
                >
                  {tag.name}
                </span>
              ))}
            </div>
          )}
        </div>

        {/* Sinopsis (llega ya en el idioma activo) */}
        {sinopsi && (
          <div className="min-w-0 @xl:flex @xl:w-1/2 @xl:flex-col @xl:justify-center @xl:pl-6">
            <h2 className="mb-2 text-title-section font-bold">{LABELS.sinopsi}</h2>
            <p
              lang={lang}
              className="hyphens-auto break-words text-start text-sm leading-relaxed @xl:text-base"
            >
              {sinopsi}
            </p>
          </div>
        )}
      </div>
    </div>
  )
}


/** Sin obras en la home: el admin aún no ha activado ninguna */
const BlogSectionEmpty = ({ lang }: { lang: Lang }) => {
  const TEXT = MAIN_TEXT[lang]

  return (
    <div className="flex h-full min-h-60 w-full flex-col items-center justify-center gap-3 p-6 text-center">
      <BlocTurtleMessage status="dead" text={TEXT.empty} className="p-0" />
      <Link
        href={route('works.index')}
        className="flex items-center gap-2 text-sm font-semibold underline-offset-4 hover:underline"
      >
        {TEXT.emptyHint}
        <ArrowRight className="size-icon-sm" />
      </Link>
    </div>
  )
}


export const BlogSection = ({ variant, works, work, changeWork, ENTITIES, lang }: BlogSectionProps) => {
  const style = variant === "left" ? "border-mizume-fourthary" : "bg-mizume-fourthary border-mizume-primary"

  const component = !work
    ? <BlogSectionEmpty lang={lang} />
    : variant === "left"
      ? <BlogCarousel works={works} changeWork={changeWork} />
      : <BlogSectionWork work={work} ENTITIES={ENTITIES} lang={lang} />

  return (
    <div className={`@container min-w-0 lg:w-[50%] h-full border-4 rounded-2xl ${style}`}>
      {component}
    </div>
  );
}



const BlogCarousel = ({ works, changeWork }: BlogCarouselProps) => {
  /**
   * containScroll: false → un snap por slide aunque Embla desactive el loop por falta de slides
   * (selectedScrollSnap() se usa como índice de works). align center encaja con el scale del activo.
   */
  const OPTIONS: EmblaOptionsType = { loop: true, align: 'center', containScroll: false };
  return <MotionCarousel slides={works} options={OPTIONS} changeWork={changeWork} />;
};
