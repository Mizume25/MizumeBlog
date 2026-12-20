import { BREADCRUMBS } from '@/constants/breadcrumb-constants'
import { useLangStore } from '@/store/lang-store'
import {
    SidebarMenu,
    SidebarMenuItem,
    SidebarMenuButton,
} from '@/components/animate-ui/components/radix/sidebar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/animate-ui/components/radix/dropdown-menu';
import {
    ChevronsUpDown,
    LogOut,
    Settings2,
    GavelIcon,
    Toolbox,
    X,
} from 'lucide-react';
import { Button } from '@/components/animate-ui/components/buttons/button';

import { User, UserType } from '@/types/definitions';
import { Link, router } from "@inertiajs/react";
import { BlogProfile } from '@/core/desktop/utils-components';
import { DATA_TYPE } from './blog-sidebar';
import { Route } from '@/types';
import React from 'react';
import {
    BreadcrumbItem,
    BreadcrumbPage,
    BreadcrumbSeparator,
} from '@/components/ui/breadcrumb';
import { cn, goBack } from '@/lib/utils';
import { clearDrafts, confirmLogout } from '@/lib/post-drafts';

interface RenderProfileProps {
    isMobile: boolean
    role: UserType
    user: User | null
    content: DATA_TYPE
}

export const RenderProfileAuth = ({ isMobile, role, user, content }: RenderProfileProps) => {

    /** Taller: editores y administradores. Los demás van al formulario para solicitar ser editor */
    const canWrite = role === "editor" || role === "admin"

    const lang = useLangStore((l) => l.lang)
    const userId = user?.id ?? 0

    return (
        <SidebarMenu>
            <SidebarMenuItem>
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <SidebarMenuButton
                            size="lg"
                            className="data-[state=open]:bg-sidebar-accent data-[state=open]:text-sidebar-accent-foreground"
                        >

                            <BlogProfile name={user?.name} className='w-4 h-4 rounded-xl p-4 flex flex-col justify-center items-center bg-input-border' />

                            <div className="grid flex-1 text-left text-sm leading-tight">
                                <span className="truncate font-semibold">
                                    {user?.name}
                                </span>
                                <span className="truncate text-xs">
                                    {user?.email}
                                </span>
                            </div>
                            <ChevronsUpDown className="ml-auto size-4" />
                        </SidebarMenuButton>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent
                        className="w-[--radix-dropdown-menu-trigger-width] min-w-56 rounded-lg"
                        side={isMobile ? 'bottom' : 'right'}
                        align="end"
                        sideOffset={4}
                    >
                        <DropdownMenuLabel className="p-0 font-normal">
                            <div className="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
                                <BlogProfile name={user?.name} className='mx-auto w-10 h-10 rounded-full border-[3px] border-mizume-primary flex items-center justify-center select-none' />
                                <div className="grid flex-1 text-left text-sm leading-tight">
                                    <span className="truncate font-semibold">
                                        {user?.name}
                                    </span>
                                    <span className="truncate text-xs">
                                        {user?.email}
                                    </span>
                                </div>
                            </div>
                        </DropdownMenuLabel>
                        <DropdownMenuSeparator />
                        <DropdownMenuGroup>
                            <DropdownMenuItem>
                                <Settings2 className='text-sidebar-accent' />
                                <Link href={route("profile.edit")} method="get" as="button">
                                    {content.sidebar.profile.settings}
                                </Link>

                            </DropdownMenuItem>
                        </DropdownMenuGroup>
                        <DropdownMenuSeparator />
                        <DropdownMenuGroup>
                            <DropdownMenuItem>
                                {canWrite ? (
                                    <Toolbox className='text-sidebar-accent' />
                                ) : (
                                    <X className='text-sidebar-accent' />
                                )
                                }
                                <Link href={route(canWrite ? "panel.workshop" : "forms.request")} method="get" as="button">
                                    {content.sidebar.profile.workshop.content}
                                </Link>

                            </DropdownMenuItem>
                            {/* Solo administradores: la ruta lo exige igualmente (role:admin) */}
                            {role === "admin" && (
                                <DropdownMenuItem>
                                    <GavelIcon className='text-sidebar-accent' />
                                    <Link href={route("panel.backoffice")} method="get" as="button">
                                        {content.sidebar.profile.backoffice}
                                    </Link>
                                </DropdownMenuItem>
                            )}
                        </DropdownMenuGroup>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem>
                            <LogOut className='text-sidebar-accent' />
                            <Link href={route("logout")} method="post" as="button"
                                onBefore={() => confirmLogout(userId, lang)} onSuccess={() => clearDrafts(userId)}>
                                {content.sidebar.profile.sessionOut.content}
                            </Link>
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </SidebarMenuItem>
        </SidebarMenu>
    )
}

