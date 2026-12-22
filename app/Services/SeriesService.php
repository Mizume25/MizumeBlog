<?php

namespace App\Services;

use App\Enums\RevisionAction;
use App\Models\Series;
use App\Models\Work;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Guarda el formulario de series del taller: un universo opcional y sus series, cada una con sus obras.
 *
 * Con nombre de universo, las series van dentro de él; sin nombre, hay una sola serie suelta.
 * Cada ficha que cambia deja su propio ticket (RevisionService); las que no cambian, ninguno.
 */
class SeriesService
{
    public function __construct(private RevisionService $revisions) {}

    /**
     * @param array{universe?: string|null, universe_cover?: UploadedFile|null, series: array<int, array{id?: int|null, name: string, cover?: UploadedFile|null, works?: int[]|null}>} $data
     * @param Series|null $root Lo que se está editando: el universo o la serie suelta
     * @return Series El universo o, si no hay, la serie
     */
    public function save(array $data, ?Series $root = null): Series
    {
        return DB::transaction(function () use ($data, $root) {
            $current = $root?->children()->exists() ? $root : null;
            $universe = filled($data['universe'] ?? null)
                ? $this->write($current, ['name' => $data['universe'], 'parent_id' => null], $data['universe_cover'] ?? null)
                : null;

            $saved = collect($data['series'])->map(fn(array $item) => $this->write(
                isset($item['id']) ? Series::findOrFail($item['id']) : null,
                ['name' => $item['name'], 'parent_id' => $universe?->id],
                $item['cover'] ?? null,
                $item['works'] ?? [],
            ));

            // Las que ya no están en el formulario salen del universo: siguen existiendo, sueltas
            $current?->children()->whereNotIn('id', $saved->pluck('id'))->get()
                ->each(fn(Series $child) => $this->write($child, ['parent_id' => null]));

            // Sin nombre, el universo desaparece (a la papelera) y queda su serie
            if ($current && ! $universe) {
                $this->delete($current);
            }

            return $universe ?? $saved->first();
        });
    }

    /** Sus obras y sus series siguen en la web, sin serie o sin universo */
    public function delete(Series $series): void
    {
        $this->revisions->record($series, RevisionAction::Delete, fn(Series $series) => $series->delete());
    }

    /** @param int[]|null $works Ids de todas sus obras; null = no se tocan */
    private function write(?Series $series, array $attributes, ?UploadedFile $cover = null, ?array $works = null): Series
    {
        return $this->revisions->record(
            $series ?? new Series,
            $series ? RevisionAction::Update : RevisionAction::Create,
            function (Series $series) use ($attributes, $cover, $works) {
                $series->fill($attributes)->save();

                if ($works !== null) {
                    // Solo las que puede ver quien edita: un editor menor no ve las obras para adultos y no debe sacarlas ni meterlas
                    $viewer = auth()->user();
                    $series->works()->visibleTo($viewer)->whereNotIn('id', $works)->update(['series_id' => null]);
                    // Una obra está en una sola serie: elegirla aquí la saca de la que tuviera
                    Work::visibleTo($viewer)->whereKey($works)->update(['series_id' => $series->id]);
                }

                if ($cover) {
                    $series->addMedia($cover)->toMediaCollection('cover');
                }
            },
        );
    }
}
