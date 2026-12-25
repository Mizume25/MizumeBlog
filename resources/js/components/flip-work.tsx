import * as React from 'react'
import { easeOut, motion } from 'motion/react'
import { formatDate, withoutEmpty } from '@/lib/utils'
import { BadgeCheck, Notebook, ShieldAlert } from 'lucide-react'
import { Link, router } from '@inertiajs/react'
import type { WorkRecord } from '@/types/definitions'
import { BlogItems } from '@/core/desktop/utils-components'
import { type WORK_LABELS } from '@/core/desktop/utils-components'
import { WORK_FORM_CONSTANT } from '@/constants/work-form-constants'
import { type Lang, useLangStore } from '@/store/lang-store'
import { AdultBadge } from '@/blocs/bloc-adult-content'

/** El medio con su nombre traducido, no el valor interno («poema» se enseña como «Poesía») */
const mediumLabel = (work: WorkRecord, lang: Lang) => WORK_FORM_CONSTANT[lang].select_medium.options[work.medium]



interface BlogCardWorkProps {
    work: WorkRecord
    labels: WORK_LABELS,
    keyClass?: string,
    labelsClass?: string,
    selectWork?: WorkRecord | null
    onWork?: (v: number) => void,
    /** Ficha de la obra: se abre con doble clic o Enter y, en pantallas táctiles, con un botón detrás de la card */
    href?: string,
}

const FACE = 'absolute inset-0 flex flex-col overflow-hidden rounded-[25px] border-2 border-black shadow-[6px_6px_0px_0px_rgba(0,0,0,1)]   '
const FACE_STYLE: React.CSSProperties = {
    backfaceVisibility: 'hidden',
    WebkitBackfaceVisibility: 'hidden',
}

// desktop (app.css): ancho y ratón. En tablet y móvil, la portada delante y los datos detrás
const DESKTOP_ONLY = 'hidden desktop:flex'
const TOUCH_ONLY   = 'flex desktop:hidden'

/**
 * Moderación de la ficha: fecha de la revisión; si no la hay, "Sin moderar".
 * En la cabecera (no en el bloque de datos, que tiene scroll y en móvil solo está detrás): se ve siempre.
 */
const VerifiedBadge = ({ work, labels }: { work: WorkRecord, labels: WORK_LABELS }) => {
    const date = work.verified_at
    const verified = date !== null
    const text = verified ? formatDate(date) : labels.unverified

    return (
        <span
            title={verified ? `${labels.verified_at}: ${text}` : labels.unverified}
            className={verified
                ? "flex items-center gap-1 rounded-full bg-btn-success px-2 py-1 text-[0.6rem] font-bold text-btn-success-foreground"
                : "flex items-center gap-1 rounded-full border border-btn-warning/50 bg-btn-warning/15 px-2 py-1 text-[0.6rem] font-bold italic text-btn-warning"}
        >
            {verified ? <BadgeCheck size={12} aria-hidden="true" /> : <ShieldAlert size={12} aria-hidden="true" />}
            {verified && <span className="sr-only">{labels.verified_at}: </span>}
            {text}
        </span>
    )
}

/** Cabecera compartida por las dos caras */
const CardHeader = ({ work, labels, lang }: { work: WorkRecord, labels: WORK_LABELS, lang: Lang }) => (
    <header className="flex h-11.5 shrink-0 items-center justify-between gap-2 border-b-2 border-card-border px-4 bg-header text-header-foreground ">
        <h2 className="min-w-0 truncate text-sm font-bold tracking-tight uppercase">
            {work.title.replaceAll('-', ' ')}
        </h2>
        <div className="flex shrink-0 items-center gap-1">
            {work.is_adult && <AdultBadge className="text-[0.6rem]" />}
            <VerifiedBadge work={work} labels={labels} />
            <span className="rounded-full bg-badge text-badge-foreground px-3 py-1 text-[0.6rem] font-bold uppercase">
                {mediumLabel(work, lang)}
            </span>
        </div>
    </header>
)

