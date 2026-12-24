/**
 * @fileoverview Tabla de usuarios del backoffice. Misma estructura y estilos que InfoTable
 * (bloc-info): cabecera de filtros, tabla en tablet/desktop y tarjetas en mobile.
 */
import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import { useId } from "react";
import { usePage } from "@inertiajs/react";
import { Lang, useLangStore } from "@/store/lang-store";
import { Filter, Flag, FlagOff, Pencil, RotateCcwIcon, Trash2 } from 'lucide-react';
import { Button } from '@/components/animate-ui/components/buttons/button';
import { FilterSearch } from "@/core/desktop/utils-components";
import { BACKOFFICE_USER_TABS, BackofficeUserTab, DATA_USERS_TABLE, DATA_USERS_TABLE_TYPE, USER_ROLES, UserRoleType } from "@/constants/backoffice-constants";
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import InputError from "@/components/input-error";
import useBackofficeUserEdit from "@/hooks/custom/use-backoffice-user-edit";
import useUserModeration from "@/hooks/custom/use-user-moderation";
import { BAN_REASON_MAX, MODERATION_DATA } from "@/constants/moderation-constants";
import { DIALOG_BTN, FIELD, UserBanDialog, UserDeleteDialog } from "@/core/desktop/user-moderation-components";
import { SharedData } from "@/types/interfaces";
import { BackofficeUser } from "@/types/custom/backoffice-types";
import { BlocSelectTabs, BlocTabs } from "./bloc-manage-info";


/* ─────────── Piezas compartidas por la vista desktop y la mobile ─────────── */

const badge = "text-[11px] font-bold px-2 py-1 rounded-full border whitespace-nowrap"

