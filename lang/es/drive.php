<?php

return [
    'connect' => [
        'connected'     => 'Google Drive conectado.',
        'disconnected'  => 'Google Drive desconectado. La copia que ya está en tu Drive se conserva.',
        'cancelled'     => 'No se ha conectado Google Drive.',
        'invalid_state' => 'La conexión ha caducado. Inténtalo de nuevo.',
        'failed'        => 'Google no ha completado la conexión. Inténtalo de nuevo.',
        'not_granted'   => 'Falta el permiso de Google Drive: márcalo en la pantalla de Google para continuar.',
    ],
    'backup' => [
        'started'  => 'Copia en marcha. Puedes cerrar esta página.',
        'running'  => 'Ya hay una copia en marcha.',
        'cooldown' => 'Espera :minutes minutos entre una copia y la siguiente.',
        'no_posts' => 'Aún no tienes posts que guardar.',
    ],
    'picker' => [
        'unavailable' => 'Google Drive no está disponible ahora mismo.',
    ],
    'image' => [
        'invalid' => 'Elige una imagen JPG, PNG o WebP de hasta 5 MB.',
        'failed'  => 'No se ha podido traer la imagen de Google Drive. Inténtalo de nuevo.',
    ],
    'errors' => [
        'auth' => 'Conecta Google Drive desde tu configuración: el permiso falta o ha caducado.',
    ],
];
