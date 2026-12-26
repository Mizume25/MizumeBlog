import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import { Link } from '@inertiajs/react';

/** Stores */
import { Lang, useLangStore } from '@/store/lang-store';

/** Hooks */
import { useEffect, useState } from 'react';

import { TurtleService } from '@/custom/services';

/** Types */
import { Author, MediaCredit, Paginated, PostLocales, PostRecord, SeriesGroup, User, UserType, WorkRecord } from '@/types/definitions';
import { ValueOrder } from '@/lib/order';
import { ArticleProps, PageProgressProps, PostManageTab, WorkCommunity } from '@/types/custom/work-show-types';
import { Nodo } from '@/services/MarkdownService';
/* Constantes */
import { DATA_WORK_SHOW_TYPE } from '@/constants/work-show-constants';
import { WORK_FORM_CONSTANT } from '@/constants/work-form-constants';
import { detailRows, WORK_DETAILS } from "@/constants/work-details-constants"

import MarkdownRenderer from '../post/MarkdownRenderer';
import ShareDialog from '../post/ShareDialog';

/** Utilidades */
import { BlogProfile, FilterOrderBy, FilterSearch, WORK_LABELS } from './utils-components';
import { Pagination } from '@/components/paginator';
import { BlogShowTrigger } from '@/layouts/app/blog-show';
import { useBlogShowContext } from '@/hooks/custom/use-blog-show';
import { BlogShowSidebarContent } from '@/layouts/app/blog-show-components';
import { BlocLabel } from '@/blocs/bloc-filter';
import { Button as UIButton } from '@/components/ui/button';
import RevertButton from '@/components/revert-buttono';
import { Button } from '@/components/animate-ui/components/buttons/button';
import { FlipWork } from '@/components/flip-work';
import { MOVE } from '@/lib/motion';
import LocaleBadges from '@/components/locale-badges';
import UnmoderatedNotice from '@/components/unmoderated-notice';
import {
    ListBox,
    ListBoxItem,
    Popover,
    SelectionIndicator,
    SelectValue,
} from '@animate-ui/react/primitives/react-aria';
import { BlocTabs } from '@/blocs/bloc-manage-info';
import { BlocTurtleMessage } from '@/blocs/bloc-turtle';
import { cn, PaginatedText } from '@/lib/utils';

// Select y Button no los exporta animate-ui: vienen de react-aria-components
import { Button as AriaButton, Select } from 'react-aria-components';

/** Iconos */
import { Calendar, FilterIcon, RotateCcw, ArrowLeft, RotateCw, Search, UserCircle2, Download, Plus, NotebookText, Users, UserPlus, Send, PenLine, Pencil, Library } from 'lucide-react';

/**
 * Barra de progreso de lectura del post por secciones.
 * Progreso = (sección actual + 1) / total: la última sección es el 100%.
 * Sticky: se queda pegada arriba y solo ocupa el ancho de la columna.
 */
export function PageProgress({ section, total }: PageProgressProps) {
    const reduce = useReducedMotion();
    const progress = total > 0 ? Math.min((section + 1) / total, 1) : 0;

    return (
        <div
            role="progressbar"
            aria-valuemin={1}
            aria-valuemax={total}
            aria-valuenow={section + 1}
            className="sticky top-0 z-30 h-1 w-full overflow-hidden rounded-full bg-mizume-primary-foreground/10"
        >
            <motion.div
                className="bg-mizume-fourthary-foreground h-full origin-left"
                initial={false}
                animate={{ scaleX: progress }}
                transition={reduce ? { duration: 0 } : { type: 'spring', stiffness: 250, damping: 40, bounce: 0 }}
            />
        </div>
    );
}

/**
 * Artículo sin scroll propio: crece con su contenido y hace scroll la página.
 */
export function Article({ children, className }: ArticleProps) {
    return <article className={cn('w-full max-w-none py-6', className)}>{children}</article>;
}

interface SmoothCollapseProps {
    show: boolean,
    children: React.ReactNode,
    className?: string
}

/**
 * Muestra/oculta su contenido animando altura (grid-rows 0fr ↔ 1fr), opacidad y un leve desplazamiento.
 * El contenido sigue montado para que la salida también se anime.
 */
export const SmoothCollapse = ({ show, children, className }: SmoothCollapseProps) => {

    // Solo se permite overflow visible cuando la expansión ha terminado (evita recortar hovers como scale)
    const [settled, setSettled] = useState(show);

    useEffect(() => {
        if (!show) setSettled(false);
    }, [show]);

    return (
        <div
            inert={!show}
            aria-hidden={!show}
            onTransitionEnd={(e) => {
                if (e.target === e.currentTarget && e.propertyName === 'grid-template-rows' && show) setSettled(true);
            }}
            className={cn(
                'grid transition-[grid-template-rows,opacity] duration-300 ease-in-out motion-reduce:transition-none',
                show ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0 pointer-events-none',
            )}
        >
            <div className={cn('min-h-0', show && settled ? 'overflow-visible' : 'overflow-hidden')}>
                <div className={cn(
                    'transition-transform duration-300 ease-in-out motion-reduce:transition-none',
                    show ? 'translate-y-0' : '-translate-y-4',
                    className,
                )}>
                    {children}
                </div>
            </div>
        </div>
    );
};

/* ═══════════════════════════ Página works/show/index ═══════════════════════════ */

interface PostsListProps {
    paginated: Paginated<PostRecord>,
    lang: Lang,
    DATA: DATA_WORK_SHOW_TYPE,
    work: WorkRecord,
}

