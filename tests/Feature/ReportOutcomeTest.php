<?php

namespace Tests\Feature;

use App\Enums\PostHiddenReason;
use App\Enums\ReportReason;
use App\Enums\ViolationType;
use App\Models\BannedUser;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use App\Models\ViolationLog;
use App\Models\Work;
use App\Notifications\BannedNotification;
use App\Notifications\KeepsPostsAnnouncementNotification;
use App\Notifications\ReportIgnoredNotification;
use App\Notifications\ReportResolvedNotification;
use App\Notifications\StrikeNotification;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Resultado de los reportes, el plazo del autor y el aviso único a los editores. */
class ReportOutcomeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $editor;
    private Post $post;
    private Report $report;

    protected function setUp(): void
    {
        parent::setUp();

        config(['inertia.ssr.enabled' => false]);
        Notification::fake();

        $this->admin = User::factory()->admin()->create();
        $this->editor = User::factory()->editor()->create(['locale' => 'en']);
        $this->post = $this->makePost();
        $this->report = $this->makeReport($this->post);
    }

    private function makePost(?User $owner = null): Post
    {
        return Post::factory()->forWork(Work::factory()->create())->ownedBy($owner ?? $this->editor)
            ->create(['publish_date' => now()->subDay()->toDateString()]);
    }

    private function makeReport(Post $post, ReportReason $reason = ReportReason::Spoiler): Report
    {
        return Report::factory()->forPost($post)->create(['reason' => $reason, 'message' => 'secreto del denunciante']);
    }

    private function resolve(?string $outcome = 'author_action', ?string $message = 'Marca el spoiler', ?Report $report = null)
    {
        return $this->actingAs($this->admin)->put(route('panel.backoffice.reports.resolve', $report ?? $this->report), [
            'notes' => 'nota interna', 'outcome' => $outcome, 'author_message' => $message,
        ]);
    }

    private function ignored(): int
    {
        return ViolationLog::where('action', ViolationType::ReportIgnored)->count();
    }

    public function test_resultado_y_mensaje_obligatorios_segun_el_caso(): void
    {
        $this->resolve(null)->assertSessionHasErrors('outcome');
        $this->resolve('author_action', null)->assertSessionHasErrors('author_message');
        $this->resolve('withdrawn', '  ')->assertSessionHasErrors('author_message');
        $this->resolve('corrected', str_repeat('a', 2001))->assertSessionHasErrors('author_message');
        $this->resolve('corrected', null)->assertSessionHasNoErrors();
    }

    public function test_un_solo_correo_en_el_idioma_del_autor_sin_notas_ni_denunciante(): void
    {
        $this->resolve()->assertSessionHas('success');

        $this->assertSame(now()->addDays(7)->toDateString(), $this->report->fresh()->author_due_at->toDateString());
        Notification::assertCount(1);
        Notification::assertSentTo($this->editor, ReportResolvedNotification::class, function ($mail, $channels) {
            app()->setLocale($mail->locale);
            $message = $mail->toMail($this->editor);
            $text = implode("\n", [$message->subject, ...$message->introLines, ...$message->outroLines]);

            return $mail->locale === 'en'
                && str_contains($text, 'Marca el spoiler')
                && str_contains($text, __('strikes.types.report_minor'))
                && str_contains($text, now()->addDays(7)->format('d/m/Y'))
                && ! str_contains($text, 'entities.')
                && ! str_contains($text, 'nota interna')
                && ! str_contains($text, 'secreto del denunciante');
        });
        Notification::assertNotSentTo($this->editor, StrikeNotification::class);
    }

    public function test_rechazar_no_avisa(): void
    {
        $this->actingAs($this->admin)->put(route('panel.backoffice.reports.reject', $this->report), ['notes' => 'no procede']);

        Notification::assertNothingSent();
        $this->assertNull($this->report->fresh()->outcome);
    }

    public function test_retirado_oculta_el_post_y_sin_falta_nueva_el_correo_sale_igual(): void
    {
        ViolationLog::factory()->ofType(ViolationType::ReportMinor)->create(['user_id' => $this->editor->id, 'post_id' => $this->post->id]);

        $this->resolve('withdrawn');

        $this->assertSame(PostHiddenReason::Moderation, $this->post->fresh()->hidden_reason);
        Notification::assertSentTo($this->editor, ReportResolvedNotification::class, fn($mail) => $mail->strike === null);
    }

    public function test_si_banea_solo_sale_el_correo_del_baneo(): void
    {
        $other = $this->makePost();
        app(\App\Services\StrikeService::class)->record($this->editor, ViolationType::OffensiveContent, $other);
        Notification::fake();

        $this->resolve('corrected', null, $this->makeReport($this->post, ReportReason::Offensive))->assertSessionHasNoErrors();

        Notification::assertCount(1);
        Notification::assertSentTo($this->editor, BannedNotification::class);
    }

    public function test_un_post_en_la_papelera_de_un_baneado_o_de_un_admin_no_falla(): void
    {
        $this->post->delete();
        BannedUser::factory()->forUser($this->editor)->create();
        $this->resolve('corrected', null)->assertSessionHas('success');

        $own = $this->makeReport($this->makePost($this->admin));
        $this->resolve('corrected', null, $own)->assertSessionHas('success');
        Notification::assertSentTo($this->admin, ReportResolvedNotification::class, fn($mail) => $mail->strike === null);
    }

    public function test_pasado_el_plazo_hay_una_sola_falta_aunque_caduque(): void
    {
        $this->resolve();

        $this->travel(6)->days();
        app(ReportService::class)->penalizeIgnored();
        $this->assertSame(0, $this->ignored());

        $this->travel(2)->days();
        app(ReportService::class)->penalizeIgnored();
        app(ReportService::class)->penalizeIgnored();
        $this->assertSame(1, $this->ignored());
        Notification::assertSentToTimes($this->editor, ReportIgnoredNotification::class, 1);

        $this->travel(4)->months();
        app(ReportService::class)->penalizeIgnored();
        $this->assertSame(1, $this->ignored());
    }

    public function test_dos_reportes_del_mismo_post_son_dos_faltas(): void
    {
        $second = $this->makeReport($this->post);
        $this->resolve();
        $this->resolve('author_action', 'Y esto', $second);

        $this->travel(8)->days();
        app(ReportService::class)->penalizeIgnored();

        $this->assertSame(2, $this->ignored());
    }

    public function test_no_hay_falta_si_aviso_o_el_post_ya_no_esta(): void
    {
        $retired = $this->makeReport($hidden = $this->makePost());
        $trashed = $this->makeReport($bin = $this->makePost());
        $former = User::factory()->editor()->create();
        $left = $this->makeReport($this->makePost($former));
        foreach ([$this->report, $retired, $trashed, $left] as $report) {
            $this->resolve('author_action', 'Corrige', $report);
        }

        $this->actingAs($this->editor)->put(route('panel.workshop.reports.done', $this->report))->assertSessionHas('success');
        $hidden->hide(PostHiddenReason::Moderation);
        $bin->delete();
        $former->forceFill(['role' => 'user'])->save();

        $this->travel(8)->days();
        app(ReportService::class)->penalizeIgnored();

        $this->assertSame(0, $this->ignored());
    }

    public function test_solo_el_dueno_avisa_y_solo_si_esta_pendiente(): void
    {
        $this->actingAs($this->editor)->put(route('panel.workshop.reports.done', $this->report))->assertSessionHas('error');

        $this->resolve();
        $this->actingAs(User::factory()->editor()->create())
            ->put(route('panel.workshop.reports.done', $this->report))->assertForbidden();

        // Fuera de plazo sigue valiendo, sin quitar la falta
        $this->travel(8)->days();
        app(ReportService::class)->penalizeIgnored();
        $this->actingAs($this->editor)->put(route('panel.workshop.reports.done', $this->report))->assertSessionHas('success');
        $this->assertNotNull($this->report->fresh()->author_done_at);
        $this->assertSame(1, $this->ignored());
    }

    public function test_props_del_taller_y_del_backoffice(): void
    {
        $this->resolve();
        $due = now()->addDays(7)->format('Y-m-d');

        $this->actingAs($this->editor)->get(route('panel.workshop.reports'))->assertInertia(fn(Assert $page) => $page
            ->where('paginated.data.0.outcome', 'author_action')
            ->where('paginated.data.0.author_message', 'Marca el spoiler')
            ->where('paginated.data.0.author_due_at', $due)
            ->where('paginated.data.0.author_done_at', null)
            ->where('paginated.data.0.can_mark_done', true)
            ->has('paginated.data.0.post.view_url')
            ->missing('paginated.data.0.resolution_notes'));

        $this->makeReport($this->makePost());
        $this->actingAs($this->admin)->get(route('panel.backoffice.reports', ['awaiting' => 1]))->assertInertia(fn(Assert $page) => $page
            ->has('paginated.data', 1)
            ->where('paginated.data.0.overdue', false)
            ->where('paginated.data.0.author_due_at', $due));
    }

    public function test_el_aviso_a_los_editores_sale_una_sola_vez(): void
    {
        $this->artisan('editors:announce-keeps-posts', ['--dry-run' => true])->assertSuccessful();
        Notification::assertNothingSent();

        $this->artisan('editors:announce-keeps-posts')->assertSuccessful();
        $this->artisan('editors:announce-keeps-posts')->assertSuccessful();

        Notification::assertSentToTimes($this->editor, KeepsPostsAnnouncementNotification::class, 1);
        Notification::assertNotSentTo($this->admin, KeepsPostsAnnouncementNotification::class);
    }

    public function test_no_se_da_plazo_a_quien_no_puede_corregir(): void
    {
        $this->editor->forceFill(['role' => \App\Enums\UserRole::User])->save();
        $this->resolve()->assertSessionHasErrors('outcome');

        $this->editor->forceFill(['role' => \App\Enums\UserRole::Editor])->save();
        $ban = BannedUser::create(['email' => $this->editor->email, 'reason' => 'x', 'expires_at' => now()->addDays(30)]);
        $this->resolve()->assertSessionHasErrors('outcome');
        $ban->delete();

        $this->post->hide(PostHiddenReason::Moderation);
        $this->resolve()->assertSessionHasErrors('outcome');
        Notification::assertNothingSent();

        $this->resolve('withdrawn')->assertSessionHasNoErrors();
    }

    public function test_cada_resultado_manda_un_solo_correo_en_su_idioma(): void
    {
        foreach (['corrected', 'withdrawn'] as $outcome) {
            Notification::fake();
            $this->resolve($outcome, 'Aviso', $this->makeReport($this->makePost()))->assertSessionHasNoErrors();

            Notification::assertCount(1);
            Notification::assertSentTo($this->editor, ReportResolvedNotification::class,
                fn($mail) => $mail->locale === 'en' && $mail->strike !== null);
        }
    }
}
