import {
  SidebarGroup,
  SidebarGroupLabel,
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
  SidebarSeparator,
  useSidebar,
} from "@/components/animate-ui/components/radix/sidebar"
import { cn } from "@/lib/utils"
import { SidebarGroupId, useSidebarStore } from "@/store/sidebar-store"
import { Accordion } from "@animate-ui/react/primitives/radix-ui"
import { Link } from "@inertiajs/react"
import { ChevronDown, LucideIcon } from "lucide-react"
import { Fragment, useState } from "react"

export interface NavItem {
  name: string
  url: string
  icon: LucideIcon
}

export interface NavGroup {
  id: SidebarGroupId
  name: string
  items: NavItem[]
}

interface BlogSidebarNavProps {
  header: string
  home: NavItem
  groups: NavGroup[]
  isActive: (url: string) => boolean
}

interface NavListProps {
  items: NavItem[]
  isActive: (url: string) => boolean
  iconOnly?: boolean
}

const NavList = ({ items, isActive, iconOnly = false }: NavListProps) => (
  <SidebarMenu>
    {items.map((item) => (
      <SidebarMenuItem key={item.name}>
        <SidebarMenuButton asChild size={iconOnly ? "default" : "lg"} tooltip={item.name} isActive={isActive(item.url)}>
          <Link href={item.url} aria-current={isActive(item.url) ? "page" : undefined} className={cn(!iconOnly && "text-xl")}>
            <item.icon />
            <span>{item.name}</span>
          </Link>
        </SidebarMenuButton>
      </SidebarMenuItem>
    ))}
  </SidebarMenu>
)

/**
 * Abierto: acordeón de grupos. Cerrado: todos los iconos seguidos, también los de los grupos plegados,
 * porque en 3rem no hay sitio para un título que los despliegue.
 */
export function BlogSidebarNav({ header, home, groups, isActive }: BlogSidebarNavProps) {
  const { state, isMobile } = useSidebar()
  const { openGroups, setOpenGroups } = useSidebarStore()
  const [animated, setAnimated] = useState(false)

  if (state === "collapsed" && !isMobile) {
    return (
      <SidebarGroup role="navigation" aria-label={header}>
        <NavList items={[home]} isActive={isActive} iconOnly />
        {groups.map((group) => (
          <Fragment key={group.id}>
            <SidebarSeparator className="mx-0 my-2" />
            <NavList items={group.items} isActive={isActive} iconOnly />
          </Fragment>
        ))}
      </SidebarGroup>
    )
  }

  const onValueChange = (value: string[]) => {
    setAnimated(true)
    setOpenGroups(value)
  }

  return (
    <SidebarGroup role="navigation" aria-label={header}>
      <SidebarGroupLabel className="text-lg">{header}</SidebarGroupLabel>
      <NavList items={[home]} isActive={isActive} />

      <Accordion.Root type="multiple" value={openGroups} onValueChange={onValueChange} className="mt-2 flex flex-col gap-2">
        {groups.map((group) => {
          const hidesActive = !openGroups.includes(group.id) && group.items.some((item) => isActive(item.url))

          return (
            <Accordion.Item key={group.id} value={group.id}>
              <Accordion.Header className="flex">
                <Accordion.Trigger
                  className={cn(
                    "group/trigger flex h-control w-full cursor-pointer items-center justify-between rounded-md px-2 text-left text-base font-semibold whitespace-nowrap text-sidebar-foreground/80 outline-hidden ring-sidebar-ring transition-colors hover:text-sidebar-foreground focus-visible:ring-2",
                    hidesActive && "bg-sidebar-accent text-sidebar-accent-foreground",
                  )}
                >
                  {group.name}
                  <ChevronDown aria-hidden="true" className="size-icon shrink-0 transition-transform duration-300 group-data-[state=open]/trigger:rotate-180 motion-reduce:transition-none" />
                </Accordion.Trigger>
              </Accordion.Header>
              {/* El layout se monta en cada página: sin esto, los grupos abiertos se desplegarían al navegar */}
              <Accordion.Content transition={animated ? undefined : { duration: 0 }}>
                <NavList items={group.items} isActive={isActive} />
              </Accordion.Content>
            </Accordion.Item>
          )
        })}
      </Accordion.Root>
    </SidebarGroup>
  )
}
