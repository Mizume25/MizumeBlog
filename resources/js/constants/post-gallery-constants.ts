/**
 * @fileoverview Textos del gestor de imágenes del post (PostGalleryManager) y del aviso
 * de imágenes del .md (PostContentImages). Formulario de crear y de editar.
 */

import { Lang } from "@/store/lang-store";

const es = {
    title: "Imágenes del post",
    hint: "Arrastra cada imagen por su asa para ordenarlas (o usa las flechas). El orden y los textos se guardan al enviar el formulario.",
    count: (n: number, max: number) => `${n} / ${max} imágenes`,
    add: {
        files: "Subir del ordenador",
        library: "Elegir de la mediateca",
        drop: "Suelta aquí tus imágenes o pulsa para elegirlas (JPG, PNG o WEBP, hasta 5 MB cada una).",
    },
    empty: "Todavía no hay imágenes.",
    reset: {
        order: "Restablecer orden",
        all: "Descartar cambios",
    },
    item: {
        drag: (name: string) => `Arrastrar ${name} para cambiar su posición`,
        up: "Subir",
        down: "Bajar",
        position: (i: number, total: number) => `Posición ${i} de ${total}`,
        ref: "En el .md",
        alt: "Texto alternativo (opcional)",
        alt_es: "Castellano",
        alt_en: "Inglés",
        replaceFile: "Reemplazar con archivo",
        replaceLibrary: "Reemplazar desde la mediateca",
        remove: "Quitar",
        undo: "Deshacer reemplazo",
        crop: "Recortar",
        badges: {
            new: "Nueva",
            cropped: "Recortada",
            replaced: "Reemplazada",
            library: "Mediateca",
            unused: "Sin usar",
        },
    },
    crop: {
        title: (name: string) => `Recortar ${name}`,
        hint: "Arrastra los bordes o las esquinas. Con el teclado: Tab para elegir un borde y flechas para moverlo. La imagen original se conserva: puedes cambiar o quitar el recorte cuando quieras.",
        aspect: "Proporción",
        free: "Libre",
        full: "Imagen entera",
        apply: "Aplicar recorte",
        cancel: "Cerrar sin recortar",
        aria: {
            cropArea: "Área de recorte: usa las flechas para moverla",
            nwDragHandle: "Esquina superior izquierda: usa las flechas para cambiar el tamaño",
            nDragHandle: "Borde superior: usa las flechas para cambiar el tamaño",
            neDragHandle: "Esquina superior derecha: usa las flechas para cambiar el tamaño",
            eDragHandle: "Borde derecho: usa las flechas para cambiar el tamaño",
            seDragHandle: "Esquina inferior derecha: usa las flechas para cambiar el tamaño",
            sDragHandle: "Borde inferior: usa las flechas para cambiar el tamaño",
            swDragHandle: "Esquina inferior izquierda: usa las flechas para cambiar el tamaño",
            wDragHandle: "Borde izquierdo: usa las flechas para cambiar el tamaño",
        },
    },
    library: {
        title: "Elegir de la mediateca",
        add: "Añadir al post",
        replace: "Usar esta imagen",
        close: "Cerrar",
    },
    errors: {
        type: (name: string) => `«${name}» no es una imagen JPG, PNG o WEBP.`,
        size: (name: string) => `«${name}» pesa más de 5 MB.`,
        max: (max: number) => `Como máximo ${max} imágenes por post.`,
    },
    /** Solo son del post las imágenes que usa (PostGalleryService::releaseUnused) */
    unusedNote: "Una imagen es del post solo si sale en su contenido. Las que subas y no aparezcan («Sin usar») no se asocian al guardar: quedan en la mediateca y puedes insertarlas desde el editor.",
    /** Borrar solo desvincula: al guardar, deja de ser del post y se borra; si era una copia, la original no se toca */
    removeNote: "Quitar una imagen la desvincula de este post y borra sus ![…](media:…) del contenido. Si era solo de este post, se borra.",
    /** Aviso del .md */
    md: {
        reading: "Leyendo las imágenes del .md…",
        missing: (n: number) => n === 1
            ? "Tu .md cita 1 imagen que no has subido. Si no la subes, se quitará automáticamente del contenido al guardar: técnicamente no existe en la web."
            : `Tu .md cita ${n} imágenes que no has subido. Si no las subes, se quitarán automáticamente del contenido al guardar: técnicamente no existen en la web.`,
        missingHint: "Súbelas con el mismo nombre de archivo (la carpeta da igual) en el gestor de imágenes.",
        linked: (n: number) => n === 1
            ? "La imagen que cita tu .md está en el gestor."
            : `Las ${n} imágenes que cita tu .md están en el gestor.`,
        linkedList: "Encontradas",
        missingList: "Sin subir",
    },
    /** Regla de publicación (Post::MIN_PUBLISH_LENGTH) */
    publish: (min: number) => `Para publicar o programar, el contenido necesita al menos ${min} caracteres de texto. Con menos, déjalo sin fecha: queda como borrador.`,
    publishCurrent: (length: number, min: number) => `Ahora tiene ${length} de ${min}.`,
    contentLocale: "Idioma del .md",
}