/** Listado de posts del work: cada tarjeta es un enlace a su página (con prefetch al pasar el ratón) */
export const PostsList = ({ paginated, lang, DATA, work }: PostsListProps) => {
    return (
        <div className='w-full h-full grid grid-cols-1 gap-6'>

            {paginated.data.length !== 0 ? (
                paginated.data.map((p) => (
                    <PostItem record={p} work={work} lang={lang} key={p.id} />
                ))
            ) : (
                <div className="col-span-full flex items-center justify-center flex-row gap-5">
                    <p className='text-mizume-secondary-foreground'>{DATA.error.withOutPosts}</p>
                    <img src={TurtleService.onPath("dead")} alt={TurtleService.onName("dead")} className="h-30 w-30" />
                </div>
            )}

            <div className="col-span-full">
                <Pagination
                    prevUrl={paginated.prev_page_url}
                    nextUrl={paginated.next_page_url}
                    current={paginated.current_page}
                    last={paginated.last_page}
                    labels={PaginatedText[lang]}
                    classBTN='rounded-full border-2 border-mizume-primary-foreground bg-mizume-primary text-mizume-primary-foreground px-4 py-1.5 text-sm font-bold shadow-[3px_3px_0px_0px_rgba(0,0,0,1)]'
                    spanClass='text-sm font-bold text-mizume-secondary-foreground'
                />
            </div>
        </div>
    )
}

interface PostItemProps {
    record: PostRecord,
    work: WorkRecord,
    lang: Lang,
}

const PostItem = ({ record, work, lang }: PostItemProps) => {
    return (
        <Link
            href={route('works.posts.show', [work.slug, record.id])}
            prefetch
            preserveScroll
            className='bg-card-header text-card-header-foreground flex flex-col justify-between p-5 rounded-xl gap-4 shadow-sm transition-transform duration-300 hover:scale-103 cursor-pointer'
        >

            <div className='flex items-center justify-between gap-3 w-full'>
                <div className='min-w-0'>
                    <BlogProfile name={record.user.name} seed={record.user.uuid} className='w-10 h-10 rounded-full border-[3px] border-mizume-primary flex items-center justify-center  ' />
                    <p className='wrap-anywhere'>{record.user.name}</p>
                </div>
                <span className='shrink-0 text-sm opacity-80'>{record.publish_date}</span>
            </div>

            {/* Título + idiomas con contenido (ES / EN) */}
            <div className='flex flex-wrap items-start justify-between gap-x-3 gap-y-1'>
                <h2 className='min-w-0 text-xl font-semibold tracking-tight wrap-anywhere'>{record.title}</h2>
                {record.locales && <LocaleBadges locales={record.locales} lang={lang} className='pt-1.5' />}
            </div>
        </Link>
    )
}

interface PostsFilterHeaderProps {
    search: string,
    setSearch: (v: string) => void,
    onFilter: () => void,
    onReset: () => void,
    orderBy: ValueOrder,
    setOrderBy: (v: ValueOrder) => void,
    onRevert: () => void,
    DATA: DATA_WORK_SHOW_TYPE,
}

/** Cabecera de filtros del listado: búsqueda por usuario, orden y acciones */
export const PostsFilterHeader = ({ search, setSearch, onFilter, onReset, orderBy, setOrderBy, onRevert, DATA }: PostsFilterHeaderProps) => {
    return (
        <div className='@container w-full rounded-2xl bg-mizume-primary mb-5'>
            <div className='p-4 grid grid-cols-1 @xl:grid-cols-2 @5xl:grid-cols-12 gap-4 *:min-w-0'>
                {/* Búsqueda por usuario */}
                <BlocLabel
                    className='@5xl:col-span-6'
                    icon={Search}
                    title={DATA.search.label}
                    titleStyles='title ms-2'
                >
                    <FilterSearch
                        search={search}
                        onFilter={onFilter}
                        setSearch={setSearch}
                        content="bg-input-border rounded-md p-1"
                        inputClass="w-full bg-input text-input-foreground placeholder:text-input-placeholder p-2 rounded-md outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
                        placeholder={DATA.search.placeholder}
                    />
                </BlocLabel>

                {/* Orden */}
                <BlocLabel
                    className='@5xl:col-span-3'
                    icon={Calendar}
                    title={DATA.orderBy.title}
                    titleStyles='title mx-2'
                    sideTitle={<RevertButton onToggle={onRevert} className="ms-auto bg-btn-info text-btn-info-foreground hover:bg-btn-info-foreground hover:text-btn-info" />}
                >
                    <FilterOrderBy value={orderBy} onChange={setOrderBy} options={DATA.orderBy.types} />
                </BlocLabel>

                {/* Acciones */}
                <div className='@xl:col-span-2 @5xl:col-span-3 flex flex-col @md:flex-row @5xl:flex-col gap-2 justify-center *:min-w-0 @md:*:flex-1 @5xl:*:flex-none'>
                    <UIButton className="bg-btn-success text-btn-success-foreground cursor-pointer text-md py-6" onClick={onFilter}>
                        <FilterIcon />
                        {DATA.apply}
                    </UIButton>
                    <UIButton variant={"ghost"} className="bg-btn-danger text-btn-danger-foreground cursor-pointer text-md py-6" onClick={onReset}>
                        <RotateCcw />
                        {DATA.reset}
                    </UIButton>
                </div>
            </div>
        </div>
    )
}

/* ═══════════════════════════ Páginas de un post ═══════════════════════════ */

