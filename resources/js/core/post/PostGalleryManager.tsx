/**
 * @fileoverview Gestor de imágenes de un post: ordenar (arrastrar o flechas), texto alternativo,
 * recortar, reemplazar (archivo o mediateca) y quitar.
 *
 * Es controlado: la lista vive en el formulario (campo `images` de PostForm) y se envía con él.
 * - Crear: empieza vacío; las imágenes se suben y se gestionan en el momento.
 * - Editar: empieza con la galería del post (PostController::edit).
 * `initial` es el punto de partida de "Restablecer orden" y "Descartar cambios".
 *
 * El servidor (PostGalleryService) recibe la lista final en orden: lo que falta se desvincula.
 */

import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import { POST_GALLERY_CONSTANTS, POST_GALLERY_TYPE } from "@/constants/post-gallery-constants"
import { POST_MEDIA_CONSTANTS } from "@/constants/post-media-constants"
import DrivePickButton from "@/components/drive-pick-button"
import InputError from "@/components/input-error"
import PostCropDialog from "@/core/post/PostCropDialog"
import { LibraryPanel } from "@/core/post/PostMediaDialog"
import useObjectUrl from "@/hooks/custom/use-object-url"
import { altOfMedia, fromFile, fromMedia, initialOrder, isChanged, isUnused } from "@/services/PostImagesService"
import { Lang } from "@/store/lang-store"
import { GALLERY_MAX_IMAGES, GALLERY_MAX_MB, GALLERY_TYPES, GalleryCrop, GalleryItem } from "@/types/custom/post-gallery-types"
import { Media } from "@/types/definitions"
import { ArrowDown, ArrowUp, Crop, FolderOpen, GripVertical, ImagePlus, Images, ListRestart, RotateCcw, Trash2, Undo2, Upload, X } from "lucide-react"
import { Reorder, useDragControls } from "motion/react"
import { useId, useState } from "react"
// Modal de react-aria-components y no el de animate-ui: al cerrar, el de animate-ui mantiene el contenido
// en una animación de salida y los selects de la mediateca lanzan "Duplicate key" (pantalla en blanco)
import { Dialog, Heading, Modal, ModalOverlay } from "react-aria-components"

const FOCUS_RING = "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
const BUTTON = `min-h-control inline-flex items-center justify-center gap-2 rounded-md px-3 text-sm font-bold cursor-pointer transition-colors hover-tint disabled:cursor-not-allowed disabled:opacity-40 ${FOCUS_RING}`
const ICON_BUTTON = `size-control-sm inline-flex shrink-0 items-center justify-center rounded-md cursor-pointer bg-mizume-fourthary text-mizume-fourthary-foreground transition-colors hover-tint disabled:cursor-not-allowed disabled:opacity-30 ${FOCUS_RING}`
const INPUT = "h-control w-full rounded-md bg-input px-3 text-sm text-input-foreground outline-none placeholder:text-input-placeholder focus-visible:ring-2 focus-visible:ring-input-focus"

/** Diálogo de la mediateca: añadir una nueva o reemplazar la de un hueco */
type LibraryTarget = { mode: "add" } | { mode: "replace", uid: string }

interface PostGalleryManagerProps {
    lang: Lang
    value: GalleryItem[]
    onChange: (items: GalleryItem[]) => void
    /** Lista de partida: vacía al crear, la galería del post al editar */
    initial: GalleryItem[]
    /** Texto del .md elegido, si lo hay (useFileText) */
    markdown?: string | null
    /** Error del campo (schema o servidor) */
    error?: string
}

