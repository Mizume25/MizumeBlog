<?php

namespace App\Console\Commands;

use App\Enums\ExternalSource;
use App\Enums\RevisionAction;
use App\Models\ExternalReference;
use App\Models\Media;
use App\Models\Work;
use App\Services\RevisionService;
use App\Services\TurtleService;
use Illuminate\Console\Command;
use Throwable;

/**
 * Retirar las portadas que vienen de una API (ExternalSource), si la fuente o un autor lo pide.
 *
 *   php artisan covers:withdraw hardcover                     → solo las lista
 *   php artisan covers:withdraw hardcover --replace           → las retira, tras confirmar
 *   php artisan covers:withdraw hardcover --replace --work=12 → solo la de una obra (una reclamación)
 *   php artisan covers:withdraw hardcover --replace --force   → sin preguntar (producción, scripts)
 *
 * Las copiadas no se borran sin más: cada obra recibe la tortuga invisible (Media::PLACEHOLDER, marcada con
 * Media::REPLACED), así no se queda sin portada y se sabe por qué. El cambio pasa por RevisionService: un ticket
 * de sistema por obra, con la portada antigua y la nueva. También se olvida la dirección de la imagen en la fuente
 * (external_references.cover_url). Los sustitutos ya puestos no se vuelven a tocar.
 *
 * Las enlazadas (AniList: ExternalSource::hostsCovers) reciben la misma tortuga y el mismo ticket.
 *
 * Para no traer más, además: apagar el interruptor de la fuente (ExternalSource::coversSwitch).
 */
class WithdrawCovers extends Command
{
    protected $signature = 'covers:withdraw
        {source : Fuente: hardcover, anilist o vndb}
        {--work= : Solo la obra con este id}
        {--replace : Retira las portadas (sin esta opción, solo las lista)}
        {--force : No pide confirmación}';

    protected $description = 'Lista o retira las portadas que vienen de una API externa';

    /** Filas que se enseñan al listar */
    private const int LIST_MAX = 50;

    private ExternalSource $source;

    public function handle(RevisionService $revisions): int
    {
        $source = ExternalSource::tryFrom(strtolower((string) $this->argument('source')));

        if ($source === null) {
            $this->error('Fuente no válida. Usa una de estas: ' . implode(', ', array_column(ExternalSource::cases(), 'value')));

            return self::INVALID;
        }

        $this->source = $source;
        $workId = $this->option('work');

        if ($workId !== null && Work::withTrashed()->whereKey($workId)->doesntExist()) {
            $this->error("No existe la obra {$workId}.");

            return self::INVALID;
        }

        $covers = Media::query()
            ->where('collection_name', 'cover')
            ->where('model_type', (new Work)->getMorphClass())
            ->when($workId !== null, fn($query) => $query->where('model_id', $workId))
            ->importedFrom($source->value, $source->site());

        $links = ExternalReference::query()
            ->where('source', $source)
            ->where('referenceable_type', (new Work)->getMorphClass())
            ->when($workId !== null, fn($query) => $query->where('referenceable_id', $workId))
            ->whereNotNull('cover_url');

        $total = (clone $covers)->count();
        $linked = (clone $links)->count();
        $replaced = Media::query()->replacedFrom($source->value)->count();

        if ($total === 0 && $linked === 0) {
            $this->info("No hay portadas de {$source->label()}." . ($replaced ? " Ya sustituidas: {$replaced}." : ''));

            return self::SUCCESS;
        }

        if (! $this->option('replace')) {
            $this->list($covers, $total, $linked, $replaced);

            return self::SUCCESS;
        }

        if ($source->linksCovers()) {
            $this->warn("{$source->coversSwitch()} sigue activo: las próximas importaciones volverán a enlazar portadas.");
        }

        if ($source->copiesCovers()) {
            $this->warn("{$source->coversSwitch()} sigue activo: las próximas importaciones volverán a copiar portadas.");
            $this->warn('Ponlo a false en .env y ejecuta php artisan config:clear.');
        }

        // Obras que enseñan la portada enlazada: las que tienen una propia o están en la papelera solo olvidan la dirección
        $hosted = Work::query()
            ->when(! $source->hostsCovers(), fn($query) => $query->whereRaw('1 = 0'))
            ->whereIn('id', (clone $links)->select('referenceable_id'))
            ->whereDoesntHave('media', fn($query) => $query->where('collection_name', 'cover'));

        $toReplace = $total + (clone $hosted)->count();

        if (! $this->option('force') && ! $this->confirm("¿Sustituir {$toReplace} portadas de {$source->label()} por la tortuga invisible? Las originales se borran.")) {
            $this->line('Cancelado: no se ha cambiado nada.');

            return self::FAILURE;
        }

        $done = 0;
        $failed = 0;

        $this->withProgressBar($covers->with('model')->lazyById(100), function (Media $media) use ($revisions, &$done, &$failed) {
            try {
                $this->replace($revisions, $media);
                $done++;
            } catch (Throwable $e) {
                report($e);
                $failed++;
            }
        });

        foreach ($hosted->lazyById(100) as $work) {
            try {
                $this->placeTurtle($revisions, $work);
                $done++;
            } catch (Throwable $e) {
                report($e);
                $failed++;
            }
        }

        // La dirección de la imagen en la fuente no es un dato de la ficha: se olvida sin ticket
        $links->update(['cover_url' => null]);

        $this->newLine(2);
        $this->info("Sustituidas: {$done} de {$toReplace}. Enlaces olvidados: {$linked}.");

        if ($failed > 0) {
            $this->error("No se pudieron sustituir {$failed}: el detalle está en el log. Vuelve a ejecutar el comando para reintentarlas.");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /** Un ticket de la obra: portada de la fuente → tortuga. La colección cover es de un solo archivo: añadir la nueva borra la anterior */
    private function replace(RevisionService $revisions, Media $media): void
    {
        $work = $media->model;

        if (! $work instanceof Work) {
            // Obra borrada del todo: no hay ficha que guardar, solo el archivo
            $media->delete();

            return;
        }

        $this->placeTurtle($revisions, $work);
    }

    private function placeTurtle(RevisionService $revisions, Work $work): void
    {
        $revisions->record($work, RevisionAction::Update, function (Work $work) {
            // Se guarda la imagen libre (smile.png); la que se ve es la de Media::getUrl
            $work->addMedia(public_path(TurtleService::SAFE))
                ->preservingOriginal()
                ->usingName('missing')
                ->usingFileName('missing.png')
                ->withCustomProperties([
                    Media::REPLACED => ['source' => $this->source->value, 'at' => now()->toIso8601String()],
                    ...Media::altProperties(['es' => 'Portada retirada', 'en' => 'Cover removed']),
                ])
                ->toMediaCollection('cover');
        });
    }

    private function list($query, int $total, int $linked, int $replaced): void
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

        if ($linked > 0) {
            $this->line("Direcciones de imágenes guardadas: {$linked}.");
        }

        $this->info("{$total} portadas copiadas de {$this->source->label()}. Para retirarlas: php artisan covers:withdraw {$this->source->value} --replace");
    }
}