// Tipado contra `es`: si falta o sobra una clave en `en`, falla al compilar
const en: typeof es = {
    title: "Post images",
    hint: "Drag each image by its handle to reorder them (or use the arrows). The order and texts are saved when the form is submitted.",
    count: (n, max) => `${n} / ${max} images`,
    add: {
        files: "Upload from computer",
        library: "Choose from media library",
        drop: "Drop your images here or click to choose them (JPG, PNG or WEBP, up to 5 MB each).",
    },
    empty: "There are no images yet.",
    reset: {
        order: "Reset order",
        all: "Discard changes",
    },
    item: {
        drag: (name) => `Drag ${name} to change its position`,
        up: "Move up",
        down: "Move down",
        position: (i, total) => `Position ${i} of ${total}`,
        ref: "In the .md",
        alt: "Alternative text (optional)",
        alt_es: "Spanish",
        alt_en: "English",
        replaceFile: "Replace with file",
        replaceLibrary: "Replace from media library",
        remove: "Remove",
        undo: "Undo replacement",
        crop: "Crop",
        badges: {
            new: "New",
            cropped: "Cropped",
            replaced: "Replaced",
            library: "Library",
            unused: "Not used",
        },
    },
    crop: {
        title: (name) => `Crop ${name}`,
        hint: "Drag the edges or corners. With the keyboard: Tab to pick an edge and arrow keys to move it. The original image is kept: you can change or remove the crop at any time.",
        aspect: "Aspect ratio",
        free: "Free",
        full: "Whole image",
        apply: "Apply crop",
        cancel: "Close without cropping",
        aria: {
            cropArea: "Crop area: use the arrow keys to move it",
            nwDragHandle: "Top left corner: use the arrow keys to resize",
            nDragHandle: "Top edge: use the arrow keys to resize",
            neDragHandle: "Top right corner: use the arrow keys to resize",
            eDragHandle: "Right edge: use the arrow keys to resize",
            seDragHandle: "Bottom right corner: use the arrow keys to resize",
            sDragHandle: "Bottom edge: use the arrow keys to resize",
            swDragHandle: "Bottom left corner: use the arrow keys to resize",
            wDragHandle: "Left edge: use the arrow keys to resize",
        },
    },
    library: {
        title: "Choose from media library",
        add: "Add to post",
        replace: "Use this image",
        close: "Close",
    },
    errors: {
        type: (name) => `"${name}" is not a JPG, PNG or WEBP image.`,
        size: (name) => `"${name}" is larger than 5 MB.`,
        max: (max) => `At most ${max} images per post.`,
    },
    unusedNote: "An image belongs to the post only if it appears in its content. Uploaded images that do not appear (“Not used”) are not attached when saving: they stay in the media library and you can insert them from the editor.",
    removeNote: "Removing an image unlinks it from this post and deletes its ![…](media:…) from the content. If it only belonged to this post, it is deleted.",
    md: {
        reading: "Reading the images in the .md…",
        missing: (n) => n === 1
            ? "Your .md references 1 image you haven't uploaded. If you don't upload it, it will be removed from the content automatically when saving: technically it doesn't exist on the site."
            : `Your .md references ${n} images you haven't uploaded. If you don't upload them, they will be removed from the content automatically when saving: technically they don't exist on the site.`,
        missingHint: "Upload them with the same file name (the folder doesn't matter) in the image manager.",
        linked: (n) => n === 1
            ? "The image your .md references is in the manager."
            : `The ${n} images your .md references are in the manager.`,
        linkedList: "Found",
        missingList: "Not uploaded",
    },
    publish: (min) => `To publish or schedule, the content needs at least ${min} characters of text. With fewer, leave it without a date: it stays as a draft.`,
    publishCurrent: (length, min) => `It currently has ${length} of ${min}.`,
    contentLocale: ".md language",
}

export const POST_GALLERY_CONSTANTS: Record<Lang, typeof es> = { es, en }
export type POST_GALLERY_TYPE = typeof es
