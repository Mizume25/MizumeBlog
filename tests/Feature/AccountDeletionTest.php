<?php

namespace Tests\Feature;

use App\Enums\ClaimStatus;
use App\Enums\PostHiddenReason;
use App\Models\BannedUser;
use App\Models\Claim;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Quote;
use App\Models\Report;
use App\Models\User;
use App\Models\Work;
use App\Notifications\ContributionsReadyNotification;
use App\Services\PostPdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

/** Borrar la cuenta (AccountDeletionService): la propia y la que borra un administrador. */
class AccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        config(['inertia.ssr.enabled' => false]);
        Storage::fake('local');
        Storage::fake('public');
        Notification::fake();

        $this->admin = User::factory()->admin()->create();
        $this->user = User::factory()->editor()->create();
    }

    private function makePost(?User $owner = null): Post
    {
        $owner ??= $this->user;
        $post = Post::factory()->forWork(Work::factory()->create())->ownedBy($owner)->create(['publish_date' => now()->subDay()->toDateString()]);
        Storage::disk('local')->put($owner->path($post->code) . 'content.md', 'texto');

        return $post;
    }

    private function deleteOwn(string $password = 'password')
    {
        return $this->actingAs($this->user->fresh())->delete(route('profile.destroy'), ['password' => $password]);
    }

    private function deleteByAdmin(string $email, ?User $target = null)
    {
        return $this->actingAs($this->admin)->delete(route('panel.backoffice.users.destroy', $target ?? $this->user), ['email' => $email]);
    }

    public function test_borrar_la_cuenta_no_deja_restos_y_conserva_fichas_y_reclamaciones(): void
    {
        $post = $this->makePost();
        $trashed = $this->makePost();
        $trashed->delete();
        $folder = $this->user->path($post->code) . 'content.md';
        $work = Work::factory()->create(['created_by' => $this->user->id]);
        $biography = Post::factory()->forAuthor()->ownedBy($this->user)->create();
        $policy = Post::factory()->policy()->create(['user_id' => $this->user->id]);
        $other = $this->makePost(User::factory()->editor()->create());
        $comment = Comment::create(['description' => 'Mío', 'post_id' => $other->id, 'user_id' => $this->user->id]);
        Comment::create(['description' => 'Respuesta', 'post_id' => $other->id, 'user_id' => $other->user_id, 'parent_id' => $comment->id]);
        $quote = Quote::forceCreate(['quote' => ['es' => 'Cita'], 'source_title' => 'T', 'source_author' => 'A', 'user_id' => $this->user->id]);
        $report = Report::factory()->resolved()->forPost($other)->create(['resolved_by' => $this->user->id]);
        $claim = Claim::factory()->resolved(ClaimStatus::Approved, $this->admin)->create(['user_id' => $this->user->id]);
        $claim->posts()->attach($post);
        $ban = BannedUser::factory()->forUser($this->user)->automatic()->expired()->create(); // en vigor no le dejaría entrar
        $given = BannedUser::factory()->create(['banned_by' => $this->user->id]);
        $media = $this->user->addMedia(UploadedFile::fake()->image('suelta.png'))->toMediaCollection('library');
        $file = $media->getPathRelativeToRoot();
        DB::table('personal_access_tokens')->insert(['tokenable_type' => 'user', 'tokenable_id' => $this->user->id, 'name' => 'api', 'token' => 'x']);
        DB::table('password_reset_tokens')->insert(['email' => $this->user->email, 'token' => 'x', 'created_at' => now()]);
        $email = $this->user->email;

        $this->deleteOwn()->assertRedirect('/')->assertSessionHas('success', __('auth.deletion_requested'));

        $this->assertGuest();
        $this->assertNull($this->user->fresh());
        $this->assertSame(0, Post::withTrashed()->where('user_id', $this->user->id)->count());
        Storage::disk('local')->assertMissing($folder);
        Storage::disk($media->disk)->assertMissing($file);
        $this->assertDatabaseMissing('media', ['id' => $media->id]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $email]);
        $this->assertSame(0, Comment::count());
        $this->assertNotNull($work->fresh());
        $this->assertNotNull($claim->fresh());
        $this->assertNotNull($ban->fresh());
        foreach ([$biography, $policy, $quote] as $moved) {
            $this->assertSame($this->admin->id, $moved->fresh()->user_id);
        }
        $this->assertSame($this->admin->id, $report->fresh()->resolved_by);
        $this->assertSame($this->admin->id, $given->fresh()->banned_by);
        Notification::assertSentTo(new AnonymousNotifiable, ContributionsReadyNotification::class);
    }

    public function test_pedida_no_puede_entrar_y_se_borra_al_terminar_el_zip(): void
    {
        $post = $this->makePost();
        Queue::fake();

        $this->deleteOwn()->assertRedirect('/');

        $user = $this->user->fresh();
        $this->assertNotNull($user->deletion_requested_at);
        $this->assertSame(PostHiddenReason::AccountDeletion, $post->fresh()->hidden_reason);

        // Login
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertRedirect();
        $this->get(route('profile.edit'))->assertRedirect(route('login'))->assertSessionHas('error', __('auth.account_deleting'));
        $this->assertGuest();

        // Registro con el mismo correo
        $this->post(route('register'), [
            'name' => 'Otro', 'email' => $user->email, 'password' => 'Secreta-123456', 'password_confirmation' => 'Secreta-123456',
        ])->assertSessionHasErrors('email');
    }

    public function test_un_fallo_del_zip_lo_reintenta_la_tarea_diaria_y_no_reenvia_el_correo(): void
    {
        $post = $this->makePost();
        // Una vez al pedirlo y otra en el reintento
        $this->mock(PostPdfService::class)->shouldReceive('make')->twice()->andThrow(new RuntimeException('sin PDF'));

        rescue(fn() => app(\App\Services\AccountDeletionService::class)->request($this->user), report: false);
        $this->assertNotNull($this->user->fresh()->deletion_requested_at);

        $this->artisan('content:purge'); // hasta pasado un día no se reintenta

        $this->travel(2)->days();
        $this->artisan('content:purge');
        $this->assertNotNull($post->fresh());
        $this->assertNotNull($this->user->fresh());

        // Con el ZIP ya hecho solo queda borrar
        $this->user->forceFill(['contributions_exported_at' => now()])->save();
        $this->artisan('content:purge');
        $this->assertNull($this->user->fresh());
        Notification::assertNothingSent();
    }

    public function test_con_una_reclamacion_abierta_espera(): void
    {
        $post = $this->makePost();
        $claim = Claim::factory()->underReview()->create();
        $claim->posts()->attach($post);

        $this->deleteByAdmin($this->user->email)->assertSessionHas('success');
        $this->assertNotNull($this->user->fresh());
        $this->assertNotNull($post->fresh());

        $claim->posts()->detach();
        $this->travel(2)->days();
        $this->artisan('content:purge');
        $this->assertNull($this->user->fresh());
    }

    public function test_el_admin_confirma_con_el_correo_y_no_borra_admins_ni_a_si_mismo(): void
    {
        $this->deleteByAdmin('otro@correo.com')->assertSessionHasErrors('email');
        $this->deleteByAdmin($this->admin->email, $this->admin)->assertSessionHasErrors('user');
        $other = User::factory()->admin()->create();
        $this->deleteByAdmin($other->email, $other)->assertSessionHasErrors('user');
        $this->assertNotNull($other->fresh());

        $this->deleteByAdmin(mb_strtoupper($this->user->email))->assertSessionHasNoErrors();
        $this->assertNull($this->user->fresh());
    }

    public function test_un_admin_no_borra_su_cuenta_ni_finish_borra_un_admin(): void
    {
        $this->actingAs($this->admin)->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertSessionHasErrors(['password' => __('auth.admin_cannot_delete')]);
        $this->assertAuthenticatedAs($this->admin);

        $this->admin->forceFill(['deletion_requested_at' => now()])->save();
        $this->assertFalse(app(\App\Services\AccountDeletionService::class)->finish($this->admin));
        $this->assertNotNull($this->admin->fresh());
    }

    public function test_con_google_la_contrasena_incorrecta_explica_como_crearla(): void
    {
        $this->user->forceFill(['google_id' => '123'])->save();

        $this->deleteOwn('mala')->assertSessionHasErrors(['password' => __('auth.password_google')]);
    }

    public function test_un_baneado_con_borrado_pendiente_se_borra_sin_zip(): void
    {
        $this->makePost();
        $this->actingAs($this->admin)->put(route('panel.backoffice.users.ban', $this->user), ['reason' => 'x', 'days' => null]);

        $this->deleteByAdmin($this->user->email);

        $this->assertNull($this->user->fresh());
        $this->assertTrue(BannedUser::isBanned($this->user->email));
        Notification::assertNotSentTo(new AnonymousNotifiable, ContributionsReadyNotification::class);
    }

    public function test_el_perfil_resume_lo_que_tiene_la_cuenta(): void
    {
        $post = $this->makePost();
        Comment::create(['description' => 'Uno', 'post_id' => $post->id, 'user_id' => $this->user->id]);
        Work::factory()->create(['created_by' => $this->user->id]);

        $this->actingAs($this->user)->get(route('profile.edit'))->assertInertia(fn(Assert $page) => $page
            ->where('accountSummary', ['posts' => 1, 'comments' => 1, 'contributions' => 1, 'isAdmin' => false]));
    }
}
