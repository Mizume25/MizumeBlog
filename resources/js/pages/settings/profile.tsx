import AppCheckbox from '@/components/app-checkbox';
import { confirmAction, Route, type SharedData } from '@/types';
import type { ProfileProps } from '@/types/custom/profile-types';
import { Transition } from '@headlessui/react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { FormEventHandler } from 'react';

import DeleteUser from '@/components/delete-user';
import HelpForms from '@/components/help-forms';
import EditorLeftNotice from '@/components/editor-left-notice';
import LeaveEditorRole from '@/components/leave-editor-role';
import HeadingSmall from '@/components/heading-small';
import RequiredMark from '@/components/required-mark';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import SettingsLayout from '@/layouts/settings/layout';
import { BlogLayout } from '@/layouts/app';
import { useLangStore } from '@/store/lang-store';
import { EDITOR_ROLE_DATA } from '@/constants/editor-role-constants';
import { PROFILE_DATA } from '@/constants/profile-constants';






export default function Profile({ mustVerifyEmail, status, birthDate, editorLeft, editorRole, accountSummary }: ProfileProps) {
    const { auth } = usePage<SharedData>().props;


    const lang = useLangStore((l) => l.lang)

    const DATA = PROFILE_DATA[lang];
    const ROLE = EDITOR_ROLE_DATA[lang];

    const { data, setData, patch, errors, processing, recentlySuccessful, reset } = useForm({
        name: auth.user.name,
        email: auth.user.email,
        birth_date: birthDate ?? '',
        current_password: '',
        // Solo lo guarda el servidor en quien es o ha sido editor
        keeps_posts: editorRole?.keepsPosts ?? true,
    });

    // El servidor también la exige: con el correo se recupera la cuenta
    const changesEmail = data.email !== auth.user.email;

    // Contra lo guardado y no con isDirty: la contraseña escrita y luego oculta contaría como un cambio
    const changed = data.name.trim() !== auth.user.name
        || data.email.trim().toLowerCase() !== auth.user.email.toLowerCase()
        || data.birth_date !== (birthDate ?? '')
        || data.keeps_posts !== (editorRole?.keepsPosts ?? true);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        const save = () => patch(route('profile.update'), { onSuccess: () => reset('current_password') });

        // En quien ya no es editor, desmarcarla oculta sus publicaciones al momento
        if (editorRole && !editorRole.isEditor && editorRole.keepsPosts && !data.keeps_posts) {
            const { title, text, ok, cancel } = ROLE.keeps.confirm;

            return confirmAction(title, text(editorRole.purgeDays), { confirm: ok, cancel }, save);
        }

        save();
    };

    const routes : Route [] = [
    {
        label: auth.user.name,
        url: route("profile.edit")
    }
];

    return (
        <BlogLayout routes={routes} >
            <Head title={DATA.profile.title} />

            <SettingsLayout>
                <div className="space-y-6 p-4 bg-mizume-fourthary text-mizume-fourthary-foreground rounded-xl">
                    <HeadingSmall title={DATA.profile.title} description={DATA.profile.subtitle}/>

                    <form onSubmit={submit} className="space-y-6">
                        <div className="grid gap-2">
                            <Label htmlFor="name">{DATA.profile.labels.name}<RequiredMark /></Label>

                            <Input
                                id="name"
                                className="mt-1 block w-full bg-input text-input-foreground"
                                value={data.name}
                                onChange={(e) => setData('name', e.target.value)}
                                required
                                autoComplete="name"
                                placeholder={DATA.profile.labels.name}
                            />

                            <InputError className="mt-2" message={errors.name} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="email">{DATA.profile.labels.email}<RequiredMark /></Label>

                            <Input
                                id="email"
                                type="email"
                                className="mt-1 block w-full bg-input text-input-foreground"
                                value={data.email}
                                onChange={(e) => setData('email', e.target.value)}
                                required
                                autoComplete="username"
                                placeholder={DATA.profile.labels.email}
                            />

                            <InputError className="mt-2" message={errors.email} />
                        </div>

                        {changesEmail && (
                            <div className="grid gap-2">
                                <Label htmlFor="current_password">{DATA.password.labels.current}<RequiredMark /></Label>

                                <Input
                                    id="current_password"
                                    type="password"
                                    className="mt-1 block w-full bg-input text-input-foreground"
                                    value={data.current_password}
                                    onChange={(e) => setData('current_password', e.target.value)}
                                    required
                                    autoComplete="current-password"
                                />

                                <InputError className="mt-2" message={errors.current_password} />
                            </div>
                        )}

                        <div className="grid gap-2">
                            <Label htmlFor="birth_date">{DATA.profile.labels.birth_date}{birthDate !== null && <RequiredMark />}</Label>

                            <Input
                                id="birth_date"
                                type="date"
                                className="mt-1 block w-full bg-input text-input-foreground"
                                value={data.birth_date}
                                onChange={(e) => setData('birth_date', e.target.value)}
                                required={birthDate !== null}
                                autoComplete="bday"
                            />

                            <InputError className="mt-2" message={errors.birth_date} />
                        </div>

                        <EditorLeftNotice left={editorLeft} lang={lang} />

                        {editorRole && (
                            <div className="grid gap-3">
                                <label className="flex cursor-pointer items-start gap-3 text-sm font-medium">
                                    <AppCheckbox checked={data.keeps_posts} onChange={(keeps) => setData('keeps_posts', keeps)} />
                                    {editorRole.isEditor ? ROLE.keeps.label : ROLE.keeps.labelFormer}
                                </label>

                                <InputError message={errors.keeps_posts} />

                                {editorRole.hiddenPending > 0 && (
                                    <p role="status" className="text-sm font-semibold">{ROLE.keeps.pending(editorRole.hiddenPending)}</p>
                                )}

                                <div className="rounded-xl bg-mizume-primary p-4 text-mizume-primary-foreground">
                                    <HelpForms
                                        className=""
                                        lang={lang}
                                        links={false}
                                        helpText={ROLE.keeps.help}
                                        notes={ROLE.keeps.notes(editorRole.purgeDays)}
                                        policies={['editor-request']}
                                    />
                                </div>
                            </div>
                        )}

                        {mustVerifyEmail === null && (
                            <div>
                                <p className="mt-2 text-sm text-header-foreground">
                                    Your email address is unverified.
                                    <Link
                                        href={route('verification.send')}
                                        method="post"
                                        as="button"
                                        className="rounded-md text-sm text-header-foreground underline hover:text-white focus:ring-2 focus:ring-offset-2 focus:outline-hidden"
                                    >
                                        Click here to re-send the verification email.
                                    </Link>
                                </p>

                                {status === 'verification-link-sent' && (
                                    <div className="mt-2 text-sm font-medium text-green-300">
                                        A new verification link has been sent to your email address.
                                    </div>
                                )}
                            </div>
                        )}

                        <div className="flex items-center gap-4">
                            <Button type="submit" disabled={processing || !changed}
                            className='rounded-md bg-mizume-tertiary text-mizume-tertiary-foreground cursor-pointer transition-transform duration-150 hover:scale-105 hover-tint'
                            >{DATA.profile.actions.save}</Button>

                            <Transition
                                show={recentlySuccessful}
                                enter="transition ease-in-out"
                                enterFrom="opacity-0"
                                leave="transition ease-in-out"
                                leaveTo="opacity-0"
                            >
                                <p className="text-sm text-header-muted">{lang === "es" ? "Guardado" : "Saved"}</p>
                            </Transition>
                        </div>
                    </form>
                </div>

                {editorRole?.isEditor && <LeaveEditorRole role={editorRole} lang={lang} />}

                <DeleteUser DATA={DATA} lang={lang} summary={accountSummary} isEditor={editorRole?.isEditor ?? false} />
            </SettingsLayout>
        </BlogLayout>
    );
}
