/**
 * panel/backoffice/admin: administración. Por ahora, curación de la home:
 * obras a la izquierda, destacadas (home_at) a la derecha, reordenables arrastrando.
 */

import { Head } from "@inertiajs/react"
import { RotateCcw, Save, Sparkles } from "lucide-react"
import { useEffect, useMemo, useState } from "react"
import PinnedList, { PinnedWork, PinnedWorkItem, workSearchText } from "@/components/pinedlist"
import { DATA_BACKOFFICE } from "@/constants/backoffice-constants"
import { WorkShopMain } from "@/core/desktop/workshop-components"
import BackofficeLayout from "@/layouts/app/backoffice-layout"
import { useLangStore } from "@/store/lang-store"
import { BackofficeAdminProps } from "@/types/custom/backoffice-types"
import { InfoUsersTable } from "@/blocs/bloc-users"
import { Pagination } from "@/components/paginator"
import useBackofficeUsers from "@/hooks/custom/use-backoffice-users"
import { PaginatedText } from "@/lib/utils"

const isOnHome = (w: PinnedWork) => w.home_at !== null

const byHomeOrder = (a: PinnedWork, b: PinnedWork) => (a.home_order ?? Infinity) - (b.home_order ?? Infinity)

/** Huella de la home: ids de los destacados en su orden. Si cambia, hay cambios sin guardar */
const homeSignature = (works: PinnedWork[]) => works.filter(isOnHome).sort(byHomeOrder).map((w) => w.id).join(",")

const BTN = "flex flex-1 items-center justify-center gap-2 rounded-full border-2 border-black px-4 py-1.5 text-sm font-bold shadow-[3px_3px_0px_0px_rgba(0,0,0,1)] transition-transform enabled:cursor-pointer enabled:hover:-translate-y-0.5 disabled:opacity-40 disabled:shadow-none"

interface HomeActionsProps {
    dirty: boolean
    onReset: () => void
}

/** Módulo bajo los destacados. Solo "Resetear" está implementado */
function HomeActions({ dirty, onReset }: HomeActionsProps) {
    return (
        <div className="mt-4 flex flex-wrap gap-2">
            {/* TODO: guardar en el backend (ids en orden → home_at / home_order) */}
            <button type="button" disabled className={`${BTN} bg-mizume-secondary text-mizume-secondary-foreground`}>
                <Save className="size-4" /> Guardar cambios
            </button>
            <button type="button" disabled={!dirty} onClick={onReset} className={`${BTN} bg-background text-foreground`}>
                <RotateCcw className="size-4" /> Resetear
            </button>
            {/* TODO: selección automática */}
            <button type="button" disabled className={`${BTN} bg-mizume-tertiary text-mizume-tertiary-foreground`}>
                <Sparkles className="size-4" /> Automático
            </button>
        </div>
    )
}

function BackofficeAdmin({ works, users, userFilter }: BackofficeAdminProps) {

    const lang = useLangStore((l) => l.lang)

    const DATA = DATA_BACKOFFICE[lang]

    const { search, setSearch, onFilter, roleTab, setRoleTab, onReset } = useBackofficeUsers(userFilter)

    // Copia de seguridad: las obras tal como se cargaron (orden y destacados).
    // Solo se rehace si el servidor envía otras (p. ej. tras guardar)
    const backup = useMemo(() => structuredClone(works), [works])

    // Estado de trabajo: lo que el usuario va cambiando
    const [list, setList] = useState<PinnedWork[]>(backup)
    useEffect(() => setList(backup), [backup])

    const dirty = homeSignature(list) !== homeSignature(backup)

    // Los no destacados conservan el orden de carga (por título)
    const baseIndex = useMemo(() => new Map(backup.map((w, i) => [w.id, i])), [backup])

    return (
        <>
            <Head title={DATA.heads.admin} />
            <WorkShopMain>
                <PinnedList<PinnedWork>
                    items={list}
                    onItemsChange={setList}
                    getId={(w) => w.id}
                    isPinned={isOnHome}
                    setPinned={(w, pinned) => ({
                        ...w,
                        home_at: pinned ? (w.home_at ?? new Date().toISOString()) : null,
                        home_order: pinned ? w.home_order : null,
                    })}
                    sortPinned={byHomeOrder}
                    sortUnpinned={(a, b) => (baseIndex.get(a.id) ?? Infinity) - (baseIndex.get(b.id) ?? Infinity)}
                    setOrder={(w, index) => ({ ...w, home_order: index })}
                    renderItem={(w) => <PinnedWorkItem work={w} />}
                    getLabel={(w) => w.title}
                    pageSize={10}
                    getSearchText={workSearchText}
                    labels={{ pinned: "En la home", unpinned: "Obras", prev: "Anterior", next: "Siguiente", page: "Página", pin: "Destacar", unpin: "Quitar de la home", search: "Buscar por título o autor", noResults: "Ninguna obra coincide con la búsqueda", reorder: "Arrastra para cambiar el orden" }}
                    // "contents": las dos secciones son las columnas del grid de WorkShopMain
                    className="contents"
                    unpinnedClassName="md:order-1"
                    pinnedClassName="md:order-2"
                    pinnedFooter={<HomeActions dirty={dirty} onReset={() => setList(backup)} />}
                />

                {/* Usuarios: a todo el ancho, debajo de la curación de la home */}
                <div className="md:col-span-2 md:order-3 w-full flex flex-col gap-4 bg-mizume-secondary p-5 rounded-2xl">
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
            </WorkShopMain>
        </>
    )
}

BackofficeAdmin.layout = BackofficeLayout

export default BackofficeAdmin