export default function PostGalleryManager({ lang, value, onChange, initial, markdown, error }: PostGalleryManagerProps) {
    const T = POST_GALLERY_CONSTANTS[lang]
    const headingId = useId()

    const [problems, setProblems] = useState<string[]>([])
    const [library, setLibrary] = useState<LibraryTarget | null>(null)
    const [dragOver, setDragOver] = useState(false)
    /** Último movimiento con las flechas: se anuncia a los lectores de pantalla */
    const [announce, setAnnounce] = useState("")

    /** Imágenes válidas (tipo y tamaño); el resto, a la lista de problemas */
    const validate = (files: File[]): File[] => {
        const errors: string[] = []
        const valid = files.filter((file) => {
            if (!GALLERY_TYPES.includes(file.type)) errors.push(T.errors.type(file.name))
            else if (file.size > GALLERY_MAX_MB * 1024 * 1024) errors.push(T.errors.size(file.name))
            else return true
            return false
        })
        setProblems(errors)
        return valid
    }

    const addFiles = (list: Iterable<File> | null) => {
        const files = validate(Array.from(list ?? []))
        const room = GALLERY_MAX_IMAGES - value.length
        if (files.length > room) setProblems((p) => [...p, T.errors.max(GALLERY_MAX_IMAGES)])
        if (room > 0 && files.length > 0) onChange([...value, ...files.slice(0, room).map(fromFile)])
    }

    const update = (uid: string, patch: Partial<GalleryItem>) =>
        onChange(value.map((item) => item.uid === uid ? { ...item, ...patch } : item))

    const replaceFile = (uid: string, file: File | undefined) => {
        // El recorte era de la imagen anterior
        if (file && validate([file]).length) update(uid, { file, media: null, crop: null })
    }

    const move = (from: number, to: number) => {
        if (to < 0 || to >= value.length) return
        const next = [...value]
        const [item] = next.splice(from, 1)
        next.splice(to, 0, item)
        onChange(next)
        setAnnounce(T.item.position(to + 1, next.length))
    }

    const pickFromLibrary = (media: Media, alt: string) => {
        // El servidor también lo comprueba: aquí se avisa antes de enviar
        if (!GALLERY_TYPES.includes(media.mime_type ?? "")) {
            setProblems([T.errors.type(media.file_name)])
            setLibrary(null)
            return
        }

        // El alt del panel es del idioma activo; el del otro idioma sale de la propia imagen
        const alts = { ...altOfMedia(media), [lang]: alt }

        if (library?.mode === "replace") {
            const item = value.find((i) => i.uid === library.uid)
            // Al reemplazar se conserva el alt que ya se había escrito
            update(library.uid, { media, file: null, crop: null, alt: item && (item.alt.es || item.alt.en) ? item.alt : alts })
        } else if (value.length < GALLERY_MAX_IMAGES) {
            onChange([...value, fromMedia(media, alts)])
        } else {
            setProblems([T.errors.max(GALLERY_MAX_IMAGES)])
        }
        setLibrary(null)
    }

    const changed = isChanged(value, initial)
    const ordered = initialOrder(value, initial)
    const orderChanged = ordered.some((item, i) => item.uid !== value[i].uid)

    return (
        <section id="post-images" aria-labelledby={headingId} className="scroll-mt-4 w-full flex flex-col gap-3 p-4 bg-mizume-primary text-mizume-primary-foreground rounded-xl">
            <div className="flex flex-row flex-wrap items-center justify-between gap-3">
                <h3 id={headingId} className="font-bold flex flex-row items-center gap-2">
                    <Images className="size-icon-lg" aria-hidden="true" /> {T.title}
                    <span className="text-xs font-normal opacity-85">{T.count(value.length, GALLERY_MAX_IMAGES)}</span>
                </h3>

                <div className="flex flex-row flex-wrap gap-2">
                    <button type="button" onClick={() => onChange(ordered)} disabled={!orderChanged} className={`${BUTTON} bg-mizume-fourthary text-mizume-fourthary-foreground`}>
                        <ListRestart className="size-icon" aria-hidden="true" /> {T.reset.order}
                    </button>
                    <button type="button" onClick={() => { onChange(initial); setProblems([]) }} disabled={!changed} className={`${BUTTON} bg-mizume-fourthary text-mizume-fourthary-foreground`}>
                        <RotateCcw className="size-icon" aria-hidden="true" /> {T.reset.all}
                    </button>
                </div>
            </div>

            <p className="text-xs opacity-85">{T.hint}</p>

            {/* Zona de subida: el recuadro entero es el <label> (igual que el .md); también admite soltar archivos */}
            <div className="flex flex-col gap-2 sm:flex-row">
                <label
                    onDragOver={(e) => { e.preventDefault(); setDragOver(true) }}
                    onDragLeave={() => setDragOver(false)}
                    onDrop={(e) => { e.preventDefault(); setDragOver(false); addFiles(e.dataTransfer.files) }}
                    className={`flex flex-1 cursor-pointer flex-row items-center gap-4 rounded-xl border-4 border-dotted p-4 transition-colors duration-150 hover-tint focus-within:ring-2 focus-within:ring-input-focus ${dragOver ? "border-mizume-tertiary bg-white/30" : "border-white/50 bg-white/20"}`}
                >
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-mizume-fourthary text-mizume-tertiary">
                        <Upload className="size-icon-lg" aria-hidden="true" />
                    </span>
                    <span className="min-w-0 flex-1">
                        <span className="block font-semibold">{T.add.files}</span>
                        <span className="block text-xs opacity-85">{T.add.drop}</span>
                    </span>
                    <input
                        type="file"
                        multiple
                        accept={GALLERY_TYPES.join(",")}
                        className="sr-only"
                        disabled={value.length >= GALLERY_MAX_IMAGES}
                        // value = "": volver a elegir el mismo archivo también dispara onChange
                        onChange={(e) => { addFiles(e.target.files); e.target.value = "" }}
                    />
                </label>

                <div className="flex flex-col gap-2 sm:w-56">
                    <button type="button" onClick={() => setLibrary({ mode: "add" })} disabled={value.length >= GALLERY_MAX_IMAGES} className={`${BUTTON} flex-1 bg-mizume-tertiary text-mizume-tertiary-foreground`}>
                        <FolderOpen className="size-icon" aria-hidden="true" /> {T.add.library}
                    </button>
                    <DrivePickButton
                        lang={lang}
                        onFile={(file) => addFiles([file])}
                        disabled={value.length >= GALLERY_MAX_IMAGES}
                        className={`${BUTTON} flex-1 bg-mizume-fourthary text-mizume-fourthary-foreground`}
                    />
                </div>
            </div>

            {problems.length > 0 && (
                <ul role="alert" className="flex flex-col gap-1 rounded-md bg-btn-danger px-4 py-2 text-sm font-bold text-btn-danger-foreground">
                    {problems.map((problem) => <li key={problem}>{problem}</li>)}
                </ul>
            )}
            <InputError message={error} />

            {value.length === 0 ? (
                <BlocTurtleMessage status="dead" text={T.empty} />
            ) : (
                <Reorder.Group as="ol" axis="y" values={value} onReorder={onChange} className="flex flex-col gap-2">
                    {value.map((item, i) => (
                        <GalleryRow
                            key={item.uid}
                            T={T}
                            item={item}
                            unused={isUnused(item, markdown)}
                            index={i}
                            total={value.length}
                            onMove={move}
                            onAlt={(locale, text) => update(item.uid, { alt: { ...item.alt, [locale]: text } })}
                            onReplaceFile={(file) => replaceFile(item.uid, file)}
                            onReplaceLibrary={() => setLibrary({ mode: "replace", uid: item.uid })}
                            onUndo={() => update(item.uid, { file: null, media: null, crop: item.current?.crop ?? null })}
                            onCrop={(crop) => update(item.uid, { crop })}
                            lang={lang}
                            onRemove={() => onChange(value.filter((other) => other.uid !== item.uid))}
                        />
                    ))}
                </Reorder.Group>
            )}

            <p aria-live="polite" className="sr-only">{announce}</p>
            {initial.length > 0 && <p className="text-xs opacity-85">{T.removeNote}</p>}

            <GalleryLibraryDialog
                lang={lang}
                T={T}
                target={library}
                onClose={() => setLibrary(null)}
                onPick={pickFromLibrary}
            />
        </section>
    )
}

