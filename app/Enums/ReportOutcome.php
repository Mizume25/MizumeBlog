<?php

namespace App\Enums;

/** Cómo acaba un reporte fundado (reports.outcome) */
enum ReportOutcome: string
{
    /** Ya lo ha corregido un administrador */
    case Corrected = 'corrected';
    /** Lo tiene que corregir su autor, en un plazo */
    case AuthorAction = 'author_action';
    /** La publicación se retira */
    case Withdrawn = 'withdrawn';

    public function needsMessage(): bool
    {
        return $this !== self::Corrected;
    }
}
