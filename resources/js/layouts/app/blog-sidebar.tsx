import { TurtleService } from '@/custom/services';
import * as React from 'react';
import { BlogSidebarNav, NavGroup } from './blog-sidebar-nav';
import { RenderProfileGuest, RenderProfileAuth, BlogNavigation } from './blog-sidebar-help';
import {
  Breadcrumb,
  BreadcrumbItem,
  BreadcrumbLink,
  BreadcrumbList,
} from '@/components/ui/breadcrumb';
import { User, UserType } from '@/types/definitions';
import { useSidebar } from '@/components/animate-ui/components/radix/sidebar';
import { SiGithub } from 'react-icons/si'
import { FaCircleNodes, FaCircleUser, FaLinkedin } from 'react-icons/fa6'
import {
  SidebarProvider,
  SidebarInset,
  SidebarTrigger,
  Sidebar,
  SidebarHeader,
  SidebarContent,
  SidebarFooter,
  SidebarRail,
  SidebarMenu,
  SidebarMenuItem,
  SidebarMenuButton,
} from '@/components/animate-ui/components/radix/sidebar';
import TicketsLink from '@/components/tickets-link'
import { LanguagueSwitch } from '@/components/languague-switch'
import {
  MegaphoneIcon,
  Home,
  UserCircle2,
  BookBookmark,
  FileWarning,
  LogOutIcon,
  LogIn,
  UserPlus,
  TurtleIcon,
  Toolbox,
  CheckCheck

} from 'lucide-react';
import { useIsMobile } from '@/hooks/use-mobile';
import { Link, usePage } from '@inertiajs/react';
import { Route, SharedData, Terms } from '@/types';
import BlogToggler from '@/components/ui/blog-toggler-';
import { useLangStore } from '@/store/lang-store';
import { ROUTE } from '@/constants/routes';
import { openCookieSettings } from '@/lib/analytics';

const NETWORKS = [
  { url: "https://github.com/Mizume25", icon: SiGithub, name: { es: "GitHub", en: "GitHub" } },
  { url: "https://www.linkedin.com/in/gabriel-nivicela-86733035a/", icon: FaLinkedin, name: { es: "LinkedIn", en: "LinkedIn" } },
  { url: "https://gnivicela.es/networks", icon: FaCircleNodes, name: { es: "Redes sociales", en: "Social networks" } },
  { url: "https://gnivicela.es/", icon: FaCircleUser, name: { es: "Perfil de Gabriel Nivicela", en: "Gabriel Nivicela's profile" } },
]

export const DATA = {
  es: {
    title: "MizumeBlog",
    subtitle: "comunidad",
    toggle: "Mostrar u ocultar el menú",
    cookies: "Configurar cookies",
    sidebar: {
      header: "Contenido Principal",
      home: { name: 'Menú principal', url: ROUTE.main, icon: Home },
      groups: [
        {
          id: 'explore',
          name: 'Explorar',
          items: [
            { name: 'Autores', url: ROUTE.authors.index, icon: UserCircle2 },
            { name: 'Obras', url: ROUTE.work.index, icon: BookBookmark },
          ],
        },
        {
          id: 'about',
          name: 'Información',
          items: [
            { name: 'Comunidad', url: ROUTE.community, icon: TurtleIcon },
            { name: 'Reclamaciones', url: ROUTE.claims.create, icon: FileWarning },
            { name: 'Políticas', url: ROUTE.policies.index, icon: MegaphoneIcon },
            { name: 'Créditos', url: ROUTE.credits.index, icon: CheckCheck },
          ],
        },
      ] satisfies NavGroup[],
      profile: {
        settings: "Perfil",
        workshop: {
          content: "Taller",
          icon: Toolbox
        },
        backoffice: "Backoffice", tickets: "Tickets",
        sessionOut: {
          content: "Cerrar sesión",
          icon: LogOutIcon
        },
        sessionIn: {
          content: "Iniciar sesión",
          icon: LogIn
        },
        reports: "Reportes",
        policy: "Políticas",
        register: {
          content: "Regístrate",
          icon: UserPlus
        },
      }
    },

  },
  en: {
    title: "MizumeBlog",
    subtitle: "community",
    toggle: "Show or hide the menu",
    cookies: "Cookie settings",

    sidebar: {
      header: "Main Content",
      home: { name: 'Home', url: ROUTE.main, icon: Home },
      groups: [
        {
          id: 'explore',
          name: 'Explore',
          items: [
            { name: 'Authors', url: ROUTE.authors.index, icon: UserCircle2 },
            { name: 'Works', url: ROUTE.work.index, icon: BookBookmark },
          ],
        },
        {
          id: 'about',
          name: 'About',
          items: [
            { name: 'Community', url: ROUTE.community, icon: TurtleIcon },
            { name: 'Claims', url: ROUTE.claims.create, icon: FileWarning },
            { name: 'Policy', url: ROUTE.policies.index, icon: MegaphoneIcon },
            { name: 'Credits', url: ROUTE.credits.index, icon: CheckCheck },
          ],
        },
      ] satisfies NavGroup[],
      profile: {
        settings: "Profile",
        workshop: {
          content: "WorkShop",
          icon: Toolbox
        },
        backoffice: "Backoffice", tickets: "Tickets",
        sessionOut: {
          content: "Log out",
          icon: LogOutIcon
        },
        sessionIn: {
          content: "Login",
          icon: LogIn
        },
        reports: "Reports",
        policy: "Policy",
        register: {
          content: "Register",
          icon: UserPlus
        },

      }
    },
  }
}

