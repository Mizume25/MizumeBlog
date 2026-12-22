<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\SharesConsentTerms;
use App\Http\Controllers\Controller;
use App\Http\Requests\Store\StoreSeries;
use App\Http\Requests\Update\UpdateSeries;
use App\Models\Series;
use App\Models\Work;
use App\Services\SeriesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * CRUD de series y universos desde el taller. El listado es la pestaña panel.workshop.series (PanelController).
 * Un universo y sus series se editan juntos, en un solo formulario (SeriesService).
 */
class SeriesController extends Controller
{
    use SharesConsentTerms;

    public function __construct(private SeriesService $series) {}

    public function create(): Response
    {
        $this->authorize('create', Series::class);

        return Inertia::render('panel/workshop/entities/series/create', $this->values());
    }

    public function store(StoreSeries $request): RedirectResponse
    {
        $root = $this->series->save($request->validated());

        return to_route('panel.series.edit', $root)->with('success', __('entities.series.created', ['name' => $root->name]));
    }

    public function edit(Request $request, Series $series): Response|RedirectResponse
    {
        $this->authorize('update', $series);

        // Una serie de un universo se edita en el formulario de su universo
        if ($series->parent) {
            return to_route('panel.series.edit', $series->parent);
        }

        $children = $series->children()->with('media')->orderBy('name')->get();
        $isUniverse = $children->isNotEmpty();

        return Inertia::render('panel/workshop/entities/series/edit', [
            ...$this->values(),
            'record' => [
                'id'       => $series->id,
                'name'     => $series->name,
                'status'   => $series->isVerified() && $children->every(fn(Series $child) => $child->isVerified()) ? 'verified' : 'pending',
                'universe' => $isUniverse ? ['name' => $series->name, 'cover_url' => $series->cover_url] : null,
                'series'   => ($isUniverse ? $children : collect([$series]))->map(fn(Series $item) => [
                    'id'        => $item->id,
                    'name'      => $item->name,
                    'cover_url' => $item->cover_url,
                    'works'     => $item->works()->visibleTo($request->user())->pluck('id'),
                ])->values(),
            ],
        ]);
    }

    public function update(UpdateSeries $request, Series $series): RedirectResponse
    {
        // Puede cambiar lo que se edita: una serie suelta que entra en un universo, o un universo que deja de serlo
        $root = $this->series->save($request->validated(), $series);

        return to_route('panel.series.edit', $root)->with('success', __('entities.series.updated', ['name' => $root->name]));
    }

    public function destroy(Series $series): RedirectResponse
    {
        $this->authorize('delete', $series);

        $this->series->delete($series);

        return to_route('panel.workshop.series')->with('success', __('entities.series.deleted', ['name' => $series->name]));
    }

    /** Obras para elegir y series que ya existen, para meterlas en un universo */
    private function values(): array
    {
        return [
            'works'   => Work::gallery(),
            'options' => Series::options(),
            ...$this->communityTermsProps(),
        ];
    }
}