interface PostHeaderProps {
    post: PostRecord,
    /** Hueco para lo que aporta cada página (p. ej. el selector de secciones en posts) */
    children?: React.ReactNode,
    /** Acción del dueño (switch de edición). Sin ella, el PDF y Compartir ocupan también su columna */
    action?: React.ReactNode,
}

/**
 * Cabecera del post abierto (la pinta el layout, común a posts / comments / reports).
 * El reparto depende del ancho de la cabecera, no del de la pantalla: con las dos barras laterales queda estrecha.
 * - Muy estrecho (móvil): una columna, la acción (idiomas y switch de edición) arriba y [PDF | Compartir] debajo.
 * - Estrecho: 2 filas, [extra (selector de secciones)] y [acción (idiomas y switch de edición) | PDF y Compartir].
 * - Desde @3xl: una fila, [extra | acción | PDF y Compartir]. Sin acción, PDF y Compartir ocupan también su columna.
 *
 * Compartir lo ve cualquiera, pero no en un artículo sin publicar: el enlace daría 404 a los demás.
 */
export const PostHeader = ({ post, children, action }: PostHeaderProps) => {

    const shareable = post.type !== 'article'
        || (!!post.publish_date && post.publish_date.slice(0, 10) <= new Date().toISOString().slice(0, 10));

    const button = 'flex min-w-0 flex-auto flex-row justify-center items-center min-h-15 gap-2 py-2 px-3 rounded-xl duration-300 transform-transition';

    return (
        <div className='w-full rounded-2xl bg-mizume-primary mb-5'>
            <div className='@container w-full p-4'>
                <div className='grid grid-cols-1 @min-[22rem]:grid-cols-[minmax(0,1fr)_auto] items-stretch gap-3 @3xl:grid-cols-3 @3xl:items-center @3xl:gap-4'>
                    {/* min-w-0: sin él, un hijo con min-width propio desbordaría su columna */}
                    {children && <div className='min-w-0 empty:hidden @min-[22rem]:col-span-2 @3xl:col-span-1'>{children}</div>}

                    {action && <div className='min-w-0 @3xl:col-start-2'>{action}</div>}

                    <div className={cn('flex w-full min-w-0 gap-3', action ? '@3xl:col-start-3' : '@min-[22rem]:col-span-2 @3xl:col-start-2')}>
                        <a href={route('post.pdf', post.id)} className={cn(button, 'bg-btn-danger text-btn-danger-foreground hover:bg-btn-danger-foreground hover:text-btn-danger')}>
                            <Download aria-hidden='true' className='shrink-0' />
                            <span>PDF</span>
                        </a>
                        {shareable && <ShareDialog title={post.title} className={cn(button, 'bg-btn-info text-btn-info-foreground hover:bg-btn-info-foreground hover:text-btn-info')} />}
                    </div>
                </div>
            </div>
        </div>
    )
}

/** Desplazamiento horizontal (px) de la transición entre secciones */
const SECTION_SHIFT = 60;

/**
 * Transición entre secciones: `dir` = 1 avanza (entra por la derecha y sale por la izquierda),
 * `dir` = -1 vuelve (entra por la izquierda y sale por la derecha).
 */
const sectionVariants = {
    enter: (dir: 1 | -1) => ({ x: dir * SECTION_SHIFT, opacity: 0 }),
    center: { x: 0, opacity: 1 },
    exit: (dir: 1 | -1) => ({ x: -dir * SECTION_SHIFT, opacity: 0 }),
};

interface PostSectionsProps {
    postId: number,
    body: string,
    section: number,
    direction: 1 | -1,
}

/** Sección actual del markdown con transición lateral entre secciones */
export const PostSections = ({ postId, body, section, direction }: PostSectionsProps) => {
    const reduce = useReducedMotion();

    return (
        <div data-post-content className='w-full h-full overflow-x-hidden'>
            <AnimatePresence mode="wait" initial={false} custom={direction}>
                <motion.div
                    key={`${postId}-${section}`}
                    custom={direction}
                    variants={reduce ? undefined : sectionVariants}
                    initial="enter"
                    animate="center"
                    exit="exit"
                    transition={MOVE}
                >
                    <MarkdownRenderer content={body} className="mb-12" selectedId={"hola"} />
                </motion.div>
            </AnimatePresence>
        </div>
    )
}

interface PostSidebarProps {
    DATA: DATA_WORK_SHOW_TYPE,
    /** Índice del post. Sin índice (listado, comentarios, reportes) se muestra el mensaje vacío */
    index?: Nodo[],
    /** Clic en un nodo del índice (recibe su id, p. ej. "2.1") */
    onIndex?: (id: string) => void
}

/** Sidebar del show: índice del post o mensaje con tortuga cuando la página no aporta índice */
export const PostSidebar = ({ DATA, index, onIndex }: PostSidebarProps) => {

    const { setOpenMobile } = useBlogShowContext();

    /** En móvil el índice tapa el contenido: se cierra al elegir */
    const onSelect = (n: Nodo) => {
        setOpenMobile(false);
        onIndex?.(n.id);
    }

    if (index?.length) return <BlogShowSidebarContent data={index} onSelect={onSelect} />;

    return <BlocTurtleMessage status="smile" text={DATA.sidebar.empty} />;
}

interface BlocBackProps {
    text: string,
    href: string,
    className?: string,
    /** Solo icono (aside plegado) */
    compact?: boolean
}

