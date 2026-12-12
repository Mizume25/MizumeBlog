// Components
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

export default function ConfirmPassword() {
    const lang = useLangStore((l) => l.lang);
    const DATA = AUTH_CONSTANTS[lang].confirm;
    const FIELDS = AUTH_CONSTANTS[lang].fields;

    const { data, setData, post, processing, errors, reset } = useForm({
        password: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        post(route('password.confirm'), {
            onFinish: () => reset('password'),
        });
    };

    const routes: Route[] = [{ label: DATA.title, url: route('password.confirm') }];

    return (
        <BlogLayout routes={routes}>
            <AuthLayout
                title={DATA.title}
                description={DATA.description}
            >
                <Head title={DATA.title} />

                <div className="mx-auto w-full max-w-md rounded-xl bg-mizume-secondary p-4 sm:p-8 text-mizume-secondary-foreground shadow-lg border border-border/50">
                    <form onSubmit={submit}>
                        <div className="space-y-6">
                            <div className="grid gap-2">
                                <Label htmlFor="password">{FIELDS.password}</Label>
                                <Input
                                    id="password"
                                    type="password"
                                    name="password"
                                    placeholder={FIELDS.password}
                                    className="bg-white/10 border-white/20 text-white placeholder:text-white/50 focus:bg-white/20 rounded-2xl"
                                    autoComplete="current-password"
                                    value={data.password}
                                    autoFocus
                                    onChange={(e) => setData('password', e.target.value)}
                                />

                                <InputError message={errors.password} className="text-red-200" />
                            </div>

                            <div className="flex items-center">
                                <Button type="submit" className="w-full bg-white text-[#754C22] hover:bg-white/90 font-bold h-12 cursor-pointer" disabled={processing}>
                                    {processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                                    {DATA.submit}
                                </Button>
                            </div>
                        </div>
                    </form>
                </div>
            </AuthLayout>
        </BlogLayout>
    );
}
