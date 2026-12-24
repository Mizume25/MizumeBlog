<?php

namespace Tests\Feature;

use App\Enums\ConsentContext;
use App\Models\ConsentTerm;
use App\Services\ConsentTermRecipeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Términos de los formularios como contenido por defecto: database/recipes/consent-terms.json.
 */
class ConsentTermRecipeTest extends TestCase
{
    use RefreshDatabase;

    private function recipe(): array
    {
        return json_decode(file_get_contents(database_path('recipes/consent-terms.json')), true)['terms'];
    }

    public function test_instala_los_terminos_de_la_receta_en_los_dos_idiomas(): void
    {
        $result = app(ConsentTermRecipeService::class)->install();

        $this->assertEqualsCanonicalizing(['post_create', 'entity_contribution'], $result['created']);
        $this->assertSame(count($this->recipe()), ConsentTerm::count());

        foreach (ConsentTerm::all() as $term) {
            $this->assertNotEmpty($term->getTranslation('body', 'es', false));
            $this->assertNotEmpty($term->getTranslation('body', 'en', false));
        }

        $this->assertSame([1, 2, 3], ConsentTerm::ofContext(ConsentContext::EntityContribution)->orderBy('position')->pluck('position')->all());
    }

    public function test_no_toca_lo_editado_en_el_backoffice_salvo_que_se_sobrescriba(): void
    {
        $service = app(ConsentTermRecipeService::class);
        $service->install();

        // Editado y uno borrado a propósito: una segunda instalación no los cambia ni lo recupera
        $edited = ConsentTerm::ofContext(ConsentContext::PostCreate)->orderBy('position')->first();
        $edited->update(['body' => ['es' => 'Editado', 'en' => 'Edited']]);
        ConsentTerm::ofContext(ConsentContext::PostCreate)->orderByDesc('position')->first()->delete();
        $count = ConsentTerm::count();

        $this->assertSame(['created' => [], 'replaced' => [], 'kept' => ['post_create', 'entity_contribution']], $service->install());
        $this->assertSame($count, ConsentTerm::count());
        $this->assertSame('Editado', $edited->fresh()->getTranslation('body', 'es'));

        $this->assertEqualsCanonicalizing(['post_create', 'entity_contribution'], $service->install(overwrite: true)['replaced']);
        $this->assertSame(count($this->recipe()), ConsentTerm::count());
        $this->assertFalse(ConsentTerm::where('body->es', 'Editado')->exists());
    }

    public function test_app_site_content_instala_los_que_faltan(): void
    {
        \App\Models\User::factory()->admin()->create();

        $this->artisan('app:site-content')->assertSuccessful();

        $this->assertSame(count($this->recipe()), ConsentTerm::count());
    }

    public function test_exportar_guarda_los_de_la_web_en_la_receta(): void
    {
        $root = storage_path('framework/testing/recipes-' . uniqid());
        File::copyDirectory(database_path('recipes'), $root);

        try {
            $service = new ConsentTermRecipeService($root);
            $service->install();

            // Sin cambios, la receta queda igual
            $service->export();
            $this->assertJsonStringEqualsJsonFile(database_path('recipes/consent-terms.json'), file_get_contents("{$root}/consent-terms.json"));

            ConsentTerm::create(['context' => ConsentContext::PostCreate, 'position' => 9, 'body' => ['es' => 'Nuevo', 'en' => 'New']]);

            $this->assertSame(count($this->recipe()) + 1, $service->export());
            $this->assertStringContainsString('"Nuevo"', file_get_contents("{$root}/consent-terms.json"));
        } finally {
            File::deleteDirectory($root);
        }
    }
}
