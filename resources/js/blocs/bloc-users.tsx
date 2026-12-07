/**
 * @fileoverview Tabla de usuarios del backoffice. Misma estructura y estilos que InfoTable
 * (bloc-info): cabecera de filtros, tabla en tablet/desktop y tarjetas en mobile.
 */
import { Lang } from "@/store/lang-store";
import { Filter, Flag, RotateCcwIcon, Trash2, UserRound } from 'lucide-react';
import { Button } from '@/components/animate-ui/components/buttons/button';
import { FilterSearch } from "@/core/desktop/utils-components";
import { BACKOFFICE_USER_TABS, BackofficeUserTab, DATA_USERS_TABLE, DATA_USERS_TABLE_TYPE, UserRoleType } from "@/constants/backoffice-constants";
import { BackofficeUser } from "@/types/custom/backoffice-types";
import { BlocSelectTabs, BlocTabs } from "./bloc-manage-info";


/* ─────────── Piezas compartidas por la vista desktop y la mobile ─────────── */

const badge = "text-[11px] font-bold px-2 py-1 rounded-full border whitespace-nowrap"

const ROLE_CSS: Record<UserRoleType, string> = {
    admin: "text-mizume-tertiary bg-mizume-tertiary/10 border-mizume-tertiary/30",
    editor: "text-btn-info bg-btn-info/10 border-btn-info/30",
    user: "text-secondary-foreground bg-accent/40 border-accent",
}

/** Badge de rol: admin / editor / usuario */
const RoleBadge = ({ user, DATA }: { user: BackofficeUser, DATA: DATA_USERS_TABLE_TYPE }) => (
    <span className={`${badge} ${ROLE_CSS[user.role]}`}>
        {DATA.ROLE_LABELS[user.role]}
    </span>
)

/** Badge de verificación del email */
const VerifiedBadge = ({ user, DATA }: { user: BackofficeUser, DATA: DATA_USERS_TABLE_TYPE }) => (
    user.email_verified_at ? (
        <span title={user.email_verified_at} className={`${badge} text-btn-success bg-btn-success/10 border-btn-success/30`}>
            {DATA.verified}
        </span>
    ) : (
        <span className={`${badge} text-btn-danger bg-btn-danger/10 border-btn-danger/30`}>
            {DATA.unverified}
        </span>
    )
)

/** Marca de baneo: su email está en banned_users */
const BannedMark = ({ user, DATA }: { user: BackofficeUser, DATA: DATA_USERS_TABLE_TYPE }) => (
    user.banned ? (
        <span className={`${badge} text-btn-danger-foreground bg-btn-danger border-btn-danger`}>
            {DATA.banned}
        </span>
    ) : null
)

/** Avatar (o inicial si no tiene): misma caja que el icono de la tabla de posts */
const UserAvatar = ({ user }: { user: BackofficeUser }) => (
    <div className="w-10 h-10 shrink-0 bg-secondary rounded flex items-center justify-center text-lg border border-border overflow-hidden">
        {user.avatar ? (
            <img src={user.avatar} alt="" loading="lazy" referrerPolicy="no-referrer" className="h-full w-full object-cover" />
        ) : (
            <span className="font-bold uppercase text-secondary-foreground">{user.name.charAt(0)}</span>
        )}
    </div>
)

/** Base común: mismo tamaño en todos los botones (más grande en mobile para tocar con el dedo) */
const actionBtn = "size-9 md:size-8 p-0 shrink-0 flex items-center justify-center border border-border rounded transition-colors cursor-pointer"

/** Acciones de cada usuario: ver perfil, reportar, borrar cuenta (pendientes de conectar) */
const UserActions = ({ user, DATA }: { user: BackofficeUser, DATA: DATA_USERS_TABLE_TYPE }) => (
    <div className="flex shrink-0 gap-2">
        <Button
            title={DATA.actions.profile}
            aria-label={`${DATA.actions.profile}: ${user.name}`}
            className={`${actionBtn} bg-btn-info text-btn-info-foreground hover:bg-btn-info-foreground hover:text-btn-info hover:border-muted-foreground`}
        >
            <UserRound size={16} />
        </Button>
        <Button
            title={DATA.actions.report}
            aria-label={`${DATA.actions.report}: ${user.name}`}
            className={`${actionBtn} bg-btn-warning text-btn-warning-foreground hover:bg-btn-warning-foreground hover:text-btn-warning hover:border-muted-foreground`}
        >
            <Flag size={16} />
        </Button>
        <Button
            title={DATA.actions.delete}
            aria-label={`${DATA.actions.delete}: ${user.name}`}
            className={`${actionBtn} bg-btn-danger text-btn-danger-foreground hover:bg-btn-danger-foreground hover:text-btn-danger`}
        >
            <Trash2 size={16} />
        </Button>
    </div>
)


