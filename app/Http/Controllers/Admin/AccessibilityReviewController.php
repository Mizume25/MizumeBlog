<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccessibilityReview;
use App\Services\TranslationAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Aviso diario de accesibilidad multilenguaje (pestaña Accesibilidad del backoffice). Se lista en
 * BackofficeController::accessibility; aquí se lanza la revisión a mano y se marca como revisado.
 */
class AccessibilityReviewController extends Controller
{
    /** Lo mismo que php artisan accessibility:translations: crea o actualiza el aviso de hoy */
    public function audit(TranslationAuditService $audit): RedirectResponse
    {
        $review = $audit->record();

        return back()->with('success', $review === null
            ? __('accessibility.audit_clean')
            : trans_choice('accessibility.audit_found', $review->total, ['name' => $review->name()]));
    }

    public function resolve(Request $request, AccessibilityReview $review): RedirectResponse
    {
        if (! $review->isPending()) {
            return back()->with('error', __('accessibility.not_pending'));
        }

        $review->resolve($request->user());

        return back()->with('success', __('accessibility.resolved', ['name' => $review->name()]));
    }
}
