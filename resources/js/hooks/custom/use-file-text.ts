import { useEffect, useState } from "react";

/** Texto de un archivo elegido: undefined sin archivo, null mientras se lee, "" si no se puede leer */
export default function useFileText(file?: File): string | null | undefined {
    const [read, setRead] = useState<{ file: File, text: string } | null>(null)

    useEffect(() => {
        if (!file) return

        // Si se elige otro archivo antes de terminar, se descarta la lectura anterior
        let live = true
        file.text().catch(() => "").then((text) => { if (live) setRead({ file, text }) })
        return () => { live = false }
    }, [file])

    if (!file) return undefined
    return read?.file === file ? read.text : null
}
