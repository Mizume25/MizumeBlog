/**
 * @fileoverview Copia de seguridad de la base de datos en la pestaña admin del backoffice
 */

import { DatabaseBackup as DatabaseBackupIcon } from "lucide-react"
import { BACKUP_TYPE } from "@/constants/backup-constants"
import { Lang } from "@/store/lang-store"
import { DatabaseBackup } from "@/types/custom/backoffice-types"

interface BackupPanelProps {
    backups: DatabaseBackup[],
    TEXT: BACKUP_TYPE,
    lang: Lang,
    processing: boolean,
    onCreate: () => void,
    className?: string,
}

const size = (bytes: number, lang: Lang) => new Intl.NumberFormat(lang, { style: "unit", unit: bytes < 1024 * 1024 ? "kilobyte" : "megabyte", maximumFractionDigits: 1 })
    .format(bytes < 1024 * 1024 ? bytes / 1024 : bytes / (1024 * 1024))

export const BackupPanel = ({ backups, TEXT, lang, processing, onCreate, className = "" }: BackupPanelProps) => (
    <section className={`${className} md:col-span-2 flex flex-col gap-3 rounded-2xl bg-mizume-secondary p-5 text-mizume-secondary-foreground`}>
        <header className="flex flex-wrap items-start justify-between gap-3">
            <div className="max-w-3xl">
                <h2 className="flex items-center gap-2 text-title-block font-bold">
                    <DatabaseBackupIcon aria-hidden className="size-icon-lg" />
                    {TEXT.title}
                </h2>
                <p className="text-xs italic opacity-80">{TEXT.text}</p>
            </div>
            <button
                type="button"
                onClick={onCreate}
                disabled={processing}
                className="min-h-control-sm rounded-md flex items-center gap-2 border-2 border-black bg-mizume-tertiary px-4 text-sm font-bold text-mizume-tertiary-foreground shadow-[3px_3px_0px_0px_rgba(0,0,0,1)] transition-transform enabled:cursor-pointer enabled:hover:-translate-y-0.5 disabled:cursor-wait disabled:opacity-60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
            >
                <DatabaseBackupIcon aria-hidden className="size-icon" />
                {processing ? TEXT.creating : TEXT.create}
            </button>
        </header>

        {backups.length === 0 ? (
            <p className="text-sm opacity-85">{TEXT.none}</p>
        ) : (
            <div className="flex flex-col gap-1">
                <h3 className="text-sm font-bold uppercase tracking-wide opacity-80">{TEXT.last}</h3>
                <ul className="flex flex-col gap-1">
                    {backups.map((backup) => (
                        <li key={backup.name} className="flex flex-wrap items-center gap-x-3 gap-y-1 rounded-lg bg-mizume-primary/90 px-3 py-2 text-sm text-mizume-primary-foreground">
                            <span className="font-semibold">{new Date(backup.created_at).toLocaleString(lang, { dateStyle: "medium", timeStyle: "short" })}</span>
                            <code className="text-xs opacity-85">{backup.name}</code>
                            <span className="text-xs opacity-85">{size(backup.size, lang)}</span>
                        </li>
                    ))}
                </ul>
            </div>
        )}
    </section>
)
