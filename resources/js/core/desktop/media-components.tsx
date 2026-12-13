/**
 * @fileoverview Componentes visuales de la mediateca.
 * El estado y las acciones del filtrado vienen de useMediaLibrary.
 * Usan container queries (@) porque también se mostrarán dentro de un dialog.
 */

import { BlocLabel } from "@/blocs/bloc-filter"
import { Button } from "@/components/ui/button"
import UnmoderatedNotice from "@/components/unmoderated-notice"
import { DATA_MEDIA_TYPE, MEDIA_TYPE_VALUES, MediaTypeValue } from "@/constants/media-constants"
import { TurtleService } from "@/custom/services"
import useMediaDelete from "@/hooks/custom/forms/use-media-delete"
import type { useMediaLibrary } from "@/hooks/custom/user-medialibrary"
import { Media, Work } from "@/types/definitions"
import { Link } from "@inertiajs/react"
import { BookOpen, Check, ChevronDown, FilterIcon, Image as ImageIcon, ImagePlus, Images, Palette, Pencil, RotateCcw, Trash2 } from "lucide-react"
import {
    Button as AriaButton,
    ListBox,
    ListBoxItem,
    Popover,
    Select,
    SelectionIndicator,
    SelectValue,
} from '@animate-ui/react/primitives/react-aria';

interface MediaMainProps {
    children: React.ReactNode
}

export const MediaMain = ({ children }: MediaMainProps) => {
    return (
        <section className="@container mx-auto flex w-full max-w-8xl flex-col gap-4 rounded-2xl bg-mizume-primary p-4 sm:p-6">
            {children}
        </section>
    )
}

interface MediaDataProps {
    DATA: DATA_MEDIA_TYPE,    
}

/** Mismo marco para buscadores y selects: todos los controles del bloque miden igual */
const FIELD_FRAME = "bg-input-border rounded-md p-1"
const FIELD_CONTROL = "h-10 w-full bg-input text-input-foreground px-3 rounded-md outline-none focus-visible:ring-2 focus-visible:ring-input-focus"

/** Enlaces con aspecto de botón (agregar y editar). Son enlaces reales: se pueden abrir en otra pestaña */
const ACTION_LINK = "flex items-center justify-center gap-2 bg-mizume-tertiary font-bold text-mizume-tertiary-foreground transition-opacity hover:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"

interface MediaFilterSearchProps {
    name: "search_name" | "search_artist",
    label: string,
    placeholder: string,
    value: string,
    onChange: (value: string) => void,
}

export const MediaFilterSearch = ({ name, label, placeholder, value, onChange }: MediaFilterSearchProps) => {
    return (
        <div className={FIELD_FRAME}>
            <input
                type="search"
                name={name}
                value={value}
                onChange={(e) => onChange(e.target.value)}
                aria-label={label}
                placeholder={placeholder}
                autoComplete="off"
                className={`${FIELD_CONTROL} placeholder:text-input-placeholder`}
            />
        </div>
    )
}

type MediaWorkOption = Pick<Work, "id" | "title">

interface MediaFilterWorkProps extends MediaDataProps {
    works: MediaWorkOption[],
    value: number | null,
    onChange: (value: number | null) => void,
}

/** Selector de obra: muestra el título y su valor es el id */
export const MediaFilterWork = ({ DATA, works, value, onChange }: MediaFilterWorkProps) => {
    return (
        <Select
            aria-label={DATA.filter.work.label}
            name="work"
            placeholder={DATA.filter.work.placeholder}
            value={value}
            onChange={(key) => onChange(key as number | null)}
            className={FIELD_FRAME}
        >
            <AriaButton className={`${FIELD_CONTROL} flex cursor-pointer items-center justify-between gap-2 text-left`}>
                <SelectValue className="truncate data-placeholder:text-input-placeholder" />
                <ChevronDown className="size-4 shrink-0" aria-hidden="true" />
            </AriaButton>
            <Popover placement="bottom start" offset={4} className="w-(--trigger-width)">
                <ListBox
                    items={works}
                    className="max-h-64 overflow-y-auto bg-popover text-popover-foreground p-2 rounded-xl"
                >
                    {(work) => (
                        <ListBoxItem id={work.id} textValue={work.title} className="outline-none rounded-md px-2 py-2 bg-popover cursor-pointer text-left text-item-foreground flex justify-between gap-2 items-center data-focused:bg-item-hover data-selected:text-item-active-foreground">
                            {work.title}
                            <SelectionIndicator animation="pop">✓</SelectionIndicator>
                        </ListBoxItem>
                    )}
                </ListBox>
            </Popover>
        </Select>
    )
}

