<?php

namespace Tests\Feature;

use App\Enums\PostHiddenReason;
use App\Enums\UserRole;
use App\Enums\ViolationSeverity;
use App\Enums\ViolationType;
use App\Models\EditorRequest;
use App\Models\Post;
use App\Models\User;
use App\Models\Work;
use App\Notifications\ContributionsReadyNotification;
use App\Notifications\RoleChangedNotification;
use App\Notifications\StrikeNotification;
use App\Services\EditorRoleService;
use App\Services\StrikeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Ganar y perder el rol de editor (EditorRoleService) y la preferencia keeps_posts. */
class EditorRoleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $editor;
    private Post $published;
    private Post $draft;
    private Post $scheduled;

    protected function setUp(): void
    {
        parent::setUp();

        config(['inertia.ssr.enabled' => false]);
        Storage::fake('local');
        Storage::fake('public');
        Notification::fake();

        $this->admin = User::factory()->admin()->create();
        $this->editor = User::factory()->editor()->create(['featured_quota' => 3]);
        $this->published = $this->makePost(now()->subDay()->toDateString());
        $this->draft = $this->makePost(null);
        $this->scheduled = $this->makePost(now()->addWeek()->toDateString());
    }

    private function makePost(?string $date): Post
    {
        return Post::factory()->forWork(Work::factory()->create())->ownedBy($this->editor)->create(['publish_date' => $date]);
    }

    private function resign(bool $keeps)
    {
        return $this->actingAs($this->editor->fresh())->delete(route('settings.editor-role.destroy'), ['keeps_posts' => $keeps]);
    }

    private function reason(Post $post): ?PostHiddenReason
    {
        return Post::withTrashed()->findOrFail($post->id)->hidden_reason;
    }

    private function saveProfile(bool $keeps)
    {
        $user = $this->editor->fresh();

        return $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name, 'email' => $user->email, 'keeps_posts' => $keeps,
        ])->assertSessionHasNoErrors();
    }

    public function test_keeps_posts_pasa_a_true_al_ser_editor_y_un_false_no_se_pisa(): void
    {
        $user = User::factory()->create();
        $this->assertNull($user->keeps_posts);

        $user->forceFill(['role' => UserRole::Editor])->save();
        $this->assertTrue($user->fresh()->keeps_posts);

        $user->forceFill(['keeps_posts' => false])->save();
        $user->forceFill(['role' => UserRole::User])->save();
        $user->forceFill(['role' => UserRole::Editor])->save();
        $this->assertFalse($user->fresh()->keeps_posts);
    }

    public function test_la_baja_conservando_los_publicados(): void
    {
        $this->published->feature();

        $this->resign(true)->assertRedirect(route('profile.edit'))->assertSessionHas('success');

        $user = $this->editor->fresh();
        $this->assertSame(UserRole::User, $user->role);
        $this->assertSame(3, $user->featured_quota);
        $this->assertSame(0, $user->featuredQuotaUsed());

        $this->assertNull($this->reason($this->published));
        $this->assertSame(PostHiddenReason::AuthorLeft, $this->reason($this->draft));
        $this->assertSame(PostHiddenReason::AuthorLeft, $this->reason($this->scheduled));

        Notification::assertSentTo($user, RoleChangedNotification::class, fn($n) => ! $n->promoted && ! $n->byAdmin && $n->keepsPosts);
        Notification::assertSentTo(new AnonymousNotifiable, ContributionsReadyNotification::class);
        $this->assertNotNull($user->contributions_exported_at);
    }

    public function test_la_baja_sin_conservarlos_oculta_tambien_los_publicados(): void
    {
        $this->resign(false);

        $this->assertFalse($this->editor->fresh()->keeps_posts);

        foreach ([$this->published, $this->draft, $this->scheduled] as $post) {
            $this->assertSame(PostHiddenReason::AuthorLeft, $this->reason($post));
        }
    }

    public function test_solo_un_editor_puede_darse_de_baja_y_debe_elegir(): void
    {
        $this->actingAs($this->editor)->delete(route('settings.editor-role.destroy'))->assertSessionHasErrors('keeps_posts');
        $this->assertSame(UserRole::Editor, $this->editor->fresh()->role);

        foreach ([$this->admin, User::factory()->create()] as $user) {
            $this->actingAs($user)->delete(route('settings.editor-role.destroy'), ['keeps_posts' => true])->assertForbidden();
        }

        $this->assertSame(UserRole::Admin, $this->admin->fresh()->role);
    }

    public function test_recuperar_el_rol_devuelve_los_posts_y_conserva_el_cupo(): void
    {
        $this->resign(false);

        app(EditorRoleService::class)->grant($this->editor->fresh());

        foreach ([$this->published, $this->draft, $this->scheduled] as $post) {
            $this->assertNull($this->reason($post));
        }

        $this->assertSame(3, $this->editor->fresh()->featured_quota);
    }

    public function test_la_solicitud_aceptada_devuelve_los_posts_sin_segundo_correo(): void
    {
        $this->resign(false);
        Notification::fake();

        $request = EditorRequest::create(['user_id' => $this->editor->id, 'message' => str_repeat('a', 40), 'locale' => 'es']);
        $request->resolve($this->admin, true, null);

        $this->assertNull($this->reason($this->published));
        Notification::assertNothingSent();
    }

    public function test_marcar_la_casilla_antes_de_30_dias_devuelve_solo_los_publicados(): void
    {
        $this->resign(false);
        $this->travel(10)->days(); // la fecha del programado ya ha pasado

        $this->saveProfile(true);

        $this->assertNull($this->reason($this->published));
        $this->assertSame(PostHiddenReason::AuthorLeft, $this->reason($this->draft));
        $this->assertSame(PostHiddenReason::AuthorLeft, $this->reason($this->scheduled));
    }

    public function test_desmarcarla_despues_oculta_los_publicados_desde_ese_momento(): void
    {
        $this->resign(true);
        $this->travel(5)->days();
        $draftHiddenAt = $this->draft->fresh()->hidden_at;
        Notification::fake();

        $this->saveProfile(false);

        $this->assertSame(PostHiddenReason::AuthorLeft, $this->reason($this->published));
        $this->assertSame(now()->toDateString(), $this->published->fresh()->hidden_at->toDateString());
        $this->assertEquals($draftHiddenAt, $this->draft->fresh()->hidden_at);
        Notification::assertSentTo(new AnonymousNotifiable, ContributionsReadyNotification::class);
    }

    public function test_un_editor_solo_guarda_la_preferencia(): void
    {
        $this->saveProfile(false);

        $this->assertFalse($this->editor->fresh()->keeps_posts);
        $this->assertNull($this->reason($this->published));
        Notification::assertNothingSent();
    }

    public function test_quien_nunca_fue_editor_no_tiene_preferencia(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch(route('profile.update'), ['name' => 'Ana', 'email' => $user->email, 'keeps_posts' => false]);

        $this->assertNull($user->fresh()->keeps_posts);
        $this->get(route('profile.edit'))->assertInertia(fn(Assert $page) => $page->where('editorRole', null));
    }

    public function test_el_perfil_recibe_el_resumen(): void
    {
        $this->actingAs($this->editor)->get(route('profile.edit'))->assertInertia(fn(Assert $page) => $page
            ->where('editorRole', [
                'isEditor' => true, 'keepsPosts' => true, 'published' => 1, 'drafts' => 2, 'purgeDays' => 30, 'hiddenPending' => 0,
            ]));

        $this->resign(true);

        $this->get(route('profile.edit'))->assertInertia(fn(Assert $page) => $page
            ->where('editorRole.isEditor', false)->where('editorRole.published', 1)
            ->where('editorRole.drafts', 0)->where('editorRole.hiddenPending', 2));
    }

    public function test_el_admin_baja_a_un_editor_con_motivo(): void
    {
        $this->actingAs($this->admin)->put(route('panel.backoffice.users.update', $this->editor), [
            'role' => 'user', 'featured_quota' => 3, 'reason' => 'Inactividad',
        ])->assertSessionHasNoErrors();

        $this->assertSame(UserRole::User, $this->editor->fresh()->role);
        $this->assertSame(PostHiddenReason::AuthorLeft, $this->reason($this->draft));
        Notification::assertSentTo($this->editor, RoleChangedNotification::class, fn($n) => $n->byAdmin && $n->reason === 'Inactividad');

        $mail = (new RoleChangedNotification(false, true, 'Inactividad', true, now()))->toMail($this->editor);
        $this->assertContains('Inactividad', $mail->introLines);
    }

    public function test_el_motivo_no_pasa_de_1000_caracteres(): void
    {
        $this->actingAs($this->admin)->put(route('panel.backoffice.users.update', $this->editor), [
            'role' => 'user', 'featured_quota' => 3, 'reason' => str_repeat('a', 1001),
        ])->assertSessionHasErrors('reason');

        $this->assertSame(UserRole::Editor, $this->editor->fresh()->role);
    }

    public function test_el_admin_sube_a_un_usuario_y_se_le_avisa(): void
    {
        $this->resign(false);
        Notification::fake();

        $this->actingAs($this->admin)->put(route('panel.backoffice.users.update', $this->editor), ['role' => 'editor', 'featured_quota' => 3]);

        $this->assertNull($this->reason($this->published));
        Notification::assertSentTo($this->editor, RoleChangedNotification::class, fn($n) => $n->promoted);
    }

    public function test_entre_editor_y_admin_no_se_avisa(): void
    {
        foreach (['admin', 'editor'] as $role) {
            $this->actingAs($this->admin)->put(route('panel.backoffice.users.update', $this->editor), ['role' => $role, 'featured_quota' => 3]);
        }

        Notification::assertNothingSent();
    }

    public function test_al_bajar_a_un_admin_sus_paginas_y_biografias_pasan_a_quien_lo_cambia(): void
    {
        $other = User::factory()->admin()->create();
        $policy = Post::factory()->policy()->create(['user_id' => $other->id]);
        $biography = Post::factory()->forAuthor()->create(['user_id' => $other->id]);

        $this->actingAs($this->admin)->put(route('panel.backoffice.users.update', $other), ['role' => 'user', 'featured_quota' => 1, 'reason' => 'Relevo']);

        $this->assertSame($this->admin->id, $policy->fresh()->user_id);
        $this->assertSame($this->admin->id, $biography->fresh()->user_id);
        $this->assertNull($policy->fresh()->hidden_at);
    }

    public function test_un_retirado_no_pierde_su_motivo_al_irse_el_autor_ni_al_volver(): void
    {
        $this->published->hide(PostHiddenReason::Moderation);

        $this->resign(false);
        $this->assertSame(PostHiddenReason::Moderation, $this->reason($this->published));

        app(EditorRoleService::class)->grant($this->editor->fresh());
        $this->assertSame(PostHiddenReason::Moderation, $this->reason($this->published));
        $this->assertFalse($this->published->fresh()->isPublished());
    }

    public function test_el_idioma_se_guarda_solo_con_sesion_y_no_toca_la_fecha_de_edicion(): void
    {
        $updated = $this->editor->fresh()->updated_at;
        $this->travel(1)->day();

        $this->actingAs($this->editor)->withUnencryptedCookie('lang', 'en')->get(route('profile.edit'))->assertOk();

        $this->assertSame('en', $this->editor->fresh()->locale);
        $this->assertSame('en', $this->editor->fresh()->preferredLocale());
        $this->assertEquals($updated, $this->editor->fresh()->updated_at);
    }

    public function test_los_correos_salen_en_el_idioma_del_destinatario(): void
    {
        $this->editor->forceFill(['locale' => 'en'])->save();
        app()->setLocale('es');

        // Falta media o severa: las leves no mandan correo
        $type = collect(ViolationType::cases())->first(fn(ViolationType $type) => $type->severity() !== ViolationSeverity::Light);
        app(StrikeService::class)->record($this->editor, $type, $this->published);
        app(EditorRoleService::class)->revoke($this->editor, $this->admin, byAdmin: true);

        Notification::assertSentTo($this->editor, StrikeNotification::class, fn($n) => $n->locale === 'en');
        Notification::assertSentTo($this->editor, RoleChangedNotification::class, fn($n) => $n->locale === 'en');
    }

    public function test_ve_por_que_dejo_de_ser_editor_hasta_que_vuelve(): void
    {
        $update = fn(array $data) => $this->actingAs($this->admin)
            ->put(route('panel.backoffice.users.update', $this->editor), ['featured_quota' => 3, ...$data]);
        $seen = function (?array $expected) {
            foreach (['forms.request', 'profile.edit'] as $page) {
                $this->actingAs($this->editor->fresh())->get(route($page))->assertOk()
                    ->assertInertia(fn(Assert $view) => $view->where('editorLeft', $expected));
            }
        };

        $update(['role' => 'user'])->assertSessionHasErrors('reason');
        $this->assertTrue($this->editor->fresh()->isEditor());

        $update(['role' => 'user', 'reason' => 'Sin actividad'])->assertSessionHasNoErrors();
        $seen(['date' => now()->toDateString(), 'byAdmin' => true, 'reason' => 'Sin actividad']);

        $update(['role' => 'editor'])->assertSessionHasNoErrors();
        $seen(null);

        $this->resign(true);
        $seen(['date' => now()->toDateString(), 'byAdmin' => false, 'reason' => null]);
    }
}
