<?php

namespace Tests\Feature;

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Author;
use App\Models\Post;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Destacados propios del taller: se aplican todos a la vez (FeaturedPostController, FeaturedPostService). */
class FeaturedPostTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->editor = User::factory()->editor()->create(['featured_quota' => 2, 'email_verified_at' => now()]);
    }

    private function makePost(?User $owner = null, array $attrs = []): Post
    {
        return Post::factory()->ownedBy($owner ?? $this->editor)->forWork(Work::factory()->create())
            ->create($attrs + ['publish_date' => now()->subDay()->toDateString()]);
    }

    private function authorPost(): Post
    {
        return Post::factory()->ownedBy($this->editor)->forAuthor(Author::factory()->create())
            ->create(['publish_date' => now()->subDay()->toDateString()]);
    }

    private function apply(array $posts, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->editor)
            ->put(route('panel.posts.featured.update'), ['posts' => array_map(fn(Post $p) => $p->id, $posts)]);
    }

    private function featuredIds(?User $user = null): array
    {
        return ($user ?? $this->editor)->featuredPosts()->orderBy('id')->pluck('id')->all();
    }

    public function test_solo_acceden_editores_y_administradores(): void
    {
        $this->put(route('panel.posts.featured.update'), ['posts' => []])->assertRedirect(route('login'));
        $this->apply([], User::factory()->create())->assertRedirect(route('forms.request'));
    }

    public function test_aplicar_destaca_y_quita_en_una_sola_peticion(): void
    {
        [$a, $b, $c] = [$this->makePost(), $this->makePost(), $this->makePost()];
        $a->feature();
        $b->feature();
        $since = $b->fresh()->featured_at;

        $this->travel(2)->hours();
        $this->apply([$b, $c])->assertSessionHas('success')->assertSessionHasNoErrors();

        $this->assertSame([$b->id, $c->id], $this->featuredIds());
        $this->assertFalse($a->fresh()->isFeatured());
        $this->assertEquals($since, $b->fresh()->featured_at); // el que sigue conserva su fecha
    }

    public function test_una_lista_vacia_quita_todos(): void
    {
        $this->makePost()->feature();

        $this->apply([])->assertSessionHas('success');

        $this->assertSame([], $this->featuredIds());
    }

    public function test_si_supera_el_limite_no_se_aplica_ningun_cambio(): void
    {
        $old = $this->makePost();
        $old->feature();

        // Quitaría $old y añadiría tres: ni una cosa ni la otra
        $this->apply([$this->makePost(), $this->makePost(), $this->makePost()])
            ->assertSessionHas('error', __('entities.featured.limit', ['limit' => 2]))
            ->assertSessionMissing('success');

        $this->assertSame([$old->id], $this->featuredIds());
    }

    public function test_con_limite_cero_no_se_destaca(): void
    {
        $this->editor->setFeaturedQuota(0);

        $this->apply([$this->makePost()])->assertSessionHas('error');

        $this->assertSame([], $this->featuredIds());
    }

    public function test_un_post_que_no_se_puede_destacar_anula_todo_el_cambio(): void
    {
        $other   = User::factory()->editor()->create();
        $trashed = $this->makePost();
        $trashed->delete();

        $invalid = [
            'ajeno'      => $this->makePost($other),
            'borrador'   => $this->makePost(null, ['publish_date' => null]),
            'programado' => $this->makePost(null, ['publish_date' => now()->addWeek()->toDateString()]),
            'borrado'    => $trashed,
            'biografía'  => $this->authorPost(),
        ];

        foreach ($invalid as $case => $post) {
            $this->apply([$this->makePost(), $post])->assertSessionHasErrors('posts');
            $this->assertSame([], $this->featuredIds(), $case);
        }
    }

    public function test_un_admin_no_toca_los_destacados_de_otro_editor(): void
    {
        $post = $this->makePost();
        $post->feature();

        $this->apply([], User::factory()->admin()->create())->assertSessionHas('success');

        $this->assertSame([$post->id], $this->featuredIds());
    }

    public function test_valida_la_lista(): void
    {
        $post = $this->makePost();
        $url  = route('panel.posts.featured.update');

        $this->actingAs($this->editor);
        $this->put($url, [])->assertSessionHasErrors('posts');
        $this->put($url, ['posts' => ['x']])->assertSessionHasErrors('posts.0');
        $this->put($url, ['posts' => [$post->id, $post->id]])->assertSessionHasErrors('posts.0');
    }

    public function test_aplicar_no_cambia_updated_at(): void
    {
        $post = $this->makePost();
        $post->forceFill(['updated_at' => '2026-01-01 00:00:00'])->saveQuietly();

        $this->apply([$post]);
        $this->apply([]);

        $this->assertSame('2026-01-01 00:00:00', $post->fresh()->updated_at->format('Y-m-d H:i:s'));
    }

    public function test_el_resumen_llega_siempre_y_la_lista_solo_al_pedirla(): void
    {
        $this->makePost()->feature();

        $this->actingAs($this->editor)->get(route('panel.workshop.posts'))
            ->assertInertia(fn(Assert $page) => $page
                ->where('featured', ['quota' => 2, 'used' => 1])
                ->missing('featuredPosts'));
    }

    public function test_la_lista_trae_los_publicados_de_obra_sin_biografias_y_refleja_lo_aplicado(): void
    {
        $work   = $this->makePost();
        $other  = $this->makePost();
        $this->authorPost();
        $this->makePost(null, ['publish_date' => null]);
        $this->makePost(User::factory()->editor()->create());

        $this->apply([$other]);

        $list = collect($this->get(route('panel.workshop.posts'), [
            'X-Inertia'                   => 'true',
            'X-Inertia-Partial-Component' => 'panel/workshop/posts',
            'X-Inertia-Partial-Data'      => 'featuredPosts',
            'X-Inertia-Version'           => (string) app(HandleInertiaRequests::class)->version(request()),
        ])->assertOk()->json('props.featuredPosts'))->keyBy('id');

        $this->assertEqualsCanonicalizing([$work->id, $other->id], $list->keys()->all());
        $this->assertNull($list[$work->id]['featured_at']);
        $this->assertNotNull($list[$other->id]['featured_at']);
        $this->assertSame($work->work->title, $list[$work->id]['subject']);
    }
}
