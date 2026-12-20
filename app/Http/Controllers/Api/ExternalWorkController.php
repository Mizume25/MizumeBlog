<?php

namespace App\Http\Controllers\Api;

use App\DTO\Imported\ImportedWork;
use App\Enums\ExternalSource;
use App\Enums\WorkMedium;
use App\Http\Controllers\Controller;
use App\Http\Requests\Store\ImportExternalWork;
use App\Models\ExternalReference;
use App\Models\Work;
use App\Services\External\ApiAuthException;
use App\Services\External\ApiImportService;
use App\Services\External\ApiRateLimitedException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * Crear obras desde una API externa. Lo común a todas; cada una solo dice cómo busca y cómo lee una obra.
 * Tres pasos, cada uno tras un clic del editor:
 *
 * 1. search: «Buscar»  → obras para elegir (JSON)
 * 2. show:   «Elegir»  → la obra ya convertida a nuestras fichas, para confirmarla (JSON)
 * 3. store:  «Añadir»  → crea obra, autores y etiquetas con un solo ticket y abre la edición de la obra
 */
abstract class ExternalWorkController extends Controller
{
    public function __construct(protected ApiImportService $importer) {}

    abstract protected static function source(): ExternalSource;

    /** Encendida en .env. Apagada, sus rutas responden 404 */
    abstract protected static function enabled(): bool;

    /** @return string[] Servidores de los que se puede copiar la portada */
    abstract protected static function coverHosts(): array;

    /** Con la fuente apagada no hay servicio (la página de crear obra tampoco enseña el botón). Solo quien puede crear obras */
    protected function ensureAvailable(): void
    {
        abort_unless(static::enabled(), 404);
        $this->authorize('create', Work::class);
    }

    /**
     * Resultados para elegir: cada uno dice si ya se importó o si quizá la tengamos con el mismo título.
     *
     * @param Collection<int, array> $results Con `id` y `title`; con `medium`, se compara solo con las de ese medio
     * @param WorkMedium[] $mediums Medios que puede tener una obra de esta fuente
     */
    protected function results(Collection $results, array $mediums): JsonResponse
    {
        // Ya importadas: una consulta para toda la página de resultados
        $imported = ExternalReference::query()
            ->where('source', static::source())
            ->where('referenceable_type', (new Work)->getMorphClass())
            ->whereIn('external_id', $results->pluck('id')->map(fn($id) => (string) $id))
            ->with('referenceable')
            ->get()
            ->filter(fn(ExternalReference $reference) => $reference->referenceable !== null)
            ->mapWithKeys(fn(ExternalReference $reference) => [$reference->external_id => [
                'slug'    => $reference->referenceable->slug,
                'title'   => $reference->referenceable->title,
                'trashed' => $reference->referenceable->trashed(),
            ]]);

        return response()->json(['results' => $results->map(fn(array $result) => [
            ...$result,
            'imported'  => $imported->get((string) $result['id']),
            // Si no es la misma, puede que la tengamos con el mismo título
            'duplicate' => ! $imported->has((string) $result['id']) && Work::possibleDuplicates($result['title'])->whereIn('medium', isset($result['medium']) ? [$result['medium']] : $mediums)->exists(),
        ])->values()]);
    }

    /** La obra elegida, para confirmarla. null = no existe o no se puede añadir */
    protected function preview(?ImportedWork $imported): JsonResponse
    {
        if ($imported === null) {
            return response()->json(['message' => self::notFoundMessage(static::source())], 404);
        }

        return response()->json(['work' => [
            ...$this->importer->preview($imported),
            // El diálogo avisa de si la portada se copiará, se enlazará o habrá que subir una
            'copy_cover' => static::source()->copiesCovers(),
            'link_cover' => static::source()->linksCovers(),
        ]]);
    }

    protected function import(ImportExternalWork $request): RedirectResponse
    {
        try {
            $work = $this->importer->import(
                $request->imported(),
                $request->category(),
                $request->medium(),
                static::source()->copiesCovers() ? static::coverHosts() : [],
                $request->validated('title_es'),
                $request->validated('abbreviation'),
            );
        } catch (UniqueConstraintViolationException) {
            // Otro editor la ha añadido mientras tanto: la transacción se ha deshecho entera
            return back()->withErrors(['id' => __('entities.import.already', ['name' => $request->imported()->title])]);
        }

        return to_route('panel.works.edit', $work)
            ->with('success', __('entities.import.created', ['name' => $work->title, 'source' => static::source()->label()]));
    }

    /**
     * Fuente caída, clave caducada o límite superado: el editor puede seguir con el formulario a mano.
     * report() lo deja en el log para el administrador; la clave caducada tiene su propio aviso.
     */
    protected function unavailable(RuntimeException $e): JsonResponse
    {
        report($e);

        return response()->json(['message' => self::unavailableMessage($e, static::source())], 503);
    }

    public static function unavailableMessage(RuntimeException $e, ExternalSource $source): string
    {
        return match (true) {
            $e instanceof ApiAuthException        => __('entities.import.unauthorized', ['source' => $source->label()]),
            $e instanceof ApiRateLimitedException => __('entities.import.rate_limited', [
                'source'  => $source->label(),
                'minutes' => max(1, (int) ceil($e->retryAfter / 60)),
            ]),
            default                               => __('entities.import.unavailable', ['source' => $source->label()]),
        };
    }

    public static function notFoundMessage(ExternalSource $source): string
    {
        return __(match ($source) {
            ExternalSource::Hardcover => 'entities.import.not_found',
            ExternalSource::AniList   => 'entities.import.not_found_anilist',
            ExternalSource::Vndb      => 'entities.import.not_found_vndb',
        });
    }
}
