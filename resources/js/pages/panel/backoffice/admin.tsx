/**
 * panel/backoffice/admin: administración. Curación de la home:
 * obras a la izquierda, destacadas (home_at) a la derecha, reordenables arrastrando.
 * Guardar envía los destacados en su orden; Resetear vuelve al último estado guardado;
 * Automático (ScheduleController) deja que el sistema las elija y bloquea la edición manual.
 */

import { Head } from "@inertiajs/react"
import { Lock, RotateCcw, Save, Sparkles, TriangleAlert } from "lucide-react"
import PinnedList, { PinnedWork, PinnedWorkItem, workSearchText } from "@/components/pinedlist"
import { DATA_BACKOFFICE, DATA_BACKOFFICE_HOME, DATA_BACKOFFICE_QUOTES } from "@/constants/backoffice-constants"
import { QuotesPanel } from "@/core/desktop/backoffice-quotes-components"
import { WorkShopMain } from "@/core/desktop/workshop-components"
import BackofficeLayout from "@/layouts/app/backoffice-layout"
import { Lang, useLangStore } from "@/store/lang-store"
import { BackofficeAdminProps } from "@/types/custom/backoffice-types"
import { InfoUsersTable } from "@/blocs/bloc-users"
import { Pagination } from "@/components/paginator"
import useBackofficeUsers from "@/hooks/custom/use-backoffice-users"
import useBackofficeHome, { byHomeOrder, isOnHome } from "@/hooks/custom/use-backoffice-home"
import { PaginatedText } from "@/lib/utils"
import { BACKUP_CONSTANTS } from "@/constants/backup-constants"
import { BackupPanel } from "@/core/desktop/backup-components"
import useDatabaseBackup from "@/hooks/custom/forms/use-database-backup"

const BTN = "min-h-control-sm rounded-md flex flex-1 items-center justify-center gap-2 border-2 border-black px-4 text-sm font-bold shadow-[3px_3px_0px_0px_rgba(0,0,0,1)] transition-transform enabled:cursor-pointer enabled:hover:-translate-y-0.5 disabled:opacity-40 disabled:shadow-none"

interface HomeActionsProps {
    TEXT: typeof DATA_BACKOFFICE_HOME[Lang]
    dirty: boolean
    locked: boolean
    saving: boolean
    toggling: boolean
    onSave: () => void
    onReset: () => void
    onAutomatic: () => void
}

/**
 * Módulo bajo los destacados.
 * Guardar / Resetear solo con cambios sin guardar; en automático, el único botón activo es "Automático".
 */
function HomeActions({ TEXT, dirty, locked, saving, toggling, onSave, onReset, onAutomatic }: HomeActionsProps) {
    return (
        <div className="mt-4 flex flex-wrap gap-2">
            <button type="button" disabled={locked || !dirty || saving} onClick={onSave} className={`${BTN} bg-mizume-secondary text-mizume-secondary-foreground`}>
                <Save className="size-icon" /> {saving ? TEXT.saving : TEXT.save}
            </button>
            <button type="button" disabled={locked || !dirty || saving} onClick={onReset} className={`${BTN} bg-secondary text-secondary-foreground`}>
                <RotateCcw className="size-icon" /> {TEXT.reset}
            </button>
            <button
                type="button"
                aria-pressed={locked}
                disabled={toggling || saving}
                onClick={onAutomatic}
                title={locked ? TEXT.automatic.hintOn : TEXT.automatic.hintOff}
                className={`${BTN} ${locked ? "bg-btn-success text-btn-success-foreground" : "bg-mizume-tertiary text-mizume-tertiary-foreground"}`}
            >
                <Sparkles className="size-icon" /> {locked ? TEXT.automatic.on : TEXT.automatic.off}
            </button>
        </div>
    )
}

