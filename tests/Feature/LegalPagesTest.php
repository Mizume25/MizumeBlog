<?php

namespace Tests\Feature;

use App\Models\User;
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
}