export type DATA_TYPE = typeof DATA.es

interface BlogSidebarProps {
  children: React.ReactNode;
  routes: Route[]
}

export const BlogSidebar = ({ children, routes }: BlogSidebarProps) => {
  const isMobile = useIsMobile();

  const { auth, quote, terms } = usePage<SharedData>().props;

  const lang = useLangStore((l) => l.lang)
  const setLang = useLangStore((l) => l.setLang)

  const { url: currentURL } = usePage();
  const content: DATA_TYPE = DATA[lang];

  const role: UserType = (auth?.user?.role as UserType | undefined) ?? "guest"

  // El item activo se deriva de la URL actual: no depende del idioma ni se pierde al recargar
  const isActive = (itemUrl: string) => {
    if (itemUrl === '#') return false
    const path = new URL(itemUrl, window.location.origin).pathname
    const current = currentURL.split('?')[0]
    return path === '/' ? current === '/' : current.startsWith(path)
  }

  interface BlogFooterProps {
    terms: Terms[]
  }

  const BlogFooter = ({ terms }: BlogFooterProps) => {
    return (
      <footer className="w-full text-header-foreground px-5 pt-4 bg-header">

        {/* 1fr a ambos lados: la cita queda centrada aunque el logo y las redes no midan lo mismo */}
        <div className="grid grid-cols-1 items-center justify-items-center gap-4 lg:grid-cols-[1fr_auto_1fr] lg:gap-8">
          <Link href={ROUTE.main} className="flex shrink-0 items-center gap-3 lg:justify-self-start">
            <img src={TurtleService.logo} alt="" className="size-10" />
            <span className="grid leading-tight">
              <span className="text-lg font-bold">{content.title}</span>
              <span className="text-xs opacity-80">{content.subtitle}</span>
            </span>
          </Link>
          {quote && (
            <figure className="min-w-0 max-w-xl text-center">
              <blockquote className="text-sm italic text-balance wrap-anywhere">«{quote.quote}»</blockquote>
              <figcaption className="mt-1 text-xs opacity-80">— {quote.author}, <cite>{quote.title}</cite></figcaption>
            </figure>
          )}
          {/* col-start-3: siguen a la derecha aunque no haya cita */}
          <div className="flex shrink-0 flex-row flex-wrap items-center justify-center gap-4 lg:col-start-3 lg:justify-self-end">
            {NETWORKS.map((p) => (
              <a key={p.url} href={p.url} target="_blank" rel="noopener noreferrer" aria-label={p.name[lang]} title={p.name[lang]}>
                <p.icon size={24} />
              </a>
            ))}
          </div>
        </div>

        {/* Siempre se pinta: las cookies deben poder configurarse aunque no haya enlaces legales */}
        <ul className="list-none mt-4  pt-4 border-t border-current/40 grid grid-cols-2 sm:grid-cols-3 lg:flex lg:justify-center gap-x-6 py-4">
          {terms.map((p, i) => (
            <li key={i} className="text-xs opacity-80">
              <Link href={route("legality.show", p.code)}>{p.title}</Link>
            </li>
          ))}
          <li className="text-xs opacity-80">
            <button type="button" onClick={openCookieSettings} className="min-h-6 cursor-pointer text-start">{content.cookies}</button>
          </li>
        </ul>
      </footer>
    );
  };

  interface ProfileFooterProps {
    isMobile: boolean,
    role: UserType,
    user: User | null
  }

  const RenderProfileType = ({ isMobile, role, user }: ProfileFooterProps) => {
    const { open } = useSidebar();
    return (
      <SidebarFooter>
        {role !== "guest" ? (
          <RenderProfileAuth isMobile={isMobile} role={role} user={user} content={content} />
        ) : (
          <RenderProfileGuest content={content} open={open || isMobile} />
        )}
      </SidebarFooter>
    )
  }

  return (
    <SidebarProvider defaultOpen={!document.cookie.includes('sidebar_state=false')} className='bg-mizume-primary'>
      <Sidebar collapsible="icon">
        <SidebarHeader>
          {/* Team Switcher */}
          <SidebarMenu>
            <SidebarMenuItem>
              <SidebarMenuButton
                size="lg"
                className="data-[state=open]:bg-sidebar-accent data-[state=open]:text-sidebar-accent-foreground"
              >
                <div className="flex aspect-square size-8 items-center justify-center rounded-lg text-sidebar-primary-foreground">
                  <img src={TurtleService.logo} alt="" />
                </div>
                <div className="grid flex-1 text-left text-sm leading-tight">
                  <span className="truncate font-semibold">
                    {content.title}
                  </span>
                  <span className="truncate text-xs">
                    {content.subtitle}
                  </span>
                </div>
              </SidebarMenuButton>
            </SidebarMenuItem>
          </SidebarMenu>
          {/* Team Switcher */}
        </SidebarHeader>

        <SidebarContent>
          <BlogSidebarNav
            header={content.sidebar.header}
            home={content.sidebar.home}
            groups={content.sidebar.groups}
            isActive={isActive}
          />
        </SidebarContent>

        <RenderProfileType isMobile={isMobile} role={role} user={auth.user} />
        <SidebarRail aria-label={content.toggle} title={content.toggle} />
      </Sidebar>

      <SidebarInset className="min-w-0">
        <header data-app-header className="bg-header text-header-foreground flex min-h-row shrink-0 items-center transition-[width,height] ease-linear md:group-has-[[data-collapsible=icon]]/sidebar-wrapper:h-12">
          <div className="flex w-full min-w-0 flex-col gap-2 px-4 py-2 md:flex-row md:items-center md:py-0">
            {/* Móvil: fila superior con trigger + navegación */}
            <div className="flex min-w-0 flex-1 items-center gap-2">
              <SidebarTrigger aria-label={content.toggle} title={content.toggle} className="-ml-1 shrink-0" />
              <Breadcrumb className="min-w-0 flex-1 text-header-muted">
                <BreadcrumbList className="flex-nowrap">
                  <BreadcrumbItem className="hidden md:block text-header-muted">
                    <BreadcrumbLink href="#">
                    </BreadcrumbLink>
                  </BreadcrumbItem>

                  <BlogNavigation isMobile={isMobile} routes={routes} />

                </BreadcrumbList>
              </Breadcrumb>
            </div>

            {/* Móvil: fila inferior con botones; escritorio: a la derecha */}
            <div className="flex shrink-0 flex-row items-center justify-end gap-2 md:ml-auto">
              <TicketsLink label={content.sidebar.profile.tickets} />

              <LanguagueSwitch lang={lang} onLang={setLang} />

              <BlogToggler />

            </div>
          </div>
        </header>
        <div className="flex flex-1 flex-col gap-4  p-4">
          {children}
        </div>
        <BlogFooter terms={terms} />
      </SidebarInset>
    </SidebarProvider >
  );
};
