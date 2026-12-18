import { Head, Link, useForm } from '@inertiajs/react';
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

/** Registro con Google a medias, o cuenta anterior sin fecha (esta puede dejarlo para después: canSkip) */
export default function BirthDate({ canSkip }: { canSkip: boolean }) {
    const lang = useLangStore((l) => l.lang);
    const DATA = AUTH_CONSTANTS[lang].birth_date;
    const FIELDS = AUTH_CONSTANTS[lang].fields;

    const { data, setData, post, processing, errors } = useForm({ birth_date: '' });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('birth-date.store'));
    };

    const routes: Route[] = [{ label: DATA.title, url: route('birth-date.create') }];

    return (
        <BlogLayout routes={routes}>
            <AuthLayout title={DATA.title} description={DATA.description}>
                <Head title={DATA.title} />

                <div className="mx-auto w-full max-w-md rounded-xl border border-border/50 bg-mizume-secondary p-4 text-mizume-secondary-foreground shadow-lg sm:p-8">
                    <form onSubmit={submit} className="space-y-6">
                        <div className="grid gap-2">
                            <Label htmlFor="birth_date">{FIELDS.birth_date}</Label>
                            <Input
                                id="birth_date"
                                type="date"
                                required
                                autoFocus
                                autoComplete="bday"
                                aria-describedby="birth_date_hint"
                                value={data.birth_date}
                                onChange={(e) => setData('birth_date', e.target.value)}
                                className="rounded-2xl border-white/20 bg-white/10 text-white scheme-dark focus:bg-white/20"
                            />
                            <p id="birth_date_hint" className="text-sm text-white/80">{FIELDS.birth_date_hint}</p>
                            <InputError message={errors.birth_date} className="text-red-200" />
                        </div>

                        <Button type="submit" className="h-12 w-full cursor-pointer bg-white font-bold text-[#754C22] hover:bg-white/90" disabled={processing}>
                            {processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                            {DATA.submit}
                        </Button>

                        {canSkip && (
                            <Link href={route('birth-date.skip')} method="post" as="button" className="w-full cursor-pointer text-center text-sm underline">
                                {DATA.skip}
                            </Link>
                        )}
                    </form>
                </div>
            </AuthLayout>
        </BlogLayout>
    );
}
