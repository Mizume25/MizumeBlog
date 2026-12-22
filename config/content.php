<?php

return [

    // Edad mínima para tener cuenta (LOPDGDD, art. 7; términos y condiciones, 1.3)
    'minimum_age' => 14,

    // Desde esta edad se ven las obras para adultos (works.is_adult). Es la edad que declara el usuario: un filtro, no una verificación
    'adult_age' => 18,

    // Apagado, solo los administradores ven las obras para adultos y las API siguen sin importarlas.
    // No encenderlo sin la revisión de un abogado (.claude/plans/ultimate/09-contenido-adultos.md)
    'adult_enabled' => (bool) env('ADULT_CONTENT_ENABLED', false),

];
