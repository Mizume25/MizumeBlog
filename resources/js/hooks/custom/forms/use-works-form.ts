import { useEffect, useState } from "react";

/**
 * Preview de la portada del work.
 * Devuelve la URL temporal del archivo elegido o, si no hay, la portada actual (edición).
 * La URL temporal se libera al cambiar de archivo o al desmontar.
 *
 * @param cover      Valor del input file (watch('cover'))
 * @param currentUrl Portada ya guardada (work.cover_url), si existe
 */
export default function useWorkForm(cover: FileList | undefined, currentUrl?: string | null) {
    const [filePreview, setFilePreview] = useState<string | null>(null);

    const file = cover?.[0];

    useEffect(() => {
        if (!file) {
            setFilePreview(null);
            return;
        }
        const url = URL.createObjectURL(file);
        setFilePreview(url);

        return () => URL.revokeObjectURL(url);
    }, [file]);

    return {
        coverPreview: filePreview ?? currentUrl ?? null,
    };
}
