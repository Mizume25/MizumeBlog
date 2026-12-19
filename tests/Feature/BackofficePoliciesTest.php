<?php

namespace Tests\Feature;

use App\Enums\PostType;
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
        $this->store(['work_id' => 1])->assertSessionHasErrors('work_id');
        $this->assertSame(0, Post::count());
    }

    public function test_editar_borrar_y_restaurar(): void
    {
        $this->store(['publish_date' => now()->toDateString(), 'content' => $this->markdown()]);
        $post = Post::policies()->sole();

        $this->get(route('panel.posts.edit', $post))->assertOk();
        $this->put(route('panel.posts.update', $post), [
            'title' => ['es' => 'Otro título', 'en' => ''], 'publish_date' => $post->publish_date,
        ])->assertSessionHasNoErrors();
        $this->assertSame(['Otro título', 'normas-de-los-comentarios'], [$post->fresh()->title, $post->fresh()->code]);

        $this->delete(route('panel.posts.destroy', $post))->assertSessionHas('success');
        $this->assertSoftDeleted($post);
        $this->get(route('policies.show', $post->code))->assertNotFound();
        $this->get(route('panel.backoffice.policies'))->assertInertia(fn(Assert $page) => $page->has('policies', 0)->has('trash', 1)->etc());

        $this->put(route('panel.posts.restore', $post->id))->assertSessionHas('success');
        $this->get(route('policies.show', $post->code))->assertOk();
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
