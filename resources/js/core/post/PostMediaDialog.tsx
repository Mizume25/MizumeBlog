/**
 * @fileoverview Diálogo de imágenes del editor de posts: elegir de la mediateca o subir una propia,
 * del ordenador o de Google Drive.
 *
 * Es un modal de React Aria (no de Radix) porque los selects de los filtros también lo son:
 * un modal de Radix bloquearía los desplegables, que se pintan fuera de él.
 */

import DrivePickButton from "@/components/drive-pick-button"
import { DATA_DRIVE } from "@/constants/drive-constants"
import { MEDIA_FORM_CONSTANTS } from "@/constants/media-form-constants"
import { DATA_MEDIA } from "@/constants/media-constants"
import { POST_MEDIA_CONSTANTS, POST_MEDIA_TABS, POST_MEDIA_TYPE, PostMediaTab } from "@/constants/post-media-constants"
import { MediaFilters, MediaGrid } from "@/core/desktop/media-components"
import MediaForm from "@/core/forms/media-form"
import { usePostMediaLibrary, usePostMediaUpload } from "@/hooks/custom/use-post-media"
import { PaginatedText } from "@/lib/utils"
import { Lang } from "@/store/lang-store"
import { Media } from "@/types/definitions"
import { HardDrive, Images, Upload, X } from "lucide-react"
import { useState } from "react"
// Modal de react-aria-components y no el de animate-ui: al cerrar, el de animate-ui mantiene el contenido
// en una animación de salida y los selects de la mediateca lanzan "Duplicate key" (pantalla en blanco)
import { Dialog, Heading, Modal, ModalOverlay } from "react-aria-components"

/** Imagen lista para insertar en el post */
export interface PostImage {
    src: string
    alt: string
}

const FOCUS_RING = "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
const BUTTON = `min-h-control inline-flex items-center justify-center rounded-md px-4 text-sm font-bold cursor-pointer transition-colors hover-tint disabled:cursor-not-allowed disabled:opacity-40 ${FOCUS_RING}`

const TAB_ICONS = { library: Images, upload: Upload, drive: HardDrive } as const

/** Texto alternativo en el idioma activo; si falta, el del otro idioma */
export const altOf = (media: Media, lang: Lang): string => {
    const alt = media.custom_properties?.alt as Partial<Record<Lang, string | null>> | undefined
    return alt?.[lang] || alt?.[lang === "es" ? "en" : "es"] || ""
}

interface PostMediaDialogProps {
    lang: Lang
    /** POST a la galería del post */
    uploadUrl: string
    isOpen: boolean
    onClose: () => void
    onInsert: (image: PostImage) => void
}

export default function PostMediaDialog({ lang, uploadUrl, isOpen, onClose, onInsert }: PostMediaDialogProps) {
    const T = POST_MEDIA_CONSTANTS[lang]

    /** Subida en curso: el diálogo no se puede cerrar hasta que termine */
    const [processing, setProcessing] = useState(false)

    const insert = (image: PostImage) => {
        onInsert(image)
        onClose()
    }

    return (
        // Sin isDismissable: un clic fuera no borra lo escrito al subir una imagen.
        // z-index igual al de la pantalla completa de MDEditor; los desplegables usan 100000
        <ModalOverlay
            isOpen={isOpen}
            onOpenChange={(open) => { if (!open && !processing) onClose() }}
            isKeyboardDismissDisabled={processing}
            className="fixed inset-0 z-[99999] flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm"
        >
            <Modal className="w-full max-w-6xl">
                <Dialog className="flex max-h-[90dvh] flex-col gap-4 rounded-xl bg-popover p-panel text-popover-foreground shadow-xl outline-none">
                    <div className="flex items-center justify-between gap-4">
                        <Heading slot="title" className="text-title-block font-bold">{T.title}</Heading>
                        <button type="button" onClick={onClose} disabled={processing} aria-label={T.close} className={`rounded-md p-1 cursor-pointer opacity-85 hover:opacity-100 hover-tint disabled:cursor-not-allowed disabled:opacity-30 ${FOCUS_RING}`}>
                            <X className="size-icon-lg" aria-hidden="true" />
                        </button>
                    </div>

                    {/* Se monta al abrir y se desmonta al cerrar: siempre empieza limpio */}
                    <DialogPanels T={T} lang={lang} uploadUrl={uploadUrl} processing={processing} onProcessing={setProcessing} onInsert={insert} />
                </Dialog>
            </Modal>
        </ModalOverlay>
    )
}

