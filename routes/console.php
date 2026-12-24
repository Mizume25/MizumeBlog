<?php

use Illuminate\Foundation\Inspiring;
use App\Models\AccessibilityReview;
use App\Models\EditorRequest;
use App\Models\EntityRevision;
use App\Models\Media;
use App\Models\ScheduledTask;
use App\Models\ViolationLog;
use App\Services\ContributionExportService;
use App\Services\HomeCurationService;
use App\Services\ReportService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Spatie\MediaLibrary\MediaCollections\MediaRepository;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/**
 * Tickets de revisión resueltos hace más de 24 horas. Cada hora: con una purga diaria durarían casi 48.
 * Sin el scheduler (cron en producción), entity_revisions crece sin límite.
 */
Schedule::command('model:prune', ['--model' => [EntityRevision::class]])->hourly()->withoutOverlapping();

/**
 * Faltas caducadas y solicitudes de editor resueltas hace más de 12 meses (la política de privacidad promete conservarlas ese tiempo).
 * Avisos de accesibilidad multilenguaje cerrados hace más de 30 días.
 */
Schedule::command('model:prune', ['--model' => [ViolationLog::class, EditorRequest::class, AccessibilityReview::class]])->daily()->withoutOverlapping();

/**
 * Accesibilidad multilenguaje (AuditTranslations): cada mañana, un aviso con lo que falta en español o en inglés.
 * El del día anterior se cierra solo.
 */
Schedule::command('accessibility:translations')->dailyAt('05:00')->withoutOverlapping();

/** Trabajos fallidos de hace más de 30 días. Los recientes los cuenta el backoffice (pestaña de administración) */
Schedule::command('queue:prune-failed', ['--hours' => 24 * 30])->daily()->withoutOverlapping();

/**
 * Imágenes sin ficha ni post (registro y archivos). Las de la papelera se conservan: restaurar una obra
 * recupera su portada.
 *
 * No se usa media-library:clean: además borra del disco `public` toda carpeta que no sea de una imagen
 * registrada en la base de datos activa (p. ej. storage/app/public/IMG).
 */
Schedule::call(fn (MediaRepository $media) => $media->getOrphans()->each(fn (Media $orphan) => $orphan->delete()))
    ->name('media-orphans')
    ->weekly()
    ->withoutOverlapping();

/**
 * Imágenes de la mediateca que nadie ha usado en Media::UNUSED_DAYS días. Las de un post, una obra o un autor
 * no entran. Una a una: al borrar el modelo, Spatie borra también el archivo.
 */
Schedule::call(fn () => Media::unused()->eachById(fn (Media $media) => $media->delete()))
    ->name('media-unused')
    ->daily()
    ->withoutOverlapping();

/**
 * Borrado definitivo (PurgeContent): lo que un ex editor no conserva, pasados 30 días. Después de la copia de seguridad.
 */
Schedule::command('content:purge')->dailyAt('02:30')->withoutOverlapping();

/** Reportes «pendientes del autor» con el plazo vencido: una falta leve, una sola vez */
Schedule::call(fn (ReportService $reports) => $reports->penalizeIgnored())
    ->name('reports-ignored')
    ->daily()
    ->withoutOverlapping();

/** ZIP de contribuciones de más de 30 días: su enlace ya ha caducado */
Schedule::call(fn (ContributionExportService $exports) => $exports->prune())
    ->name('contributions-prune')
    ->daily()
    ->withoutOverlapping();

/**
 * public/sitemap.xml (GenerateSiteMap): cada noche, después de la home automática. Las obras, autores
 * y posts del día entran al día siguiente; para hacerlo al momento: php artisan sitemap:generate
 */
Schedule::command('sitemap:generate')->dailyAt('04:00')->withoutOverlapping();

/**
 * Copias de seguridad (spatie/laravel-backup, config/backup.php): base + storage/app en un zip cada noche.
 * Antes se borran las viejas según backup.cleanup (todas 7 días, luego una al día, a la semana, al mes…)
 */
Schedule::command('backup:clean')->dailyAt('01:00')->withoutOverlapping();
Schedule::command('backup:run')->dailyAt('01:30')->withoutOverlapping();

/**
 * Home automática: solo mientras el admin la tenga encendida (ScheduleController).
 * Apagada (booted = false) no se ejecuta nunca. Requiere el scheduler: schedule:work en local, cron en producción.
 */
Schedule::call(fn (HomeCurationService $home) => $home->automatic())
    ->name('home-works-automatic')
    ->dailyAt('03:00')
    ->withoutOverlapping()
    ->when(fn () => ScheduledTask::isBooted(ScheduledTask::HOME_WORKS));
