<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use App\Services\ContentHistoryService;
use App\Services\MarkdownService;
use Database\Seeders\SitePagesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Los textos no están en git: aquí, unos de prueba
        Storage::fake('local');
        foreach (['' => 'Hola', '_en' => 'Hello'] as $locale => $text) {
            Storage::disk('local')->put("legality/service-api/content{$locale}.md", "# T\n\n## 1. {$text}\n\n{$text}");
            Storage::disk('local')->put("legality/service-api/index{$locale}.json", '[]');
        }

        User::factory()->admin()->create();
        $this->seed(SitePagesSeeder::class);
    }

    public function test_la_pagina_de_servicios_externos_se_abre_en_los_dos_idiomas(): void
    {
        foreach (['es' => 'Uso de servicios externos', 'en' => 'Use of External Services'] as $lang => $title) {
            $this->withUnencryptedCookie('lang', $lang)->get('/legal/service-api')
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page->component('legality/show')->where('title', $title));
        }
    }

    public function test_cualquier_administrador_edita_los_textos_y_la_fecha_se_actualiza(): void
    {
        $post = Post::firstWhere('code', 'service-api');
        $url = route('site-pages.content.update', $post);
        $data = ['locale' => 'en', 'content' => "## 1. Hello\n\nNew\n\n**Last updated:** 1 May 2020"];
        // Las páginas son del primer administrador: este es otro
        $admin = User::factory()->admin()->create();
        $data['version'] = app(MarkdownService::class)->source($post, 'en')['version'];

        $this->putJson($url, $data)->assertUnauthorized();
        $this->actingAs(User::factory()->create())->putJson($url, $data)->assertForbidden();
        $this->actingAs(User::factory()->editor()->create())->putJson($url, $data)->assertForbidden();
        $this->get('/legal/service-api')->assertInertia(fn (Assert $page) => $page->where('source', null));

        $this->actingAs($admin)->get('/legal/service-api')
            ->assertInertia(fn (Assert $page) => $page->where('source.locale', 'es')->where('locales', ['es' => true, 'en' => true]));
        $this->putJson($url, $data)->assertOk();

        $raw = app(MarkdownService::class)->raw($post);
        $this->assertStringContainsString('**Last updated:** ' . now()->format('j F Y'), $raw['en']);
        $this->assertStringContainsString('Hola', $raw['es']);
        $this->assertStringContainsString('1. Hello', Storage::disk('local')->get('legality/service-api/index_en.json'));
        $this->assertCount(1, app(ContentHistoryService::class)->all($post, 'en'));
    }

    public function test_la_ruta_de_paginas_no_sirve_para_otros_posts(): void
    {
        $post = Post::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->putJson(route('site-pages.content.update', $post), ['locale' => 'es', 'content' => 'x', 'version' => 'new'])
            ->assertForbidden();
    }

    public function test_sale_en_el_pie(): void
    {
        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->has('terms', 5)
            ->where('terms', fn ($terms) => $terms->contains('code', 'service-api')));
    }

    public function test_la_plantilla_no_pide_nada_a_terceros(): void
    {
        $this->assertDoesNotMatchRegularExpression('#https?://#', file_get_contents(resource_path('views/app.blade.php')));
    }

    public function test_el_administrador_avisa_en_la_home_de_un_cambio_legal(): void
    {
        $post = Post::firstWhere('code', 'service-api') ?? Post::factory()->create(['type' => PostType::Legality, 'code' => 'service-api', 'work_id' => null]);
        $home = fn (array $codes) => $this->get('/')->assertInertia(fn (Assert $page) => $page->where('legalNotices', fn ($notices) => collect($notices)->pluck('code')->all() === $codes)->etc());
        $url = route('site-pages.announce', $post);

        $this->actingAs(User::factory()->editor()->create())->put($url, ['announce' => true])->assertForbidden();
        $home([]);

        $this->actingAs(User::factory()->admin()->create())->put($url, ['announce' => true])->assertSessionHas('success');
        auth()->logout();
        $home(['service-api']);

        // Caduca solo
        $this->travel(Post::ANNOUNCED_DAYS + 1)->days();
        $home([]);
        $this->travelBack();

        $this->actingAs(User::factory()->admin()->create())->put($url, ['announce' => false]);
        $home([]);
    }
}
