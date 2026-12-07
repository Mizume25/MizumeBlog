/**
 * @fileoverview Componentes del backoffice: mismos estilos que el taller (workshop-components)
 */

import { BlocSelectTabs, BlocTabs } from "@/blocs/bloc-manage-info"
import { BACKOFFICE_TABS } from "@/constants/backoffice-constants"
import { BackofficeTab } from "@/types/custom/backoffice-types"

interface BackofficeHeaderProps {
    labels: Record<BackofficeTab, string>,
    value: BackofficeTab,
    onChange: (v: BackofficeTab) => void,
    counts?: Partial<Record<BackofficeTab, number>>,
}

/** Pestañas del backoffice: BlocTabs en escritorio, BlocSelectTabs en móvil (igual que WorkShopHeader) */
export const BackofficeHeader = ({ labels, value, onChange, counts }: BackofficeHeaderProps) => {
    return (
        <div className="h-20 w-full bg-mizume-primary p-4 rounded-2xl ">
            <BlocTabs
                className="hidden md:block h-full bg-card rounded-sm font-bold "
                tabClassName="text-card-foreground"
                indicatorClassName="bg-card-foreground"
                tabs={BACKOFFICE_TABS}
                labels={labels}
                value={value}
                onChange={onChange}
                badges={counts}
            />

            <BlocSelectTabs
                className="md:hidden h-full flex items-center"
                tabs={BACKOFFICE_TABS}
                labels={labels}
                value={value}
                onChange={onChange}
                badges={counts}
            />
        </div>
    )
}

interface BackofficePendingProps {
    text: string
}

/** Contenido provisional de las pestañas que aún no están implementadas */
export const BackofficePending = ({ text }: BackofficePendingProps) => (
    <div className="col-span-full w-full p-8 rounded-2xl bg-mizume-secondary text-mizume-secondary-foreground text-center font-bold italic">
        {text}
    </div>
)