/** Volver al listado del work. El span de columnas lo decide el padre (className) */
export const BlocBack = ({ text, href, className, compact = false }: BlocBackProps) => {
    return (
        <div className={cn('flex flex-row items-center justify-center', compact ? 'size-9' : 'h-15', className)}>
            <Link
                href={href}
                prefetch
                preserveScroll
                aria-label={text}
                title={compact ? text : undefined}
                className={cn(
                    'bg-mizume-primary text-mizume-primary-foreground flex h-full w-full flex-row items-center justify-center gap-2 rounded-md text-sm font-medium cursor-pointer transform-transition hover:-translate-x-1 ease-in-out duration-200',
                    compact ? 'px-0' : 'px-6',
                )}
            >
                <ArrowLeft className='size-4 shrink-0' />
                {!compact && text}
            </Link>
        </div>
    )
}

/**
 * Volver del asideHeader: se reduce a solo icono cuando el aside está plegado (w-12).
 * Debe renderizarse dentro de <BlogShow> (lee su contexto).
 */
export const WorkShowAsideBack = ({ text, href }: Omit<BlocBackProps, 'compact' | 'className'>) => {
    const { openDesktop } = useBlogShowContext();
    return <BlocBack text={text} href={href} compact={!openDesktop} />
}

interface PostTabsBarProps {
    /** Pestaña activa: la decide la página actual, no un estado */
    active: PostManageTab,
    /** Navega a la página de la pestaña */
    onTab: (tab: PostManageTab) => void,
    DATA: DATA_WORK_SHOW_TYPE,
    post: PostRecord | undefined
}

/**
 * Datos del post junto a las pestañas: título arriba, fecha · autor debajo.
 * Cabe en h-16 para no romper la alineación con WorkShowAsideHeader (h-24).
 */
const PostTabsInfo = ({ post }: { post: PostRecord }) => {
    return (
        <div className="flex h-16 min-w-0 flex-col justify-center gap-1 rounded-2xl bg-mizume-fourthary px-4 py-2 @xl:flex-1">
            {/* truncate + title: los títulos largos no rompen el layout y se leen al pasar el ratón */}
            <h1 className="title truncate text-base" title={post.title}>{post.title}</h1>

            <div className="flex min-w-0 flex-row items-center gap-3 text-header-muted">
                <span className="flex shrink-0 items-center gap-1 whitespace-nowrap">
                    <Calendar className="size-3.5" />
                    {post.publish_date}
                </span>
                <span className="flex min-w-0 items-center gap-1">
                    <UserCircle2 className="size-3.5 shrink-0" />
                    <span className="truncate" title={post.user.name}>{post.user.name}</span>
                </span>
            </div>
        </div>
    )
}

/**
 * Barra de pestañas del post (posts / comments / reports) con los datos del post al lado.
 * Container query: estrecho → info encima, BlocTabsSelect debajo · @xl → info | select
 * · @3xl → info | BlocTabs (mismo valor).
 */
const PostTabsBar = ({ active, onTab, DATA, post }: PostTabsBarProps) => {
    return (
        <div className="@container w-full rounded-xl bg-mizume-secondary/80 p-4">
            <div className="flex flex-col gap-4 @xl:flex-row @xl:items-center">

                {post && <PostTabsInfo post={post} />}

                <div className="flex min-w-0 flex-row items-center gap-4 @xl:flex-1">
                    <BlocTabs tabs={DATA.postManage.POST_TABS} labels={DATA.postManage.TAB_LABELS} value={active} onChange={onTab} className='hidden @3xl:flex flex-1 h-16 items-center justify-center rounded-2xl bg-mizume-fourthary px-8 py-2' />

                    <BlocTabsSelect tab={active} onTab={onTab} DATA={DATA} className='@3xl:hidden flex flex-1 h-16 items-center rounded-2xl bg-mizume-fourthary px-4 py-2' />

                    {/* En móvil es la única forma de abrir el aside: la card (donde estaba) queda oculta */}
                    {active === "posts" && (
                        <BlogShowTrigger className="text-mizume-secondary-foreground bold shrink-0" />
                    )}
                </div>
            </div>
        </div>
    )
}

/**
 * Subheader del show (solo ancho de la columna main): la barra de pestañas
 * aparece cuando hay un post abierto, a la vez que se pliega la card del work.
 */
export const WorkShowTabsBar = ({ show, ...props }: PostTabsBarProps & { show: boolean }) => {
    return (
        <SmoothCollapse show={show}>
            <div className="pt-4">
                <PostTabsBar {...props} post={props.post} />
            </div>
        </SmoothCollapse>
    )
}

interface WorkShowAsideHeaderProps {
    show: boolean,
    children?: React.ReactNode
}

/**
 * Hueco encima del aside (misma fila que WorkShowTabsBar, solo lg+).
 * Misma altura que la barra de pestañas: pt-4 + p-4 + h-16 = h-24.
 */
export const WorkShowAsideHeader = ({ show, children }: WorkShowAsideHeaderProps) => {
    return (
        <SmoothCollapse show={show}>
            <div className="pt-4">
                <div className="flex h-24 items-center justify-center rounded-xl bg-mizume-secondary/80">
                    {children}
                </div>
            </div>
        </SmoothCollapse>
    )
}

interface WorkShowHeaderProps {
    work: WorkRecord,
    WORK: WORK_LABELS,
    /** true = hay un post abierto: la card se pliega */
    collapsed: boolean,
    /** Solo en el listado: en las páginas de un post la cabecera está plegada y no llega */
    community?: WorkCommunity,
    /** Rol de quien mira: decide el botón contextual */
    role: UserType,
    DATA: DATA_WORK_SHOW_TYPE,
}

