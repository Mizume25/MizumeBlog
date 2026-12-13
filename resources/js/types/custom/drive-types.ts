/**
 * @fileoverview Types de Google Drive (settings/drive). Los valores son los de DriveStatus y DriveError (PHP)
 */

export type DriveStatus = "connected" | "running" | "expired"
export type DriveError = "auth" | "quota" | "not_found" | "temporary" | "unknown"

export interface DriveConnection {
    status: DriveStatus
    last_error: DriveError | null
    last_backup_at: string | null
    folder_url: string | null
    /** 0 – 100 */
    progress: number
}

export interface DriveSettingsProps {
    /** El servidor tiene las credenciales de Google */
    configured: boolean
    postsCount: number
    connection: DriveConnection | null
}
