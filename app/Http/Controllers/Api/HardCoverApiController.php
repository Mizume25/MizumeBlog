<?php

namespace App\Http\Controllers\Api;

use App\Enums\ExternalSource;
use App\Enums\WorkCategory;
use App\Enums\WorkMedium;
use App\Http\Controllers\Controller;
use App\Http\Requests\Store\ImportHardCoverWork;
use App\Models\ExternalReference;
use App\Models\Work;
use App\Services\External\Api\HardCover;
use App\Services\External\ApiAuthException;
use App\Services\External\ApiRateLimitedException;
use App\Services\External\ApiImportService;
use App\Services\External\Mappers\HardCoverMapper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Crear obras desde Hardcover (hardcover.md). Tres pasos, cada uno tras un clic del editor:
 *
 * 1. search: «Buscar»  → libros para elegir (JSON)
 * 2. show:   «Elegir»  → el libro ya convertido a nuestras fichas, para confirmarlo (JSON)
 * 3. store:  «Añadir»  → crea obra, autores y etiquetas con un solo ticket y abre la edición de la obra
 */
class HardCoverApiController extends Controller
{
    private const string SOURCE = 'Hardcover';

    public function __construct(
        private HardCover $service,
        private ApiImportService $importer,
    ) {}

    public function search(Request $request): JsonResponse
    {
        $this->ensureAvailable();

        $search = $request->validate(['search' => ['required', 'string', 'min:2', 'max:100']])['search'];

        try {
            $hits = $this->service->search($search)['hits'] ?? [];
        } catch (RuntimeException $e) {
            return $this->unavailable($e);
        }

        $documents = collect($hits)->pluck('document')->filter(fn($document) => isset($document['id']));

        // Ya importados: una consulta para toda la página de resultados
        $imported = ExternalReference::query()
            ->where('source', ExternalSource::Hardcover)
            ->where('referenceable_type', (new Work)->getMorphClass())
            ->whereIn('external_id', $documents->pluck('id')->map(fn($id) => (string) $id))
            ->with('referenceable')
            ->get()
            ->filter(fn(ExternalReference $reference) => $reference->referenceable !== null)
            ->mapWithKeys(fn(ExternalReference $reference) => [$reference->external_id => [
                'slug'    => $reference->referenceable->slug,
                'title'   => $reference->referenceable->title,
                'trashed' => $reference->referenceable->trashed(),
            ]]);

        $results = $documents
            ->map(fn(array $document) => [
                ...HardCoverMapper::searchResult($document),
                'imported'  => $imported->get((string) $document['id']),
                // Si no es el mismo libro, puede que la tengamos con el mismo título
                'duplicate' => ! $imported->has((string) $document['id']) && Work::possibleDuplicates($document['title'] ?? '')->exists(),
            ])
            ->values();

        return response()->json(['results' => $results]);
    }

    public function show(int $book): JsonResponse
    {
        $this->ensureAvailable();

        try {
            $found = $this->service->fetch($book);
        } catch (RuntimeException $e) {
            return $this->unavailable($e);
        }

        if ($found === null) {
            return response()->json(['message' => __('entities.import.not_found')], 404);
        }

        return response()->json(['work' => [
            ...$this->importer->preview(HardCoverMapper::toImported($found)),
            // El diálogo avisa de si la portada se copiará o habrá que subir una
            'copy_cover' => HardCover::copiesCovers(),
        ]]);
    }

    public function store(ImportHardCoverWork $request): RedirectResponse
    {
        try {
            $work = $this->importer->import(
                $request->imported(),
                WorkCategory::from($request->validated('category')),
                WorkMedium::from($request->validated('medium')),
                HardCover::copiesCovers() ? HardCover::COVER_HOSTS : [],
            );
        } catch (UniqueConstraintViolationException) {
            // Otro editor la ha añadido mientras tanto: la transacción se ha deshecho entera
            return back()->withErrors(['id' => __('entities.import.already', ['name' => $request->imported()->title])]);
        }

        return to_route('panel.works.edit', $work)
            ->with('success', __('entities.import.created', ['name' => $work->title, 'source' => self::SOURCE]));
    }

    /** Sin clave no hay servicio (la página de crear obra tampoco enseña el botón). Solo quien puede crear obras */
    private function ensureAvailable(): void
    {
        abort_unless(HardCover::enabled(), 404);
        $this->authorize('create', Work::class);
    }

    /**
     * Hardcover caído, clave caducada o límite superado: el editor puede seguir con el formulario a mano.
     * report() lo deja en el log para el administrador; la clave caducada tiene su propio aviso.
     */
    private function unavailable(RuntimeException $e): JsonResponse
    {
        report($e);

        return response()->json(['message' => self::unavailableMessage($e)], 503);
    }

    public static function unavailableMessage(RuntimeException $e): string
    {
        return match (true) {
            $e instanceof ApiAuthException        => __('entities.import.unauthorized', ['source' => self::SOURCE]),
            $e instanceof ApiRateLimitedException => __('entities.import.rate_limited', [
                'source'  => self::SOURCE,
                'minutes' => max(1, (int) ceil($e->retryAfter / 60)),
            ]),
            default                               => __('entities.import.unavailable', ['source' => self::SOURCE]),
        };
    }
}
