<?php

namespace App\Http\Controllers\Concerns;

use App\Models\AccessibilityReview;
use App\Models\Claim;
use App\Models\EditorRequest;
use App\Models\EntityRevision;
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
     * admin   → total pendiente (tickets + reportes + claims + solicitudes)
     * tickets → cambios en las fichas que ningún administrador ha revisado
     * reports → reportes pendientes de toda la web
     * claims  → claims verificados que esperan revisión
     * requests → solicitudes de editor pendientes
     */
    protected function context(): array
    {
        return [
            'counts' => function () {
                $reports = Report::pending()->count();
                $claims  = Claim::awaitingReview()->count();
                $tickets = EntityRevision::pendingCount();
                $requests = EditorRequest::pending()->count();
                // Aviso de accesibilidad multilenguaje sin revisar: 0 o 1 (uno al día)
                $accessibility = AccessibilityReview::pending()->count();

                return [
                    'admin'   => $tickets + $reports + $claims + $requests + $accessibility,
                    'accessibility' => $accessibility,
                    'tickets' => $tickets,
                    'reports' => $reports,
                    'claims'  => $claims,
                    'requests' => $requests,
                ];
            },
        ];
    }
}
