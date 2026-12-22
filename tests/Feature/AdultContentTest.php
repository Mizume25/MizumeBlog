<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Series;
use App\Models\Tag;
use App\Models\User;
use App\Models\Work;
use App\Services\HomeCurationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Obras para mayores de 18 (.claude/plans/ultimate/09-contenido-adultos.md, punto 9).
 * Quien no tiene edad no ve la obra, sus posts ni sus autores: ni en listas, ni en totales, ni por enlace directo.
 */
class AdultContentTest extends TestCase
{
    use RefreshDatabase;

    private Work $adult;
    private Work $normal;
    private Author $adultAuthor;
    private Tag $adultTag;
    private Post $adultPost;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        config(['inertia.ssr.enabled' => false, 'content.adult_enabled' => true]);

        $this->adultAuthor = Author::factory()->verified()->create();
        $this->adultTag = Tag::factory()->create();

        $this->adult = Work::factory()->adult()->create(['title' => ['es' => 'Obra Secreta', 'en' => 'Secret Work'], 'synonyms' => []]);
        $this->normal = Work::factory()->create(['title' => ['es' => 'Obra Normal', 'en' => 'Normal Work'], 'synonyms' => []]);

        // El autor tiene una obra para adultos y otra normal
        $this->adult->authors()->attach($this->adultAuthor);
        $this->normal->authors()->attach($this->adultAuthor);
        $this->adult->tags()->attach($this->adultTag);

