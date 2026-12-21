<?php

return [

    /*
    | Política de contenido completa (App\Http\Middleware\SecurityHeaders):
    |   report  → no bloquea nada; el navegador escribe en la consola lo que bloquearía
    |   enforce → bloquea
    |   off     → no se envía
    */
    'csp' => env('CSP_MODE', 'report'),

    /** Además de los propios. Al añadir un servicio externo nuevo, ponerlo aquí y en los textos legales */
    'scripts' => [
        'https://www.googletagmanager.com', // Google Analytics, con consentimiento
        'https://apis.google.com',          // selector de Google Drive
    ],

    'sources' => [
        'default-src' => ["'self'"],
        // Estilos en línea: los ponen las fórmulas, los avisos y las animaciones
        'style-src'   => ["'self'", "'unsafe-inline'"],
        'font-src'    => ["'self'", 'data:'],
        // Portadas enlazadas y vistas previas de las API, fotos de Google e imágenes de los posts por URL
        'img-src'     => ["'self'", 'data:', 'blob:', 'https:'],
        'connect-src' => ["'self'", 'https://*.google-analytics.com', 'https://*.analytics.google.com', 'https://*.googletagmanager.com', 'https://apis.google.com'],
        'frame-src'   => ["'self'", 'https://docs.google.com', 'https://drive.google.com', 'https://content.googleapis.com', 'https://accounts.google.com'],
        'form-action' => ["'self'"],
    ],

    /** Imágenes subidas (App\Rules\SafeImage): abrir una descomprimida ocupa unos 4 bytes por píxel */
    'images' => [
        'max_side'   => 8000,
        'max_pixels' => 25_000_000,
    ],
];