/**
 * Cabecera a ancho completo del show: card del work, se pliega al abrir un post.
 * Columna derecha (lo que la carta no cuenta): publicaciones de la obra arriba;
 * autores y botón según quién mira abajo. En móvil se apila debajo de la carta.
 */
export const WorkShowHeader = ({ work, WORK, collapsed, community, role, DATA }: WorkShowHeaderProps) => {
    return (
        <>
            <div className={`grid transition-[grid-template-rows] duration-300 ease-in-out motion-reduce:transition-none ${collapsed ? "grid-rows-[0fr]" : "grid-rows-[1fr]"}`}>
                <div className="overflow-hidden">
                    <div className={`grid min-h-45 w-full grid-cols-1 gap-4 rounded-xl bg-mizume-secondary/80 p-4 xl:grid-cols-4 xl:grid-rows-2 transition-all duration-300 ease-in-out motion-reduce:transition-none ${collapsed ? "-translate-y-full opacity-0 pointer-events-none" : "translate-y-0 opacity-100"}`}>

                        <div className="xl:col-span-2 xl:row-span-2 flex min-h-25 flex-col gap-3 items-start justify-center rounded-2xl bg-mizume-secondary p-4 text-mizume-secondary-foreground">
                            {work.status === 'pending' && <UnmoderatedNotice />}
                            {/* Destino de la portada que viene de una lista (app.css, work-cover) */}
                            <div data-work-cover className="w-full">
                                <FlipWork work={work} labels={WORK} />
                            </div>
                            {work.cover_credit && <CoverCredit credit={work.cover_credit} label={DATA.header.cover_credit} />}
                            {work.external_source?.url && (
                                <a href={work.external_source.url} target="_blank" rel="noopener noreferrer" className="text-xs text-mizume-secondary-foreground underline underline-offset-2 opacity-90 hover:opacity-100">
                                    {DATA.header.source(work.external_source.name)} <span aria-hidden="true">↗</span>
                                </a>
                            )}
                            {work.external_source?.license && (
                                <p className="text-xs text-mizume-secondary-foreground opacity-90">
                                    {DATA.header.license(work.external_source.name)}{' '}
                                    <a href={work.external_source.license.url} target="_blank" rel="noopener noreferrer" className="underline underline-offset-2">{work.external_source.license.name}</a>.
                                </p>
                            )}
                            <WorkSynonyms synonyms={work.synonyms ?? []} TEXT={DATA.header.synonyms} />
                            <WorkFacts work={work} />
                            <Link href={route('claims.create', { work: work.id })} className="text-xs text-mizume-secondary-foreground underline underline-offset-2 opacity-90 hover:opacity-100">
                                {DATA.header.claim}
                            </Link>
                        </div>

                        {community && <WorkCommunityCard community={community} DATA={DATA} />}

                        <div className="xl:col-span-2 flex flex-col gap-3 rounded-2xl bg-mizume-primary p-4 text-mizume-primary-foreground">
                            <WorkAuthorsLinks work={work} DATA={DATA} />
                            <WorkContextAction role={role} ownPost={community?.ownPost ?? null} workSlug={work.slug} seriesId={work.groups?.[0]?.id ?? null} DATA={DATA} />
                        </div>

                        <WorkGroups groups={work.groups ?? []} workId={work.id} TEXT={DATA.header.groups} />
                    </div>
                </div>
            </div>
        </>
    );

};

/**
 * Serie de la obra y, si la hay, su universo: las demás obras con su medio y su año.
 * El nombre lleva al listado filtrado. Nada si la obra no tiene serie.
 */
const WorkGroups = ({ groups, workId, TEXT }: {
    groups: SeriesGroup[],
    workId: number,
    TEXT: DATA_WORK_SHOW_TYPE['header']['groups'],
}) => {
    const lang = useLangStore((l) => l.lang)
    const mediums = WORK_FORM_CONSTANT[lang].select_medium.options

    if (!groups.length) return null

    return (
        <section aria-label={TEXT.series} className="xl:col-span-4 grid gap-4 rounded-2xl bg-mizume-primary p-4 text-mizume-primary-foreground md:auto-cols-fr md:grid-flow-col">
            {groups.map((group, index) => (
                <div key={group.id} className="flex min-w-0 gap-4">
                    {group.cover_url && <img src={group.cover_url} alt="" loading="lazy" className="aspect-2/3 w-20 shrink-0 self-start rounded-lg object-cover" />}
                    <div className="flex min-w-0 flex-1 flex-col gap-2">
                    <h2 className="border-b-2 text-lg font-bold italic">
                        {/* El segundo grupo siempre es un universo; el primero, si contiene series */}
                        {index > 0 || group.series.length > 0 ? TEXT.universe : TEXT.series}:{" "}
                        <Link href={route('works.index', { series: group.id })} className="underline underline-offset-4 hover:opacity-80">{group.name}</Link>
                    </h2>
                    <ul className="flex flex-col gap-1 text-sm">
                        {group.works.map((w) => (
                            <li key={w.id} className="flex flex-wrap items-baseline gap-x-2">
                                {w.id === workId
                                    ? <strong aria-current="page">{w.title}</strong>
                                    : <Link href={route('works.show', w.slug)} className="underline underline-offset-2 hover:opacity-80">{w.title}</Link>}
                                <span className="opacity-85">{[mediums[w.medium], w.year].filter(Boolean).join(" · ")}</span>
                                {w.id === workId && <span className="text-xs italic opacity-85">{TEXT.current}</span>}
                            </li>
                        ))}
                        {group.series.map((s) => (
                            <li key={`series-${s.id}`} className="flex flex-wrap items-baseline gap-x-2">
                                <Link href={route('works.index', { series: s.id })} className="font-bold underline underline-offset-2 hover:opacity-80">{s.name}</Link>
                                <span className="opacity-85">{TEXT.works(s.total)}</span>
                            </li>
                        ))}
                    </ul>
                    {group.total > group.works.length && (
                        <Link href={route('works.index', { series: group.id })} className="self-start text-xs font-bold underline underline-offset-2 hover:opacity-80">{TEXT.all(group.total)}</Link>
                    )}
                    </div>
                </div>
            ))}
        </section>
    )
}

