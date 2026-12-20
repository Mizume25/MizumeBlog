<?php

namespace Tests\Feature;

use App\Enums\ReportReason;
use App\Enums\RevisionAction;
use App\Enums\ViolationSeverity;
use App\Enums\ViolationType;
use App\Models\BannedUser;
use App\Models\Claim;
use App\Models\Comment;
use App\Models\EntityRevision;
use App\Models\Post;
use App\Models\Report;
use App\Models\Tag;
use App\Models\User;
use App\Models\ViolationLog;
use App\Models\Work;
use App\Notifications\BannedNotification;
use App\Notifications\StrikeNotification;
use App\Services\RevisionService;
use App\Services\StrikeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Faltas automáticas: StrikeService, baneo, EnsureNotBanned y los sitios donde se registran. */
class StrikeTest extends TestCase
{
    use RefreshDatabase;

    private StrikeService $strikes;
    private User $editor;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->strikes = app(StrikeService::class);
        $this->editor = User::factory()->editor()->create();
        $this->admin = User::factory()->admin()->create();
    }

    /** $n faltas leves de un usuario (una por post: las decisiones de moderación no tienen cooldown) */
    private function lights(User $user, int $n): void
    {
        for ($i = 0; $i < $n; $i++) {
            $this->strikes->record($user, ViolationType::ReportMinor, Post::factory()->create());
        }
    }

    private function makePost(?User $owner = null): Post
    {
        return Post::factory()->ownedBy($owner ?? $this->editor)->create();
    }

    private function bans(?User $user = null): int
    {
        return BannedUser::where('email', ($user ?? $this->editor)->email)->count();
    }

    private function registration(string $email): array
    {
        return [
            'name' => 'Otra', 'email' => $email, 'password' => 'password-123-X', 'password_confirmation' => 'password-123-X',
            'birth_date' => '1990-01-01',
        ];
    }

    // --- Tipos y gravedad ---

    public function test_cada_tipo_tiene_su_gravedad(): void
    {
        $expected = [
            'light'  => ['comment_profanity', 'rate_limit', 'report_minor', 'discarded_entry'],
            'medium' => ['api_abuse', 'spam', 'copyright', 'vandalism', 'unauthorized_access'],
            'severe' => ['offensive_content'],
        ];

        foreach ($expected as $severity => $types) {
            foreach ($types as $type) {
                $this->assertSame($severity, ViolationType::from($type)->severity()->value, $type);
            }
        }

        $this->assertCount(10, ViolationType::cases());

        // Se guarda con su gravedad
        $log = $this->strikes->record($this->editor, ViolationType::Vandalism);
        $this->assertSame(ViolationSeverity::Medium, $log->fresh()->severity);
        $this->assertSame(ViolationType::Vandalism, $log->fresh()->action);
        $this->assertTrue($log->expires_at->isSameDay(now()->addMonths(3)));
    }

    public function test_un_administrador_no_recibe_faltas(): void
    {
        $this->assertNull($this->strikes->record($this->admin, ViolationType::OffensiveContent, $this->makePost()));
        $this->assertSame(0, ViolationLog::count());
    }

    // --- Cooldown y repeticiones ---

    public function test_repetir_lo_mismo_en_el_cooldown_suma_intentos_y_no_otra_falta(): void
    {
        $first = $this->strikes->record($this->editor, ViolationType::CommentProfanity, null, 2);
        $again = $this->strikes->record($this->editor, ViolationType::CommentProfanity, null, 3);

        $this->assertTrue($first->wasRecentlyCreated);
        $this->assertFalse($again->wasRecentlyCreated);
        $this->assertSame($first->id, $again->id);
        $this->assertSame(5, $again->fresh()->attempts_count);
        $this->assertSame(1, ViolationLog::count());

        // Otro tipo sí es otra falta; pasado el cooldown, también
        $this->strikes->record($this->editor, ViolationType::RateLimit);
        $this->travel(11)->minutes();
        $this->strikes->record($this->editor, ViolationType::CommentProfanity);
        $this->assertSame(3, ViolationLog::count());
    }

    public function test_dos_decisiones_sobre_el_mismo_post_son_una_falta(): void
    {
        $post = $this->makePost();

        $first = $this->strikes->record($this->editor, ViolationType::Spam, $post);
        $again = $this->strikes->record($this->editor, ViolationType::Spam, $post);
        $this->assertSame($first->id, $again->id);
        $this->assertFalse($again->wasRecentlyCreated);

        // Otro post o otro tipo: otra falta, sin esperar al cooldown
        $this->strikes->record($this->editor, ViolationType::Spam, $this->makePost());
        $this->strikes->record($this->editor, ViolationType::OffensiveContent, $post);
        $this->assertSame(3, ViolationLog::count());
    }

    // --- Baneos ---

    public function test_diez_leves_banean_siete_dias_y_al_acabar_hacen_falta_otras_diez(): void
    {
        Notification::fake();

        $this->lights($this->editor, 9);
        $this->assertSame(0, $this->bans());

        $this->lights($this->editor, 1);
        $ban = BannedUser::sole();
        $this->assertSame($this->editor->email, $ban->email);
        $this->assertNull($ban->banned_by);
        $this->assertNull($ban->ip_address);
        $this->assertTrue($ban->expires_at->isSameDay(now()->addDays(7)));
        $this->assertTrue(BannedUser::isBanned($this->editor->email));

        // Las leves no mandan correo; el baneo sí
        Notification::assertSentToTimes($this->editor, BannedNotification::class, 1);
        Notification::assertNotSentTo($this->editor, StrikeNotification::class);

        // Acaba el baneo: la siguiente leve no vuelve a banear
        $this->travel(8)->days();
        $this->assertFalse(BannedUser::isBanned($this->editor->email));
        $this->lights($this->editor, 1);
        $this->assertSame(1, $this->bans());
        $this->assertSame(1, $this->strikes->count($this->editor, ViolationSeverity::Light));

        // Con diez nuevas, sí
        $this->lights($this->editor, 9);
        $this->assertSame(2, $this->bans());
    }

    public function test_cinco_medias_banean_para_siempre_y_avisan_de_cada_una(): void
    {
        Notification::fake();

        foreach (range(1, 4) as $i) {
            $this->strikes->record($this->editor, ViolationType::Spam, $this->makePost());
        }
        $this->assertSame(0, $this->bans());
        Notification::assertSentToTimes($this->editor, StrikeNotification::class, 4);

        $this->strikes->record($this->editor, ViolationType::Spam, $this->makePost());

        $this->assertNull(BannedUser::sole()->expires_at);
        $this->assertTrue(BannedUser::sole()->isPermanent());
        // Con baneo solo se envía el del baneo
        Notification::assertSentToTimes($this->editor, StrikeNotification::class, 4);
        Notification::assertSentToTimes($this->editor, BannedNotification::class, 1);

        // Una sexta no crea otro
        $this->strikes->record($this->editor, ViolationType::Spam, $this->makePost());
        $this->assertSame(1, $this->bans());
    }

    public function test_dos_severas_banean_para_siempre(): void
    {
        $this->strikes->record($this->editor, ViolationType::OffensiveContent, $this->makePost());
        $this->assertSame(0, $this->bans());

        $this->strikes->record($this->editor, ViolationType::OffensiveContent, $this->makePost());
        $this->assertTrue(BannedUser::sole()->isPermanent());
    }

    public function test_el_permanente_manda_sobre_un_temporal_activo(): void
    {
        BannedUser::factory()->forUser($this->editor)->automatic()->temporary(5)->create();

        $this->strikes->record($this->editor, ViolationType::OffensiveContent, $this->makePost());
        $this->strikes->record($this->editor, ViolationType::OffensiveContent, $this->makePost());

        $this->assertSame(2, $this->bans());
        $this->assertTrue(BannedUser::activeFor($this->editor->email)->isPermanent());
    }

    public function test_las_faltas_caducadas_no_cuentan(): void
    {
        ViolationLog::factory()->count(4)->ofType(ViolationType::Spam)->expired()->create(['user_id' => $this->editor->id]);
        ViolationLog::factory()->count(9)->ofType(ViolationType::ReportMinor)->expired()->create(['user_id' => $this->editor->id]);

        $this->lights($this->editor, 1);
        $this->strikes->record($this->editor, ViolationType::Spam, $this->makePost());

        $this->assertSame(0, $this->bans());
        $this->assertSame(1, $this->strikes->count($this->editor, ViolationSeverity::Medium));

        $this->travel(4)->months();
        $this->assertSame(0, $this->strikes->count($this->editor, ViolationSeverity::Medium));
    }

    // --- Aplicar el baneo ---

    public function test_un_baneado_es_expulsado_en_la_siguiente_peticion(): void
    {
        BannedUser::factory()->forUser($this->editor)->automatic()->temporary(3)->create();

        $this->actingAs($this->editor)->get(route('main'))->assertRedirect(route('banned'));
        $this->assertGuest();

        $this->get(route('banned'))->assertOk()->assertInertia(fn(Assert $page) => $page
            ->component('auth/banned')
            ->where('ban.permanent', false)
            ->whereNot('ban.until', null)
            ->where('contact', config('mail.claims')));

        // Sin datos de baneo, no hay nada que enseñar
        $this->flushSession();
        $this->get(route('banned'))->assertRedirect(route('main'));
    }

    public function test_un_permanente_y_una_peticion_json(): void
    {
        BannedUser::factory()->forUser($this->editor)->automatic()->create();

        $this->actingAs($this->editor)->getJson(route('main'))->assertForbidden()->assertJsonStructure(['message']);
        $this->assertGuest();

        $this->actingAs($this->editor)->get(route('main'));
        $this->get(route('banned'))->assertInertia(fn(Assert $page) => $page->where('ban.permanent', true)->where('ban.until', null));
    }

    public function test_un_baneado_no_entra_con_su_contrasena_ni_se_registra(): void
    {
        BannedUser::factory()->forUser($this->editor)->automatic()->create();

        $this->post(route('login'), ['email' => $this->editor->email, 'password' => 'password']);
        $this->get(route('main'))->assertRedirect(route('banned'));
        $this->assertGuest();

        $this->post(route('register'), $this->registration($this->editor->email))->assertSessionHasErrors('email');
        $this->assertSame(1, User::where('email', $this->editor->email)->count());

        // Un correo baneado sin cuenta (la borró) tampoco
        BannedUser::factory()->automatic()->create(['email' => 'fuera@example.com']);
        $this->post(route('register'), $this->registration('fuera@example.com'))->assertSessionHasErrors('email');
        $this->assertNull(User::firstWhere('email', 'fuera@example.com'));
    }

    public function test_el_alta_con_google_de_un_correo_baneado_se_rechaza(): void
    {
        BannedUser::factory()->automatic()->create(['email' => 'nuevo@example.com']);

        $this->withSession(['google_signup' => ['google_id' => '1', 'name' => 'Nuevo', 'email' => 'nuevo@example.com', 'avatar' => null]])
            ->post(route('birth-date.store'), ['birth_date' => '1990-01-01'])
            ->assertRedirect(route('login'));

        $this->assertNull(User::firstWhere('email', 'nuevo@example.com'));
    }

    public function test_un_baneo_caducado_entra(): void
    {
        BannedUser::factory()->forUser($this->editor)->automatic()->expired()->create();

        $this->actingAs($this->editor)->get(route('main'))->assertOk();
        $this->assertAuthenticatedAs($this->editor);
        $this->assertFalse(BannedUser::isBanned($this->editor->email));
    }

    // --- Peticiones bloqueadas ---

    public function test_los_excesos_de_peticiones_solo_son_falta_al_acumularse(): void
    {
        Route::middleware(['web', 'auth', 'throttle:comments'])->post('/_strike/comments', fn() => 'ok');
        Route::middleware(['web', 'auth'])->post('/_strike/plain', fn() => 'ok');

        $this->actingAs($this->editor);

        foreach (range(1, 10) as $i) {
            $this->post('/_strike/comments')->assertOk();
        }
        // Cuatro bloqueos: aún nada
        foreach (range(1, 4) as $i) {
            $this->post('/_strike/comments')->assertStatus(429);
        }
        $this->assertSame(0, ViolationLog::count());

        $this->post('/_strike/comments')->assertStatus(429);
        $log = ViolationLog::sole();
        $this->assertSame(ViolationType::RateLimit, $log->action);
        $this->assertSame(5, $log->attempts_count);

        // Una ruta sin límite, nada
        $this->post('/_strike/plain')->assertOk();
        $this->assertSame(1, ViolationLog::count());
    }

    public function test_el_abuso_de_la_api_manda_sobre_el_resto_de_limites(): void
    {
        Route::middleware(['web', 'auth', 'throttle:comments', 'throttle:external-api'])->post('/_strike/api', fn() => 'ok');

        $this->actingAs($this->editor);

        foreach (range(1, 15) as $i) {
            $this->post('/_strike/api');
        }

        $this->assertSame(ViolationType::ApiAbuse, ViolationLog::sole()->action);
    }

    public function test_los_accesos_sin_permiso_cuentan_con_su_tolerancia(): void
    {
        $comment = Comment::create(['description' => 'Ajeno', 'post_id' => $this->makePost()->id, 'user_id' => User::factory()->create()->id]);

        $this->actingAs($this->editor);
        $this->put(route('comments.update', $comment), ['body' => 'Mío'])->assertForbidden();
        $this->put(route('comments.update', $comment), ['body' => 'Mío'])->assertForbidden();
        $this->assertSame(0, ViolationLog::count());

        $this->put(route('comments.update', $comment), ['body' => 'Mío'])->assertForbidden();
        $log = ViolationLog::sole();
        $this->assertSame(ViolationType::UnauthorizedAccess, $log->action);
        $this->assertSame(ViolationSeverity::Medium, $log->severity);
    }

    public function test_un_403_con_get_no_cuenta(): void
    {
        Gate::define('strike-nope', fn() => false);
        Route::middleware(['web', 'auth'])->get('/_strike/nope', fn() => Gate::authorize('strike-nope'));

        $this->actingAs($this->editor);
        foreach (range(1, 5) as $i) {
            $this->get('/_strike/nope')->assertForbidden();
        }

        $this->assertSame(0, ViolationLog::count());
    }

    // --- Dónde se registran ---

    public function test_el_aviso_del_comentario_dice_cuantas_faltas_lleva(): void
    {
        $post = $this->makePost();
        $send = fn(User $user) => $this->actingAs($user)->from('/')->post(route('comments.store'), ['body' => 'vaya mierda', 'post_id' => $post->id]);

        $send($this->editor)->assertSessionHasErrors('body');
        $this->assertStringContainsString('Falta leve: llevas 1 de 10.', session('errors')->first('body'));

        // Dentro del cooldown no es otra falta, pero se dice cuántas lleva
        $send($this->editor);
        $this->assertSame(1, ViolationLog::count());
        $this->assertSame(2, ViolationLog::first()->attempts_count);
        $this->assertStringContainsString('llevas 1 de 10', session('errors')->first('body'));

        // Un administrador no ve esa parte ni recibe falta
        $send($this->admin);
        $this->assertStringNotContainsString('llevas', session('errors')->first('body'));
        $this->assertSame(1, ViolationLog::count());
    }

    public function test_un_reporte_fundado_da_falta_al_dueno_de_cada_post(): void
    {
        Notification::fake();
        $other = User::factory()->editor()->create();
        $trashed = $this->makePost();
        $trashed->delete();
        $posts = [$this->makePost(), $trashed, $this->makePost($this->admin), $this->makePost($other)];

        $report = Report::factory()->create(['reason' => ReportReason::Offensive]);
        $report->posts()->attach(array_map(fn(Post $p) => $p->id, $posts));

        $this->actingAs($this->admin)->put(route('panel.backoffice.reports.resolve', $report), ['notes' => 'Fundado'])->assertSessionHas('success');

        $this->assertSame(2, ViolationLog::where('user_id', $this->editor->id)->where('action', 'offensive_content')->count());
        $this->assertSame(1, ViolationLog::where('user_id', $other->id)->count());
        $this->assertSame(0, ViolationLog::where('user_id', $this->admin->id)->count());
        $this->assertSame(ViolationSeverity::Severe, ViolationLog::first()->severity);

        // Cerrado una vez: un segundo cierre no repite nada
        $this->put(route('panel.backoffice.reports.resolve', $report), ['notes' => 'Otra vez'])->assertSessionHas('error');
        $this->assertSame(3, ViolationLog::count());
    }

    public function test_cada_motivo_de_reporte_da_su_tipo_y_uno_rechazado_nada(): void
    {
        $this->actingAs($this->admin);

        foreach ([[ReportReason::Spam, 'spam'], [ReportReason::Spoiler, 'report_minor'], [ReportReason::Other, 'report_minor']] as [$reason, $type]) {
            $post = $this->makePost();
            $report = Report::factory()->forPost($post)->create(['reason' => $reason]);
            $this->put(route('panel.backoffice.reports.resolve', $report), ['notes' => null]);
            $this->assertSame($type, ViolationLog::where('post_id', $post->id)->sole()->action->value);
        }

        $post = $this->makePost();
        $report = Report::factory()->forPost($post)->create(['reason' => ReportReason::Spam]);
        $this->put(route('panel.backoffice.reports.reject', $report), ['notes' => 'No']);
        $this->assertSame(0, ViolationLog::where('post_id', $post->id)->count());
    }

    public function test_una_reclamacion_aceptada_da_copyright_al_dueno_de_los_posts(): void
    {
        $post = $this->makePost();
        $claim = Claim::factory()->underReview()->create(['target' => 'post']);
        $claim->posts()->attach($post);

        $this->actingAs($this->admin)->put(route('panel.backoffice.claims.approve', $claim), ['notes' => 'Es suyo'])->assertSessionHas('success');

        $log = ViolationLog::sole();
        $this->assertSame(ViolationType::Copyright, $log->action);
        $this->assertSame($this->editor->id, $log->user_id);
        $this->assertSame($post->id, $log->post_id);

        // Rechazada, nada
        $rejected = Claim::factory()->underReview()->create(['target' => 'post']);
        $rejected->posts()->attach($this->makePost());
        $this->put(route('panel.backoffice.claims.reject', $rejected), ['notes' => 'No']);
        $this->assertSame(1, ViolationLog::count());
    }

    public function test_restaurar_un_borrado_da_vandalismo_a_quien_lo_borro(): void
    {
        $work = EntityRevision::withoutRecording(fn() => Work::factory()->verified()->create());
        $this->actingAs($this->editor);
        app(RevisionService::class)->record($work, RevisionAction::Delete, fn(Work $w) => $w->delete());
        $ticket = EntityRevision::sole();

        $this->actingAs($this->admin)->put(route('panel.backoffice.tickets.restore', $ticket))->assertSessionHas('success');

        $log = ViolationLog::sole();
        $this->assertSame(ViolationType::Vandalism, $log->action);
        $this->assertSame($this->editor->id, $log->user_id);

        // Restaurar de nuevo falla y no suma
        $this->put(route('panel.backoffice.tickets.restore', $ticket))->assertSessionHas('error');
        $this->assertSame(1, ViolationLog::count());
    }

    private function newTag(): Tag
    {
        return app(RevisionService::class)->record(new Tag, RevisionAction::Create, fn(Tag $t) => $t->fill([
            'name' => ['es' => 'Etiqueta ' . fake()->unique()->word()],
        ])->save());
    }

    public function test_descartar_una_ficha_sin_aprobar_da_falta_a_su_creador(): void
    {
        // La crea un editor y su ticket sigue pendiente
        $this->actingAs($this->editor);
        $work = $this->newTag();

        $this->actingAs($this->admin)->delete(route('panel.tags.destroy', $work));
        $this->assertSoftDeleted($work);

        $log = ViolationLog::sole();
        $this->assertSame(ViolationType::DiscardedEntry, $log->action);
        $this->assertSame($this->editor->id, $log->user_id);
    }

    public function test_borrar_la_propia_ficha_o_una_aprobada_no_da_falta(): void
    {
        $service = app(RevisionService::class);

        // Su creador la borra
        $this->actingAs($this->editor);
        $service->record($this->newTag(), RevisionAction::Delete, fn(Tag $w) => $w->delete());

        // Aprobada por un administrador antes de borrarla
        $approved = $this->newTag();
        $service->approve(EntityRevision::pending()->where('revisable_id', $approved->id)->sole(), $this->admin);
        $this->actingAs($this->admin);
        $service->record($approved, RevisionAction::Delete, fn(Tag $w) => $w->delete());

        $this->assertSame(0, ViolationLog::count());
    }

    // --- Levantar, ver y borrar ---

    public function test_el_admin_levanta_el_baneo_y_las_faltas_caducan(): void
    {
        $this->strikes->record($this->editor, ViolationType::OffensiveContent, $this->makePost());
        $this->strikes->record($this->editor, ViolationType::OffensiveContent, $this->makePost());
        $this->assertTrue(BannedUser::isBanned($this->editor->email));

        $this->actingAs($this->admin)
            ->put(route('panel.backoffice.users.update', $this->editor), ['role' => 'editor', 'featured_quota' => 0, 'unban' => true])
            ->assertSessionHasNoErrors();

        $this->assertFalse(BannedUser::isBanned($this->editor->email));
        $this->assertSame(0, ViolationLog::forUser($this->editor)->active()->count());
        $this->assertSame(2, ViolationLog::count());

        // Sin unban, no se toca nada
        $this->strikes->record($this->editor, ViolationType::Vandalism);
        $this->put(route('panel.backoffice.users.update', $this->editor), ['role' => 'editor', 'featured_quota' => 0])->assertSessionHasNoErrors();
        $this->assertSame(1, ViolationLog::forUser($this->editor)->active()->count());
    }

    public function test_el_backoffice_cuenta_solo_baneos_y_faltas_activas(): void
    {
        BannedUser::factory()->forUser($this->editor)->automatic()->expired()->create();
        $this->strikes->record($this->editor, ViolationType::Vandalism);
        $this->lights($this->editor, 2);
        ViolationLog::factory()->ofType(ViolationType::Spam)->expired()->create(['user_id' => $this->editor->id]);

        $row = fn() => collect($this->actingAs($this->admin)->get(route('panel.backoffice'))->assertOk()->viewData('page')['props']['users']['data'])
            ->firstWhere('id', $this->editor->id);

        $this->assertFalse($row()['banned']);
        $this->assertSame(['light' => 2, 'medium' => 1, 'severe' => 0], $row()['strikes']);

        BannedUser::factory()->forUser($this->editor)->automatic()->create();
        $this->assertTrue($row()['banned']);
    }

    public function test_la_pagina_de_faltas_solo_ensena_las_propias(): void
    {
        $post = $this->makePost();
        $this->strikes->record($this->editor, ViolationType::Spam, $post);
        $this->lights($this->editor, 2);
        $this->strikes->record(User::factory()->create(), ViolationType::Vandalism);
        ViolationLog::factory()->ofType(ViolationType::Spam)->expired()->create(['user_id' => $this->editor->id]);

        $this->get(route('strikes.index'))->assertRedirect(route('login'));

        $this->actingAs($this->editor)->get(route('strikes.index'))->assertOk()->assertInertia(fn(Assert $page) => $page
            ->component('settings/strikes')
            ->where('counts', ['light' => 2, 'medium' => 1, 'severe' => 0])
            ->where('limits', ['light' => 10, 'medium' => 5, 'severe' => 2])
            ->where('banDays', 7)
            ->where('months', 3)
            ->has('strikes', 3)
            ->where('strikes.2.type', 'spam')
            ->where('strikes.2.severity', 'medium')
            ->where('strikes.2.post.title', $post->title)
            ->where('strikes.2.attempts', 1)
            ->where('strikes.2.created_at', now()->format('Y-m-d'))
            ->where('strikes.2.expires_at', now()->addMonths(3)->format('Y-m-d')));
    }

    public function test_los_correos_se_escriben_en_los_dos_idiomas(): void
    {
        $log = ViolationLog::factory()->ofType(ViolationType::Spam)->create(['user_id' => $this->editor->id]);
        $temporary = BannedUser::factory()->forUser($this->editor)->automatic()->temporary()->create();
        $permanent = BannedUser::factory()->automatic()->create();

        foreach (['es', 'en'] as $locale) {
            app()->setLocale($locale);

            foreach ([new StrikeNotification($log, 3), new BannedNotification($temporary), new BannedNotification($permanent)] as $notification) {
                $mail = $notification->toMail($this->editor);
                $text = $mail->subject . ' ' . implode(' ', [...$mail->introLines, $mail->greeting]);

                $this->assertStringNotContainsString('strikes.', $text);
                $this->assertStringContainsString(config('mail.claims'), $text);
            }
        }
    }

    public function test_borrar_la_cuenta_se_lleva_sus_comentarios(): void
    {
        $post = $this->makePost();
        $user = User::factory()->create();
        $comment = Comment::create(['description' => 'Hola', 'post_id' => $post->id, 'user_id' => $user->id]);
        Comment::create(['description' => 'Respuesta', 'post_id' => $post->id, 'user_id' => $post->user_id, 'parent_id' => $comment->id]);
        Comment::create(['description' => 'Otro', 'post_id' => $post->id, 'user_id' => $post->user_id]);

        $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');

        $this->assertNull($user->fresh());
        $this->assertSame(['Otro'], Comment::pluck('description')->all());

        // Con publicaciones no se borra, y la sesión sigue abierta
        $this->actingAs($post->user)->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasErrors('password');
        $this->assertNotNull($post->user->fresh());
        $this->assertAuthenticatedAs($post->user);
    }

    public function test_borrar_la_cuenta_con_faltas(): void
    {
        // Sin posts propios (esos impiden borrar la cuenta desde antes): la falta es por un post ajeno
        $user = User::factory()->create();
        $this->strikes->record($user, ViolationType::Spam, $this->makePost());
        $this->assertSame(1, ViolationLog::count());

        $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');

        $this->assertNull($user->fresh());
        $this->assertSame(0, ViolationLog::count());
    }

    public function test_al_borrar_un_post_su_falta_se_conserva_sin_post(): void
    {
        $post = $this->makePost();
        $this->strikes->record($this->editor, ViolationType::Spam, $post);

        $post->forceDelete();

        $this->assertNull(ViolationLog::sole()->post_id);
    }

    public function test_la_limpieza_solo_borra_las_caducadas_hace_mas_de_un_ano(): void
    {
        $old = ViolationLog::factory()->withoutPost()->create(['user_id' => $this->editor->id, 'expires_at' => now()->subMonths(13)]);
        $recent = ViolationLog::factory()->withoutPost()->create(['user_id' => $this->editor->id, 'expires_at' => now()->subMonths(11)]);
        $active = ViolationLog::factory()->withoutPost()->create(['user_id' => $this->editor->id]);

        $this->artisan('model:prune', ['--model' => [ViolationLog::class]])->assertSuccessful();

        $this->assertNull($old->fresh());
        $this->assertNotNull($recent->fresh());
        $this->assertNotNull($active->fresh());
    }
}
