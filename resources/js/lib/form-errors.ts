/**
 * @fileoverview Lleva los errores de validación de Laravel (FormRequest) a react-hook-form
 */

import type { FieldValues, Path, UseFormSetError } from 'react-hook-form'

/**
 * Pinta cada error del servidor en su campo, igual que los de zod.
 *
 * Laravel y react-hook-form usan los mismos paths con punto (`title.es`, `cover`).
 * Los errores de un elemento de lista (`tags.0`, `images.2.file`) se suben a la lista (`tags`, `images`),
 * que es donde el formulario muestra el mensaje.
 */
export const applyServerErrors = <T extends FieldValues>(
    errors: Record<string, string>,
    setError: UseFormSetError<T>,
) => {
    Object.entries(errors).forEach(([key, message], i) => {
        const field = key.replace(/\.\d+(\..*)?$/, '') as Path<T>
        setError(field, { type: 'server', message }, { shouldFocus: i === 0 })
    })
}
