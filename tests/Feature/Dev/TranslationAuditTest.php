<?php

namespace Tests\Feature;

use App\Models\AccessibilityReview;
use App\Models\Author;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Models\Work;
use App\Services\MarkdownService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Accesibilidad multilenguaje: un aviso al día con lo que falta en es/en (accessibility:translations).
 */
class TranslationAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    private function review(): ?AccessibilityReview
    {
        $this->artisan('accessibility:translations')->assertSuccessful();

        return AccessibilityReview::pending()->first();
    }

    public function test_sin_faltas_no_hay_aviso(): void
    {
        Work::factory()->create();
        Tag::factory()->create();

        $this->assertNull($this->review());
        $this->assertSame(0, AccessibilityReview::count());
    }

    public function test_avisa_solo_de_los_campos_que_importan(): void
    {
        // Opcionales vacíos: no cuentan
        Work::factory()->create(['publish_date' => null, 'abbreviation' => null]);

        $work = Work::factory()->create(['sinopsi' => ['es' => 'Una sinopsis en español sin traducir todavía.']]);
        $tag = Tag::factory()->create(['name' => ['es' => 'Ciencia ficción', 'en' => '']]);
        $author = Author::factory()->create(['description' => ['en' => 'Only in English']]);

        $review = $this->review();

        $this->assertNotNull($review);
        $this->assertSame(3, $review->total);
        $this->assertSame('Accesibilidad multilenguaje — ' . today()->toDateString(), $review->name());

        $items = collect($review->items)->keyBy(fn(array $item) => "{$item['type']}:{$item['id']}");
        $this->assertSame(['sinopsi' => ['en']], $items["work:{$work->id}"]['missing']);
        $this->assertSame(['name' => ['en']], $items["tag:{$tag->id}"]['missing']);
        $this->assertSame(['description' => ['es']], $items["author:{$author->id}"]['missing']);
    }

    public function test_revisa_el_contenido_de_los_textos_del_sitio_pero_no_los_posts_de_editores(): void
    {
        $page = Post::factory()->policy()->create();
        app(MarkdownService::class)->import($page, 'es', "# Política\n\nSolo en español.");

        // Artículo de un editor sin traducir: es suyo, no se revisa
        Post::factory()->forWork(Work::factory()->create())->create(['title' => ['es' => 'Mi lectura']]);

        $review = $this->review();

        $this->assertSame(1, $review->total);
        $this->assertSame('page', $review->items[0]['type']);
        $this->assertSame(['en'], $review->items[0]['missing']['content']);
    }

    public function test_dry_run_enseña_la_lista_sin_crear_aviso(): void
    {
        Tag::factory()->create(['name' => ['es' => 'Misterio']]);

        $this->artisan('accessibility:translations', ['--dry-run' => true])
            ->expectsOutputToContain('Misterio')
            ->assertSuccessful();

        $this->assertSame(0, AccessibilityReview::count());
    }

    public function test_el_aviso_de_hoy_cierra_el_de_ayer(): void
    {
        Tag::factory()->create(['name' => ['es' => 'Misterio']]);

        $this->travel(-1)->days();
        $yesterday = $this->review();
        $this->travelBack();

        $today = $this->review();

        $this->assertNotSame($yesterday->id, $today->id);
        $this->assertFalse($yesterday->fresh()->isPending());
        $this->assertNull($yesterday->fresh()->resolved_by);
        $this->assertSame(1, AccessibilityReview::pending()->count());
    }

    public function test_si_ya_no_falta_nada_se_cierra_el_pendiente(): void
    {
        $tag = Tag::factory()->create(['name' => ['es' => 'Misterio']]);
        $review = $this->review();

        $tag->setTranslation('name', 'en', 'Mystery')->save();

        $this->assertNull($this->review());
        $this->assertFalse($review->fresh()->isPending());
    }

    public function test_el_administrador_lo_ve_en_el_backoffice_y_lo_marca_como_revisado(): void
    {
        $tag = Tag::factory()->create(['name' => ['es' => 'Misterio']]);
        $review = $this->review();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('panel.backoffice.accessibility'))
            ->assertOk()
            ->assertInertia(fn($page) => $page
                ->where('counts.accessibility', 1)
                ->where('reviews.0.id', $review->id)
                ->where('reviews.0.items.0.id', $tag->id)
                ->where('reviews.0.items.0.edit_url', route('panel.tags.manage', ['search' => 'Misterio'])));

        $this->actingAs($admin)
            ->put(route('panel.backoffice.accessibility.resolve', $review))
            ->assertSessionHas('success');

        $this->assertFalse($review->fresh()->isPending());
        $this->assertSame($admin->id, $review->fresh()->resolved_by);
    }

    public function test_el_boton_revisar_ahora_crea_el_aviso_de_hoy(): void
    {
        Tag::factory()->create(['name' => ['es' => 'Misterio']]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('panel.backoffice.accessibility.audit'))->assertSessionHas('success');

        $this->assertSame(1, AccessibilityReview::pending()->sole()->total);
    }

    public function test_un_editor_no_puede_cerrarlo(): void
    {
        Tag::factory()->create(['name' => ['es' => 'Misterio']]);
        $review = $this->review();

        $this->actingAs(User::factory()->editor()->create())
            ->put(route('panel.backoffice.accessibility.resolve', $review))
            ->assertRedirect();

        $this->assertTrue($review->fresh()->isPending());
    }
}
