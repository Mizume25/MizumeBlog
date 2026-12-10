<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Claim;
use App\Models\Report;

/**
 * Props comunes de las páginas que usan BackofficeLayout (BackofficeController, ClaimController).
 */
trait SharesBackofficeContext
{
    /**
     * Props que necesita el layout: número de pendientes por pestaña (insignias).
     * Closure: en las visitas parciales que no lo piden no se consulta.
     *
     * admin   → total pendiente (reportes + claims)
     * tickets → sin modelo todavía: no se envía y la pestaña no muestra insignia
     * reports → reportes pendientes de toda la web
     * claims  → claims verificados que esperan revisión
     */
    protected function context(): array
    {
        return [
            'counts' => function () {
                $reports = Report::pending()->count();
                $claims  = Claim::awaitingReview()->count();

                return [
                    'admin'   => $reports + $claims,
                    'reports' => $reports,
                    'claims'  => $claims,
                ];
            },
        ];
    }
}
