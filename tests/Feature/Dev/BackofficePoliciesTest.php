<?php

namespace Tests\Feature;

use App\Enums\PolicyAudience;
use App\Enums\PostType;
use App\Enums\UserRole;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Políticas desde el backoffice: crear, editar, borrar y restaurar. */
class BackofficePoliciesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
    }

    private function store(array $data = [])
    {
        return $this->post(route('panel.backoffice.policies.store'), [
            'title'          => ['es' => 'Normas de los comentarios', 'en' => ''],
            'description'    => ['es' => '', 'en' => ''],
            'content_locale' => 'es',
            'audience'       => 'users',
            ...$data,
        ]);
    }

    private function markdown(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('normas.md', "## Respeto\n\n" . str_repeat('Trata bien a los demás. ', 40));
    }

    public function test_crear_publicada_y_verla_en_los_dos_idiomas(): void
    {
        $this->get(route('panel.backoffice.policies.create'))->assertOk();

        $this->store(['publish_date' => now()->toDateString(), 'content' => $this->markdown()])->assertSessionHasNoErrors();

        $post = Post::policies()->sole();
        $this->assertSame(['normas-de-los-comentarios', null, null, $this->admin->id], [$post->code, $post->work_id, $post->author_id, $post->user_id]);
        Storage::disk('local')->assertExists('policies/normas-de-los-comentarios/content.md');

        auth()->logout();
        // Solo tiene castellano: en inglés se ve el mismo contenido, sin fallar
        foreach (['es', 'en'] as $locale) {
            $this->withSession(['locale' => $locale])->withCookie('locale', $locale)
                ->get(route('policies.show', $post->code))->assertOk();
            app()->setLocale($locale);
            $this->assertNotEmpty(app(\App\Services\MarkdownService::class)->build($post->fresh()));
        }
    }

    public function test_un_borrador_solo_lo_ve_un_administrador_y_el_code_no_se_repite(): void
    {
        $this->store()->assertSessionHasNoErrors();
        $this->store()->assertSessionHasNoErrors();
        $this->assertSame(['normas-de-los-comentarios', 'normas-de-los-comentarios-2'], Post::policies()->orderBy('id')->pluck('code')->all());

        $this->get(route('policies.show', 'normas-de-los-comentarios'))->assertOk();
        $this->get(route('panel.backoffice.policies'))->assertInertia(fn(Assert $page) => $page
            ->component('panel/backoffice/policies')->has('policies', 2)->where('policies.0.status', 'draft')->has('trash', 0)->etc());

        auth()->logout();
        $this->get(route('policies.show', 'normas-de-los-comentarios'))->assertNotFound();

        $this->actingAs(User::factory()->editor()->create())
            ->get(route('policies.show', 'normas-de-los-comentarios'))->assertNotFound();
    }

    public function test_valida_como_un_post_y_sin_tema(): void
    {
        $this->store(['title' => ['es' => '', 'en' => '']])->assertSessionHasErrors('title.es');
        $this->store(['publish_date' => now()->toDateString()])->assertSessionHasErrors('publish_date');
        $this->store(['audience' => ''])->assertSessionHasErrors('audience');
        $this->store(['audience' => 'admins'])->assertSessionHasErrors('audience');
        $this->store(['work_id' => 1])->assertSessionHasErrors('work_id');
        $this->assertSame(0, Post::count());
    }

    public function test_editar_borrar_y_restaurar(): void
    {
        $this->store(['publish_date' => now()->toDateString(), 'content' => $this->markdown()]);
        $post = Post::policies()->sole();

        $this->get(route('panel.posts.edit', $post))->assertOk();
        $this->put(route('panel.posts.update', $post), [
            'title' => ['es' => 'Otro título', 'en' => ''], 'publish_date' => $post->publish_date, 'audience' => 'editors',
        ])->assertSessionHasNoErrors();
        $this->assertSame(['Otro título', 'normas-de-los-comentarios', PolicyAudience::Editors], [$post->fresh()->title, $post->fresh()->code, $post->fresh()->audience]);

        $this->delete(route('panel.posts.destroy', $post))->assertSessionHas('success');
        $this->assertSoftDeleted($post);
        $this->get(route('policies.show', $post->code))->assertNotFound();
        $this->get(route('panel.backoffice.policies'))->assertInertia(fn(Assert $page) => $page->has('policies', 0)->has('trash', 1)->etc());

        $this->put(route('panel.posts.restore', $post->id))->assertSessionHas('success');
        $this->get(route('policies.show', $post->code))->assertOk();
    }

    public function test_el_indice_ensena_a_cada_uno_las_suyas(): void
    {
        $this->store(['title' => ['es' => 'Normas comunes', 'en' => ''], 'publish_date' => now()->toDateString(), 'content' => $this->markdown()])->assertSessionHasNoErrors();
        $this->store(['title' => ['es' => 'Normas del taller', 'en' => ''], 'audience' => 'editors', 'publish_date' => now()->toDateString(), 'content' => $this->markdown()])->assertSessionHasNoErrors();

        $sees = function (?User $user, array $query, array $codes) {
            $user ? $this->actingAs($user) : auth()->logout();

            $this->get(route('policies.index', $query))->assertInertia(fn(Assert $page) => $page
                ->where('canFilter', (bool) $user?->hasRoleAtLeast(UserRole::Editor))
                ->where('paginated.total', count($codes))
                ->where('paginated.data', fn($data) => collect($data)->pluck('code')->sort()->values()->all() === $codes)
                ->etc());
        };

        $all = ['normas-comunes', 'normas-del-taller'];

        foreach ([null, User::factory()->create()] as $user) {
            $sees($user, [], ['normas-comunes']);
            $sees($user, ['search' => 'taller'], []);
            $sees($user, ['audience' => 'editors'], []);
        }

        foreach ([User::factory()->editor()->create(), $this->admin] as $user) {
            $sees($user, [], $all);
            $sees($user, ['audience' => 'editors'], ['normas-del-taller']);
            $sees($user, ['audience' => 'users'], ['normas-comunes']);
        }

        // El enlace directo lo abre cualquiera: quien pide ser editor debe conocer las normas
        auth()->logout();
        $this->get(route('policies.show', 'normas-del-taller'))->assertOk();
    }

    public function test_un_editor_no_puede_ni_con_las_suyas(): void
    {
        $editor = User::factory()->editor()->create();
        $post = Post::factory()->ownedBy($editor)->create(['type' => PostType::Policy, 'code' => 'suya', 'work_id' => null, 'author_id' => null]);

        $this->actingAs($editor);
        $this->get(route('panel.backoffice.policies.create'))->assertRedirect();
        $this->store()->assertRedirect(route('forms.request'));
        $this->get(route('panel.posts.edit', $post))->assertForbidden();
        $this->delete(route('panel.posts.destroy', $post))->assertForbidden();
        $this->assertSame(1, Post::count());
    }
}
