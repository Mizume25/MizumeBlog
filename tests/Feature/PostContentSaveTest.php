<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use App\Services\ContentHistoryService;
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
        Storage::fake('public');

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

    private function save(string $content, ?string $version = null, array $extra = [])
    {
        return $this->actingAs($this->owner)->putJson($this->url(), [
            'content' => $content, 'locale' => 'es', 'version' => $version ?? $this->version(), ...$extra,
        ]);
    }

    public function test_el_mismo_guardado_repetido_no_da_conflicto(): void
    {
        $old = $this->version();
        // La imagen cambia de dirección al guardar: se compara lo enviado, no lo escrito
        $content = self::MARKDOWN . "\n\n![x](no-existe.png)";

        $version = $this->save($content, $old)->assertOk()->json('version');
        $this->save($content, $old)->assertOk()->assertJsonPath('version', $version);

        // Alguien guarda otra cosa después: ya sí es un conflicto
        $this->save(self::MARKDOWN . ' Otra.')->assertOk();
        $this->save($content, $old)->assertStatus(409);
    }

    public function test_el_conflicto_trae_el_texto_guardado(): void
    {
        $old = $this->version();
        $this->save(self::MARKDOWN, $old)->assertOk();

        $this->save('Mi texto', $old)->assertStatus(409)
            ->assertJsonPath('current.content', self::MARKDOWN)
            ->assertJsonPath('current.version', $this->version());
    }

    public function test_guarda_las_cinco_ultimas_versiones_anteriores(): void
    {
        foreach (range(1, 8) as $n) {
            $this->save("## Versión {$n}")->assertOk();
        }

        $url = route('posts.versions', ['post' => $this->post->id, 'locale' => 'es']);

        $contents = $this->getJson($url)->assertOk()->json('versions.*.content');
        $this->assertSame(array_map(fn($n) => "## Versión {$n}", [7, 6, 5, 4, 3]), $contents);

        $this->getJson(route('posts.versions', ['post' => $this->post->id, 'locale' => 'en']))->assertJsonPath('versions', []);
        $this->actingAs(User::factory()->editor()->create())->getJson($url)->assertForbidden();
    }

    public function test_subir_un_md_deja_copia_del_anterior(): void
    {
        $this->save(self::MARKDOWN)->assertOk();

        app(MarkdownService::class)->import($this->post->fresh(), 'es', '## Subido');

        $this->assertSame(self::MARKDOWN, app(ContentHistoryService::class)->all($this->post->fresh(), 'es')[0]['content']);
    }

    public function test_un_texto_mucho_mas_corto_pide_confirmacion(): void
    {
        $this->save("## Sección\n\n" . str_repeat('Texto largo. ', 60))->assertOk();

        $this->save('Corto')->assertStatus(428);
        $this->save('Corto', extra: ['confirm_short' => true])->assertOk();
    }

    public function test_lo_que_se_descarga_se_puede_volver_a_subir_igual(): void
    {
        $this->post->addMediaFromString(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='))
            ->usingFileName('foto.png')->usingName('foto')->toMediaCollection('gallery');
        $service = app(MarkdownService::class);
        $service->import($this->post->fresh(), 'es', $stored = "## A\n\n![alt](media:foto)\n");

        // El editor (y su descarga) lleva la dirección de la imagen, no su clave
        $downloaded = $service->source($this->post->fresh(), 'es')['content'];
        $this->assertStringNotContainsString('media:foto', $downloaded);

        $service->import($this->post->fresh(), 'es', $downloaded);
        $this->assertSame($stored, $service->raw($this->post->fresh())['es']);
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