/** «Portada: Hardcover ↗». El enlace solo si social es una URL (Media::credit ya lo comprueba) */
const CoverCredit = ({ credit, label }: { credit: MediaCredit, label: string }) => (
    <p className="text-xs text-mizume-secondary-foreground opacity-90">
        {label}:{" "}
        {credit.social_url
            ? <a href={credit.social_url} target="_blank" rel="noopener noreferrer" className="underline underline-offset-2 hover:opacity-100">{credit.artist}</a>
            : credit.artist}
    </p>
)

const SYNONYMS_SHOWN = 4

/** «También conocida como…»: los primeros y un botón para ver todos. Nada si no hay */
const WorkSynonyms = ({ synonyms, TEXT }: { synonyms: string[], TEXT: DATA_WORK_SHOW_TYPE['header']['synonyms'] }) => {
    const [all, setAll] = useState(false)

    if (!synonyms.length) return null

    const shown = all ? synonyms : synonyms.slice(0, SYNONYMS_SHOWN)

    return (
        <div className="flex flex-col gap-1 text-sm">
            <h2 className="text-xs font-bold uppercase tracking-wide opacity-80">{TEXT.title}</h2>
            <p id="work-synonyms">
                {shown.map((synonym, index) => (
                    <span key={`${synonym}-${index}`}>
                        {index > 0 && <span aria-hidden="true" className="opacity-85"> · </span>}
                        {/* Sin idioma: AniList y VNDB no lo dicen; mejor que lo lea la voz del navegador tal cual */}
                        <span lang="">{synonym}</span>
                    </span>
                ))}
            </p>
            {synonyms.length > SYNONYMS_SHOWN && (
                <button type="button" onClick={() => setAll(!all)} aria-expanded={all} aria-controls="work-synonyms" className="self-start text-xs font-bold underline underline-offset-2 hover:opacity-80">
                    {all ? TEXT.less : `${TEXT.all} (${synonyms.length})`}
                </button>
            )}
        </div>
    )
}

/** Detalles de la obra como etiquetas y, aparte, sus enlaces. Nada si no tiene */
const WorkFacts = ({ work }: { work: WorkRecord }) => {
    const lang = useLangStore((l) => l.lang)
    const T = WORK_DETAILS[lang]
    const rows = detailRows(Array.isArray(work.details) ? null : work.details, work.medium, lang)
    const links = work.links ?? []

    return (
        <>
            {rows.length > 0 && (
                <dl aria-label={T.show.title} className="flex flex-wrap gap-2 text-xs">
                    {rows.map(({ field, label, value }) => (
                        <div key={field} className="flex max-w-full gap-1 rounded-full bg-mizume-primary px-3 py-1 text-mizume-primary-foreground">
                            <dt>{label}:</dt>
                            <dd className="min-w-0 truncate font-bold" title={value}>{value}</dd>
                        </div>
                    ))}
                </dl>
            )}
            {links.length > 0 && (
                <div className="flex flex-col gap-1 text-sm">
                    <h2 className="text-xs font-bold uppercase tracking-wide opacity-80">{T.show.links}</h2>
                    <ul className="flex flex-wrap gap-x-3 gap-y-1">
                        {links.map((link) => (
                            <li key={link.url} className="min-w-0">
                                <a href={link.url} target="_blank" rel="noopener nofollow" className="break-words underline underline-offset-2 hover:opacity-80">
                                    {link.label} <span aria-hidden="true">↗</span>
                                </a>
                            </li>
                        ))}
                    </ul>
                </div>
            )}
        </>
    )
}

const HEADER_LINK = "inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-bold transition-opacity hover:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"

/** Publicadas, lectores y la más reciente */
const WorkCommunityCard = ({ community, DATA }: { community: WorkCommunity, DATA: DATA_WORK_SHOW_TYPE }) => {
    const TEXT = DATA.header

    const stats = [
        { label: TEXT.posts, value: community.posts, icon: NotebookText },
        { label: TEXT.readers, value: community.readers, icon: Users },
    ]

    return (
        <section aria-label={TEXT.community} className="xl:col-span-2 flex flex-col gap-3 rounded-2xl bg-mizume-primary p-4 text-mizume-primary-foreground">
            <h2 className="text-lg font-bold italic border-b-2">{TEXT.community}</h2>
            <dl className="grid grid-cols-2 gap-3">
                {stats.map(({ label, value, icon: Icon }) => (
                    <div key={label} className="flex items-center gap-3 rounded-xl bg-white/5 p-3">
                        <Icon aria-hidden className="size-6 shrink-0 opacity-80" />
                        <div className="flex flex-col">
                            <dt className="text-xs uppercase tracking-wide opacity-80">{label}</dt>
                            <dd className="text-2xl font-bold tabular-nums">{value}</dd>
                        </div>
                    </div>
                ))}
            </dl>
            {community.last ? (
                <p className="flex flex-wrap items-center gap-x-2 text-sm">
                    <Calendar aria-hidden className="size-4 shrink-0" />
                    <span className="font-bold">{TEXT.last}:</span>
                    <Link href={community.last.url} prefetch className="underline underline-offset-2 hover:opacity-80">
                        {community.last.date}{community.last.user && ` ${TEXT.by} ${community.last.user}`}
                    </Link>
                </p>
            ) : <p className="text-sm italic opacity-80">{TEXT.none}</p>}
        </section>
    )
}

