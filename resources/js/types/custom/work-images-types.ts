/**
 * @fileoverview Tipos de panel/workshop/entities/work/images (WorkImportController::images):
 * portadas y fotos de varias fichas a la vez, normalmente las recién creadas desde un CSV.
 */

/** Obra o autor: la misma tarjeta. image_url es la imagen guardada (o la de por defecto) */
export interface ImageEntity {
    id: number
    title: string
    image_url: string | null
    edit_url: string
}

export type ImageKind = "covers" | "profiles"

export interface WorkImagesProps {
    works: ImageEntity[]
    authors: ImageEntity[]
}

/** Imagen elegida y aún sin guardar, con su vista previa local */
export interface StagedImage {
    file: File
    url: string
}
