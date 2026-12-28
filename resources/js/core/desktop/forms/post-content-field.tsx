/**
 * @fileoverview Campo del contenido del post: un archivo estrictamente .md
 */

import AppSelect from "@/components/app-select";
import InputError from "@/components/input-error";
import { POST_DATA_TYPE } from "@/constants/post-constants";
import { FileText, Languages, Upload } from "lucide-react";
import { ReactNode } from "react";
import { UseFormRegisterReturn } from "react-hook-form";

interface PostContentFieldProps {
    T: POST_DATA_TYPE['form'];
    /** register('content') del formulario */
    registration: UseFormRegisterReturn;
    /** Archivo elegido (watch('content')) */
    files?: FileList;
    error?: string;
    /** Idioma en el que se guarda el .md (content_locale) */
    locale: "es" | "en";
    onLocale: (locale: "es" | "en") => void;
    localeLabel: string;
    /** Etiquetas del selector (ES / EN) */
    locales: Record<"es" | "en", string>;
    /** Aviso de las imágenes del .md (PostContentImages) */
    children?: ReactNode;
}

/** Tamaño legible: 2048 → "2 KB" */
const size = (bytes: number) => bytes < 1024 * 1024
    ? `${Math.max(1, Math.round(bytes / 1024))} KB`
    : `${(bytes / 1024 / 1024).toFixed(1)} MB`

/**
 * El recuadro entero es el <label> del input file (igual que la imagen de media).
 * El input es `sr-only` (no `hidden`) para que siga siendo accesible con teclado.
 * accept limita el selector a .md; el schema (ext: 'md') lo vuelve a comprobar.
 */
export function PostContentField({ T, registration, files, error, locale, onLocale, localeLabel, locales, children }: PostContentFieldProps) {
    const file = files?.[0]

    return (
        <div className="w-full flex flex-col gap-2 p-4 bg-mizume-primary text-mizume-primary-foreground rounded-xl">
            <span className="font-bold flex flex-row items-center gap-2">
                <FileText className="size-icon-lg" /> {T.labels.content}
            </span>

            <label className="flex w-full cursor-pointer flex-row items-center gap-4 rounded-xl border-4 border-dotted border-white/50 bg-white/20 p-4 transition-colors duration-150 hover-tint focus-within:ring-2 focus-within:ring-input-focus">
                <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-mizume-fourthary text-mizume-tertiary">
                    {file ? <FileText className="size-icon-lg" /> : <Upload className="size-icon-lg" />}
                </span>
                <span className="min-w-0 flex-1">
                    {file ? (
                        <>
                            <span className="block truncate font-semibold">{file.name}</span>
                            <span className="block text-xs opacity-85">{size(file.size)} · {T.hints.change}</span>
                        </>
                    ) : (
                        <span className="block font-semibold">{T.hints.drop}</span>
                    )}
                </span>
                <input type="file" accept=".md,text/markdown" className="sr-only" {...registration} />
            </label>

            {/* El .md es de un idioma: se guarda en content.md (es) o content_en.md (en). El otro no se toca. */}
            <div className="flex w-fit flex-row flex-wrap items-center gap-2 text-sm">
                <Languages className="size-icon" aria-hidden="true" />
                <span aria-hidden="true" className="font-bold">{localeLabel}</span>
                <AppSelect
                    label={localeLabel}
                    options={(Object.keys(locales) as Array<keyof typeof locales>).map((code) => ({ value: code, label: locales[code] }))}
                    value={locale}
                    onChange={onLocale}
                    size="sm"
                />
            </div>

            <InputError message={error} />
            {children}
        </div>
    )
}