interface DialogPanelsProps {
    T: POST_MEDIA_TYPE
    lang: Lang
    uploadUrl: string
    processing: boolean
    onProcessing: (processing: boolean) => void
    onInsert: (image: PostImage) => void
}

/**
 * Los paneles siguen montados (solo se ocultan): al cambiar de pestaña no se pierden filtros ni datos.
 * Ordenador y Drive comparten el formulario: solo cambia de dónde sale el archivo.
 */
const DialogPanels = ({ T, lang, uploadUrl, processing, onProcessing, onInsert }: DialogPanelsProps) => {
    const [tab, setTab] = useState<PostMediaTab>("library")

    return (
        <>
            <div role="group" aria-label={T.title} className="flex flex-wrap gap-2">
                {POST_MEDIA_TABS.map((id) => {
                    const Icon = TAB_ICONS[id]
                    return (
                        <button
                            key={id}
                            type="button"
                            aria-pressed={tab === id}
                            disabled={processing}
                            onClick={() => setTab(id)}
                            className={`${BUTTON} flex flex-1 items-center justify-center gap-2 bg-mizume-fourthary text-mizume-fourthary-foreground aria-pressed:bg-mizume-tertiary aria-pressed:text-mizume-tertiary-foreground`}
                        >
                            <Icon className="size-icon shrink-0" aria-hidden="true" />
                            {T.tabs[id]}
                        </button>
                    )
                })}
            </div>

            <div className={tab === "library" ? "flex min-h-0 flex-1 flex-col gap-4" : "hidden"}>
                <LibraryPanel T={T} lang={lang} onPick={(media, alt) => onInsert({ src: media.original_url, alt })} />
            </div>

            <div className={tab !== "library" ? "min-h-0 flex-1 overflow-y-auto" : "hidden"}>
                <UploadPanel fromDrive={tab === "drive"} T={T} lang={lang} url={uploadUrl} processing={processing} onProcessing={onProcessing} onInsert={onInsert} />
            </div>
        </>
    )
}

interface LibraryPanelProps extends Pick<DialogPanelsProps, "T" | "lang"> {
    /** Imagen elegida y su texto alternativo (en el idioma activo) */
    onPick: (media: Media, alt: string) => void
    /** Texto del botón; por defecto "Insertar" */
    actionLabel?: string
}

/**
 * Filtros + galería (con scroll) y, fijos abajo, el texto alternativo y el botón de acción.
 * Lo usan este diálogo (insertar en el editor) y el gestor de imágenes del post (añadir / reemplazar).
 */
