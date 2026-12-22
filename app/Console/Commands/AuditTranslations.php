<?php

namespace App\Console\Commands;

use App\Services\TranslationAuditService;
use Illuminate\Console\Command;

/**
 * Accesibilidad multilenguaje: revisa qué contenido visible no está en español o en inglés y deja
 * UN aviso del día en el backoffice (pestaña Accesibilidad). Cierra el del día anterior.
 *
 *   php artisan accessibility:translations            revisa, deja el aviso y enseña la lista
 *   php artisan accessibility:translations --dry-run  solo enseña la lista: no crea ni cierra avisos
 *
 * Se ejecuta cada día a las 05:00 (routes/console.php). A mano, el mismo día, actualiza el aviso de hoy.
 */
class AuditTranslations extends Command
{
    protected $signature = 'accessibility:translations
        {--dry-run : Solo enseña lo que falta, sin crear ni cerrar avisos}';

    protected $description = 'Revisa las traducciones que faltan (es/en) y deja el aviso del día en el backoffice';

    public function handle(TranslationAuditService $audit): int
    {
        if ($this->option('dry-run')) {
            $items = $audit->scan();
        } else {
            $review = $audit->record();
            $items = $review?->items ?? [];
        }

        if ($items === []) {
            $this->info('Todo está en español y en inglés: no hay aviso pendiente.');

            return self::SUCCESS;
        }

        $this->table(
            ['Tipo', 'ID', 'Nombre', 'Falta'],
            array_map(fn(array $item) => [
                $item['type'],
                $item['id'],
                $item['name'],
                collect($item['missing'])->map(fn(array $locales, string $field) => "{$field}: " . implode(', ', $locales))->implode(' · '),
            ], $items),
        );

        isset($review)
            ? $this->warn("{$review->name()}: {$review->total} fichas con traducciones pendientes. Aviso en el backoffice → Accesibilidad.")
            : $this->warn(count($items) . ' fichas con traducciones pendientes (--dry-run: no se ha creado ningún aviso).');

        return self::SUCCESS;
    }
}
