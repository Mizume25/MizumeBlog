<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Update\UpdateFeaturedPosts;
use App\Services\FeaturedPostService;
use Illuminate\Http\RedirectResponse;

/**
 * Destacados propios del taller: guarda de una vez la selección del diálogo ("Aplicar cambios").
 * La lista y el límite viajan en las props `featured` / `featuredPosts` de PanelController::posts.
 */
class FeaturedPostController extends Controller
{
    public function update(UpdateFeaturedPosts $request, FeaturedPostService $featured): RedirectResponse
    {
        $user = $request->user();

        if (! $featured->sync($user, array_map('intval', $request->validated('posts')))) {
            return back()->with('error', __('entities.featured.limit', ['limit' => $user->featured_quota]));
        }

        return back()->with('success', __('entities.featured.saved'));
    }
}
