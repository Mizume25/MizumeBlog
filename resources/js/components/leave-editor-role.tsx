import { useForm } from '@inertiajs/react';
import { useState } from 'react';

import HeadingSmall from '@/components/heading-small';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogTitle } from '@/components/ui/dialog';
import { EDITOR_ROLE_DATA } from '@/constants/editor-role-constants';
import { Lang } from '@/store/lang-store';
import type { EditorRoleSummary } from '@/types/custom/profile-types';

interface LeaveEditorRoleProps {
    role: EditorRoleSummary;
    lang: Lang;
}

/** «Dejar de ser editor»: inmediato. El diálogo dice qué pasa con sus publicaciones según la casilla */
export default function LeaveEditorRole({ role, lang }: LeaveEditorRoleProps) {
    const TEXT = EDITOR_ROLE_DATA[lang];
    const [open, setOpen] = useState(false);
    const { data, setData, delete: destroy, processing, errors } = useForm({ keeps_posts: role.keepsPosts });

    const onOpenChange = (next: boolean) => {
        // Al abrir, el valor guardado: pudo cambiar en el formulario del perfil
        if (next) setData('keeps_posts', role.keepsPosts);
        setOpen(next);
    };

    return (
        <div className="space-y-6 rounded-xl bg-mizume-fourthary p-4 text-mizume-fourthary-foreground">
            <HeadingSmall title={TEXT.leave.title} description={TEXT.leave.subtitle} />

            <Button
                type="button"
                onClick={() => onOpenChange(true)}
                className="cursor-pointer rounded-2xl bg-btn-warning text-btn-warning-foreground transition-transform duration-150 hover:scale-105 hover:bg-btn-warning/85"
            >
                {TEXT.leave.action}
            </Button>

            <Dialog open={open} onOpenChange={onOpenChange}>
                <DialogContent className="bg-mizume-secondary text-mizume-secondary-foreground ring-card-border">
                    <DialogTitle className="text-mizume-primary">{TEXT.leave.dialogTitle}</DialogTitle>
                    <DialogDescription className="text-mizume-secondary-foreground/80">{TEXT.leave.dialogText}</DialogDescription>

                    <form
                        className="space-y-6"
                        onSubmit={(e) => {
                            e.preventDefault();
                            destroy(route('settings.editor-role.destroy'), { preserveScroll: true, onSuccess: () => setOpen(false) });
                        }}
                    >
                        <label className="flex cursor-pointer items-start gap-3 text-sm font-bold">
                            <input
                                type="checkbox"
                                checked={data.keeps_posts}
                                onChange={(e) => setData('keeps_posts', e.target.checked)}
                                className="mt-0.5 size-4 shrink-0 cursor-pointer"
                            />
                            {TEXT.keeps.labelFormer}
                        </label>
                        <InputError message={errors.keeps_posts} />

                        <ul role="status" className="list-disc space-y-1 pl-5 text-sm">
                            <li>{TEXT.leave.published(role.published, data.keeps_posts, role.purgeDays)}</li>
                            <li>{TEXT.leave.drafts(role.drafts, role.purgeDays)}</li>
                            <li>{TEXT.leave.drive}</li>
                        </ul>

                        <DialogFooter>
                            <Button type="button" variant="secondary" disabled={processing} onClick={() => setOpen(false)} className="cursor-pointer rounded-xl bg-btn-secondary text-btn-secondary-foreground hover:bg-btn-secondary/80">
                                {TEXT.leave.cancel}
                            </Button>
                            <Button type="submit" disabled={processing} className="cursor-pointer bg-btn-warning text-btn-warning-foreground hover:bg-btn-warning/85">
                                {processing ? TEXT.leave.saving : TEXT.leave.action}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}
