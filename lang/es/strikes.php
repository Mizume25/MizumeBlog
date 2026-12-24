<?php

/** Faltas automáticas (StrikeService): aviso en el comentario, motivos de baneo, tipos y correos */
return [
    'notice' => ':severity: llevas :count de :limit.',

    'severity' => [
        'light'  => 'Falta leve',
        'medium' => 'Falta media',
        'severe' => 'Falta severa',
    ],

    'types' => [
        'comment_profanity'   => 'Palabras no permitidas en un comentario',
        'rate_limit'          => 'Exceso de peticiones',
        'report_minor'        => 'Contenido reportado y confirmado',
        'report_ignored'      => 'No corregir a tiempo lo pedido tras un reporte',
        'discarded_entry'     => 'Ficha descartada por la moderación',
        'api_abuse'           => 'Abuso de la API externa',
        'spam'                => 'Spam',
        'copyright'           => 'Contenido de otra persona',
        'vandalism'           => 'Vandalismo: borrado que se ha tenido que restaurar',
        'unauthorized_access' => 'Intentos de acceso sin permiso',
        'offensive_content'   => 'Contenido ofensivo',
    ],

    'reason' => [
        'light'  => 'Baneo automático: :count faltas leves activas. Dura :days días.',
        'medium' => 'Baneo automático permanente: :count faltas medias activas.',
        'severe' => 'Baneo automático permanente: :count faltas severas activas.',
    ],

    'banned_email'  => 'Este correo está suspendido. Escribe a :contact si crees que es un error.',
    'banned_api'    => 'Tu cuenta está suspendida.',

    'mail' => [
        'greeting'      => 'Hola, :name',
        'strike_subject' => ':severity en tu cuenta',
        'strike_line'   => 'Se ha registrado una falta en tu cuenta: :type.',
        'strike_count'  => 'Gravedad: :severity. Llevas :count de :limit; al llegar al límite tu cuenta se suspenderá de forma permanente.',
        'strike_expires' => 'Esta falta caduca el :date.',
        'strike_claim'  => 'Puedes ver tus faltas en tu cuenta. Si crees que es un error, escribe a :email y una persona lo revisará.',

        'ban_subject'   => 'Tu cuenta ha sido suspendida',
        'ban_temporary' => 'Por acumular demasiadas faltas, tu cuenta queda suspendida hasta el :date.',
        'ban_permanent' => 'Por acumular demasiadas faltas, tu cuenta ha sido suspendida de forma permanente.',
        'ban_manual_temporary' => 'Un administrador ha suspendido tu cuenta hasta el :date.',
        'ban_manual_permanent' => 'Un administrador ha suspendido tu cuenta de forma permanente.',
        'ban_reason'    => 'Motivo:',
        'ban_purge'     => 'Tus publicaciones ya no se ven. El :date se borrarán, junto con tus comentarios.',
        'ban_contact'   => 'Si crees que es un error, escribe a :email y una persona lo revisará.',
        'ban_automatic' => 'La suspensión es automática. Si crees que es un error, escribe a :email y una persona la revisará.',
    ],
];
