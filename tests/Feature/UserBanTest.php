<?php

namespace Tests\Feature;

use App\Enums\PostHiddenReason;
use App\Enums\UserRole;
use App\Enums\ViolationType;
use App\Models\BannedUser;
use App\Models\Claim;
use App\Models\Comment;
use App\Models\EntityRevision;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Models\Work;
use App\Notifications\BannedNotification;
use App\Notifications\ContributionsReadyNotification;
use App\Notifications\RoleChangedNotification;
use App\Services\EditorRoleService;
use App\Services\StrikeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Baneo manual, borrado del contenido en los permanentes y tabla de usuarios. */
class UserBanTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $editor;
    private Post $published;
    private Post $draft;

    protected function setUp(): void
    {
        parent::setUp();

        config(['inertia.ssr.enabled' => false]);
        Storage::fake('local');
        Storage::fake('public');
        Notification::fake();

        $this->admin = User::factory()->admin()->create();
        $this->editor = User::factory()->editor()->create();
        $this->published = $this->makePost(now()->subDay()->toDateString());
        $this->draft = $this->makePost(null);
    }

    private function makePost(?string $date): Post
    {
        return Post::factory()->forWork(Work::factory()->create())->ownedBy($this->editor)->create(['publish_date' => $date]);
    }

    private function ban(?int $days, ?User $target = null)
    {
        return $this->actingAs($this->admin)->put(route('panel.backoffice.users.ban', $target ?? $this->editor), [
            'reason' => 'Insultos reiterados', 'days' => $days,
        ]);
    }

    private function unban()
    {
        return $this->actingAs($this->admin)->delete(route('panel.backoffice.users.unban', $this->editor));
    }

    private function activeBans(): int
    {
        return BannedUser::forEmail($this->editor->email)->active()->count();
    }

    public function test_el_temporal_no_toca_el_contenido(): void
    {
        $this->ban(7)->assertSessionHas('success');

        $ban = BannedUser::activeFor($this->editor->email);
        $this->assertSame($this->admin->id, $ban->banned_by);
        $this->assertNull($ban->purge_at);
        $this->assertNull($this->published->fresh()->hidden_at);
        Notification::assertSentTo($this->editor, BannedNotification::class);
    }

    public function test_la_clave_days_es_obligatoria_y_solo_admite_7_30_o_null(): void
    {
        $this->actingAs($this->admin)->put(route('panel.backoffice.users.ban', $this->editor), ['reason' => 'x'])
            ->assertSessionHasErrors('days');
        $this->ban(8)->assertSessionHasErrors('days');
        $this->put(route('panel.backoffice.users.ban', $this->editor), ['reason' => str_repeat('a', 1001), 'days' => 7])
            ->assertSessionHasErrors('reason');

        $this->assertSame(0, BannedUser::count());
    }

    public function test_no_se_banea_a_un_admin_ni_a_uno_mismo_ni_lo_hace_un_editor(): void
    {
        $this->ban(null, $this->admin)->assertSessionHasErrors('user');
        $this->ban(null, User::factory()->admin()->create())->assertSessionHasErrors('user');
        $this->actingAs($this->editor)->put(route('panel.backoffice.users.ban', $this->editor), ['reason' => 'x', 'days' => 7]);

        $this->assertSame(0, BannedUser::count());
    }

    public function test_un_temporal_pasa_a_permanente_sin_dejar_dos_en_vigor(): void
    {
        $this->ban(7);
        $this->ban(null)->assertSessionHasNoErrors();

        $this->assertSame(1, $this->activeBans());
        $this->assertTrue(BannedUser::activeFor($this->editor->email)->isPermanent());
        $this->ban(30)->assertSessionHasErrors('user');
    }

    public function test_el_permanente_oculta_y_a_los_30_dias_lo_borra_todo(): void
    {
        $withdrawn = $this->makePost(now()->subDay()->toDateString());
        $withdrawn->hide(PostHiddenReason::Moderation);
        $trashed = $this->makePost(now()->subDay()->toDateString());
        $trashed->delete();
        $comment = Comment::create(['description' => 'Mío', 'post_id' => $this->published->id, 'user_id' => $this->editor->id]);
        $other = Post::factory()->create(['publish_date' => now()->subDay()->toDateString()]);
        $mine = Comment::create(['description' => 'En otro', 'post_id' => $other->id, 'user_id' => $this->editor->id]);
        Comment::create(['description' => 'Respuesta', 'post_id' => $other->id, 'user_id' => $other->user_id, 'parent_id' => $mine->id]);
        $this->actingAs($this->editor);
        $tag = Tag::factory()->create();
        $biography = Post::factory()->forAuthor()->ownedBy($this->editor)->create();

        $this->ban(null);

        $this->assertSame(UserRole::Editor, $this->editor->fresh()->role);
        $this->assertSame(PostHiddenReason::Banned, $this->published->fresh()->hidden_reason);
        $this->assertSame(PostHiddenReason::Banned, $this->draft->fresh()->hidden_reason);
        $this->assertSame(PostHiddenReason::Moderation, $withdrawn->fresh()->hidden_reason);
        $this->assertSame(now()->addDays(30)->toDateString(), BannedUser::activeFor($this->editor->email)->purge_at->toDateString());

        $this->travel(29)->days();
        $this->artisan('content:purge')->assertSuccessful();
        $this->assertNotNull($this->published->fresh());

        $this->travel(2)->days();
        $this->artisan('content:purge');

        $this->assertSame(0, Post::withTrashed()->ownedBy($this->editor)->count());
        $this->assertSame(0, Comment::count());
        $this->assertSame(0, EntityRevision::where('user_id', $this->editor->id)->pending()->count());
        $this->assertSame($this->admin->id, $biography->fresh()->user_id);
        $this->assertSame(UserRole::User, $this->editor->fresh()->role);
        $this->assertNull(BannedUser::activeFor($this->editor->email)->purge_at);
        Notification::assertNotSentTo($this->editor, RoleChangedNotification::class);
        Notification::assertNotSentTo(new AnonymousNotifiable, ContributionsReadyNotification::class);
    }

    public function test_con_una_reclamacion_abierta_purge_at_se_queda(): void
    {
        Claim::factory()->underReview()->create()->posts()->attach($this->published);
        $this->ban(null);
        $this->travel(31)->days();

        $this->artisan('content:purge');

        $this->assertNotNull($this->published->fresh());
        $this->assertNull(Post::withTrashed()->find($this->draft->id));
        $this->assertNotNull(BannedUser::activeFor($this->editor->email)->purge_at);
        Notification::assertNotSentTo(new AnonymousNotifiable, ContributionsReadyNotification::class);
    }

    public function test_los_permanentes_antiguos_y_los_de_correos_sin_cuenta_no_borran_ni_fallan(): void
    {
        BannedUser::factory()->forUser($this->editor)->create();
        BannedUser::factory()->create(['purge_at' => now()->subDay()]);

        $this->travel(60)->days();
        $this->artisan('content:purge')->assertSuccessful();

        $this->assertNotNull($this->published->fresh());
        $this->assertSame(0, BannedUser::whereNotNull('purge_at')->count());
    }

    public function test_levantarlo_antes_devuelve_los_posts(): void
    {
        $this->ban(null);
        $this->unban()->assertSessionHas('success');

        $this->assertSame(0, $this->activeBans());
        $this->assertNull($this->published->fresh()->hidden_at);
        $this->assertNull($this->draft->fresh()->hidden_at);
        $this->assertSame(0, BannedUser::whereNotNull('purge_at')->count());
    }

    public function test_al_levantarlo_no_vuelve_lo_que_un_ex_editor_no_conserva(): void
    {
        $this->ban(null);
        $this->editor->forceFill(['keeps_posts' => false])->save();
        app(EditorRoleService::class)->revoke($this->editor, $this->admin, byAdmin: true);
        Notification::assertNotSentTo(new AnonymousNotifiable, ContributionsReadyNotification::class);

        $this->unban();

        $this->assertSame(PostHiddenReason::AuthorLeft, $this->published->fresh()->hidden_reason);
        $this->assertSame(PostHiddenReason::AuthorLeft, $this->draft->fresh()->hidden_reason);
    }

    public function test_el_automatico_permanente_tambien_oculta_y_programa_el_borrado(): void
    {
        $strikes = app(StrikeService::class);
        $strikes->record($this->editor, ViolationType::OffensiveContent, $this->published);
        $strikes->record($this->editor, ViolationType::OffensiveContent, $this->draft);

        $ban = BannedUser::activeFor($this->editor->email);
        $this->assertNull($ban->banned_by);
        $this->assertNotNull($ban->purge_at);
        $this->assertSame(PostHiddenReason::Banned, $this->published->fresh()->hidden_reason);
    }

    public function test_el_correo_distingue_manual_de_automatico_y_avisa_del_borrado(): void
    {
        $manual = BannedUser::factory()->forUser($this->editor)->create(['reason' => 'Motivo propio', 'purge_at' => now()->addDays(30)]);
        $lines = (new BannedNotification($manual))->toMail($this->editor)->introLines;

        $this->assertContains('Motivo propio', $lines);
        $this->assertContains(__('strikes.mail.ban_purge', ['date' => now()->addDays(30)->format('d/m/Y')]), $lines);
        $this->assertNotContains(__('strikes.mail.ban_automatic', ['email' => config('mail.claims')]), $lines);
    }

    public function test_la_tabla_de_usuarios_ensena_el_baneo_y_a_quien_se_puede_moderar(): void
    {
        $this->ban(null);
        Comment::create(['description' => 'Uno', 'post_id' => $this->published->id, 'user_id' => $this->editor->id]);

        $rows = collect($this->actingAs($this->admin)->get(route('panel.backoffice'))->viewData('page')['props']['users']['data'])->keyBy('id');

        $this->assertSame(1, $rows[$this->editor->id]['comments_count']);
        $this->assertSame([
            'permanent' => true, 'until' => null, 'reason' => 'Insultos reiterados', 'manual' => true,
            'purge_at' => now()->addDays(30)->format('Y-m-d'),
        ], $rows[$this->editor->id]['ban']);
        $this->assertTrue($rows[$this->editor->id]['banned']);
        $this->assertTrue($rows[$this->editor->id]['can_moderate']);
        $this->assertFalse($rows[$this->editor->id]['deletion_requested']);
        $this->assertNull($rows[$this->admin->id]['ban']);
        $this->assertFalse($rows[$this->admin->id]['can_moderate']);
    }

    public function test_subir_el_rol_no_publica_los_posts_de_un_baneado_permanente(): void
    {
        // Ex editor que no conserva sus posts y después es baneado para siempre
        app(EditorRoleService::class)->setKeepsPosts($this->editor, false);
        app(EditorRoleService::class)->revoke($this->editor->fresh(), $this->admin);
        $this->ban(null)->assertSessionHasNoErrors();

        $this->put(route('panel.backoffice.users.update', $this->editor), ['role' => 'editor', 'featured_quota' => 3])
            ->assertSessionHasErrors('role');

        // Una solicitud de editor anterior al baneo pasa por aquí
        app(EditorRoleService::class)->grant($this->editor->fresh());
        $this->assertSame(PostHiddenReason::Banned, $this->published->fresh()->hidden_reason);
        $this->assertFalse($this->published->fresh()->isPublished());

        $this->unban();
        $this->assertTrue($this->published->fresh()->isPublished());
    }

    public function test_la_tabla_cuenta_lo_que_se_borraria(): void
    {
        $this->draft->delete(); // en la papelera también se borra
        Post::factory()->policy()->create(['user_id' => $this->editor->id]); // las páginas del sitio no

        $this->actingAs($this->admin)->get(route('panel.backoffice', ['search' => $this->editor->email]))
            ->assertInertia(fn(\Inertia\Testing\AssertableInertia $page) => $page->where('users.data.0.erasable_posts_count', 2));
    }

    public function test_solo_un_admin_banea_perdona_y_borra(): void
    {
        foreach ([User::factory()->create(), User::factory()->editor()->create()] as $user) {
            $this->actingAs($user);
            $this->put(route('panel.backoffice.users.ban', $this->editor), ['reason' => 'x', 'days' => 7]);
            $this->delete(route('panel.backoffice.users.destroy', $this->editor), ['email' => $this->editor->email]);
            $this->assertSame(0, $this->activeBans());
            $this->assertNull($this->editor->fresh()->deletion_requested_at);
        }

        $this->ban(7);
        $this->actingAs(User::factory()->editor()->create())->delete(route('panel.backoffice.users.unban', $this->editor));
        $this->assertSame(1, $this->activeBans());
    }

    public function test_el_aviso_de_baneo_dice_el_motivo_si_lo_puso_un_administrador(): void
    {
        $notice = fn(?string $reason) => $this->actingAs($this->editor->fresh())->followingRedirects()->get(route('works.index'))
            ->assertInertia(fn(\Inertia\Testing\AssertableInertia $page) => $page->component('auth/banned')->where('ban.reason', $reason));

        $this->ban(7);
        $notice('Insultos reiterados');

        BannedUser::query()->update(['banned_by' => null]);
        $notice(null);
    }
}
