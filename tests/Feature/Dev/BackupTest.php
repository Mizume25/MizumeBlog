<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\BackupService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Mockery\MockInterface;
use Tests\TestCase;

/**
 * Copias de seguridad con spatie/laravel-backup: el botón del backoffice, la lista y la programación.
 * El volcado real (mysqldump) no se prueba aquí: los tests usan SQLite en memoria.
 */
class BackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_boton_del_backoffice_lanza_la_copia(): void
    {
        $this->mock(BackupService::class, function (MockInterface $mock) {
            $mock->shouldReceive('run')->once()->andReturn(true);
            $mock->shouldReceive('all')->andReturn([]);
        });

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('panel.backoffice.backups.store'))
            ->assertSessionHas('success', __('entities.backups.created'));
    }

    public function test_si_falla_lo_dice(): void
    {
        $this->mock(BackupService::class, fn(MockInterface $mock) => $mock->shouldReceive('run')->once()->andReturn(false));

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('panel.backoffice.backups.store'))
            ->assertSessionHas('error', __('entities.backups.failed'));
    }

    public function test_un_editor_no_puede_lanzarla(): void
    {
        $this->mock(BackupService::class, fn(MockInterface $mock) => $mock->shouldNotReceive('run'));

        $this->actingAs(User::factory()->editor()->create())
            ->post(route('panel.backoffice.backups.store'))
            ->assertRedirect();
    }

    public function test_la_pestaña_admin_lista_las_ultimas_copias(): void
    {
        Storage::fake('local');
        $folder = config('backup.backup.name');

        foreach (['2026-12-20-01-30-00', '2026-12-21-01-30-00', '2026-12-22-01-30-00', '2026-12-23-01-30-00'] as $i => $name) {
            Storage::disk('local')->put("{$folder}/{$name}.zip", str_repeat('x', 10 * ($i + 1)));
        }

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('panel.backoffice'))
            ->assertInertia(fn($page) => $page
                ->has('backups', 3)
                ->where('backups.0.name', '2026-12-23-01-30-00.zip')
                ->where('backups.0.size', 40));
    }

    public function test_se_hace_cada_noche_tras_limpiar_las_viejas(): void
    {
        $commands = collect(app(Schedule::class)->events())->map(fn($event) => [$event->command, $event->expression]);

        $this->assertTrue($commands->contains(fn($c) => str_contains($c[0], 'backup:run') && $c[1] === '30 1 * * *'));
        $this->assertTrue($commands->contains(fn($c) => str_contains($c[0], 'backup:clean') && $c[1] === '0 1 * * *'));
    }
}
