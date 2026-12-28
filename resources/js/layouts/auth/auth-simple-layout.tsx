import AppLogoIcon from '@/components/app-logo-icon';
import { Link } from '@inertiajs/react';

interface AuthLayoutProps {
    children: React.ReactNode;
    name?: string;
    title?: string;
    description?: string;
}

export default function AuthSimpleLayout({ children, title, description }: AuthLayoutProps) {
    return (
        <div className="flex min-h-svh flex-col items-center justify-center gap-6 p-6 md:p-10">
            <div className="w-full max-w-sm">
                <div className="flex flex-col gap-8 items-center justify-center">
                    {/* Abajo con aire: el texto no queda pegado al borde */}
                    <div className="flex flex-col gap-4 bg-white text-neutral-900 rounded-2xl px-4 pt-1 pb-6 w-full">
                        <Link href={route('main')} className="flex flex-col items-center gap-2 rounded-md font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus">
                            <div className="mb-1 flex h-28 w-28 items-center justify-center rounded-md ">
                                {/* La tarjeta es blanca en los dos modos: el logo, del color de su texto */}
                                <AppLogoIcon className="size-9 fill-current text-neutral-900" />
                            </div>
                            {/* Nombre del enlace (lleva a la portada); el título de la página ya es el h1 */}
                            <span className="sr-only">MizumeBlog</span>
                        </Link>

                        <div className="space-y-2 text-center">
                            <h1 className="text-title-section font-medium">{title}</h1>
                            <p className="text-neutral-600 text-center text-sm">{description}</p>
                        </div>
                    </div>
                    {children}
                </div>
            </div>
        </div>
    );
}
