<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Edición de usuarios en el backoffice (UserController): rol y cupo de destacados. */
class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['email_verified_at' => now()]);
    }

    private function url(User $user): string
    {
        return route('panel.backoffice.users.update', $user);
    }

    public function test_un_invitado_es_redirigido_al_login(): void
    {
        $target = User::factory()->create();

        $this->put($this->url($target), ['role' => 'editor', 'featured_quota' => 3])
            ->assertRedirect(route('login'));
    }

    public function test_user_y_editor_no_pueden_editar_usuarios(): void
    {
        $target = User::factory()->create(['role' => UserRole::User]);

        foreach ([User::factory()->create(), User::factory()->editor()->create()] as $actor) {
            $this->actingAs($actor)
                ->put($this->url($target), ['role' => 'admin', 'featured_quota' => 9])
                ->assertRedirect(route('forms.request'))
                ->assertSessionHas('error');
        }

        $this->assertSame(UserRole::User, $target->fresh()->role);
    }

    public function test_el_admin_cambia_rol_y_cupo_de_otro_usuario(): void
    {
        $target = User::factory()->create(['role' => UserRole::User]);

        $this->actingAs($this->admin)
            ->put($this->url($target), ['role' => 'editor', 'featured_quota' => 4])
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', __('entities.users.updated', ['name' => $target->name]));

        $this->assertSame(UserRole::Editor, $target->fresh()->role);
        $this->assertSame(4, $target->fresh()->featured_quota);
    }

    public function test_se_localiza_al_usuario_por_su_uuid(): void
    {
        $target = User::factory()->create();

        $this->assertStringContainsString($target->uuid, $this->url($target));
    }

    public function test_rol_y_cupo_son_obligatorios_y_validos(): void
    {
        $target = User::factory()->create();

        $this->actingAs($this->admin)->put($this->url($target), [])
            ->assertSessionHasErrors(['role', 'featured_quota']);

        foreach ([['role' => 'superadmin', 'featured_quota' => 1],
                  ['role' => 'editor', 'featured_quota' => -1],
                  ['role' => 'editor', 'featured_quota' => 256],
                  ['role' => 'editor', 'featured_quota' => 'x'],
                  ['role' => 'editor', 'featured_quota' => 1.5]] as $payload) {
            $this->actingAs($this->admin)->put($this->url($target), $payload)->assertSessionHasErrors();
        }

        $this->assertNotSame(256, $target->fresh()->featured_quota);
    }

    public function test_el_cupo_acepta_los_limites_0_y_255(): void
    {
        $target = User::factory()->editor()->create();

        foreach ([0, 255] as $quota) {
            $this->actingAs($this->admin)
                ->put($this->url($target), ['role' => 'editor', 'featured_quota' => $quota])
                ->assertSessionHasNoErrors();

            $this->assertSame($quota, $target->fresh()->featured_quota);
        }
    }

    public function test_un_admin_no_puede_cambiar_su_propio_rol(): void
    {
        $this->actingAs($this->admin)
            ->put($this->url($this->admin), ['role' => 'editor', 'featured_quota' => 2])
            ->assertSessionHasErrors('role');

        $fresh = $this->admin->fresh();
        $this->assertSame(UserRole::Admin, $fresh->role);
        $this->assertNotSame(2, $fresh->featured_quota);
    }

    public function test_un_admin_si_puede_cambiar_su_propio_cupo(): void
    {
        $this->actingAs($this->admin)
            ->put($this->url($this->admin), ['role' => 'admin', 'featured_quota' => 7])
            ->assertSessionHasNoErrors();

        $this->assertSame(7, $this->admin->fresh()->featured_quota);
        $this->assertSame(UserRole::Admin, $this->admin->fresh()->role);
    }

    public function test_bajar_el_limite_quita_solo_los_destacados_que_sobran(): void
    {
        $editor = User::factory()->editor()->create(['featured_quota' => 3]);
        $posts  = Post::factory()->count(3)->featured()->ownedBy($editor)
            ->sequence(fn() => ['work_id' => \App\Models\Work::factory()->create()->id])
            ->create(['publish_date' => now()->subDay()->toDateString()]);

        $this->actingAs($this->admin)
            ->put($this->url($editor), ['role' => 'editor', 'featured_quota' => 1])
            ->assertSessionHas('success', fn(string $text) => str_contains($text, 'destacados') || str_contains($text, 'featured'));

        $this->assertSame(1, $editor->fresh()->featured_quota);
        $this->assertSame([$posts->max('id')], Post::featured()->pluck('id')->all()); // quita los primeros

        // Subirlo no cambia nada; a 0, se quitan todos
        $this->put($this->url($editor), ['role' => 'editor', 'featured_quota' => 5])->assertSessionHasNoErrors();
        $this->assertSame(1, Post::featured()->count());
        $this->put($this->url($editor), ['role' => 'editor', 'featured_quota' => 0])->assertSessionHasNoErrors();
        $this->assertSame(0, Post::featured()->count());
    }

    public function test_role_y_cupo_no_son_asignables_en_masa(): void
    {
        $user = new User();
        $user->fill(['role' => 'admin', 'featured_quota' => 99]);

        $this->assertNull($user->role);
        $this->assertNull($user->featured_quota);
    }

    public function test_la_tabla_de_usuarios_incluye_cupo_y_destacados_propios(): void
    {
        $editor = User::factory()->editor()->create(['featured_quota' => 5]);
        Post::factory()->featured()->ownedBy($editor)
            ->create(['publish_date' => now()->subDay()->toDateString()]);

        $this->actingAs($this->admin)->get(route('panel.backoffice'))->assertOk()
            ->assertInertia(function (Assert $page) use ($editor) {
                $row = collect($page->toArray()['props']['users']['data'])->firstWhere('id', $editor->id);

                $this->assertSame(5, $row['featured_quota']);
                $this->assertSame(1, $row['featured_count']);
            });
    }
}