interface MediaFilterTypeProps extends MediaDataProps {
    value: MediaTypeValue,
    onChange: (value: MediaTypeValue) => void,
}

export const MediaFilterType = ({ DATA, value, onChange }: MediaFilterTypeProps) => {
    return (
        <Select
            aria-label={DATA.filter.type}
            name="type"
            value={value}
            onChange={(key) => key && onChange(key as MediaTypeValue)}
            className={FIELD_FRAME}
        >
            <AriaButton className={`${FIELD_CONTROL} flex cursor-pointer items-center justify-between gap-2 text-left capitalize`}>
                <SelectValue className="truncate" />
                <ChevronDown className="size-4 shrink-0" aria-hidden="true" />
            </AriaButton>
            <Popover placement="bottom start" offset={4} className="w-(--trigger-width)">
                <ListBox className="bg-popover text-popover-foreground p-2 rounded-xl">
                    {MEDIA_TYPE_VALUES.map((key) => (
                        <ListBoxItem key={key} id={key} textValue={DATA.TYPE_LABELS[key]} className="capitalize outline-none py-2 bg-popover cursor-pointer text-item-foreground flex flex-row-reverse justify-center items-center data-focused:bg-item-hover data-selected:text-item-active-foreground">
                            {DATA.TYPE_LABELS[key]}
                            <SelectionIndicator animation="pop">✓</SelectionIndicator>
                        </ListBoxItem>
                    ))}
                </ListBox>
            </Popover>
        </Select>
    )
}

type MediaFiltersProps = MediaDataProps & ReturnType<typeof useMediaLibrary> & {
    works: MediaWorkOption[],
    /** false dentro del editor de posts: el enlace sacaría de la página y se perdería lo escrito */
    showAdd?: boolean,
}

/**
 * Tres filas en ancho completo:
 *   1 → nombre de imagen · artista
 *   2 → obra · tipo · aplicar / resetear
 *   3 → agregar imagen
 */
export const MediaFilters = ({
    DATA,
    works,
    type,
    setType,
    search_name,
    setSearchName,
    search_artist,
    setSearchArtist,
    work,
    setWork,
    onFilter,
    onReset,
    showAdd = true,
}: MediaFiltersProps) => {
    return (
        <div className="grid grid-cols-1 items-stretch gap-4 @2xl:grid-cols-2 @5xl:grid-cols-6 @5xl:grid-rows-2">
            <BlocLabel className="min-w-0 @5xl:col-span-3" icon={ImageIcon} title={DATA.filter.search_name.label} titleStyles="title ms-2">
                <MediaFilterSearch name="search_name" label={DATA.filter.search_name.label} placeholder={DATA.filter.search_name.placeholder} value={search_name} onChange={setSearchName} />
            </BlocLabel>

            <BlocLabel className="min-w-0 @5xl:col-span-3" icon={Palette} title={DATA.filter.search_artist.label} titleStyles="title ms-2">
                <MediaFilterSearch name="search_artist" label={DATA.filter.search_artist.label} placeholder={DATA.filter.search_artist.placeholder} value={search_artist} onChange={setSearchArtist} />
            </BlocLabel>

            <BlocLabel className="min-w-0 @5xl:col-span-2" icon={BookOpen} title={DATA.filter.work.label} titleStyles="title ms-2">
                <MediaFilterWork DATA={DATA} works={works} value={work} onChange={setWork} />
            </BlocLabel>

            <BlocLabel className="min-w-0 @5xl:col-span-2" icon={Images} title={DATA.filter.type} titleStyles="title ms-2">
                <MediaFilterType DATA={DATA} value={type} onChange={setType} />
            </BlocLabel>

            <div className="grid grid-cols-2 gap-4 @2xl:col-span-2 @5xl:col-span-2">
                <Button type="button" onClick={onFilter} className="h-full min-h-12 cursor-pointer bg-btn-success text-btn-success-foreground text-md">
                    <FilterIcon />
                    {DATA.filter.apply}
                </Button>
                <Button type="button" variant="ghost" onClick={onReset} className="h-full min-h-12 cursor-pointer bg-btn-danger text-btn-danger-foreground text-md">
                    <RotateCcw />
                    {DATA.filter.reset}
                </Button>
            </div>

            {showAdd && (
                <Link href={route("panel.media.create")} className={`${ACTION_LINK} col-span-full min-h-12 rounded-2xl px-4`}>
                    <ImagePlus aria-hidden className="size-5 shrink-0" />
                    {DATA.filter.add}
                </Link>
            )}
        </div>
    )
}

interface MediaCardProps extends MediaDataProps {
    file: Media
    /** Modo selección (editor de posts): la tarjeta entera elige la imagen y no se muestra Editar */
    onSelect?: (file: Media) => void
    selected?: boolean
}