export const LibraryPanel = ({ T, lang, onPick, actionLabel }: LibraryPanelProps) => {
    const { filters, library, loading, failed, setPage, retry } = usePostMediaLibrary()

    const [selected, setSelected] = useState<Media | null>(null)
    const [alt, setAlt] = useState("")

    const DATA = DATA_MEDIA[lang]
    const PAGES = PaginatedText[lang]
    const paginated = library?.paginated

    const select = (media: Media) => {
        setSelected(media)
        setAlt(altOf(media, lang))
    }

    return (
        <>
            <div className="@container flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto rounded-xl bg-mizume-primary p-4" aria-busy={loading}>
                <MediaFilters DATA={DATA} works={library?.works ?? []} {...filters} showAdd={false} />

                {failed ? (
                    <div role="alert" className="flex flex-col items-center gap-3 py-10 text-mizume-primary-foreground">
                        <p>{T.library.error}</p>
                        <button type="button" onClick={retry} className={`${BUTTON} bg-mizume-tertiary text-mizume-tertiary-foreground`}>
                            {T.library.retry}
                        </button>
                    </div>
                ) : paginated ? (
                    <div className={loading ? "pointer-events-none opacity-50" : undefined}>
                        <MediaGrid files={paginated.data} DATA={DATA} selectedId={selected?.id} onSelect={select} />
                    </div>
                ) : (
                    <p role="status" className="py-10 text-center text-mizume-primary-foreground">{T.library.loading}</p>
                )}

                {/* Botones y no el Pagination común: sus enlaces cambiarían de página y se perdería el post */}
                {!failed && paginated && paginated.last_page > 1 && (
                    <nav aria-label={PAGES.page} className="flex items-center justify-center gap-3 text-sm font-bold text-mizume-primary-foreground">
                        <button type="button" disabled={loading || paginated.current_page <= 1} onClick={() => setPage(paginated.current_page - 1)} className={`${BUTTON} bg-mizume-secondary text-mizume-secondary-foreground`}>
                            ← {PAGES.prev}
                        </button>
                        <span aria-live="polite">{PAGES.page} {paginated.current_page} / {paginated.last_page}</span>
                        <button type="button" disabled={loading || paginated.current_page >= paginated.last_page} onClick={() => setPage(paginated.current_page + 1)} className={`${BUTTON} bg-mizume-secondary text-mizume-secondary-foreground`}>
                            {PAGES.next} →
                        </button>
                    </nav>
                )}
            </div>

            <div className="flex flex-col gap-3 border-t border-current/10 pt-4 sm:flex-row sm:items-end">
                <label className="flex min-w-0 flex-1 flex-col gap-1 text-sm">
                    <span className="truncate font-bold">{selected ? `${T.library.alt} · ${selected.name}` : T.library.empty}</span>
                    <input
                        type="text"
                        value={alt}
                        onChange={(e) => setAlt(e.target.value)}
                        disabled={!selected}
                        maxLength={255}
                        placeholder={T.library.alt_placeholder}
                        className="h-control w-full rounded-md bg-input px-3 text-input-foreground outline-none placeholder:text-input-placeholder focus-visible:ring-2 focus-visible:ring-input-focus disabled:opacity-50"
                    />
                </label>
                <button
                    type="button"
                    disabled={!selected}
                    onClick={() => selected && onPick(selected, alt.trim())}
                    className={`${BUTTON} bg-btn-success text-btn-success-foreground`}
                >
                    {actionLabel ?? T.library.insert}
                </button>
            </div>
        </>
    )
}

interface UploadPanelProps extends Pick<DialogPanelsProps, "T" | "lang" | "processing" | "onProcessing" | "onInsert"> {
    url: string
    /** Pestaña de Google Drive: primero se elige la imagen y después sale el formulario */
    fromDrive: boolean
}

/** El mismo formulario de la mediateca; al terminar, la imagen se inserta sola */
const UploadPanel = ({ fromDrive, T, lang, url, processing, onProcessing, onInsert }: UploadPanelProps) => {
    const [picked, setPicked] = useState(false)

    const { formRef, failed, handleUpload } = usePostMediaUpload({
        url,
        onProcessing,
        onUploaded: (media) => onInsert({ src: media.original_url, alt: altOf(media, lang) }),
    })

    return (
        <>
            {failed && <p role="alert" className="mb-4 rounded-md bg-btn-danger px-4 py-2 text-sm font-bold text-btn-danger-foreground">{T.upload.error}</p>}
            {/* Oculto y no desmontado: conserva el aviso de error al cambiar de pestaña */}
            <div className={fromDrive ? `mb-4 flex flex-col items-center gap-3 rounded-xl bg-mizume-primary p-4 text-center text-mizume-primary-foreground ${picked ? "" : "py-16"}` : "hidden"}>
                <DrivePickButton
                    lang={lang}
                    replace={picked}
                    onFile={(file) => {
                        formRef.current?.setImage(file)
                        setPicked(true)
                    }}
                    disabled={processing}
                    className={`${BUTTON} inline-flex items-center gap-2 bg-mizume-tertiary text-mizume-tertiary-foreground`}
                />
                <p className="text-sm">{DATA_DRIVE[lang].picker.hint}</p>
            </div>
            <div className={fromDrive && !picked ? "hidden" : undefined}>
                <MediaForm
                    ref={formRef}
                    DATA={MEDIA_FORM_CONSTANTS[lang]}
                    onSubmit={handleUpload}
                    processing={processing}
                    head={T.upload.head}
                    submitLabel={T.upload.submit}
                />
            </div>
        </>
    )
}
