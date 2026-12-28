import { Info } from 'lucide-react';

import { EDITOR_ROLE_DATA } from '@/constants/editor-role-constants';
import { cn } from '@/lib/utils';
import { Lang } from '@/store/lang-store';
import type { EditorLeft } from '@/types/custom/profile-types';

/** Por qué dejó de ser editor (perfil y forms/request-role). Nada si no lo ha sido o vuelve a serlo */
export default function EditorLeftNotice({ left, lang, className }: { left: EditorLeft | null; lang: Lang; className?: string }) {
    if (!left) return null;

    const TEXT = EDITOR_ROLE_DATA[lang].left;
    const date = new Date(`${left.date}T00:00:00`).toLocaleDateString(lang, { dateStyle: 'long' });

    return (
        <aside className={cn('flex items-start gap-3 rounded-xl bg-mizume-primary p-4 text-sm text-mizume-primary-foreground', className)}>
            <Info aria-hidden className="mt-0.5 size-icon-lg shrink-0" />
            <div className="min-w-0 space-y-1">
                <p className="font-bold">{TEXT.title(date)}</p>
                <p>{left.byAdmin ? TEXT.byAdmin : TEXT.bySelf}</p>
                {left.reason && (
                    <p className="whitespace-pre-line wrap-anywhere">
                        <strong>{TEXT.reason}:</strong> {left.reason}
                    </p>
                )}
            </div>
        </aside>
    );
}
