/**
 * @fileoverview Bloques de settings/drive: conexión con Google Drive y copia de los posts
 */

import HeadingSmall from "@/components/heading-small"
import HelpLink from "@/components/help-link"
import { DATA_DRIVE_TYPE } from "@/constants/drive-constants"
import type { DriveConnection } from "@/types/custom/drive-types"
import { CircleCheck, CloudUpload, ExternalLink, TriangleAlert, Unplug } from "lucide-react"

const BUTTON = "min-h-control inline-flex w-fit items-center justify-center gap-2 rounded-md px-4 text-sm font-bold cursor-pointer transition-colors hover-tint disabled:cursor-not-allowed disabled:opacity-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
const CARD = "space-y-4 rounded-2xl bg-mizume-fourthary p-4 text-mizume-fourthary-foreground"

interface DriveConnectCardProps {
    T: DATA_DRIVE_TYPE
    connection: DriveConnection | null
    configured: boolean
    processing: boolean
    onDisconnect: () => void
}

/** Conectar, volver a conectar (permiso caducado) o desconectar */
export const DriveConnectCard = ({ T, connection, configured, processing, onDisconnect }: DriveConnectCardProps) => {
    const expired = connection?.status === "expired"

    return (
        <section className={CARD}>
            <HeadingSmall title={T.title} />
            <p className="text-sm">{T.subtitle}</p>

            {expired && <DriveAlert>{T.connect.expired}</DriveAlert>}

            {connection && !expired ? (
                <p className="flex items-center gap-2 text-sm font-bold">
                    <CircleCheck className="size-icon-lg shrink-0" aria-hidden="true" /> {T.connect.connected}
                </p>
            ) : (
                <p className="text-sm">
                    {T.connect.text}{" "}
                    <HelpLink href={route("legality.show", "politica-privacidad")} className="font-bold underline">{T.connect.privacy}</HelpLink>
                </p>
            )}

            {!configured && !connection && <p role="status" className="text-sm font-bold">{T.unavailable}</p>}

            <div className="flex flex-wrap gap-3">
                {/* <a> y no <Link>: lleva a la web de Google */}
                {configured && (!connection || expired) && (
                    <a href={route("drive.connect")} className={`${BUTTON} bg-btn-success text-btn-success-foreground`}>
                        {expired ? T.connect.again : T.connect.action}
                    </a>
                )}
                {connection && (
                    <button type="button" onClick={onDisconnect} disabled={processing} className={`${BUTTON} bg-btn-danger text-btn-danger-foreground`}>
                        <Unplug className="size-icon" aria-hidden="true" /> {T.disconnect.action}
                    </button>
                )}
            </div>
        </section>
    )
}

interface DriveBackupCardProps {
    T: DATA_DRIVE_TYPE
    connection: DriveConnection
    postsCount: number
    processing: boolean
    onBackup: () => void
}

export const DriveBackupCard = ({ T, connection, postsCount, processing, onBackup }: DriveBackupCardProps) => {
    const running = connection.status === "running"

    return (
        <section className={CARD}>
            <HeadingSmall title={T.backup.title} />
            <p className="text-sm">{postsCount > 0 ? `${T.backup.text(postsCount)} ${T.backup.replace}` : T.backup.empty}</p>

            {!running && connection.last_error && connection.status !== "expired" && <DriveAlert>{T.errors[connection.last_error]}</DriveAlert>}

            {running ? (
                <div className="space-y-2">
                    <p role="status" className="text-sm font-bold">{T.backup.running}</p>
                    <div className="flex items-center gap-3">
                        <progress value={connection.progress} max={100} aria-label={T.backup.running} className="h-3 w-full accent-mizume-tertiary" />
                        <span className="text-sm tabular-nums">{connection.progress}&nbsp;%</span>
                    </div>
                    <p className="text-xs opacity-80">{T.backup.leave}</p>
                </div>
            ) : (
                <button
                    type="button"
                    onClick={onBackup}
                    disabled={processing || postsCount === 0 || connection.status === "expired"}
                    className={`${BUTTON} bg-btn-success text-btn-success-foreground`}
                >
                    <CloudUpload className="size-icon" aria-hidden="true" /> {T.backup.action}
                </button>
            )}

            <div className="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm">
                <p>{connection.last_backup_at ? <>{T.backup.last}: <time dateTime={connection.last_backup_at} className="font-bold">{connection.last_backup_at}</time></> : T.backup.never}</p>
                {connection.folder_url && (
                    <a href={connection.folder_url} target="_blank" rel="noopener noreferrer" className="inline-flex items-center gap-1 font-bold underline">
                        {T.backup.folder} <ExternalLink className="size-icon" aria-hidden="true" />
                    </a>
                )}
            </div>
        </section>
    )
}

const DriveAlert = ({ children }: { children: React.ReactNode }) => (
    <p role="alert" className="flex items-start gap-2 rounded-md bg-btn-danger px-4 py-2 text-sm font-bold text-btn-danger-foreground">
        <TriangleAlert className="mt-0.5 size-icon shrink-0" aria-hidden="true" /> {children}
    </p>
)