interface InfoUsersTableProps {
    users: BackofficeUser[],
    lang: Lang,
    search: string,
    setSearch: (v: string) => void,
    onFilter: () => void,
    roleTab: BackofficeUserTab,
    setRoleTab: (v: BackofficeUserTab) => void,
    onReset: () => void,
}

export function InfoUsersTable({ users, lang, search, setSearch, onFilter, roleTab, setRoleTab, onReset }: InfoUsersTableProps) {

    const DATA = DATA_USERS_TABLE[lang]

    return (
        <div className="@container lg:col-span-2 bg-mizume-primary border border-border rounded-xl overflow-hidden shadow-sm h-full">

            {/*
              * Columnas: buscador | rol | aplicar | reset
              * @2xl: una fila; el rol ocupa la columna flexible (select hasta @5xl, pestañas desde @5xl)
              */}
            <div className="grid grid-cols-2 items-center gap-3 px-4 py-3 @2xl:px-5 @2xl:py-4 @2xl:grid-cols-[16rem_minmax(0,1fr)_auto_auto] @5xl:grid-cols-[18rem_minmax(0,1fr)_auto_auto] border-b border-border bg-gradient-to-r from-accent/40 to-transparent">

                {/* Buscador */}
                <div className="col-span-2 @2xl:col-span-1 h-16 flex flex-col justify-center bg-mizume-fourthary p-2 rounded-2xl">
                    <div className="w-full bg-mizume-primary text-mizume-primary rounded-2xl">
                        <FilterSearch
                            search={search}
                            onFilter={onFilter}
                            setSearch={setSearch}
                            content="bg-input-border rounded-md p-1"
                            inputClass="w-full bg-input text-input-foreground placeholder:text-input-placeholder p-2 rounded-md outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
                            placeholder={DATA.search}
                        />
                    </div>
                </div>

                {/* Filtro de rol: select hasta @5xl, pestañas desde @5xl */}
                <div className="col-span-2 @2xl:col-span-1 min-w-0 flex flex-col gap-2">
                    <BlocTabs
                        tabs={BACKOFFICE_USER_TABS}
                        labels={DATA.TAB_LABELS}
                        value={roleTab}
                        onChange={setRoleTab}
                        className='hidden @5xl:flex w-full flex-row h-16 items-center rounded-2xl bg-mizume-fourthary px-4 py-2'
                    />

                    <BlocSelectTabs
                        tabs={BACKOFFICE_USER_TABS}
                        labels={DATA.TAB_LABELS}
                        value={roleTab}
                        onChange={setRoleTab}
                        className="@5xl:hidden w-full"
                    />
                </div>

                <Button variant={`default`} className="w-full bg-btn-success text-btn-success-foreground hover:bg-btn-success-foreground hover:text-btn-success" onClick={onFilter}>
                    <Filter />
                    {DATA.apply}
                </Button>
                <Button variant={`default`} className="w-full bg-btn-danger text-btn-danger-foreground hover:bg-btn-danger-foreground hover:text-btn-danger" onClick={onReset} >
                    <RotateCcwIcon />
                    {DATA.reset}
                </Button>

            </div>

            {users.length === 0 && (
                <p className="px-5 py-8 text-center text-sm italic text-mizume-primary-foreground">{DATA.empty}</p>
            )}

            {/* Vista tablet/desktop: tabla (md–xl: Verificado, Registro y Posts pasan bajo el nombre) */}
            {users.length > 0 && (
                <div className="hidden md:block overflow-x-auto">
                    <table className="w-full text-left border-collapse">
                        <thead className="bg-accent/20 text-[10px] uppercase tracking-widest text-muted-foreground border-b border-border">
                            <tr>
                                {DATA.header.map((p, i) => (
                                    <th
                                        key={p}
                                        /* 2 = Verificado, 3 = Registro, 4 = Posts: solo como columna desde xl */
                                        className={`px-4 xl:px-5 py-3 font-semibold whitespace-nowrap ${i >= 2 && i <= 4 ? 'hidden xl:table-cell' : ''}`}
                                    >
                                        {p}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border/50">
                            {users.map((user) => (
                                <tr key={user.id} className={`hover:bg-accent/20 transition-colors group`}>
                                    {/* Campo usuario: avatar + nombre + email (+ verificado, registro y posts por debajo de xl) */}
                                    <td className="px-4 xl:px-5 py-4">
                                        <div className="flex items-center gap-3">
                                            <UserAvatar user={user} />
                                            <div className="min-w-0">
                                                <div className="flex items-center gap-2">
                                                    <p
                                                        title={user.name}
                                                        className="max-w-[16rem] xl:max-w-sm truncate text-sm font-semibold capitalize text-mizume-primary-foreground"
                                                    >
                                                        {user.name}
                                                    </p>
                                                    <BannedMark user={user} DATA={DATA} />
                                                </div>
                                                <p title={user.email} className="max-w-[16rem] xl:max-w-sm truncate text-[11px] font-light text-mizume-primary-foreground">
                                                    {user.email}
                                                </p>
                                                <div className="xl:hidden mt-1 flex flex-wrap items-center gap-2">
                                                    <VerifiedBadge user={user} DATA={DATA} />
                                                    <p className="text-[11px] font-light text-mizume-primary-foreground">
                                                        {user.created_at} · {user.posts_count} posts
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    {/* Campo Rol */}
                                    <td className="px-4 xl:px-5 py-4">
                                        <RoleBadge user={user} DATA={DATA} />
                                    </td>

                                    {/* Campo Verificado */}
                                    <td className='hidden xl:table-cell px-5 py-4'>
                                        <VerifiedBadge user={user} DATA={DATA} />
                                    </td>

                                    {/* Campo Registro */}
                                    <td className='hidden xl:table-cell px-5 py-4'>
                                        <p className='text-sm font-light whitespace-nowrap text-mizume-primary-foreground'>{user.created_at}</p>
                                    </td>

                                    {/* Campo Posts */}
                                    <td className='hidden xl:table-cell px-5 py-4'>
                                        <p className='text-sm font-semibold text-mizume-primary-foreground'>{user.posts_count}</p>
                                    </td>

                                    {/* Acciones: los tres botones en la misma celda */}
                                    <td className="px-4 xl:px-5 py-4">
                                        <UserActions user={user} DATA={DATA} />
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}

            {/* Vista mobile: lista de tarjetas, acciones a la derecha */}
            <div className="md:hidden divide-y divide-border/50">
                {users.map((user) => (
                    <div key={user.id} className={`flex items-center gap-3 px-4 py-3 hover:bg-accent/20 transition-colors`}>
                        <UserAvatar user={user} />
                        <div className="min-w-0 flex-1 flex flex-col gap-1.5">
                            {/* Nombre + baneo */}
                            <div className="flex items-center gap-2">
                                <p className="min-w-0 flex-1 text-sm font-semibold capitalize text-mizume-primary-foreground truncate">{user.name}</p>
                                <BannedMark user={user} DATA={DATA} />
                            </div>
                            <p className="truncate text-[11px] font-light text-mizume-primary-foreground">{user.email}</p>

                            {/* Rol + verificado */}
                            <div className="flex flex-wrap items-center gap-2">
                                <RoleBadge user={user} DATA={DATA} />
                                <VerifiedBadge user={user} DATA={DATA} />
                            </div>
                        </div>

                        {/* Acciones: en pantallas muy estrechas bajan en columna */}
                        <div className="shrink-0 [&>div]:flex-col min-[400px]:[&>div]:flex-row">
                            <UserActions user={user} DATA={DATA} />
                        </div>
                    </div>
                ))}
            </div>
        </div>
    )
}