const ROLE_CSS: Record<UserRoleType, string> = {
    admin: "text-mizume-tertiary-foreground bg-mizume-tertiary border-mizume-tertiary",
    editor: "text-btn-info-foreground bg-btn-info border-btn-info",
    user: "text-accent-foreground bg-accent border-accent",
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
        <span title={user.email_verified_at} className={`${badge} text-btn-success-foreground bg-btn-success border-btn-success`}>
            {DATA.verified}
        </span>
    ) : (
        <span className={`${badge} text-btn-danger-foreground bg-btn-danger border-btn-danger`}>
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

/** Diálogo de edición: rol y límite de destacados. Se pinta una vez por UserActions (useId evita ids repetidos) */
const UserEditDialog = ({ user, DATA, edit }: { user: BackofficeUser, DATA: DATA_USERS_TABLE_TYPE, edit: ReturnType<typeof useBackofficeUserEdit> }) => {
    const uid = useId()
    const { auth } = usePage<SharedData>().props
    const T = DATA.edit
    const isSelf = auth.user.id === user.id
    const becomesAdmin = edit.role === "admin" && user.role !== "admin"
    const leavesEditor = edit.role === "user" && user.role !== "user"

    return (
        <Dialog open={edit.open} onOpenChange={edit.onOpenChange}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{T.title(user.name)}</DialogTitle>
                    <DialogDescription>{T.description}</DialogDescription>
                </DialogHeader>

                <form
                    onSubmit={(e) => { e.preventDefault(); edit.onSubmit() }}
                    className="flex flex-col gap-4"
                    noValidate
                >
                    <div className="flex flex-col gap-1">
                        <label htmlFor={`${uid}-role`} className="text-sm font-bold">{T.role}</label>
                        <select
                            id={`${uid}-role`}
                            value={edit.role}
                            onChange={(e) => edit.setRole(e.target.value as UserRoleType)}
                            disabled={isSelf}
                            aria-describedby={isSelf ? `${uid}-role-note` : undefined}
                            aria-invalid={Boolean(edit.errors.role)}
                            className={FIELD}
                        >
                            {USER_ROLES.map((r) => <option key={r} value={r}>{DATA.ROLE_LABELS[r]}</option>)}
                        </select>
                        {isSelf && <p id={`${uid}-role-note`} className="text-xs text-muted-foreground">{T.roleSelf}</p>}
                        {becomesAdmin && <p role="status" className="text-xs font-semibold text-btn-warning">{T.adminWarning}</p>}
                        <InputError message={edit.errors.role} />
                    </div>

                    {/* Va en el correo que le avisa de que ya no es editor */}
                    {leavesEditor && (
                        <div className="flex flex-col gap-1">
                            <label htmlFor={`${uid}-reason`} className="text-sm font-bold">{T.reason}</label>
                            <textarea
                                id={`${uid}-reason`}
                                value={edit.reason}
                                onChange={(e) => edit.setReason(e.target.value)}
                                maxLength={BAN_REASON_MAX}
                                rows={3}
                                required
                                aria-invalid={Boolean(edit.errors.reason)}
                                className={FIELD}
                            />
                            <InputError message={edit.errors.reason} />
                        </div>
                    )}

                    <div className="flex flex-col gap-1">
                        <label htmlFor={`${uid}-quota`} className="text-sm font-bold">{T.quota}</label>
                        <input
                            id={`${uid}-quota`}
                            type="number"
                            min={0}
                            max={255}
                            inputMode="numeric"
                            value={edit.quota}
                            onChange={(e) => edit.setQuota(e.target.value)}
                            aria-describedby={`${uid}-quota-help`}
                            aria-invalid={Boolean(edit.errors.featured_quota)}
                            className={FIELD}
                        />
                        <p id={`${uid}-quota-help`} className="text-xs text-muted-foreground">{T.quotaHelp(user.featured_count)}</p>
                        <InputError message={edit.errors.featured_quota} />
                    </div>

                    <p className="text-sm font-semibold">{T.strikes(user.strikes.light, user.strikes.medium, user.strikes.severe)}</p>

                    <div className="flex flex-wrap justify-end gap-2">
                        <button type="button" onClick={() => edit.onOpenChange(false)} disabled={edit.processing} className={`${DIALOG_BTN} bg-secondary text-secondary-foreground`}>
                            {T.cancel}
                        </button>
                        <button type="submit" disabled={edit.processing} className={`${DIALOG_BTN} bg-btn-success text-btn-success-foreground`}>
                            {edit.processing ? T.saving : T.save}
                        </button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    )
}

/** Acciones de cada usuario: editar (rol y destacados), banear o levantar el baneo y borrar la cuenta */
const UserActions = ({ user, DATA }: { user: BackofficeUser, DATA: DATA_USERS_TABLE_TYPE }) => {
    const edit = useBackofficeUserEdit(user)
    const moderation = useUserModeration(user)
    const TEXT = MODERATION_DATA[useLangStore((l) => l.lang)]

    return (
        <div className="flex shrink-0 gap-2">
            <Button
                type="button"
                title={DATA.actions.edit}
                aria-label={`${DATA.actions.edit}: ${user.name}`}
                onClick={() => edit.onOpenChange(true)}
                className={`${actionBtn} bg-mizume-tertiary text-mizume-tertiary-foreground hover:bg-mizume-tertiary-foreground hover:text-mizume-tertiary hover:border-muted-foreground`}
            >
                <Pencil size={16} aria-hidden />
            </Button>
            <UserEditDialog user={user} DATA={DATA} edit={edit} />
            {/* A un administrador, o a uno mismo, no se le puede banear ni borrar */}
            {user.can_moderate && (
                <>
                    <Button
                        type="button"
                        title={user.banned ? TEXT.unban.action : TEXT.ban.action}
                        aria-label={`${user.banned ? TEXT.unban.action : TEXT.ban.action}: ${user.name}`}
                        disabled={moderation.processing}
                        onClick={() => user.banned
                            ? moderation.unban({ title: TEXT.unban.title(user.name), text: TEXT.unban.text, ok: TEXT.unban.action, cancel: TEXT.cancel })
                            : moderation.open("ban")}
                        className={`${actionBtn} ${user.banned
                            ? "bg-btn-success text-btn-success-foreground hover:bg-btn-success-foreground hover:text-btn-success"
                            : "bg-btn-warning text-btn-warning-foreground hover:bg-btn-warning-foreground hover:text-btn-warning"} hover:border-muted-foreground`}
                    >
                        {user.banned ? <FlagOff size={16} aria-hidden /> : <Flag size={16} aria-hidden />}
                    </Button>
                    <Button
                        type="button"
                        title={user.deletion_requested ? TEXT.deleteAccount.pending : TEXT.deleteAccount.action}
                        aria-label={`${user.deletion_requested ? TEXT.deleteAccount.pending : TEXT.deleteAccount.action}: ${user.name}`}
                        disabled={moderation.processing || user.deletion_requested}
                        onClick={() => moderation.open("delete")}
                        className={`${actionBtn} bg-btn-danger text-btn-danger-foreground hover:bg-btn-danger-foreground hover:text-btn-danger disabled:cursor-not-allowed disabled:opacity-50`}
                    >
                        <Trash2 size={16} aria-hidden />
                    </Button>
                    <UserBanDialog user={user} TEXT={TEXT} moderation={moderation} />
                    <UserDeleteDialog user={user} TEXT={TEXT} moderation={moderation} />
                </>
            )}
        </div>
    )
}

/** Destacados "usados / límite" */
const featuredText = (user: BackofficeUser) => `${user.featured_count} / ${user.featured_quota}`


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
                <BlocTurtleMessage status="dead" text={DATA.empty} className="text-mizume-primary-foreground" />
            )}

            {/* Vista tablet/desktop: tabla (md–xl: Verificado, Registro, Posts y Destacados pasan bajo el nombre) */}
            {users.length > 0 && (
                <div className="hidden md:block overflow-x-auto">
                    <table className="w-full text-left border-collapse">
                        <thead className="bg-accent/20 text-[10px] uppercase tracking-widest text-muted-foreground border-b border-border">
                            <tr>
                                {DATA.header.map((p, i) => (
                                    <th
                                        key={p}
                                        /* 2 = Verificado, 3 = Registro, 4 = Posts, 5 = Destacados: solo como columna desde xl */
                                        className={`px-4 xl:px-5 py-3 font-semibold whitespace-nowrap ${i >= 2 && i <= 5 ? 'hidden xl:table-cell' : ''}`}
                                    >
                                        {p}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border/50">
                            {users.map((user) => (
                                <tr key={user.id} className={`hover:bg-accent/20 transition-colors group`}>
                                    {/* Campo usuario: avatar + nombre + email (+ verificado, registro, posts y destacados por debajo de xl) */}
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
                                                        {user.created_at} · {user.posts_count} posts · {featuredText(user)} {DATA.featuredInline}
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

                                    {/* Campo Destacados */}
                                    <td className='hidden xl:table-cell px-5 py-4'>
                                        <p className='text-sm font-semibold whitespace-nowrap text-mizume-primary-foreground'>{featuredText(user)}</p>
                                    </td>

                                    {/* Acciones: los botones en la misma celda */}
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
                            <p className="text-[11px] font-light text-mizume-primary-foreground">{featuredText(user)} {DATA.featuredInline}</p>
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