const authorName = (author: Author) => author.pseudonym || [author.name, author.last_name].filter(Boolean).join(" ")

/** Un botón por autor de la obra: lleva a su página (authors.show) */
const WorkAuthorsLinks = ({ work, DATA }: { work: WorkRecord, DATA: DATA_WORK_SHOW_TYPE }) => {
    if (!work.authors?.length) return null

    const TEXT = DATA.header.authors

    return (
        <div className="flex flex-col gap-2">
            <h2 className="text-sm font-bold uppercase tracking-wide opacity-80">{work.authors.length === 1 ? TEXT.one : TEXT.many}</h2>
            <ul className="flex flex-wrap gap-2">
                {work.authors.map((author) => (
                    <li key={author.id}>
                        {/* Autor con obras para adultos que quien mira no puede ver: su nombre, sin enlace a su ficha */}
                        {author.restricted ? (
                            <span className={cn(HEADER_LINK, "bg-mizume-secondary text-mizume-secondary-foreground cursor-default")}>
                                <UserCircle2 aria-hidden className="size-4" />
                                {authorName(author)}
                            </span>
                        ) : (
                            <Link href={route('authors.show', author.slug)} prefetch className={cn(HEADER_LINK, "bg-mizume-secondary text-mizume-secondary-foreground")}>
                                <UserCircle2 aria-hidden className="size-4" />
                                {authorName(author)}
                            </Link>
                        )}
                    </li>
                ))}
            </ul>
        </div>
    )
}

interface WorkContextActionProps {
    role: UserType,
    ownPost: string | null,
    workSlug: string,
    /** Serie de la obra; null si no pertenece a ninguna */
    seriesId: number | null,
    DATA: DATA_WORK_SHOW_TYPE,
}

/**
 * Botón según quién mira:
 * editor / admin → escribir sobre la obra (o ver la suya: solo se escribe una por obra), editar su ficha y crear o editar su serie
 * usuario → solicitar ser editor · invitado → crear cuenta
 */
const WorkContextAction = ({ role, ownPost, workSlug, seriesId, DATA }: WorkContextActionProps) => {
    const TEXT = DATA.header.actions

    const action = role === "guest"
        ? { ...TEXT.guest, href: route('register'), icon: UserPlus }
        : role === "user"
            ? { ...TEXT.user, href: route('forms.request'), icon: Send }
            : ownPost
                ? { ...TEXT.own, href: ownPost, icon: NotebookText }
                : { ...TEXT.editor, href: route('panel.posts.create'), icon: PenLine }

    const Icon = action.icon
    // Como WorkPolicy::update: editor o superior. Una obra para adultos solo llega aquí si quien mira puede verla
    const canEdit = role === "editor" || role === "admin"

    return (
        <div className="mt-auto flex flex-col items-start gap-2 border-t border-white/15 pt-3">
            <p className="text-sm opacity-90">{action.text}</p>
            <div className="flex flex-wrap gap-2">
                <Link href={action.href} className={cn(HEADER_LINK, "bg-mizume-fourthary text-mizume-fourthary-foreground")}>
                    <Icon aria-hidden className="size-4" />
                    {action.link}
                </Link>
                {canEdit && (
                    <>
                        <Link href={route('panel.works.edit', workSlug)} className={cn(HEADER_LINK, "bg-mizume-tertiary text-mizume-tertiary-foreground")}>
                            <Pencil aria-hidden className="size-4" />
                            {TEXT.edit}
                        </Link>
                        <Link href={seriesId ? route('panel.series.edit', seriesId) : route('panel.series.create')} className={cn(HEADER_LINK, "bg-mizume-secondary text-mizume-secondary-foreground")}>
                            <Library aria-hidden className="size-4" />
                            {seriesId ? TEXT.series.edit : TEXT.series.create}
                        </Link>
                    </>
                )}
            </div>
        </div>
    )
}

interface BlocSelectUserProps {
    className: string,
    user: User,
    users: User[],
    onUser: (v: number) => void
}

