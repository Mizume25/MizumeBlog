import { Head, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { FormEventHandler } from 'react';

import { AUTH_CONSTANTS } from '@/constants/auth-constants';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { BlogLayout } from '@/layouts/app';
import AuthLayout from '@/layouts/auth-layout';
import { useLangStore } from '@/store/lang-store';
import { Route } from '@/types';

interface ResetPasswordProps {
    token: string;
    email: string;
}

interface ResetPasswordForm {
    token: string;
    email: string;
    password: string;
    password_confirmation: string;
}

export default function ResetPassword({ token, email }: ResetPasswordProps) {
    const lang = useLangStore((l) => l.lang);
    const DATA = AUTH_CONSTANTS[lang].reset;
    const FIELDS = AUTH_CONSTANTS[lang].fields;

    const { data, setData, post, processing, errors, reset } = useForm<ResetPasswordForm>({
        token: token,
        email: email,
        password: '',
        password_confirmation: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('password.store'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    const routes: Route[] = [{ label: DATA.title, url: route('password.reset', { token, email }) }];

    return (
        <BlogLayout routes={routes}>
            <AuthLayout title={DATA.title} description={DATA.description}>
                <Head title={DATA.title} />

                <div className="mx-auto w-full max-w-md rounded-xl bg-mizume-secondary p-4 sm:p-8 text-mizume-secondary-foreground shadow-lg border border-border/50">
                    <form onSubmit={submit}>
                        <div className="grid gap-6">
                            <div className="grid gap-2">
                                <Label htmlFor="email">{FIELDS.email}</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    autoComplete="email"
                                    value={data.email}
                                    className="mt-1 block w-full bg-white/10 border-white/20 text-white placeholder:text-white/50 focus:bg-white/20 rounded-2xl"
                                    readOnly
                                    onChange={(e) => setData('email', e.target.value)}
                                />
                                <InputError message={errors.email} className="mt-2 text-red-200" />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password">{FIELDS.password}</Label>
                                <Input
                                    id="password"
                                    type="password"
                                    name="password"
                                    autoComplete="new-password"
                                    value={data.password}
                                    className="mt-1 block w-full bg-white/10 border-white/20 text-white placeholder:text-white/50 focus:bg-white/20 rounded-2xl"
                                    autoFocus
                                    onChange={(e) => setData('password', e.target.value)}
                                    placeholder={FIELDS.password}
                                />
                                <InputError message={errors.password} className="text-red-200" />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password_confirmation">{FIELDS.password_confirmation}</Label>
                                <Input
                                    id="password_confirmation"
                                    type="password"
                                    name="password_confirmation"
                                    autoComplete="new-password"
                                    value={data.password_confirmation}
                                    className="mt-1 block w-full bg-white/10 border-white/20 text-white placeholder:text-white/50 focus:bg-white/20 rounded-2xl"
                                    onChange={(e) => setData('password_confirmation', e.target.value)}
                                    placeholder={FIELDS.password_confirmation}
                                />
                                <InputError message={errors.password_confirmation} className="mt-2 text-red-200" />
                            </div>

                            <Button type="submit" className="mt-4 w-full bg-white text-[#754C22] hover:bg-white/90 font-bold h-12 cursor-pointer" disabled={processing}>
                                {processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                                {DATA.submit}
                            </Button>
                        </div>
                    </form>
                </div>
            </AuthLayout>
        </BlogLayout>
    );
}
