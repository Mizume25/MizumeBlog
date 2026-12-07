<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use App\Services\MarkdownService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Guardar el contenido Markdown desde el editor de works/show/post:
 * PUT works.posts.content.update (WorkPostController::updateContent).
 */
class PostContentSaveTest extends TestCase
{
    use RefreshDatabase;

    private const MARKDOWN = "## Primera sección\n\nTexto de prueba.\n\n## Segunda sección\n\nMás texto.";

    private User $owner;
    private Post $post;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->owner = User::factory()->editor()->create();
        $this->post  = Post::factory()->create(['user_id' => $this->owner->id]);
    }

    private function url(): string
    {
        return route('works.posts.content.update', [$this->post->work, $this->post->id]);
    }

    /** Versión que recibe el editor al cargar (MarkdownService::source) */
    private function version(): string
    {
        return app(MarkdownService::class)->source($this->post->fresh())['version'];
    }

    public function test_el_autor_guarda_el_contenido_y_recibe_el_mensaje_en_espanol(): void
    {
        $response = $this->actingAs($this->owner)
            ->putJson($this->url(), ['content' => self::MARKDOWN, 'locale' => 'es', 'version' => $this->version()])
            ->assertOk()
            ->assertJsonStructure(['version', 'message'])
            ->assertJsonPath('message', 'Se ha guardado la versión en castellano de «' . $this->post->getTranslation('title', 'es') . '».');

        // Lo guardado es lo que vuelve a cargar el editor, con la versión nueva
        $source = app(MarkdownService::class)->source($this->post->fresh());
        $this->assertSame(self::MARKDOWN, $source['content']);
        $this->assertSame($response->json('version'), $source['version']);
    }

    public function test_el_mensaje_sale_en_ingles_con_la_interfaz_en_ingles(): void
    {
        $this->actingAs($this->owner)
            // Las peticiones JSON de los tests solo llevan cookies con withCredentials (apiFetch sí las envía)
            ->withCredentials()
            ->withUnencryptedCookie('lang', 'en')
            ->putJson($this->url(), ['content' => self::MARKDOWN, 'locale' => 'en', 'version' => $this->version()])
            ->assertOk()
            ->assertJsonPath('message', 'The English version of "' . $this->post->getTranslation('title', 'en') . '" has been saved.');
    }

    public function test_una_version_antigua_da_conflicto_y_no_pisa_el_contenido(): void
    {
        $old = $this->version();

        $this->actingAs($this->owner)
            ->putJson($this->url(), ['content' => self::MARKDOWN, 'locale' => 'es', 'version' => $old])
            ->assertOk();

        // Otra pestaña con la versión de antes
        $this->actingAs($this->owner)
            ->putJson($this->url(), ['content' => 'pisado', 'locale' => 'es', 'version' => $old])
            ->assertStatus(409);

        $this->assertSame(self::MARKDOWN, app(MarkdownService::class)->source($this->post->fresh())['content']);
    }

    public function test_solo_el_autor_puede_guardar(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->putJson($this->url(), ['content' => self::MARKDOWN, 'locale' => 'es', 'version' => $this->version()])
            ->assertForbidden();
    }

    public function test_datos_invalidos_devuelven_422(): void
    {
        $this->actingAs($this->owner)
            ->putJson($this->url(), ['content' => '', 'locale' => 'fr'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['content', 'locale', 'version']);
    }
}
