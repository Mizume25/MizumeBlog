import { create } from "zustand"

export type SidebarGroupId = "explore" | "about"

interface SidebarState {
  openGroups: string[]
  setOpenGroups: (openGroups: string[]) => void
}

export const useSidebarStore = create<SidebarState>()((set) => ({
  openGroups: ["explore", "about"] satisfies SidebarGroupId[],
  setOpenGroups: (openGroups) => set({ openGroups }),
}))
