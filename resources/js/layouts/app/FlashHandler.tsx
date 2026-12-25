import { Toaster } from '@/components/ui/sonner';
import { FlashMessage } from '@/types';
import { router } from '@inertiajs/react';
import { useEffect } from 'react';
import { toast } from 'sonner';

type FlashType = 'success' | 'error' | 'warning';

interface FlashState {
    type: FlashType;
    message: string;
}

interface FlashHandlerProps {
    /** Flash de la primera carga (props.initialPage.props.flash) */
    initialFlash?: FlashMessage | null;
}

const TOAST_DURATION = 3500;

/** Elige el mensaje a mostrar según prioridad: success > error > warning */
const resolveFlash = (flash?: FlashMessage | null): FlashState | null => {
    if (flash?.success) return { type: 'success', message: flash.success };
    if (flash?.error) return { type: 'error', message: flash.error };
    if (flash?.warning) return { type: 'warning', message: flash.warning };
    return null;
};

const showFlash = (flash?: FlashMessage | null) => {
    const current = resolveFlash(flash);
    if (!current) return;

    // Un tick de margen para asegurar que el Toaster ya está suscrito
    setTimeout(() => toast[current.type](current.message, { duration: TOAST_DURATION }), 0);
};

/**
 * Enseña el flash de la página y lo vacía. Una recarga parcial que no lo pide (el paginador: only = ['paginated'])
 * conserva las props anteriores: sin vaciarlo, el mismo mensaje saldría otra vez en cada página.
 */
const consumeFlash = (flash?: FlashMessage | null) => {
    if (!resolveFlash(flash)) return;

    showFlash(flash);
    setTimeout(() => router.replaceProp('flash', {}), 0);
};

/** Mensaje del servidor, ya traducido y con el tiempo de espera. Llega como texto o como objeto */
const throttledMessage = (data: unknown): string | null => {
    try {
        const body = (typeof data === 'string' ? JSON.parse(data) : data) as { message?: unknown } | null;
        return typeof body?.message === 'string' ? body.message : null;
    } catch {
        return null;
    }
};

/**
 * Toaster global + lector del flash compartido por Inertia.
 *
 * Se monta una única vez en app.tsx (fuera de las páginas), así no se desmonta
 * al cambiar de página y los redirect()->route(...)->with(...) a otra vista se muestran.
 *
 * Usa el evento 'success' del router (solo respuestas del servidor), por lo que
 * navegar con atrás/adelante del historial no repite toasts antiguos.
 */
function FlashHandler({ initialFlash }: FlashHandlerProps) {
    useEffect(() => {
        consumeFlash(initialFlash);

        const offSuccess = router.on('success', (event) => {
            consumeFlash(event.detail.page.props.flash as FlashMessage | undefined);
        });

        // Límite de peticiones superado (bootstrap/app.php): un aviso, sin salir de la página ni perder el formulario
        const offThrottled = router.on('httpException', (event) => {
            const { status, data } = event.detail.response;
            if (status !== 429) return;

            const message = throttledMessage(data);
            if (!message) return;

            event.preventDefault();
            showFlash({ error: message } as FlashMessage);
        });

        return () => {
            offSuccess();
            offThrottled();
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    return (
        <Toaster
            position="top-right"
            toastOptions={{
                classNames: {
                    success: '!border-[#8c6c44]/40 !bg-[#7ad35f] !text-white',
                    warning: '!border-[#a37c1a]/40 !bg-[#e0a11a] !text-white',
                    error: '!border-[#8c4444]/40 !bg-[#fc5353] !text-white',
                },
            }}
        />
    );
}

export default FlashHandler;