interface GalleryRowProps {
    T: POST_GALLERY_TYPE
    lang: Lang
    item: GalleryItem
    /** No sale en el contenido: al guardar no se asocia */
    unused: boolean
    index: number
    total: number
    onMove: (from: number, to: number) => void
    onAlt: (locale: "es" | "en", text: string) => void
    onReplaceFile: (file: File | undefined) => void
    onReplaceLibrary: () => void
    onUndo: () => void
    onCrop: (crop: GalleryCrop | null) => void
    onRemove: () => void
}

/**
 * Una fila: asa para arrastrar (solo el asa inicia el arrastre: los inputs siguen siendo usables),
 * flechas para teclado, miniatura, nombre del .md, alt ES / EN y acciones.
 */
const GalleryRow = ({ T, lang, item, unused, index, total, onMove, onAlt, onReplaceFile, onReplaceLibrary, onUndo, onCrop, onRemove }: GalleryRowProps) => {
    const controls = useDragControls()
    const replaced = item.current !== null && (item.file !== null || item.media !== null)
    /** El archivo que se ve ahora: tras reemplazar, el nuevo */
    const name = item.file?.name ?? item.media?.file_name ?? item.current?.file_name ?? item.ref
    const local = useObjectUrl(item.file)
    const original = local ?? item.media?.original_url ?? item.current?.original_url
    const [cropping, setCropping] = useState(false)

    return (
        <Reorder.Item
            value={item}
            dragListener={false}
            dragControls={controls}
            className="flex flex-col gap-3 rounded-xl bg-mizume-secondary p-3 text-mizume-secondary-foreground shadow-sm @container sm:flex-row sm:items-start"
            whileDrag={{ scale: 1.01, boxShadow: "0 8px 24px rgba(0,0,0,0.25)" }}
        >
            <div className="flex flex-row items-center gap-2 sm:flex-col">
                <button
                    type="button"
                    aria-label={T.item.drag(name)}
                    title={T.item.drag(name)}
                    onPointerDown={(e) => controls.start(e)}
                    style={{ touchAction: "none" }}
                    className={`${ICON_BUTTON} cursor-grab active:cursor-grabbing`}
                >
                    <GripVertical className="size-icon" aria-hidden="true" />
                </button>
                <button type="button" aria-label={`${T.item.up}: ${name}`} title={T.item.up} disabled={index === 0} onClick={() => onMove(index, index - 1)} className={ICON_BUTTON}>
                    <ArrowUp className="size-icon" aria-hidden="true" />
                </button>
                <button type="button" aria-label={`${T.item.down}: ${name}`} title={T.item.down} disabled={index === total - 1} onClick={() => onMove(index, index + 1)} className={ICON_BUTTON}>
                    <ArrowDown className="size-icon" aria-hidden="true" />
                </button>
                <span className="text-xs font-bold opacity-85 sm:mt-1" aria-label={T.item.position(index + 1, total)}>{index + 1}</span>
            </div>

            {/* Con recorte, siempre sobre la original; sin él basta la vista previa de la mediateca */}
            <GalleryThumb src={(!item.crop && !local && item.media?.preview_url) || original} crop={item.crop} />

            <div className="flex min-w-0 flex-1 flex-col gap-2">
                <div className="flex flex-row flex-wrap items-center gap-2">
                    <span className="min-w-0 truncate text-sm font-bold" title={name}>{name}</span>
                    {item.current && !replaced && item.ref !== name && (
                        <span className="min-w-0 truncate text-xs opacity-85" title={item.ref}>{T.item.ref}: {item.ref}</span>
                    )}
                    {item.current === null && <Badge>{T.item.badges.new}</Badge>}
                    {replaced && <Badge>{T.item.badges.replaced}</Badge>}
                    {item.media && <Badge>{T.item.badges.library}</Badge>}
                    {unused && <Badge title={T.unusedNote}>{T.item.badges.unused}</Badge>}
                    {item.crop && <Badge>{T.item.badges.cropped}</Badge>}
                </div>

                <fieldset className="grid grid-cols-1 gap-2 @md:grid-cols-2">
                    <legend className="mb-1 text-xs font-bold">{T.item.alt}</legend>
                    {(["es", "en"] as const).map((locale) => (
                        <label key={locale} className="flex flex-col gap-1 text-xs">
                            <span className="opacity-85">{locale === "es" ? T.item.alt_es : T.item.alt_en}</span>
                            <input
                                type="text"
                                value={item.alt[locale]}
                                maxLength={255}
                                onChange={(e) => onAlt(locale, e.target.value)}
                                // Enter no envía el formulario del post a medio escribir
                                onKeyDown={(e) => { if (e.key === "Enter") e.preventDefault() }}
                                className={INPUT}
                            />
                        </label>
                    ))}
                </fieldset>

                <div className="flex flex-row flex-wrap gap-2">
                    {original && (
                        <button type="button" onClick={() => setCropping(true)} className={`${BUTTON} bg-mizume-fourthary text-mizume-fourthary-foreground`}>
                            <Crop className="size-icon" aria-hidden="true" /> {T.item.crop}
                        </button>
                    )}
                    {/* Reemplazar con archivo: <label> del input file, accesible con teclado (sr-only, no hidden) */}
                    <label className={`${BUTTON} bg-mizume-fourthary text-mizume-fourthary-foreground focus-within:ring-2 focus-within:ring-input-focus`}>
                        <ImagePlus className="size-icon" aria-hidden="true" /> {T.item.replaceFile}
                        <input
                            type="file"
                            accept={GALLERY_TYPES.join(",")}
                            className="sr-only"
                            onChange={(e) => { onReplaceFile(e.target.files?.[0]); e.target.value = "" }}
                        />
                    </label>
                    <button type="button" onClick={onReplaceLibrary} className={`${BUTTON} bg-mizume-fourthary text-mizume-fourthary-foreground`}>
                        <FolderOpen className="size-icon" aria-hidden="true" /> {T.item.replaceLibrary}
                    </button>
                    <DrivePickButton lang={lang} replace onFile={onReplaceFile} className={`${BUTTON} bg-mizume-fourthary text-mizume-fourthary-foreground`} />
                    {replaced && (
                        <button type="button" onClick={onUndo} className={`${BUTTON} bg-mizume-fourthary text-mizume-fourthary-foreground`}>
                            <Undo2 className="size-icon" aria-hidden="true" /> {T.item.undo}
                        </button>
                    )}
                    <button type="button" onClick={onRemove} className={`${BUTTON} bg-btn-danger text-btn-danger-foreground`}>
                        <Trash2 className="size-icon" aria-hidden="true" /> {T.item.remove}
                    </button>
                </div>
            </div>

            <PostCropDialog
                lang={lang}
                name={name}
                src={cropping && original ? original : null}
                crop={item.crop}
                onClose={() => setCropping(false)}
                onApply={(crop) => { onCrop(crop); setCropping(false) }}
            />
        </Reorder.Item>
    )
}