export const FlipWork = ({ work, labels, selectWork, onWork, href }: BlogCardWorkProps) => {
    const lang = useLangStore((l) => l.lang)
    const [isFlipped, setIsFlipped] = React.useState(false)

    // Se evalúa al ocurrir el evento (no en el render), así no rompe SSR ni portátiles táctiles
    const canHover = () =>
        typeof window !== 'undefined' && window.matchMedia('(hover: hover)').matches

   
    const info = withoutEmpty({
        category: work.category,
        abbreviation: work.abbreviation,
        publish_date: work.publish_date,
        medium: mediumLabel(work, lang),
        authors: work.authors,
    })

    return (
        <div
            role={href ? "link" : "button"}
            tabIndex={0}
            aria-label={href ? `${labels.open}: ${work.title}` : undefined}
            aria-pressed={href ? undefined : isFlipped}
            title={href ? labels.open_hint : undefined}
            // select-none: el doble clic no debe seleccionar el texto
            className={`group relative h-96 w-full cursor-pointer rounded-[25px] focus:outline-none sm:h-80 ${href ? "select-none focus-visible:ring-2 focus-visible:ring-input-focus" : ""}`}
            style={{ perspective: 1000 }}
            onMouseEnter={() => canHover() && setIsFlipped(true)}
            onMouseLeave={() => canHover() && setIsFlipped(false)}
            onClick={() => {
                if (!canHover()) setIsFlipped((f) => !f)
                onWork?.(work.id)
            }}
            // En táctil el doble toque no abre: cada toque gira la card
            onDoubleClick={() => { if (href && canHover()) router.visit(href) }}
            // Solo con teclado: al tocar, el foco la giraría y el clic la devolvería
            onFocus={(e) => { if (e.currentTarget.matches(':focus-visible')) setIsFlipped(true) }}
            onBlur={(e) => { if (!e.currentTarget.contains(e.relatedTarget)) setIsFlipped(false) }}
            onKeyDown={(e) => {
                // Las teclas del botón «Ver obra» son suyas
                if (e.target !== e.currentTarget) return

                if (href && e.key === 'Enter') {
                    router.visit(href)
                } else if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault()
                    setIsFlipped((f) => !f)
                    onWork?.(work.id)
                }
            }}
        >
            <motion.div
                className="relative h-full w-full"
                style={{ transformStyle: 'preserve-3d' }}
                animate={{ rotateY: isFlipped ? 180 : 0 }}
                transition={{ duration: 0.5, ease: easeOut }}
            >
                {/* FRONT: cover izquierda + información derecha */}
                <div className={`${FACE}  ${work.id === selectWork?.id ? "border-4 border-mizume-tertiary rounded-lg" : "" }`} style={FACE_STYLE}>
                    <CardHeader work={work} labels={labels} lang={lang} />

                    <CardMain>
                        <CardSectionLeft work={work} />
                        <CardSectionInfo className={DESKTOP_ONLY} info={info} labels={labels} work={work} />
                    </CardMain>
                </div>

                {/* BACK: extracto de la sinopsis */}
                <div className={`${FACE} ${work.id === selectWork?.id ? "border-4 border-mizume-tertiary rounded-lg" : "" }`} style={{ ...FACE_STYLE, transform: 'rotateY(180deg)' }}>
                    <CardHeader work={work} labels={labels} lang={lang} />
                    <CardSectionSinopsi className={DESKTOP_ONLY}  labels={labels} work={work} />
                    <CardSectionInfo className={TOUCH_ONLY} info={info} labels={labels} work={work} withSinopsi />
                    {href && (
                        <Link
                            href={href}
                            tabIndex={isFlipped ? 0 : -1}
                            onClick={(e) => e.stopPropagation()}
                            className="flex shrink-0 items-center justify-center gap-2 bg-btn-info px-4 py-3 font-bold text-btn-info-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-input-focus [@media(hover:hover)]:hidden"
                        >
                            <Notebook size={18} aria-hidden="true" /> {labels.open}
                        </Link>
                    )}
                </div>
            </motion.div>
        </div>
    )
}

interface CardMainProps {
    children: React.ReactNode
}

const CardMain = ({ children }: CardMainProps) => {
    return (
        <main className="flex h-full flex-row overflow-hidden">
            {children}
        </main>
    )
}

