import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import { COMMENTS_DATA } from '@/constants/comments-constants'
import { useLangStore } from '@/store/lang-store'
import { type CommentRecord } from '@/types/definitions';
import { usePage } from '@inertiajs/react';
import { SharedData } from '@/types';
import { ComentForm, ComentContent } from './index'
import Loading from '@/components/ui/loading';
import { RotateCw } from 'lucide-react';
import { cn } from '@/lib/utils';



interface ComentsProps {
    coments: CommentRecord[],
    loading?: boolean,
    error?: string | null,
    /** Crea un comentario (parent_id para respuestas). Debe lanzar si falla */
    onCreate: (body: string, parent_id?: number | null) => Promise<void>,
    onDelete: (id: number) => Promise<void>,
    /** Edita el texto de un comentario o respuesta. Debe lanzar si falla */
    onUpdate: (id: number, body: string) => Promise<void>,
    /** Vuelve a pedir la lista al servidor (opcional: sin él no se muestra el botón) */
    onRefresh?: () => void,
}

/*** MAIN */
function Coments({ coments, loading = false, error = null, onCreate, onDelete, onUpdate, onRefresh }: ComentsProps) {
    const { auth } = usePage<SharedData>().props;
    const lang = useLangStore((l) => l.lang);
    const DATA = COMMENTS_DATA[lang];

    return (
        <section id='comentarios' className="mt-12 lg:col-start-4 lg:col-span-6 bg-header text-header-foreground p-8 rounded-lg shadow-2xl border border-card-border mx-auto max-w w-full">

            {/*** Titulo de la Seccción */}
            <h3 className="flex items-center justify-between gap-4 text-2xl font-semibold mb-8 border-b border-card-border pb-2 text-header-foreground">
                <span>{DATA.title} {auth?.user ? (coments.length) : ("")}</span>

                {auth?.user && onRefresh && (
                    <button
                        type="button"
                        onClick={onRefresh}
                        disabled={loading}
                        aria-label={DATA.refresh}
                        title={DATA.refresh}
                        className="rounded-md p-1.5 text-card-header transition-colors hover-tint [--tint:10%] disabled:opacity-50 cursor-pointer"
                    >
                        <RotateCw className={cn('size-5', loading && 'animate-spin')} />
                    </button>
                )}
            </h3>


            {auth?.user ? (
                <>
                    {error && (
                        <div className="mb-4 text-sm text-destructive">{error}</div>
                    )}

                    {coments.length != 0 ? (

                        <ComentContent coments={coments} onDelete={onDelete} onCreate={onCreate} onUpdate={onUpdate} />


                    ) : loading ? (
                        <div className="flex justify-center p-4 text-header-muted">
                            <Loading className='w-full h-full flex flex-col items-center justify-center' text={DATA.loading} textStyles='text-2xl text-mizume-secondary-foreground' />
                        </div>
                    ) : (
                        <div className="flex justify-center gap-4 p-4 rounded-md bg-mizume-fourthary hover-tint [--tint:10%] transition-colors duration-300 border border-card-border/50">
                            <BlocTurtleMessage status="welcome" text={DATA.empty} className="p-0" imageClassName="h-20 w-20" />
                        </div>
                    )}

                    <ComentForm onCreate={onCreate} />

                </>

            ) : (
                <div className="flex gap-4 p-4 rounded-md bg-mizume-fourthary hover-tint [--tint:10%] transition-colors duration-300 border border-card-border/50">
                    <span>{DATA.guest}</span>
                </div>

            )}




        </section>
    )
}

export default Coments