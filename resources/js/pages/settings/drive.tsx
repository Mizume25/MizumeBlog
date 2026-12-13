/**
 * settings/drive: Google Drive del usuario. Conectar la cuenta y guardar una copia de sus posts.
 */

import { DATA_DRIVE } from "@/constants/drive-constants"
import { DriveBackupCard, DriveConnectCard } from "@/core/desktop/drive-components"
import useDriveSettings from "@/hooks/custom/use-drive-settings"
import { BlogLayout } from "@/layouts/app"
import SettingsLayout from "@/layouts/settings/layout"
import { useLangStore } from "@/store/lang-store"
import { Route, SharedData } from "@/types"
import { DriveSettingsProps } from "@/types/custom/drive-types"
import { Head, usePage } from "@inertiajs/react"

export default function DriveSettings({ configured, postsCount, connection }: DriveSettingsProps) {
    const { auth } = usePage<SharedData>().props
    const lang = useLangStore((l) => l.lang)
    const T = DATA_DRIVE[lang]

    const { processing, backup, disconnect } = useDriveSettings(connection, T)

    const routes: Route[] = [{ label: auth.user.name, url: route("profile.edit") }]

    return (
        <BlogLayout routes={routes}>
            <Head title={T.title} />

            <SettingsLayout>
                <DriveConnectCard T={T} connection={connection} configured={configured} processing={processing} onDisconnect={disconnect} />
                {connection && <DriveBackupCard T={T} connection={connection} postsCount={postsCount} processing={processing} onBackup={backup} />}
            </SettingsLayout>
        </BlogLayout>
    )
}
