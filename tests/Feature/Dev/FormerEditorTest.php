<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Post;
use App\Models\User;
use App\Services\MarkdownService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Quien deja de ser editor conserva sus posts publicados, pero ya no puede tocarlos. */
class FormerEditorTest extends TestCase
{
    use RefreshDatabase;

    private User $author;
    private Post $post;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->author = User::factory()->editor()->create();
        $this->post = Post::factory()->create([
            'user_id'      => $this->author->id,
            'publish_date' => now()->subDay()->toDateString(),
        ]);
    }

    private function demote(): void
    {
        $this->author->forceFill(['role' => UserRole::User])->save();
        $this->actingAs($this->author->fresh());
    }

    private function url(string $route): string
    {
        return route("works.posts.{$route}", [$this->post->work, $this->post->id]);
    }

    public function test_no_puede_guardar_el_contenido_ni_subir_imagenes(): void
    {
        $data = [
            'content' => "## Sección\n\nTexto.",
            'locale'  => 'es',
            'version' => app(MarkdownService::class)->source($this->post)['version'],
        ];

        // Con el rol, la misma petición funciona
        $this->actingAs($this->author)->putJson($this->url('content.update'), $data)->assertOk();

        $this->demote();

        $this->putJson($this->url('content.update'), $data)->assertForbidden();
        $this->postJson($this->url('media.store'), ['image' => UploadedFile::fake()->image('a.png')])->assertForbidden();
        $this->getJson(route('posts.versions', $this->post) . '?locale=es')->assertForbidden();
    }

    public function test_su_post_publicado_sigue_visible_pero_sin_editor(): void
    {
        $this->actingAs($this->author)->get($this->url('show'))
            ->assertInertia(fn(Assert $page) => $page->whereNot('source', null));

        $this->demote();

        $this->get($this->url('show'))->assertOk()
            ->assertInertia(fn(Assert $page) => $page->where('source', null));
    }

    public function test_su_borrador_deja_de_verse(): void
    {
        $this->post->update(['publish_date' => null]);
        $this->actingAs($this->author)->get($this->url('show'))->assertOk();

        $this->demote();

        $this->get($this->url('show'))->assertNotFound();
    }

    public function test_las_policies_exigen_seguir_siendo_editor(): void
    {
        $gallery = $this->post->addMedia(UploadedFile::fake()->image('a.png'))->toMediaCollection('gallery');
        $library = $this->author->addMedia(UploadedFile::fake()->image('b.png'))->toMediaCollection('library');

        $check = function (bool $allowed) use ($gallery, $library) {
            $user = $this->author->fresh();

            foreach (['update', 'delete', 'restore'] as $ability) {
                $this->assertSame($allowed, $user->can($ability, $this->post), $ability);
            }

            $this->assertSame($allowed, $user->can('delete', $gallery->fresh()), 'gallery');
            $this->assertSame($allowed, $user->can('delete', $library->fresh()), 'library');
        };

        $check(true);
        $this->demote();
        $check(false);
    }
}
