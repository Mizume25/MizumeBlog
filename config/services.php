<?php



return [
    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],
    'google' => [
        'client_id'     => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect'      => env('GOOGLE_REDIRECT_URI'),
    ],
    'google_drive' => [
        'client_id'      => env('GOOGLE_DRIVE_CLIENT_ID') ?: env('GOOGLE_CLIENT_ID'),
        'client_secret'  => env('GOOGLE_DRIVE_CLIENT_SECRET') ?: env('GOOGLE_CLIENT_SECRET'),
        'picker_key'     => env('GOOGLE_PICKER_KEY'),
        'project_number' => env('GOOGLE_PROJECT_NUMBER'),
    ],
    'hard_cover' => [
        'key'         => env('HARD_COVER_KEY'),
        // Copiar la portada a la mediateca al importar. Apagarlo deja de copiar las nuevas; las ya copiadas se retiran con covers:withdraw hardcover --replace
        'copy_covers' => (bool) env('HARD_COVER_COPY_COVERS', false),
    ],
    // Anime, manga y novelas ligeras. Sin clave. Sus portadas se enlazan, no se copian: con link_covers apagado deja de verse ninguna
    'anilist' => [
        'enabled'     => (bool) env('ANILIST_ENABLED', false),
        'link_covers' => (bool) env('ANILIST_LINK_COVERS', true),
    ],
    // Novelas visuales. Sin clave. Apagado hasta que VNDB confirme que las donaciones no son uso comercial
    'vndb' => [
        'enabled'     => (bool) env('VNDB_ENABLED', false),
        'copy_covers' => (bool) env('VNDB_COPY_COVERS', false),
    ],
    // Correo de contacto en el User-Agent de las API externas (ApiSource). Uno del dominio, no el personal
    'external_api' => [
        'contact' => env('EXTERNAL_API_CONTACT'),
    ],
];
