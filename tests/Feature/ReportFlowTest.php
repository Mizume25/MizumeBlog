<?php

namespace Tests\Feature;

use App\Enums\ClaimStatus;
use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Models\Claim;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Reportes de moderación (works.posts.reports / panel.backoffice.reports) y borrado de imágenes
 * reclamadas o reportadas (MediaPolicy + Media::snapshot).
 */
class ReportFlowTest extends TestCase
{
    use RefreshDatabase;

    private Post $post;
    private User $reader;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->post = Post::factory()->create(['publish_date' => now()->subDay()->toDateString()]);
        $this->reader = User::factory()->create(['email_verified_at' => now()]);
    }

    private function storeUrl(): string
    {
        return route('works.posts.reports.store', [$this->post->work, $this->post]);
    }

    private function payload(array $overrides = []): array
    {
        return [
            'reason'  => ReportReason::Spoiler->value,
            'message' => 'Cuenta el final en la sección 3 sin avisar.',
            'media'   => [],
            ...$overrides,
        ];
    }

    private function tabState(?User $user): string
    {
        $request = $user ? $this->actingAs($user) : $this;

        return $request->get(route('works.posts.reports', [$this->post->work, $this->post]))
            ->assertOk()
            ->viewData('page')['props']['reportForm']['state'];
    }

    // --- Formulario del post ---

    public function test_tab_state_depends_on_who_looks(): void
    {
        $this->assertSame('guest', $this->tabState(null));
        $this->assertSame('unverified', $this->tabState(User::factory()->unverified()->create()));
        $this->assertSame('own', $this->tabState($this->post->user));
        $this->assertSame('open', $this->tabState($this->reader));
    }

    public function test_verified_user_reports_a_post(): void
    {
        $image = $this->post->addMedia(UploadedFile::fake()->image('a.jpg'))->toMediaCollection('gallery');

        $this->actingAs($this->reader)
            ->post($this->storeUrl(), $this->payload(['media' => [$image->id]]))
            ->assertSessionHas('success');

        $report = Report::sole();
        $this->assertSame($this->reader->id, $report->user_id);
        $this->assertSame(ReportReason::Spoiler, $report->reason);
        $this->assertSame(ReportStatus::Pending, $report->status);
        $this->assertTrue($report->posts->contains($this->post));
        $this->assertSame([$image->id], $report->media->pluck('id')->all());

        // Ya tiene uno abierto: la pestaña lo dice y no se puede repetir
        $this->assertSame('reported', $this->tabState($this->reader));
        $this->actingAs($this->reader)->post($this->storeUrl(), $this->payload())->assertSessionHasErrors('reason');
    }

    public function test_guests_unverified_users_and_the_author_cannot_report(): void
    {
        $this->post($this->storeUrl(), $this->payload())->assertRedirect(route('login'));

        $this->actingAs(User::factory()->unverified()->create())
            ->post($this->storeUrl(), $this->payload())
            ->assertRedirect(route('verification.notice'));

        $this->actingAs($this->post->user)->post($this->storeUrl(), $this->payload())->assertForbidden();

        $this->assertSame(0, Report::count());
    }

    public function test_report_validation(): void
    {
        $other = Post::factory()->create()->addMedia(UploadedFile::fake()->image('b.jpg'))->toMediaCollection('gallery');

        $this->actingAs($this->reader)
            ->post($this->storeUrl(), $this->payload(['reason' => 'plagio', 'message' => 'corto', 'media' => [$other->id]]))
            ->assertSessionHasErrors(['reason', 'message', 'media.0']);
    }

    // --- Backoffice ---

    public function test_admin_lists_and_closes_a_report(): void
    {
        $admin = User::factory()->admin()->create();
        $report = Report::factory()->forPost($this->post)->create(['reason' => ReportReason::Offensive]);

        $this->actingAs($admin)
            ->get(route('panel.backoffice.reports', ['reason' => 'offensive']))
            ->assertOk()
            ->assertInertia(fn($page) => $page->component('panel/backoffice/reports')->has('paginated.data', 1));

        $this->actingAs($admin)
            ->get(route('panel.backoffice.reports.show', $report))
            ->assertOk()
            ->assertInertia(fn($page) => $page->component('panel/backoffice/reports/show')->where('report.reviewable', true));

        // Rechazar exige notas
        $this->actingAs($admin)->put(route('panel.backoffice.reports.reject', $report), ['notes' => ''])
            ->assertSessionHasErrors('notes');

        $this->actingAs($admin)->put(route('panel.backoffice.reports.resolve', $report), ['notes' => 'Retirado el spoiler.', 'outcome' => 'corrected'])
            ->assertSessionHas('success');

        $report->refresh();
        $this->assertSame(ReportStatus::Resolved, $report->status);
        $this->assertSame($admin->id, $report->resolved_by);
        $this->assertNotNull($report->resolved_at);

        // Cerrado: no se reabre
        $this->actingAs($admin)->put(route('panel.backoffice.reports.reject', $report), ['notes' => 'x'])
            ->assertSessionHas('error');
    }

    public function test_only_admins_reach_the_backoffice_reports(): void
    {
        $this->actingAs(User::factory()->editor()->create())
            ->get(route('panel.backoffice.reports'))
            ->assertRedirect(route('forms.request'));
    }

    // --- Borrado de imágenes reclamadas / reportadas ---

    public function test_claimed_image_is_locked_while_the_claim_is_open_and_keeps_a_copy_after(): void
    {
        $admin = User::factory()->admin()->create();
        $image = $this->post->addMedia(UploadedFile::fake()->image('obra.jpg'))->toMediaCollection('gallery');

        $claim = Claim::factory()->underReview()->create();
        $claim->posts()->attach($this->post);
        $claim->media()->attach($image);

        // Abierta: es la prueba, nadie la borra
        $this->assertFalse($admin->can('delete', $image));

        $claim->approve($admin, 'Es suya: se retira.');
        $this->assertTrue($admin->can('delete', $image->fresh()));

        $this->actingAs($admin)->delete(route('panel.media.destroy', $image))->assertSessionHas('success');

        $this->assertNull($image->fresh());
        $row = DB::table('claims_media')->where('claims_id', $claim->id)->sole();
        $this->assertNull($row->media_id);
        $this->assertSame('obra', json_decode($row->snapshot, true)['name']);

        $this->actingAs($admin)
            ->get(route('panel.backoffice.claims.show', $claim))
            ->assertInertia(fn($page) => $page->has('claim.removed_media', 1)->where('claim.removed_media.0.name', 'obra')->has('claim.media', 0));
    }

    public function test_reports_do_not_lock_images_and_keep_a_copy(): void
    {
        $image = $this->post->addMedia(UploadedFile::fake()->image('ofensiva.jpg'))->toMediaCollection('gallery');
        $report = Report::factory()->forPost($this->post)->forMedia([$image])->create();

        // El autor del post puede retirarla mientras se revisa: suele ser justo la solución
        $this->assertTrue($this->post->user->can('delete', $image));

        $image->delete();

        $row = DB::table('reports_media')->where('report_id', $report->id)->sole();
        $this->assertNull($row->media_id);
        $this->assertSame('ofensiva', json_decode($row->snapshot, true)['name']);
    }

    public function test_expired_unverified_claim_does_not_lock_the_image(): void
    {
        $image = $this->post->addMedia(UploadedFile::fake()->image('c.jpg'))->toMediaCollection('gallery');

        $claim = Claim::factory()->expired()->create();
        $claim->media()->attach($image);

        $this->assertSame(ClaimStatus::PendingVerification, $claim->fresh()->status);
        $this->assertTrue(User::factory()->admin()->create()->can('delete', $image));
    }

    // --- Taller ---

    public function test_el_editor_ve_los_reportes_de_sus_posts_sin_saber_de_quien_son(): void
    {
        $editor = User::factory()->editor()->create();
        $this->post->forceFill(['user_id' => $editor->id])->save();
        $this->actingAs($this->reader)->post($this->storeUrl(), $this->payload())->assertSessionHasNoErrors();

        $response = $this->actingAs($editor)->get(route('panel.workshop.reports'))->assertOk();
        $props = $response->inertiaProps();

        $this->assertSame(1, $props['paginated']['total']);
        $this->assertSame(['spoiler', 'pending', $this->post->title], [$props['paginated']['data'][0]['reason'], $props['paginated']['data'][0]['status'], $props['paginated']['data'][0]['post']['title']]);
        $response->assertDontSee($this->reader->email)->assertDontSee('Cuenta el final');

        $other = $this->actingAs(User::factory()->editor()->create())->get(route('panel.workshop.reports'))->inertiaProps();
        $this->assertSame(0, $other['paginated']['total']);
    }

    public function test_el_backoffice_cuenta_las_tareas_fallidas(): void
    {
        app('queue.failer')->log('database', 'default', json_encode(['uuid' => (string) \Illuminate\Support\Str::uuid()]), new \RuntimeException('smtp'));

        $props = $this->actingAs(User::factory()->admin()->create())->get(route('panel.backoffice'))->assertOk()->inertiaProps();
        $this->assertSame(1, $props['failedJobs']);
    }
}
