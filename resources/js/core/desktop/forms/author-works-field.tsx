/**
 * @fileoverview Campo de obras del autor (WorksPicker conectado a su formulario)
 */

import { AUTHOR_FORM_TYPE } from "@/constants/author-form-constants"
import { WorksPicker } from "@/core/desktop/forms/works-picker"
import { Lang } from "@/store/lang-store"
import { CreateAuthorInput, CreateAuthorOutput } from "@/types"
import { WorkLocal } from "@/types/definitions"
import { Control, useController } from "react-hook-form"

interface AuthorWorksFieldProps {
    DATA: AUTHOR_FORM_TYPE
    lang: Lang
    /** Todas las obras disponibles, ordenadas por título desde el servidor */
    works: WorkLocal[]
    control: Control<CreateAuthorInput, unknown, CreateAuthorOutput>
}

export const AuthorWorksField = ({ DATA, lang, works, control }: AuthorWorksFieldProps) => {
    const { field, fieldState } = useController({ control, name: 'works' })

    return <WorksPicker label={DATA.labels.works} T={DATA.works_dialog} lang={lang} works={works} value={field.value} onChange={field.onChange} error={fieldState.error?.message} />
}