export const MediaCard = ({ file, DATA, onSelect, selected = false }: MediaCardProps) => {
    const type = file.collection_name as MediaTypeValue
    const { processing, handleDelete } = useMediaDelete()

    return (
        <figure className={`group relative flex min-w-0 flex-col overflow-hidden rounded-xl border bg-mizume-fourthary text-mizume-fourthary-foreground ${selected ? "border-mizume-tertiary ring-2 ring-mizume-tertiary" : "border-item-border/40"}`}>
            {/* Botón sobre toda la tarjeta; el enlace del artista queda por encima (z-20) */}
            {onSelect && (
                <button
                    type="button"
                    aria-pressed={selected}
                    aria-label={file.name}
                    onClick={() => onSelect(file)}
                    className="absolute inset-0 z-10 cursor-pointer rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-input-focus"
                />
            )}
            {selected && (
                <span className="absolute right-2 top-2 z-10 rounded-full bg-mizume-tertiary p-1 text-mizume-tertiary-foreground shadow">
                    <Check className="size-4" aria-hidden="true" />
                </span>
            )}
            <div className="relative aspect-[3/4] overflow-hidden bg-item">
                <img
                    src={file.preview_url || file.original_url}
                    alt={file.name}
                    loading="lazy"
                    className="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                />
                <span className="absolute left-2 top-2 rounded-md bg-item-active px-2 py-0.5 text-xs font-semibold capitalize text-item-active-foreground">
                    {DATA.TYPE_LABELS[type] ?? file.collection_name}
                </span>
                {!file.moderated && <UnmoderatedNotice compact className="absolute bottom-2 left-2" />}
            </div>

            <figcaption className="flex min-w-0 flex-1 flex-col gap-0.5 p-3">
                <span className="truncate text-sm font-semibold" title={file.name}>{file.name}</span>
                {file.credit && (
                    <span className="truncate text-xs text-md-muted">
                        {DATA.card.credit}{" "}
                        {file.credit.social_url ? (
                            <a href={file.credit.social_url} target="_blank" rel="noopener noreferrer" className="relative z-20 text-item-foreground underline underline-offset-2">
                                {file.credit.artist}
                            </a>
                        ) : file.credit.artist}
                    </span>
                )}

                {/* mt-auto: los botones quedan alineados aunque falte el artista. El aria-label distingue cada tarjeta */}
                {!onSelect && (file.can_update || file.can_delete) && (
                    <div className={`mt-auto grid gap-2 pt-2 ${file.can_update && file.can_delete ? "grid-cols-2" : "grid-cols-1"}`}>
                        {file.can_update && <Link
                            href={route("panel.media.edit", file.id)}
                            aria-label={`${DATA.card.edit} ${file.name}`}
                            className={`${ACTION_LINK} rounded-lg px-3 py-2 text-sm`}
                        >
                            <Pencil aria-hidden className="size-4 shrink-0" />
                            {DATA.card.edit}
                        </Link>}
                        {file.can_delete && (
                            <button
                                type="button"
                                disabled={processing}
                                onClick={() => handleDelete(file.id, DATA.card.confirm.title, DATA.card.confirm.text)}
                                aria-label={`${DATA.card.delete} ${file.name}`}
                                className="flex cursor-pointer items-center justify-center gap-2 rounded-lg bg-btn-danger px-3 py-2 text-sm font-bold text-btn-danger-foreground transition-opacity hover:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <Trash2 aria-hidden className="size-4 shrink-0" />
                                {DATA.card.delete}
                            </button>
                        )}
                    </div>
                )}
            </figcaption>
        </figure>
    )
}

interface MediaGridProps extends MediaDataProps, Pick<MediaCardProps, "onSelect"> {
    files: Media[]
    /** Imagen elegida (solo con onSelect) */
    selectedId?: number
}

export const MediaGrid = ({ files, DATA, onSelect, selectedId }: MediaGridProps) => {
    if (files.length === 0) {
        return (
            <div className="flex flex-row items-center justify-center gap-5 py-10">
                <p>{DATA.err.withOutMedia}</p>
                <img src={TurtleService.onPath("dead")} alt={TurtleService.onName("dead")} className="h-30 w-30" />
            </div>
        )
    }

    return (
        <div className="grid grid-cols-2 gap-3 @xl:grid-cols-3 @3xl:grid-cols-4 @6xl:grid-cols-6">
            {files.map((file) => <MediaCard key={file.id} file={file} DATA={DATA} onSelect={onSelect} selected={file.id === selectedId} />)}
        </div>
    )
}
