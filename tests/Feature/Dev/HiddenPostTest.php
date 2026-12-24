<?php

namespace Tests\Feature;

use App\Enums\PostFilterType;
use App\Enums\PostHiddenReason;
use App\Models\Post;
use App\Models\User;
use App\Models\Work;
use Illuminate\Support\Facades\File;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Posts ocultos (posts.hidden_at) y «Retirar» / «Volver a mostrar» del administrador. */
class HiddenPostTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $author;
    private Post $post;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->admin = User::factory()->admin()->create();
        $this->author = User::factory()->editor()->create();
        $this->post = Post::factory()->create([
            'user_id'      => $this->author->id,
            'publish_date' => now()->subDay()->toDateString(),
        ]);
    }

    private function show(): string
    {
        return route('works.posts.show', [$this->post->work, $this->post->id]);
    }

    public function test_un_post_oculto_no_es_publico(): void
    {
        $this->post->feature();
        $this->post->hide(PostHiddenReason::Moderation);
        $post = $this->post->fresh();

        $this->assertFalse($post->isPublished());
        $this->assertNull($post->featured_at);
        $this->assertSame(0, Post::publishPosts()->count());
        $this->assertSame(0, Post::claimable()->count());
        $this->assertSame(0, Post::postStatus(PostFilterType::Publish)->count());
        $this->assertFalse($post->work->hasPosts());

        $this->get($this->show())->assertNotFound();
        $this->actingAs(User::factory()->create())->get(route('post.pdf', $post->id))->assertNotFound();
        $this->actingAs(User::factory()->editor()->create())->get($this->show())->assertNotFound();
    }

    public function test_un_admin_abre_un_retirado_solo_para_revisarlo(): void
    {
        $this->post->hide(PostHiddenReason::Moderation);

        $this->actingAs($this->admin)->get($this->show())->assertOk()
            ->assertInertia(fn(Assert $page) => $page->where('source', null));
        $this->from('/')->post(route('comments.store'), ['body' => 'Un comentario', 'post_id' => $this->post->id])
            ->assertSessionHasErrors('post_id');

        // Los ocultos por otra causa, no
        $this->post->unhide();
        $this->post->hide(PostHiddenReason::Banned);
        $this->get($this->show())->assertNotFound();
    }

    public function test_ocultar_no_toca_la_fecha_de_edicion(): void
    {
        $updated = $this->post->fresh()->updated_at;
        $this->travel(2)->days();

        $this->post->hide(PostHiddenReason::Moderation);
        $this->assertEquals($updated, $this->post->fresh()->updated_at);

        $this->post->unhide();
        $this->assertEquals($updated, $this->post->fresh()->updated_at);
        $this->assertTrue($this->post->fresh()->isPublished());
    }

    public function test_su_autor_lo_abre_y_lo_ve_retirado_en_el_taller(): void
    {
        $this->post->hide(PostHiddenReason::Moderation);

        $this->actingAs($this->author)->get($this->show())->assertOk()
            ->assertInertia(fn(Assert $page) => $page->missing('post.hidden_at')->missing('post.hidden_reason'));

        $this->get(route('panel.workshop.posts'))->assertInertia(fn(Assert $page) => $page
            ->where('paginated.data.0.hidden_reason', 'moderation')
            ->missing('paginated.data.0.hidden_at')
            ->where('stats.publish', 0));

        $this->get(route('panel.posts.edit', $this->post))
            ->assertInertia(fn(Assert $page) => $page->where('post.hidden_reason', 'moderation'));
    }

    public function test_el_admin_retira_y_vuelve_a_mostrar(): void
    {
        $this->actingAs($this->admin)->put(route('panel.backoffice.posts.withdraw', $this->post))
            ->assertSessionHas('success');
        $this->assertSame(PostHiddenReason::Moderation, $this->post->fresh()->hidden_reason);
        $this->assertNull($this->post->fresh()->deleted_at);

        $this->put(route('panel.backoffice.posts.republish', $this->post))->assertSessionHas('success');
        $this->assertNull($this->post->fresh()->hidden_at);
    }

    public function test_solo_un_admin_retira_y_solo_articulos_de_obra(): void
    {
        foreach (['withdraw', 'republish'] as $action) {
            $this->actingAs($this->author)->put(route("panel.backoffice.posts.{$action}", $this->post))->assertRedirect();
        }

        $this->assertNull($this->post->fresh()->hidden_at);

        $policy = Post::factory()->policy()->create();
        $biography = Post::factory()->forAuthor()->create();

        foreach ([$policy, $biography] as $other) {
            $this->actingAs($this->admin)->put(route('panel.backoffice.posts.withdraw', $other))->assertNotFound();
            $this->assertNull($other->fresh()->hidden_at);
        }
    }

    public function test_volver_a_mostrar_solo_vale_para_los_retirados(): void
    {
        $this->post->hide(PostHiddenReason::AuthorLeft);

        $this->actingAs($this->admin)->put(route('panel.backoffice.posts.republish', $this->post))
            ->assertSessionHas('error');

        $this->assertSame(PostHiddenReason::AuthorLeft, $this->post->fresh()->hidden_reason);
    }

    public function test_levantar_la_retirada_no_muestra_lo_que_su_autor_no_conserva(): void
    {
        $this->post->hide(PostHiddenReason::Moderation);
        $this->author->forceFill(['role' => 'user', 'keeps_posts' => false])->save();

        $this->actingAs($this->admin)->put(route('panel.backoffice.posts.republish', $this->post));

        $this->assertSame(PostHiddenReason::AuthorLeft, $this->post->fresh()->hidden_reason);
        $this->assertNotNull($this->post->fresh()->hidden_at);
    }

    public function test_retirado_no_cambia_de_motivo_al_ocultarlo_por_otra_causa(): void
    {
        $this->post->hide(PostHiddenReason::Moderation);
        $this->post->hide(PostHiddenReason::Banned);

        $this->assertSame(PostHiddenReason::Moderation, $this->post->fresh()->hidden_reason);
    }

    public function test_un_oculto_no_sale_en_la_obra_la_portada_ni_el_sitemap(): void
    {
        $work = $this->post->work;
        $work->showOnHome(0);
        $title = $this->post->title;
        $url = route('works.posts.show', [$work, $this->post]);

        $public = storage_path('framework/testing/sitemap-' . uniqid());
        File::ensureDirectoryExists($public);

        try {
            $sitemap = function () use ($public): string {
                $original = public_path();
                $this->app->usePublicPath($public);
                $this->artisan('sitemap:generate')->assertSuccessful();
                $this->app->usePublicPath($original);

                return File::get("{$public}/sitemap.xml");
            };
            $props = fn(string $page): string => json_encode($this->get($page)->assertOk()->viewData('page')['props'], JSON_UNESCAPED_UNICODE);

            $this->assertStringContainsString($url, $sitemap());
            $this->assertStringContainsString($title, $props(route('works.show', $work)));

            $this->post->hide(PostHiddenReason::Moderation);

            $this->assertStringNotContainsString($url, $sitemap());
            $this->assertStringNotContainsString($title, $props(route('works.show', $work)));
            $this->assertStringNotContainsString($title, $props(route('main')));
        } finally {
            File::deleteDirectory($public);
        }
    }

    public function test_el_historial_no_muestra_comentarios_de_un_post_oculto(): void
    {
        $reader = User::factory()->create();
        \App\Models\Comment::factory()->create(['user_id' => $reader->id, 'post_id' => $this->post->id]);
        $history = fn(int $count) => $this->actingAs($reader)->get('/settings/history')
            ->assertInertia(fn(Assert $page) => $page->has('comments', $count));

        $history(1);
        $this->post->hide(PostHiddenReason::Moderation);
        $history(0);
    }
}