function BackofficeAdmin({ works, homeSchedule, quoteCount, quotes, users, userFilter, failedJobs, backups }: BackofficeAdminProps) {

    const lang = useLangStore((l) => l.lang)

    const DATA = DATA_BACKOFFICE[lang]
    const HOME = DATA_BACKOFFICE_HOME[lang]

    const { search, setSearch, onFilter, roleTab, setRoleTab, onReset } = useBackofficeUsers(userFilter)

    const home = useBackofficeHome(works, homeSchedule)

    const backup = useDatabaseBackup()

    const lastRun = homeSchedule.last_run_at
        ? new Date(homeSchedule.last_run_at).toLocaleString(lang, { dateStyle: "medium", timeStyle: "short" })
        : null

    return (
        <>
            <Head title={DATA.heads.admin} />
            <WorkShopMain>
                {/* Nadie más avisa de un correo que no ha salido */}
                {failedJobs > 0 && (
                    <p role="status" className="md:col-span-2 flex items-start gap-2 rounded-2xl bg-btn-warning p-4 text-sm font-bold text-btn-warning-foreground">
                        <TriangleAlert className="size-icon-lg shrink-0" aria-hidden />
                        <span>{DATA.failedJobs(failedJobs)} <code>php artisan queue:failed</code></span>
                    </p>
                )}

                {/* Usuarios: a todo el ancho, lo primero de la pestaña */}
                <div className="md:col-span-2 md:order-1 w-full flex flex-col gap-4 bg-mizume-secondary p-5 rounded-2xl">
                    <InfoUsersTable
                        users={users.data}
                        lang={lang}
                        search={search}
                        setSearch={setSearch}
                        onFilter={onFilter}
                        roleTab={roleTab}
                        setRoleTab={setRoleTab}
                        onReset={onReset}
                    />

                    <Pagination
                        prevUrl={users.prev_page_url}
                        nextUrl={users.next_page_url}
                        current={users.current_page}
                        last={users.last_page}
                        labels={PaginatedText[lang]}
                        spanClass='text-sm font-bold text-mizume-secondary-foreground'
                        // Solo se recargan los usuarios: la curación de la home conserva su estado
                        only={['users', 'userFilter']}
                        preserveState
                    />
                </div>

                <PinnedList<PinnedWork>
                    items={home.list}
                    onItemsChange={home.setList}
                    getId={(w) => w.id}
                    isPinned={isOnHome}
                    setPinned={(w, pinned) => ({
                        ...w,
                        home_at: pinned ? (w.home_at ?? new Date().toISOString()) : null,
                        home_order: pinned ? w.home_order : null,
                    })}
                    sortPinned={byHomeOrder}
                    sortUnpinned={(a, b) => (home.baseIndex.get(a.id) ?? Infinity) - (home.baseIndex.get(b.id) ?? Infinity)}
                    setOrder={(w, index) => ({ ...w, home_order: index })}
                    renderItem={(w) => <PinnedWorkItem work={w} />}
                    getLabel={(w) => w.title}
                    pageSize={5}
                    getSearchText={workSearchText}
                    labels={HOME.list}
                    // "contents": las dos secciones son las columnas del grid de WorkShopMain
                    className="contents"
                    unpinnedClassName="md:order-2"
                    pinnedClassName="md:order-3"
                    locked={home.locked}
                    lockedNotice={
                        <p role="status" className="mb-3 flex items-start gap-2 rounded-xl border-2 border-black bg-muted p-3 text-sm text-muted-foreground">
                            <Lock className="mt-0.5 size-icon shrink-0" aria-hidden /> {HOME.locked(lastRun)}
                        </p>
                    }
                    pinnedFooter={
                        <HomeActions
                            TEXT={HOME}
                            dirty={home.dirty}
                            locked={home.locked}
                            saving={home.saving}
                            toggling={home.toggling}
                            onSave={home.onSave}
                            onReset={home.onReset}
                            onAutomatic={home.onAutomatic}
                        />
                    }
                />

                {/* Citas: debajo de la curación de la home; se gestionan en un diálogo */}
                <QuotesPanel
                    count={quoteCount}
                    quotes={quotes}
                    lang={lang}
                    TEXT={DATA_BACKOFFICE_QUOTES[lang]}
                    className="md:col-span-2 md:order-4"
                />

                {/* Copias de seguridad: lo último */}
                <BackupPanel backups={backups} TEXT={BACKUP_CONSTANTS[lang]} lang={lang} processing={backup.processing} onCreate={backup.create} className="md:order-5" />
            </WorkShopMain>
        </>
    )
}

BackofficeAdmin.layout = BackofficeLayout

export default BackofficeAdmin