export const BlocSelectUser = ({ user, users, onUser, className }: BlocSelectUserProps) => {
    return (
        <div className={`${className}`}>
            <h3 className='title'>Usuario</h3>
            <div className='flex flex-col items-center justify-center gap-2 w-full'>

                <Select
                    aria-label={user.name}
                    value={user.id}
                    onChange={(key) => key && onUser(key as number)}
                    className={`w-full`}
                >
                    <AriaButton className="w-full text-left capitalize bg-input text-input-foreground p-2 rounded-xl cursor-pointer outline-none focus-visible:ring-2 focus-visible:ring-input-focus">
                        <SelectValue />
                    </AriaButton>
                    <Popover placement="bottom start" offset={4} className="w-(--trigger-width)">
                        <ListBox className={`bg-popover text-popover-foreground p-2 rounded-xl`} >
                            {users.map((user) => (
                                <ListBoxItem key={user.uuid} id={user.id} textValue={user.name} className={`capitalize outline-none  py-2 bg-popover cursor-pointer  text-item-foreground flex flex-row-reverse justify-center items-center data-focused:bg-item-hover data-selected:text-item-active-foreground`}>
                                    {user.name}
                                    <SelectionIndicator animation="pop">✓</SelectionIndicator>
                                </ListBoxItem>
                            ))}
                        </ListBox>
                    </Popover>
                </Select>
                <Button variant={'accent'} className='w-full bg-btn-success text-btn-success-foreground hover:bg-btn-success-foreground hover:text-btn-success flex flex-row gap-2 p-4' >
                    <RotateCw />
                    Ver Post de {user.name}
                </Button>
                <Button variant={'accent'} className='w-full bg-btn-info text-btn-info-foreground hover:bg-btn-info-foreground hover:text-btn-info flex flex-row gap-2 p-4' >
                    <UserCircle2 />
                    Ver Perfil de {user.name}
                </Button>
            </div>

        </div>
    )
}

interface BlocTabsSelectProps {
    tab: PostManageTab,
    onTab: (v: PostManageTab) => void,
    DATA: DATA_WORK_SHOW_TYPE,
    className?: string,
}

/**
 * Select de pestañas (versión móvil de BlocTabs).
 * Mismo patrón que WorkFilterMedium: el id es el valor fijo y solo se traduce el label.
 */
export const BlocTabsSelect = ({ tab, onTab, DATA, className }: BlocTabsSelectProps) => {
    const LABELS = DATA.postManage.TAB_LABELS

    return (
        <div className={className}>
            <Select
                aria-label={LABELS[tab]}
                value={tab}
                onChange={(key) => key && onTab(key as PostManageTab)}
                className="w-full"
            >
                <AriaButton className="w-full text-left capitalize bg-input text-input-foreground p-2 rounded-xl cursor-pointer outline-none focus-visible:ring-2 focus-visible:ring-input-focus">
                    <SelectValue />
                </AriaButton>
                <Popover placement="bottom start" offset={4} className="w-(--trigger-width)">
                    <ListBox className="bg-popover text-popover-foreground p-2 rounded-xl">
                        {DATA.postManage.POST_TABS.map((key) => (
                            <ListBoxItem key={key} id={key} textValue={LABELS[key]} className="capitalize outline-none py-2 bg-popover cursor-pointer text-item-foreground flex flex-row-reverse justify-center items-center data-focused:bg-item-hover data-selected:text-item-active-foreground">
                                {LABELS[key]}
                                <SelectionIndicator animation="pop">✓</SelectionIndicator>
                            </ListBoxItem>
                        ))}
                    </ListBox>
                </Popover>
            </Select>
        </div>
    )
}

interface WorkShowMainProps {
    children: React.ReactNode;
    mainRef?: React.Ref<HTMLDivElement>;
}

export const WorkShowMain = ({ children, mainRef }: WorkShowMainProps) => {
    return (
        <div ref={mainRef} className="bg-mizume-secondary relative min-h-screen w-full rounded-b-xl p-6">
            {children}
        </div>
    );
};

interface EditorVersionsProps {
    /** Versiones con contenido (prop locales) */
    locales: PostLocales,
    /** Versión que se está editando (source.locale) */
    current: keyof PostLocales,
    /** Cambia de versión; las que no existen se crean al guardar */
    onSelect: (locale: keyof PostLocales) => void,
    loading: boolean,
    T: DATA_WORK_SHOW_TYPE['editor']['versions'],
}

/**
 * Selector de la versión que se edita (ES / EN), encima del editor.
 * - Versión existente: botón con su código; la activa, resaltada.
 * - Versión que falta: botón "+ EN" que la crea (el editor parte del texto del otro idioma).
 * No depende del idioma de la interfaz: se puede escribir en inglés con la web en castellano.
 */
export const EditorVersions = ({ locales, current, onSelect, loading, T }: EditorVersionsProps) => (
    <div role="group" aria-label={T.label} className="mb-4 flex flex-wrap items-center gap-2 rounded-xl bg-mizume-fourthary px-4 py-3 text-mizume-fourthary-foreground">
        <span className="text-sm font-bold">{T.label}:</span>

        {(Object.keys(locales) as (keyof PostLocales)[]).map((code) => {
            const exists = locales[code]
            const active = code === current
            const label = exists ? T.open(T.names[code]) : T.create(T.names[code])

            return (
                <button
                    key={code}
                    type="button"
                    onClick={() => !active && onSelect(code)}
                    disabled={loading}
                    aria-pressed={active}
                    title={label}
                    className={cn(
                        "flex items-center gap-1 rounded-md border px-3 py-1.5 text-xs font-bold uppercase transition-colors cursor-pointer",
                        "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-wait disabled:opacity-60",
                        active
                            ? "border-mizume-tertiary bg-mizume-tertiary text-mizume-tertiary-foreground shadow-[2px_2px_0px_0px_rgba(0,0,0,1)]"
                            : exists
                                ? "border-current/40 hover:bg-mizume-tertiary/30"
                                : "border-dashed border-btn-success text-btn-success hover:bg-btn-success hover:text-btn-success-foreground",
                    )}
                >
                    {!exists && <Plus size={12} strokeWidth={3} aria-hidden="true" />}
                    {code}
                    <span className="sr-only">: {label}</span>
                </button>
            )
        })}
    </div>
)