        $this->adultPost = Post::factory()->forWork($this->adult)->create();
    }

    /** @return array<string, User|null> */
    private function viewers(): array
    {
        return [
            'invitado'     => null,
            'menor'        => User::factory()->minor()->create(),
            'sin fecha'    => User::factory()->withoutBirthDate()->create(),
            'editor menor' => User::factory()->editor()->minor()->create(),
        ];
    }

    private function as(?User $user): static
    {
        return $user ? $this->actingAs($user) : $this;
    }

    // --- La regla ---

    public function test_cumple_18_el_mismo_dia_y_no_antes(): void
    {
        $this->travelTo('2026-12-22');

        $tomorrow = User::factory()->create(['birth_date' => '2008-12-23']);
        $today = User::factory()->create(['birth_date' => '2008-12-22']);

        $this->assertFalse($tomorrow->canSeeAdultContent());
        $this->assertTrue($today->canSeeAdultContent());
    }

    public function test_quien_puede_verlas(): void
    {
        $this->assertTrue(User::factory()->create()->canSeeAdultContent());
        $this->assertTrue(User::factory()->admin()->minor()->create()->canSeeAdultContent());
        $this->assertFalse(User::factory()->minor()->create()->canSeeAdultContent());
        $this->assertFalse(User::factory()->withoutBirthDate()->create()->canSeeAdultContent());
        $this->assertFalse(User::canSeeAdult(null));
    }

    public function test_con_la_funcion_apagada_solo_el_administrador(): void
    {
        config(['content.adult_enabled' => false]);

        $this->assertFalse(User::factory()->create()->canSeeAdultContent());
        $this->assertTrue(User::factory()->admin()->create()->canSeeAdultContent());
    }

    // --- Listas ---

    public function test_el_indice_de_obras_no_las_cuenta_ni_ensena_sus_etiquetas(): void
    {
        foreach ($this->viewers() as $label => $viewer) {
            $this->as($viewer)->get(route('works.index'))
                ->assertOk()
                ->assertInertia(fn(Assert $page) => $page
                    ->where('paginated.total', 1)
                    ->where('paginated.data.0.id', $this->normal->id)
                    ->where('tags', fn($tags) => collect($tags)->doesntContain('id', $this->adultTag->id)));
        }

        $this->actingAs(User::factory()->create())->get(route('works.index'))
            ->assertInertia(fn(Assert $page) => $page->where('paginated.total', 2)->where('adultAccess', 'allowed'));
    }

    public function test_un_menor_no_ve_nada_enviando_el_filtro_a_mano(): void
    {
        $this->actingAs(User::factory()->minor()->create())
            ->get(route('works.index', ['adult' => 'explicit']))
            ->assertInertia(fn(Assert $page) => $page->where('paginated.total', 1)->where('adultAccess', 'minor'));
    }

    public function test_un_adulto_filtra_por_contenido(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('works.index', ['adult' => 'explicit']))
            ->assertInertia(fn(Assert $page) => $page->where('paginated.total', 1)->where('paginated.data.0.id', $this->adult->id));

        $this->actingAs($user)->get(route('works.index', ['adult' => 'safe']))
            ->assertInertia(fn(Assert $page) => $page->where('paginated.total', 1)->where('paginated.data.0.id', $this->normal->id));
    }

    public function test_el_autor_queda_oculto_y_su_obra_normal_se_ve_con_su_nombre_sin_enlace(): void
    {
        $minor = User::factory()->minor()->create();

        $this->actingAs($minor)->get(route('authors.index'))
            ->assertInertia(fn(Assert $page) => $page->where('paginated.total', 0));

        $this->actingAs($minor)->get(route('works.show', $this->normal))
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page->where('work.authors.0.restricted', true));

        $this->actingAs($minor)->get(route('authors.show', $this->adultAuthor))->assertForbidden();
    }

    // --- Enlace directo ---

    public function test_el_enlace_directo_lleva_a_la_pagina_de_no_disponible_sin_datos_de_la_obra(): void
    {
        foreach ($this->viewers() as $label => $viewer) {
            foreach ([route('works.show', $this->adult), route('works.posts.show', [$this->adult, $this->adultPost->id]), route('works.posts.comments', [$this->adult, $this->adultPost->id])] as $url) {
                $response = $this->as($viewer)->get($url)->assertForbidden();

                $response->assertInertia(fn(Assert $page) => $page->component('age-restricted')->missing('work')->missing('post'));
                $this->assertStringNotContainsString('Obra Secreta', $response->getContent(), $label);
                $this->assertStringNotContainsString('Secret Work', $response->getContent(), $label);
            }
        }
    }

    public function test_el_adulto_y_el_administrador_la_abren(): void
    {
        foreach ([User::factory()->create(), User::factory()->admin()->create()] as $viewer) {
            $this->actingAs($viewer)->get(route('works.show', $this->adult))->assertOk();
        }
    }

    public function test_ni_pdf_ni_comentarios_ni_reportes(): void
    {
        $minor = User::factory()->minor()->create();

        $this->actingAs($minor)->get(route('post.pdf', $this->adultPost->id))->assertForbidden();

        $this->actingAs($minor)->post(route('comments.store'), ['post_id' => $this->adultPost->id, 'body' => 'Un comentario largo'])
            ->assertSessionHasErrors('post_id');
        $this->assertSame(0, Comment::count());

        $this->actingAs($minor)->post(route('works.posts.reports.store', [$this->adult, $this->adultPost->id]), ['reason' => 'spam', 'message' => str_repeat('a', 30)])
            ->assertForbidden();
    }

    public function test_el_historial_no_ensena_comentarios_de_obras_para_adultos(): void
    {
        $user = User::factory()->create();
        Comment::create(['description' => 'Comentario de antes', 'post_id' => $this->adultPost->id, 'user_id' => $user->id]);

        $this->actingAs($user)->get(route('history'))->assertInertia(fn(Assert $page) => $page->has('comments', 1));

        // Cambia su fecha: el acceso se recalcula al momento
        $user->forceFill(['birth_date' => now()->subYears(16)->toDateString()])->save();

        $this->actingAs($user)->get(route('history'))->assertInertia(fn(Assert $page) => $page->has('comments', 0));
    }

    public function test_no_admite_una_fecha_de_menos_de_14_anos(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name, 'email' => $user->email, 'birth_date' => now()->subYears(10)->toDateString(),
        ])->assertSessionHasErrors('birth_date');
    }

    // --- Series y reclamaciones ---

    public function test_series_y_su_ficha_no_cuentan_lo_oculto(): void
    {
        $series = Series::create(['name' => 'Saga']);
        $this->adult->update(['series_id' => $series->id]);
        $this->normal->update(['series_id' => $series->id]);

        $minor = User::factory()->minor()->create();

        $this->actingAs($minor)->get(route('works.show', $this->normal))
            ->assertInertia(fn(Assert $page) => $page->where('work.groups.0.total', 1)->has('work.groups.0.works', 1));

        $this->assertCount(1, Series::filterOptions($minor));

        $solo = Series::create(['name' => 'Solo']);
        $this->adult->update(['series_id' => $solo->id]);
        $this->assertFalse(Series::filterOptions($minor)->contains('id', $solo->id));
    }

    public function test_las_reclamaciones_no_listan_obras_para_adultos(): void
    {
        $this->actingAs(User::factory()->minor()->create())->get(route('claims.create'))
            ->assertInertia(fn(Assert $page) => $page
                ->where('works', fn($works) => collect($works)->doesntContain('id', $this->adult->id))
                ->where('posts', fn($posts) => collect($posts)->doesntContain('id', $this->adultPost->id)));
    }

    // --- Taller ---

    public function test_un_editor_marca_una_obra_pero_no_la_desmarca(): void
    {
        $editor = User::factory()->editor()->create();
        $form = fn(Work $work, bool $adult) => [
            'title'    => $work->getTranslations('title'),
            'category' => $work->category->value,
            'medium'   => $work->medium->value,
            'authors'  => [$this->adultAuthor->id],
            'tags'     => [$this->adultTag->id],
            'is_adult' => $adult,
        ];

        $this->actingAs($editor)->put(route('panel.works.update', $this->normal), $form($this->normal, true))->assertSessionHasNoErrors();
        $this->assertTrue($this->normal->fresh()->is_adult);

        $this->actingAs($editor)->put(route('panel.works.update', $this->normal), $form($this->normal, false))->assertSessionHasNoErrors();
        $this->assertTrue($this->normal->fresh()->is_adult, 'Un editor no la desmarca');

        $this->actingAs(User::factory()->admin()->create())->put(route('panel.works.update', $this->normal), $form($this->normal, false))->assertSessionHasNoErrors();
        $this->assertFalse($this->normal->fresh()->is_adult);
    }

    public function test_un_editor_menor_no_edita_ni_elige_obras_para_adultos(): void
    {
        $editor = User::factory()->editor()->minor()->create();

        $this->actingAs($editor)->get(route('panel.works.edit', $this->adult))->assertForbidden();
        $this->actingAs($editor);
        $this->assertFalse(Work::options()->contains('id', $this->adult->id));
        $this->assertFalse(Work::gallery()->contains('id', $this->adult->id));
    }

    // --- Home ---

    public function test_la_home_nunca_muestra_obras_para_adultos(): void
    {
        $this->adult->showOnHome(0);
        $this->normal->showOnHome(1);

        $this->actingAs(User::factory()->admin()->create())->get(route('main'))
            ->assertInertia(fn(Assert $page) => $page->has('works', 1)->where('works.0.id', $this->normal->id));

        app(HomeCurationService::class)->sync([$this->adult->id, $this->normal->id]);
        $this->assertFalse($this->adult->fresh()->isOnHome());

        Post::factory()->forWork($this->adult)->ownedBy(User::factory()->editor()->create())->create(['publish_date' => now()->toDateString()]);
        $this->assertNotContains($this->adult->id, app(HomeCurationService::class)->automatic());
    }
}