const Badge = ({ children, title }: { children: React.ReactNode, title?: string }) => (
    <span title={title} className="rounded-full bg-mizume-tertiary px-2 py-0.5 text-micro font-bold uppercase text-mizume-tertiary-foreground">{children}</span>
)

/**
 * Miniatura. Con recorte se muestra entera el área elegida: la imagen original se agranda y se
 * desplaza dentro de una ventana con la proporción del recorte (la versión recortada aún no existe).
 */
const GalleryThumb = ({ src, crop }: { src?: string, crop: GalleryCrop | null }) => {
    /** Ancho / alto de la original */
    const [ratio, setRatio] = useState(1)
    const area = crop && ratio * crop.width / crop.height

    return (
        <div className="flex aspect-video w-full shrink-0 items-center justify-center overflow-hidden rounded-lg bg-mizume-fourthary sm:w-40">
            {src && crop && area && (
                <div className="relative overflow-hidden" style={{ aspectRatio: area, ...(area > 16 / 9 ? { width: "100%" } : { height: "100%" }) }}>
                    <img
                        src={src}
                        alt=""
                        draggable={false}
                        onLoad={({ currentTarget: image }) => setRatio(image.naturalWidth / image.naturalHeight)}
                        className="absolute max-w-none"
                        style={{
                            width: `${10000 / crop.width}%`,
                            height: `${10000 / crop.height}%`,
                            left: `${-100 * crop.x / crop.width}%`,
                            top: `${-100 * crop.y / crop.height}%`,
                        }}
                    />
                </div>
            )}
            {src && !crop && (
                <img
                    src={src}
                    // Decorativa: el nombre y el alt ya están en la fila
                    alt=""
                    draggable={false}
                    className="h-full w-full object-cover"
                />
            )}
        </div>
    )
}