interface RenderProfileGuestProps {
    content: DATA_TYPE,
    open: boolean
}
/**
 * FUncion de Usuario Invitado
 * @returns
 */
export const RenderProfileGuest = ({ content, open }: RenderProfileGuestProps) => {

    const Login = content.sidebar.profile.sessionIn.icon
    const Register = content.sidebar.profile.register.icon
    const style = open ? "block" : "hidden"
    return (
        <SidebarMenu>
            <SidebarMenuItem>

                <Button variant={'ghost'} className='w-full mb-2' onClick={() => router.get(route("login"))} >
                    <Login />
                    <p className={`${style}`}> {content.sidebar.profile.sessionIn.content}</p>
                </Button>
                <Button variant={'default'} className='w-full bg-btn-danger text-btn-danger-foreground hover:bg-red-300' onClick={() => router.get(route("register"))} >
                    <Register />
                    <p className={`${style}`}> {content.sidebar.profile.register.content}</p>
                </Button>

            </SidebarMenuItem>
        </SidebarMenu>
    )
}

function BlogSidebarHelp() {
    return (
        <div>blog-sidebar-help</div>
    )
}

interface BlogNavigationProps {
    routes: Route[],
    isMobile: boolean
}

export const BlogNavigation = ({ routes, isMobile }: BlogNavigationProps) => {
    const lang = useLangStore((l) => l.lang);
    let ROUTES: Route[] = [];

    /** Punto de partida fijo del breadcrumb: cada página solo aporta su propio circuito */
    const home: Route = { label: BREADCRUMBS[lang].home, url: route("main") };
    const safeRoutes: Route[] = [home, ...(Array.isArray(routes) ? routes : [])];

    if (isMobile) {
        if (safeRoutes.length <= 2) {
            ROUTES.push(...safeRoutes);
        } else {

            ROUTES = [
                safeRoutes[0],
                {
                    label: "...",
                    url: route("main"),
                },
                safeRoutes[safeRoutes.length - 1]
            ];
        }
    } else {
        ROUTES.push(...safeRoutes);
    }

    const LAST_ITEM = ROUTES.length - 1

    /** Pasos intermedios: en tablet (poco ancho junto al sidebar) se ocultan; después ceden hueco al último */
    const isMiddle = (index: number) => index > 0 && index < LAST_ITEM
    const crumbClass = (index: number) => isMiddle(index)
        ? "md:min-w-20 md:max-lg:hidden"
        : index === LAST_ITEM ? "min-w-0" : "shrink-0"

    return ROUTES.map((r, index) => (
        <React.Fragment key={`${index}-${r.url}`}>
            <BreadcrumbItem className={cn("text-header-muted text-sm", crumbClass(index))}>
                <BreadcrumbPage className="flex min-w-0 items-center text-header-muted text-sm">
                    <Button
                        variant="link"
                        className="min-w-0 max-w-[40vw] shrink text-header-muted md:max-w-full text-sm m-0 px-3"
                        onClick={() => r.label === "..." ? goBack() : router.get(r.url)}
                    >
                        <span className="truncate">{r.label}</span>
                    </Button>
                    {LAST_ITEM === index && (
                        <>
                            🐢
                        </>
                    )}
                </BreadcrumbPage>
            </BreadcrumbItem>
            {LAST_ITEM != index && (
                <BreadcrumbSeparator className={cn("text-header-muted", isMiddle(index) && "md:max-lg:hidden")} />
            )}

        </React.Fragment>
    ));
};

export default BlogSidebarHelp