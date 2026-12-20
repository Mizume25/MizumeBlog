<?php

namespace App\Console\Commands;

use App\Enums\RevisionAction;
use App\Models\Media;
use App\Models\Work;
use App\Services\External\Api\HardCover;
use App\Services\RevisionService;
use App\Services\TurtleService;
use Illuminate\Console\Command;
use Throwable;

/**
 * Portadas copiadas de Hardcover al importar obras (HARD_COVER_COPY_COVERS).
 *
 *   php artisan hardcover:covers                     → solo las lista
 *   php artisan hardcover:covers --replace           → las sustituye por la tortuga invisible, tras confirmar
 *   php artisan hardcover:covers --replace --force   → sin preguntar (producción, scripts)
 *
 * No se borran sin más: cada obra recibe el sustituto (Media::PLACEHOLDER, marcado con Media::REPLACED),
 * así no se queda sin portada y se sabe por qué. El cambio pasa por RevisionService: un ticket de sistema por
 * obra, con la portada antigua y la nueva. Los sustitutos ya puestos no se vuelven a tocar.
 */
class HardCoverCovers extends Command
{
    protected $signature = 'hardcover:covers
        {--replace : Sustituye las portadas por la tortuga invisible (sin esta opción, solo las lista)}
        {--force : No pide confirmación}';

    protected $description = 'Lista las portadas copiadas de Hardcover o las sustituye por la tortuga invisible';

    /** Filas que se enseñan al listar */
    private const int LIST_MAX = 50;

    public function handle(RevisionService $revisions): int
    {
        $query = Media::query()
            ->where('collection_name', 'cover')
            ->where('model_type', (new Work)->getMorphClass())
            ->importedFrom(HardCover::SOURCE_KEY, HardCover::SITE);

        $total = (clone $query)->count();
        $replaced = Media::query()->replacedFrom(HardCover::SOURCE_KEY)->count();

        if ($total === 0) {
            $this->info('No hay portadas copiadas de Hardcover.' . ($replaced ? " Ya sustituidas: {$replaced}." : ''));

            return self::SUCCESS;
        }

        if (! $this->option('replace')) {
            $this->list($query, $total, $replaced);

            return self::SUCCESS;
        }

        if (HardCover::copiesCovers()) {
            $this->warn('HARD_COVER_COPY_COVERS sigue activo: las próximas importaciones volverán a copiar portadas.');
            $this->warn('Ponlo a false en .env y ejecuta php artisan config:clear.');
        }

        if (! $this->option('force') && ! $this->confirm("¿Sustituir {$total} portadas de Hardcover por la tortuga invisible? Las originales se borran.")) {
            $this->line('Cancelado: no se ha cambiado nada.');

            return self::FAILURE;
        }

        $done = 0;
        $failed = 0;

        $this->withProgressBar($query->with('model')->lazyById(100), function (Media $media) use ($revisions, &$done, &$failed) {
            try {
                $this->replace($revisions, $media);
                $done++;
            } catch (Throwable $e) {
                report($e);
                $failed++;
            }
        });

        $this->newLine(2);
        $this->info("Sustituidas: {$done} de {$total}.");

        if ($failed > 0) {
            $this->error("No se pudieron sustituir {$failed}: el detalle está en el log. Vuelve a ejecutar el comando para reintentarlas.");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /** Un ticket de la obra: portada de Hardcover → tortuga. La colección cover es de un solo archivo: añadir la nueva borra la anterior */
    private function replace(RevisionService $revisions, Media $media): void
    {
        $work = $media->model;

        if (! $work instanceof Work) {
            // Obra borrada del todo: no hay ficha que guardar, solo el archivo
            $media->delete();

            return;
        }

        $revisions->record($work, RevisionAction::Update, function (Work $work) {
            // Se guarda la imagen libre (smile.png); la que se ve es la de Media::getUrl
            $work->addMedia(public_path(TurtleService::SAFE))
                ->preservingOriginal()
                ->usingName('missing')
                ->usingFileName('missing.png')
                ->withCustomProperties([
                    Media::REPLACED => ['source' => HardCover::SOURCE_KEY, 'at' => now()->toIso8601String()],
                    ...Media::altProperties(['es' => 'Portada retirada', 'en' => 'Cover removed']),
                ])
                ->toMediaCollection('cover');
        });
    }

    private function list($query, int $total, int $replaced): void
    {
        $rows = (clone $query)->with('model')->latest('id')->limit(self::LIST_MAX)->get()
            ->map(fn(Media $media) => [
                $media->id,
                $media->model?->title ?? '—',
                $media->isVerified() ? 'verificada' : 'sin moderar',
                $media->created_at?->format('Y-m-d H:i'),
            ]);

        $this->table(['Imagen', 'Obra', 'Estado', 'Copiada'], $rows);

        if ($total > self::LIST_MAX) {
            $this->line('… y ' . ($total - self::LIST_MAX) . ' más.');
        }

        if ($replaced > 0) {
            $this->line("Ya sustituidas por la tortuga: {$replaced}.");
        }

        $this->info("{$total} portadas copiadas de Hardcover. Para sustituirlas: php artisan hardcover:covers --replace");
    }
}
