import { Route, type SharedData } from '@/types';
import { Transition } from '@headlessui/react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { FormEventHandler } from 'react';

import DeleteUser from '@/components/delete-user';
import HeadingSmall from '@/components/heading-small';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import SettingsLayout from '@/layouts/settings/layout';
import { BlogLayout } from '@/layouts/app';
import { useLangStore } from '@/store/lang-store';
import { PROFILE_DATA } from '@/constants/profile-constants';






export default function Profile({ mustVerifyEmail, status, birthDate }: { mustVerifyEmail: boolean; status?: string; birthDate: string | null }) {
    const { auth } = usePage<SharedData>().props;


    const lang = useLangStore((l) => l.lang)

    const DATA = PROFILE_DATA[lang];

    const { data, setData, patch, errors, processing, recentlySuccessful, reset } = useForm({
        name: auth.user.name,
        email: auth.user.email,
        birth_date: birthDate ?? '',
        current_password: '',
    });

    // El servidor también la exige: con el correo se recupera la cuenta
    const changesEmail = data.email !== auth.user.email;

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        patch(route('profile.update'), { onSuccess: () => reset('current_password') });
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
                            <Label htmlFor="name">{DATA.profile.labels.name}</Label>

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
                            <Label htmlFor="email">{DATA.profile.labels.email}</Label>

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
                                <Label htmlFor="current_password">{DATA.password.labels.current}</Label>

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
                            <Label htmlFor="birth_date">{DATA.profile.labels.birth_date}</Label>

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
                            <Button type="submit" disabled={processing}
                            className='bg-mizume-tertiary text-mizume-tertiary-foreground rounded-2xl cursor-pointer transition-transform duration-150 hover:scale-105 hover:bg-mizume-tertiary/85'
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

                <DeleteUser  DATA={DATA} lang={lang} />
            </SettingsLayout>
        </BlogLayout>
    );
}