interface CardSectionLeftProps {
    work: WorkRecord
}


/**
 * Portada entera (contain) en un hueco de tamaño fijo: todas las tarjetas miden lo mismo. Lo que sobra
 * lo tapa la misma imagen, ampliada y desenfocada, así el hueco toma los colores de cada portada.
 * Es la misma URL: se descarga una vez. Si una portada enlazada falla, las dos pasan a la tortuga (linked-covers).
 */
const CardSectionLeft = ({ work }: CardSectionLeftProps) => {
    return (
        <section className="relative w-full shrink-0 overflow-hidden bg-mizume-secondary desktop:w-[35%] desktop:border-r-2 desktop:border-black/20">
            {work.cover_url ? (
                <>
                    <img
                        src={work.cover_url}
                        alt=""
                        aria-hidden
                        className="pointer-events-none absolute inset-0 h-full w-full scale-110 object-cover blur-xl brightness-75"
                    />
                    {/* data-cover: la transición de página busca esta imagen, no la del fondo */}
                    <img
                        data-cover={work.slug}
                        src={work.cover_url}
                        alt={`Portada de ${work.title}`}
                        className="relative h-full w-full object-contain object-center"
                    />
                </>
            ) : (
                <div className="flex h-full w-full items-center justify-center text-2xl opacity-30">📖</div>
            )}
        </section>
    )
}

interface CardSectionInfoProps {
    work: WorkRecord,
    info: Record<string, unknown>,
    labels: WORK_LABELS,
    className: string,
    /** Añade la sinopsis al final: en táctil no tiene cara propia */
    withSinopsi?: boolean
}

const CardSectionInfo = ({ work, info, labels, className, withSinopsi = false }: CardSectionInfoProps) => {
    return (
        <section className={`${className} flex-1 flex-col gap-3 overflow-y-auto bg-card-muted p-4 text-card-muted-foreground [&::-webkit-scrollbar]:w-[4px] [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-card-muted-foreground/20`}>
            <BlogItems
                data={info}
                formatKey={(key) => (labels as Record<string, string>)[key] ?? key}
                formatValue={(value, key) => {
                    if (key === 'publish_date' && typeof value === 'string') return formatDate(value)
                    if (key === 'authors' && Array.isArray(value)) {
                        return value
                            .map((a) => [a.name, a.last_name].filter(Boolean).join(' ') || a.pseudonym)
                            .filter(Boolean)
                            .join(', ') || '—'
                    }
                    return String(value ?? '—').replaceAll('_', ' ')
                }}
                keyClass='text-sm capitalize lg:text-md'
                labelClass='justify-self-start wrap-anywhere rounded-lg bg-tag px-2 py-1 text-sm capitalize text-tag-foreground xl:px-3 lg:text-md'
            />

            {work.tags?.length > 0 && (
                <div className="flex flex-wrap gap-1.5">
                    <p className="w-full text-sm capitalize">{labels.tags}:</p>
                    {work.tags.map((tag) => (
                        <span
                            key={tag.id}
                            className="max-w-full wrap-anywhere rounded-lg bg-tag px-2 py-0.5 text-xs text-tag-foreground"
                        >
                            {tag.name}
                        </span>
                    ))}
                </div>
            )}

            {withSinopsi && work.sinopsi && (
                <div>
                    <h3 className="mb-1 text-sm">{labels.sinopsi}:</h3>
                    <p className="hyphens-auto wrap-anywhere text-sm leading-relaxed">{work.sinopsi}</p>
                </div>
            )}
        </section>
    )
}

interface CardSectionSinopsiProps {
    work: WorkRecord,
    labels: WORK_LABELS,
    className: string
}

const CardSectionSinopsi = ({ work, labels, className }: CardSectionSinopsiProps) => {
    return (
        <main className={`${className} flex-1 flex-col overflow-hidden bg-card-muted p-6 text-card-muted-foreground `}>
            <h3 className="mb-2 text-lg font-bold">{labels.sinopsi}</h3>
            <p
                lang="es"
                className="line-clamp-7 hyphens-auto break-words text-start text-xs leading-relaxed sm:text-sm"
            >
                {work.sinopsi}
            </p>
        </main>
    )
}