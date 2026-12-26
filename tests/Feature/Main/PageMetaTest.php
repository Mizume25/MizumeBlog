<?php

namespace Tests\Feature\Main;

use App\Models\Author;
use App\Models\Post;
use App\Models\User;
use App\Models\Work;
use App\Services\MarkdownService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Descripciones y vistas previas al compartir (App\Support\PageMeta), tal como las lee un bot: en el HTML */
class PageMetaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        config(['inertia.ssr.enabled' => false, 'app.url' => 'https://mizume.test', 'app.name' => 'MizumeBlog']);
    }

    private function meta(TestResponse $response, string $name): ?string
    {
        preg_match('/<meta (?:name|property)="' . preg_quote($name, '/') . '" content="([^"]*)">/', $response->getContent(), $m);

        return isset($m[1]) ? html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5) : null;
    }

    private function work(array $attributes = []): Work
    {
        return Work::factory()->create([
            'title'   => ['es' => 'Obra "Única"', 'en' => 'Unique Work'],
            'sinopsi' => ['es' => 'Una **sinopsis** breve.', 'en' => 'A short synopsis.'],
            ...$attributes,
        ]);
    }

    public function test_la_obra_usa_su_titulo_sinopsis_y_card(): void
    {
        $work = $this->work();

        $response = $this->get(route('works.show', $work) . '?search=a')->assertOk();

        $this->assertSame('Una sinopsis breve.', $this->meta($response, 'description'));
        $this->assertSame('Obra "Única"', $this->meta($response, 'og:title'));
        $this->assertStringStartsWith("https://mizume.test/cards/work/{$work->id}/es.jpg?v=", $this->meta($response, 'og:image'));
        $response->assertSee('<link rel="canonical" href="https://mizume.test/works/' . $work->slug . '">', false);
    }

    public function test_la_descripcion_sale_en_el_idioma_de_la_cookie(): void
    {
        $response = $this->withUnencryptedCookie('lang', 'en')->withCookie('lang', 'en')->get(route('works.show', $this->work()));

        $this->assertSame('Unique Work', $this->meta($response, 'og:title'));
        $this->assertSame('A short synopsis.', $this->meta($response, 'description'));
    }

    public function test_una_descripcion_larga_se_corta(): void
    {
        $work = $this->work(['sinopsi' => ['es' => str_repeat('palabra ', 100)]]);

        $description = $this->meta($this->get(route('works.show', $work)), 'description');

        $this->assertLessThanOrEqual(156, mb_strlen($description));
        $this->assertStringEndsWith('palabra…', $description);
    }

    public function test_el_post_usa_su_descripcion_y_sin_ella_el_comienzo_del_articulo(): void
    {
        $work = $this->work();
        $post = Post::factory()->forWork($work)->ownedBy(User::factory()->editor()->create())
            ->create(['description' => ['es' => 'Resumen propio.']]);
        $url = route('works.posts.show', [$work, $post]);

        $response = $this->get($url)->assertOk();
        $this->assertSame('Resumen propio.', $this->meta($response, 'description'));
        $this->assertSame('article', $this->meta($response, 'og:type'));

        $post->forceFill(['description' => null])->save();
        $folder = app(MarkdownService::class)->folder($post);
        Storage::disk('local')->put(rtrim($folder, '/') . '/content.md', "## Introducción\n\n![foto](media:foto)\n\nEl **comienzo** del [artículo](https://a.test).\n\nSegundo párrafo.");

        $this->assertSame('El comienzo del artículo. Segundo párrafo.', $this->meta($this->get($url), 'description'));
    }

    public function test_el_autor_usa_su_nombre_y_descripcion(): void
    {
        $author = Author::factory()->create(['pseudonym' => 'Mizu', 'description' => ['es' => 'Escribe novelas.']]);
        Post::factory()->forAuthor($author)->create();

        $response = $this->get(route('authors.show', $author))->assertOk();

        $this->assertSame('Mizu', $this->meta($response, 'og:title'));
        $this->assertSame('Escribe novelas.', $this->meta($response, 'description'));
    }

    public function test_lo_de_adultos_no_se_filtra_ni_a_quien_puede_verlo(): void
    {
        config(['content.adult_enabled' => true]);
        $work = $this->work(['is_adult' => true]);

        foreach ([$this->get(route('works.show', $work)), $this->actingAs(User::factory()->create())->get(route('works.show', $work))] as $response) {
            $this->assertSame('MizumeBlog', $this->meta($response, 'og:title'));
            $this->assertSame(__('meta.default'), $this->meta($response, 'description'));
            $this->assertStringStartsWith('https://mizume.test/cards/site/', $this->meta($response, 'og:image'));
        }
    }

    public function test_las_paginas_fijas_usan_su_texto_y_las_demas_el_general(): void
    {
        $this->assertSame(__('meta.pages')['works.index']['description'], $this->meta($this->get(route('works.index')), 'description'));
        $this->assertSame(__('meta.default'), $this->meta($this->get(route('login')), 'description'));
        $this->get(route('works.index', ['page' => 2, 'search' => 'x']))->assertSee('href="https://mizume.test/works?page=2"', false);
    }

    public function test_las_paginas_publicas_llevan_las_etiquetas_para_compartir(): void
    {
        foreach (['main', 'works.index', 'authors.index', 'posts.index', 'credits', 'policies.index', 'login'] as $route) {
            $response = $this->get(route($route))->assertOk();

            foreach (['description', 'og:title', 'og:description', 'og:url', 'og:image'] as $name) {
                $this->assertNotEmpty($this->meta($response, $name), "{$route}: {$name}");
            }
            $this->assertSame('summary_large_image', $this->meta($response, 'twitter:card'), $route);
        }
    }

    public function test_un_borrador_no_ensena_su_card_a_su_autor(): void
    {
        $editor = User::factory()->editor()->create();
        $work = $this->work();
        $post = Post::factory()->forWork($work)->ownedBy($editor)->draft()->create();

        $response = $this->actingAs($editor)->get(route('works.posts.show', [$work, $post]))->assertOk();

        $this->assertStringStartsWith('https://mizume.test/cards/site/', $this->meta($response, 'og:image'));
    }

    public function test_el_texto_sin_formato_quita_lo_que_no_se_lee_en_una_descripcion(): void
    {
        $markdown = "# Título\n\n![Foto](media:foto){width=50%}\n\nUn *texto* con [enlace](https://a.test) y \$x^2\$.{align=center}\n\n| a | b |\n|---|---|\n| 1 | 2 |\n\n```\ncódigo\n```\n\n<script>alert(1)</script>\n\n- Final";

        $this->assertSame('Un texto con enlace y . Final', app(MarkdownService::class)->plainText($markdown));
    }

    public function test_los_textos_fijos_existen_en_los_dos_idiomas_y_caben(): void
    {
        $this->assertSame(array_keys(trans('meta.pages', [], 'es')), array_keys(trans('meta.pages', [], 'en')));

        foreach (['es', 'en'] as $locale) {
            foreach (trans('meta.pages', [], $locale) as $route => $page) {
                $this->assertTrue(\Route::has($route), $route);
                $this->assertLessThanOrEqual(155, mb_strlen($page['description']), "{$locale}: {$route}");
            }
        }
    }
}