interface GalleryLibraryDialogProps {
    lang: Lang
    T: POST_GALLERY_TYPE
    target: LibraryTarget | null
    onClose: () => void
    onPick: (media: Media, alt: string) => void
}

/** Mediateca en un modal: mismo panel que el diálogo del editor (filtros, galería y alt) */
const GalleryLibraryDialog = ({ lang, T, target, onClose, onPick }: GalleryLibraryDialogProps) => (
    <ModalOverlay
        isOpen={target !== null}
        onOpenChange={(open) => { if (!open) onClose() }}
        isDismissable
        className="fixed inset-0 z-[99999] flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm"
    >
        <Modal className="w-full max-w-6xl">
            <Dialog className="flex max-h-[90dvh] flex-col gap-4 rounded-xl bg-popover p-panel text-popover-foreground shadow-xl outline-none">
                <div className="flex items-center justify-between gap-4">
                    <Heading slot="title" className="text-title-block font-bold">{T.library.title}</Heading>
                    <button type="button" onClick={onClose} aria-label={T.library.close} className={`rounded-md p-1 cursor-pointer opacity-85 hover:opacity-100 hover-tint ${FOCUS_RING}`}>
                        <X className="size-icon-lg" aria-hidden="true" />
                    </button>
                </div>
                {/* Sin condicional: ModalOverlay ya solo monta su contenido al abrir (siempre empieza sin selección).
                    Un `target && ...` aquí desmonta el panel mientras el overlay aún se anima al cerrar y los
                    selects de React Aria lanzan "Duplicate key" (pantalla en blanco) */}
                <LibraryPanel
                    T={POST_MEDIA_CONSTANTS[lang]}
                    lang={lang}
                    onPick={onPick}
                    actionLabel={target?.mode === "replace" ? T.library.replace : T.library.add}
                />
            </Dialog>
        </Modal>
    </ModalOverlay>
)
