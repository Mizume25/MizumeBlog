<?php

/**
 * Sistema automático de faltas (StrikeService): nadie las pone a mano.
 * Cada acción de mala fe suma una falta; al llegar a un límite, baneo del email.
 */
return [
    /** Faltas activas de cada gravedad que provocan el baneo (leves: temporal; medias y severas: permanente) */
    'limits' => [
        'light'  => 10,
        'medium' => 5,
        'severe' => 2,
    ],

    /** Días que dura el baneo temporal */
    'ban_days' => 7,

    /** Meses que tarda en caducar cada falta */
    'expires_months' => 3,

    /** Minutos durante los que repetir lo mismo no suma otra falta, solo intentos */
    'cooldown_minutes' => 10,

    /** Peticiones bloqueadas (en 10 minutos) que tienen que acumularse antes de que cuenten como falta */
    'tolerance' => [
        'requests'     => 5,
        'unauthorized' => 3,
    ],
];
