<?php

namespace Tests\Feature;

use App\Enums\ArticleType;
use App\Enums\EntityStatus;
use App\Models\Post;
use App\Models\User;
use App\Models\Work;
use App\Services\MarkdownService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * Ningún idioma es "el bueno": un post escrito solo en inglés se lee y se edita también
 * con la interfaz en castellano, y las etiquetas ES / EN dicen qué versiones existen.
 */
class PostLocalesTest extends TestCase
{
    use RefreshDatabase;

    private const ENGLISH = "## Only English\n\nThis post was written in English.";

    private User $owner;
    private Post $post;
    private MarkdownService $markdown;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->owner    = User::factory()->editor()->create();
        $this->post     = Post::factory()->create(['user_id' => $this->owner->id]);
        $this->markdown = app(MarkdownService::class);

        // Solo versión en inglés: content_en.md (sin content.md)
        Storage::disk('local')->put($this->owner->path($this->post->code) . 'content_en.md', self::ENGLISH);
    }

    public function test_las_etiquetas_dicen_que_idiomas_tiene(): void
    {
        $this->assertSame(['es' => false, 'en' => true], $this->markdown->locales($this->post));
    }

    public function test_en_castellano_se_lee_la_version_en_ingles_y_no_sale_vacio(): void
    {
        App::setLocale('es');

        $this->assertStringContainsString('written in English', $this->markdown->build($this->post, ArticleType::Work)['content']);
    }

    public function test_el_editor_en_castellano_parte_del_texto_en_ingles_y_avisa(): void
    {
        App::setLocale('es');

        $source = $this->markdown->source($this->post);

        $this->assertSame(self::ENGLISH, $source['content']);
        $this->assertSame('es', $source['locale']);           // se guardará como versión en castellano
        $this->assertTrue($source['is_fallback']);
        $this->assertSame('en', $source['fallback_locale']);
    }

    public function test_al_guardar_en_castellano_nace_esa_version_sin_tocar_la_inglesa(): void
    {
        App::setLocale('es');
        $source = $this->markdown->source($this->post);

        $this->actingAs($this->owner)
            ->putJson(route('works.posts.content.update', [$this->post->work, $this->post->id]), [
                'content' => "## Solo castellano\n\nTraducido.", 'locale' => 'es', 'version' => $source['version'],
            ])
            ->assertOk();

        $this->assertSame(['es' => true, 'en' => true], $this->markdown->locales($this->post));
        $this->assertSame(self::ENGLISH, Storage::disk('local')->get($this->owner->path($this->post->code) . 'content_en.md'));
    }

    public function test_la_lista_de_la_obra_la_tabla_del_taller_y_la_cabecera_llevan_las_etiquetas(): void
    {
        $expected = ['es' => false, 'en' => true];

        $this->get(route('works.show', $this->post->work))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('paginated.data.0.locales', $expected));

        $this->get(route('works.posts.show', [$this->post->work, $this->post->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('locales', $expected));

        $this->actingAs($this->owner)->get(route('panel.workshop.posts'))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('paginated.data.0.locales', $expected));
    }

    public function test_el_autor_elige_en_el_editor_que_version_edita_sin_cambiar_el_idioma_de_la_web(): void
    {
        $url = route('works.posts.show', [$this->post->work, $this->post->id]);

        // Interfaz en castellano, pero edita la versión inglesa (la que existe)
        $this->actingAs($this->owner)->get($url . '?edit_locale=en')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('source.locale', 'en')
                ->where('source.content', self::ENGLISH)
                ->where('source.is_fallback', false));

        // Un valor no válido se ignora: idioma de la interfaz
        $this->actingAs($this->owner)->get($url . '?edit_locale=fr')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('source.locale', 'es'));
    }

    public function test_crear_la_version_que_falta_desde_el_editor(): void
    {
        // Interfaz en inglés; el botón "+ ES" pide la versión castellana, que no existe
        $this->actingAs($this->owner)
            ->withUnencryptedCookie('lang', 'en')
            ->get(route('works.posts.show', [$this->post->work, $this->post->id]) . '?edit_locale=es')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('source.locale', 'es')
                ->where('source.content', self::ENGLISH)     // base para traducir
                ->where('source.is_fallback', true)
                ->where('source.fallback_locale', 'en')
                ->where('source.version', 'new'));

        $this->actingAs($this->owner)
            ->putJson(route('works.posts.content.update', [$this->post->work, $this->post->id]), [
                'content' => "## Versión castellana\n\nTraducida.", 'locale' => 'es', 'version' => 'new',
            ])
            ->assertOk();

        $this->assertSame(['es' => true, 'en' => true], $this->markdown->locales($this->post));
    }

    public function test_verified_at_acompana_al_estado_de_la_ficha(): void
    {
        $work = Work::factory()->create(['status' => EntityStatus::Pending]);
        $this->assertNull($work->verified_at);

        $work->markAsVerified();
        $this->assertNotNull($work->fresh()->verified_at);

        // Verificar de nuevo no cambia la fecha; volver a pending la borra
        $date = $work->fresh()->verified_at;
        $this->travel(1)->days();
        $work->markAsVerified();
        $this->assertEquals($date, $work->fresh()->verified_at);

        $work->forceFill(['status' => EntityStatus::Pending])->save();
        $this->assertNull($work->fresh()->verified_at);
    }
}
