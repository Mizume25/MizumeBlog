<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\ScheduledTask;
use App\Models\User;
use App\Models\Work;
use App\Services\HomeCurationService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Curación de la home en el backoffice: guardado manual (HomeWorkController)
 * y modo automático (ScheduleController + HomeCurationService + scheduler).
 */
class HomeCurationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->admin = User::factory()->admin()->create(['email_verified_at' => now()]);
    }

    private function homeIds(): array
    {
        return Work::onHome()->pluck('id')->all();
    }

    private function publish(Work $work, int $count, int $daysAgo = 1): void
    {
        // Un editor por post: cada editor solo puede escribir uno por obra
        Post::factory()->count($count)->forWork($work)
            ->state(fn () => ['user_id' => User::factory()->editor()])
            ->create(['publish_date' => now()->subDays($daysAgo)->toDateString()]);
    }

    public function test_guardar_deja_en_la_home_solo_las_obras_enviadas_en_su_orden(): void
    {
        [$a, $b, $c] = Work::factory()->count(3)->create();
        $c->showOnHome(0);

        $this->actingAs($this->admin)
            ->put(route('panel.backoffice.home-works.update'), ['works' => [$b->id, $a->id]])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame([$b->id, $a->id], $this->homeIds());
        $this->assertNull($c->fresh()->home_at);
    }

    public function test_guardar_una_lista_vacia_vacia_la_home(): void
    {
        Work::factory()->create()->showOnHome(0);

        $this->actingAs($this->admin)
            ->put(route('panel.backoffice.home-works.update'), ['works' => []])
            ->assertSessionHasNoErrors();

        $this->assertSame([], $this->homeIds());
    }

    public function test_en_automatico_no_se_puede_guardar_a_mano(): void
    {
        $work = Work::factory()->create();
        ScheduledTask::for(ScheduledTask::HOME_WORKS)->toggle();

        $this->actingAs($this->admin)
            ->put(route('panel.backoffice.home-works.update'), ['works' => [$work->id]])
            ->assertSessionHasErrors('works');

        $this->assertSame([], $this->homeIds());
    }

    public function test_activar_automatico_elige_las_obras_con_mas_actividad_al_momento(): void
    {
        [$quiet, $busy, $old, $empty] = Work::factory()->count(4)->create();
        $this->publish($quiet, 1);
        $this->publish($busy, 3);
        $this->publish($old, 4, daysAgo: HomeCurationService::AUTO_DAYS + 10);
        $empty->showOnHome(0);

        $this->actingAs($this->admin)
            ->put(route('panel.backoffice.schedule.home-works'))
            ->assertSessionHas('success');

        $task = ScheduledTask::for(ScheduledTask::HOME_WORKS);
        $this->assertTrue($task->booted);
        $this->assertNotNull($task->last_run_at);
        // Primero la actividad reciente; las antiguas detrás; sin publicaciones, fuera
        $this->assertSame([$busy->id, $quiet->id, $old->id], $this->homeIds());
    }

    public function test_desactivar_automatico_vuelve_a_manual_sin_tocar_la_home(): void
    {
        $work = Work::factory()->create();
        $this->publish($work, 1);

        $this->actingAs($this->admin)->put(route('panel.backoffice.schedule.home-works'));
        $this->actingAs($this->admin)->put(route('panel.backoffice.schedule.home-works'))->assertSessionHas('success');

        $this->assertFalse(ScheduledTask::isBooted(ScheduledTask::HOME_WORKS));
        $this->assertSame([$work->id], $this->homeIds());
    }

    public function test_el_scheduler_solo_la_ejecuta_mientras_esta_activada(): void
    {
        $event = collect(app(Schedule::class)->events())->firstWhere('description', 'home-works-automatic');
        $this->assertNotNull($event);

        $this->assertFalse($event->filtersPass($this->app));

        ScheduledTask::for(ScheduledTask::HOME_WORKS)->toggle();
        $this->assertTrue($event->filtersPass($this->app));
    }

    public function test_la_pestana_admin_envia_el_modo_y_solo_los_admins_pueden_cambiarlo(): void
    {
        $this->actingAs($this->admin)
            ->get(route('panel.backoffice'))
            ->assertInertia(fn ($page) => $page->where('homeSchedule.booted', false));

        $editor = User::factory()->editor()->create(['email_verified_at' => now()]);

        $this->actingAs($editor)->put(route('panel.backoffice.schedule.home-works'))->assertRedirect(route('forms.request'));
        $this->assertFalse(ScheduledTask::isBooted(ScheduledTask::HOME_WORKS));
    }
}
