<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeceras de seguridad de las respuestas de Laravel (los archivos de public/ llevan las de .htaccess).
 *
 * La política de contenido va en dos partes:
 *  - La que se aplica siempre: nadie mete la web en un marco, ni <base> ni plugins.
 *  - La completa (de dónde se cargan scripts, imágenes…), configurable en config/security.php:
 *    primero solo avisa en la consola del navegador y, cuando no salga ningún aviso, se aplica.
 */
class SecurityHeaders
{
    private const string BASE_POLICY = "frame-ancestors 'self'; base-uri 'self'; object-src 'none'";

    public function handle(Request $request, Closure $next): Response
    {
        // Antes de pintar la vista: @vite y @routes lo ponen en sus <script>
        $nonce = Vite::useCspNonce();

        $response = $next($request);
        $headers = $response->headers;

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if ($request->isSecure() && app()->isProduction()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        $this->contentPolicy($response, $nonce);

        return $response;
    }

    private function contentPolicy(Response $response, string $nonce): void
    {
        $mode = config('security.csp');

        // Con el servidor de desarrollo de Vite los scripts vienen de otro origen: no se puede medir
        $full = $mode === 'off' || Vite::isRunningHot() ? null : $this->sources($nonce);
        $enforced = $full !== null && $mode === 'enforce';

        $response->headers->set('Content-Security-Policy', self::BASE_POLICY . ($enforced ? "; {$full}" : ''));

        if ($full !== null && ! $enforced) {
            $response->headers->set('Content-Security-Policy-Report-Only', $full);
        }
    }

    private function sources(string $nonce): string
    {
        return collect(config('security.sources'))
            ->put('script-src', ["'self'", "'nonce-{$nonce}'", ...config('security.scripts')])
            ->map(fn(array $sources, string $directive) => "{$directive} " . implode(' ', $sources))
            ->implode('; ');
    }
}
