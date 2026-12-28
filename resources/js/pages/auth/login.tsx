import { Head, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { FormEventHandler } from 'react';

import { AUTH_CONSTANTS, AUTH_PLACEHOLDERS } from '@/constants/auth-constants';
import GoogleIcon from '@/components/google-icon';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import AppCheckbox from '@/components/app-checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/auth-layout';
import { BlogLayout } from '@/layouts/app';
import { Route } from '@/types';
import { useLangStore } from '@/store/lang-store';
import AuthPanel from '@/components/auth-panel';

type LoginForm = {
    email: string;
    password: string;
    remember: boolean;
};

interface LoginProps {
    status?: string;
    canResetPassword: boolean;
}

export default function Login({ status, canResetPassword }: LoginProps) {
    const lang = useLangStore((l) => l.lang);
    const DATA = AUTH_CONSTANTS[lang].login;
    const FIELDS = AUTH_CONSTANTS[lang].fields;

    const { data, setData, post, processing, errors, reset } = useForm<LoginForm>({
        email: '',
        password: '',
        remember: false,
    });

    const routes: Route[] = [{ label: DATA.title, url: route('login') }];

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('login'), {
            onFinish: () => reset('password'),
        });
    };

    return (
        <BlogLayout routes={routes}  >
            <AuthLayout title="MizumeBlog" description={DATA.description}>
                <Head title={DATA.title} />

                {/* CONTENEDOR CENTRADO Y TARJETA MARRÓN */}
                <AuthPanel>

                    <form className="flex flex-col gap-6" onSubmit={submit}>
                        <div className="grid gap-6">
                            {/* EMAIL */}
                            <div className="grid gap-2 text-left">
                                <Label htmlFor="email" className="text-white">{FIELDS.email}</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    required
                                    autoFocus
                                    tabIndex={1}
                                    autoComplete="email"
                                    value={data.email}
                                    onChange={(e) => setData('email', e.target.value)}
                                    placeholder={AUTH_PLACEHOLDERS.email}
                                    className="bg-white/10 border-white/20 text-white placeholder:text-white/50 focus:bg-white/20"
                                />
                                <InputError message={errors.email} className="text-red-200" />
                            </div>

                            {/* PASSWORD */}
                            <div className="grid gap-2 text-left">
                                <div className="flex items-center">
                                    <Label
                                        htmlFor="password"
                                        className="text-white my-custom-class"
                                    >
                                        {FIELDS.password}
                                    </Label>
                                    {canResetPassword && (
                                        <TextLink href={route('password.request')} className="ml-auto text-sm text-white/70 hover:text-white" tabIndex={5}>
                                            {DATA.forgot}
                                        </TextLink>
                                    )}
                                </div>
                                <Input
                                    id="password"
                                    type="password"
                                    required
                                    tabIndex={2}
                                    autoComplete="current-password"
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                    placeholder={FIELDS.password}
                                    className="bg-white/10 border-white/20 text-white placeholder:text-white/50 focus:bg-white/20"
                                />
                                <InputError message={errors.password} className="text-red-200" />
                            </div>

                            {/* REMEMBER ME */}
                            <div className="flex items-center space-x-3">
                                <AppCheckbox
                                    id="remember"
                                    tabIndex={3}
                                    checked={data.remember}
                                    onChange={(remember) => setData('remember', remember)}
                                    className="text-white"
                                />
                                <Label htmlFor="remember" className="text-white">{DATA.remember}</Label>

                            </div>


                            <Button
                                type="submit"
                                className="h-control-lg rounded-md mt-4 w-full bg-white text-[#754C22] hover-tint font-bold cursor-pointer"
                                tabIndex={4}
                                disabled={processing}
                            >
                                {processing && <LoaderCircle className="mr-2 size-icon animate-spin" />}
                                {DATA.submit}
                            </Button>
                            <div className="flex items-center justify-center ">
                                <a
                                    href="/auth/google"
                                    className="flex min-h-control-lg w-full items-center justify-center gap-2 rounded-md border bg-white px-4 text-black hover:bg-gray-100"
                                >
                                    <GoogleIcon className="size-icon-lg" />
                                    <span className="leading-none">{DATA.google}</span>
                                </a>
                            </div>
                        </div>

                        {/* REGISTRO */}
                        <div className="text-white/70 text-center text-sm">
                            {DATA.no_account}{' '}
                            <TextLink href={route('register')} className="text-white font-bold underline" tabIndex={5}>
                                {DATA.register}
                            </TextLink>
                        </div>
                    </form>
                </AuthPanel>

                {status && <div className="mt-4 text-center text-sm font-medium text-green-400">{status}</div>}
            </AuthLayout>
        </BlogLayout>
    );
}
