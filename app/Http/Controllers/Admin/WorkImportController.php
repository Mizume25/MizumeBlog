<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RevisionAction;
use App\Http\Controllers\Concerns\SharesConsentTerms;
use App\Http\Controllers\Controller;
use App\Http\Requests\Store\ImportWorkCsv;
use App\Http\Requests\Store\PreviewWorkCsv;
use App\Http\Requests\Update\UpdateEntityImages;
use App\Models\Author;
use App\Models\Work;
use App\Services\CsvWorkImportService;
use App\Services\RevisionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Varias obras desde un CSV (Crear obra → «Importar CSV») y, después, sus imágenes:
 * vista previa (JSON) → crear → subir portadas y fotos de lo creado. La plantilla es un archivo de public/
 * (CsvWorkImportService::TEMPLATE), que se descarga sin pasar por aquí.
 */
class WorkImportController extends Controller
{
    use SharesConsentTerms;

    public function __construct(
        private CsvWorkImportService $csv,
        private RevisionService $revisions,
    ) {}

    /** Paso 1: qué se creará. No escribe nada; si todo es válido, devuelve el token para confirmar */
    public function preview(PreviewWorkCsv $request): JsonResponse
    {
        $preview = $this->csv->preview($request->file('file'), $request->user()->id);

        return response()->json([
            ...$preview,
            'limits' => ['rows' => CsvWorkImportService::MAX_ROWS, 'separator' => CsvWorkImportService::LIST_SEPARATOR],
        ]);
    }

    /** Paso 2: crea lo confirmado y lleva a subir sus imágenes */
    public function store(ImportWorkCsv $request): RedirectResponse
    {
        $created = $this->csv->import($request->rows(), $request->user()->id, $request->validated('token'));

        return to_route('panel.works.images', ['works' => $created['works'], 'authors' => $created['authors']])
            ->with('success', trans_choice('entities.csv.created', count($created['works']), ['count' => count($created['works'])]));
    }

    /**
     * Portadas y fotos de varias fichas a la vez: ?works[]=1&works[]=2&authors[]=7.
     * Solo las que quien mira puede editar.
     */
    public function images(Request $request): Response
    {
        $ids = fn(string $key) => collect((array) $request->query($key))->map(fn($id) => (int) $id)->filter()->unique()->take(UpdateEntityImages::MAX_FILES)->all();
        $user = $request->user();

        return Inertia::render('panel/workshop/entities/work/images', [
            'works'   => Work::with('media')->findMany($ids('works'))
                ->filter(fn(Work $work) => $user->can('update', $work))
                ->map(fn(Work $work) => [
                    'id'        => $work->id,
                    'title'     => $work->title,
                    'image_url' => $work->cover_url,
                    'edit_url'  => route('panel.works.edit', $work),
                ])->values(),
            'authors' => Author::with('media')->findMany($ids('authors'))
                ->filter(fn(Author $author) => $user->can('update', $author))
                ->map(fn(Author $author) => [
                    'id'        => $author->id,
                    'title'     => $author->display_name,
                    'image_url' => $author->profile_url,
                    'edit_url'  => route('panel.authors.edit', $author),
                ])->values(),
        ]);
    }

    /** Guarda todas las imágenes elegidas de una vez. Cada una entra en el ticket de su ficha */
    public function saveImages(UpdateEntityImages $request): RedirectResponse
    {
        $saved = 0;

        foreach ([[Work::class, 'covers', 'cover'], [Author::class, 'profiles', 'profile']] as [$model, $input, $collection]) {
            /** @var array<int|string, UploadedFile> $files */
            $files = $request->file($input, []);

            foreach ($model::findMany(array_keys($files)) as $entity) {
                $this->authorize('update', $entity);

                $file = $files[$entity->id];
                $this->revisions->record($entity, RevisionAction::Update, fn($e) => $e->addMedia($file)->toMediaCollection($collection));
                $saved++;
            }
        }

        return back()->with('success', trans_choice('entities.images.saved', $saved, ['count' => $saved]));
    }
}
