<?php

namespace Tests\Feature;

use App\Models\Quote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Citas: CRUD del backoffice (QuoteController, diálogo de la pestaña admin)
 * y la cita al azar compartida por HandleInertiaRequests.
 */
class QuoteCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['email_verified_at' => now()]);
    }

    private function quote(array $attributes = []): Quote
    {
        $quote = new Quote([
            'quote'         => ['es' => 'El silencio también es una respuesta.', 'en' => 'Silence is an answer too.'],
            'source_title'  => 'Obra de prueba',
            'source_author' => 'Autora de prueba',
            ...$attributes,
        ]);
        $quote->user()->associate($this->admin)->save();

        return $quote;
    }

    public function test_crear_una_cita_con_un_solo_idioma_y_limpia_espacios(): void
    {
        $this->actingAs($this->admin)
            ->post(route('panel.backoffice.quotes.store'), [
                'quote'         => ['es' => '  Todo lo que es, es en otro.  ', 'en' => ''],
                'source_title'  => '  La   Ética ',
                'source_author' => 'Spinoza',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $quote = Quote::sole();
        $this->assertSame(['es' => 'Todo lo que es, es en otro.'], $quote->getTranslations('quote'));
        $this->assertSame('La Ética', $quote->source_title);
        $this->assertTrue($quote->user->is($this->admin));
    }

    public function test_sin_ningun_idioma_ni_obra_no_se_crea(): void
    {
        $this->actingAs($this->admin)
            ->post(route('panel.backoffice.quotes.store'), ['quote' => ['es' => '', 'en' => ''], 'source_title' => '', 'source_author' => 'X'])
            ->assertSessionHasErrors(['quote.es', 'quote.en', 'source_title', 'source_author']);

        $this->assertSame(0, Quote::count());
    }

    public function test_editar_reemplaza_los_idiomas_y_los_datos(): void
    {
        $quote = $this->quote();

        $this->actingAs($this->admin)
            ->put(route('panel.backoffice.quotes.update', $quote), [
                'quote'         => ['es' => 'Nueva versión de la cita.'],
                'source_title'  => 'Otra obra',
                'source_author' => 'Otro autor',
            ])
            ->assertSessionHasNoErrors();

        $quote->refresh();
        // El inglés vaciado desaparece (replaceTranslations), no se queda el antiguo
        $this->assertSame(['es' => 'Nueva versión de la cita.'], $quote->getTranslations('quote'));
        $this->assertSame('Otro autor', $quote->source_author);
    }

    public function test_borrar_una_cita(): void
    {
        $quote = $this->quote();

        $this->actingAs($this->admin)
            ->delete(route('panel.backoffice.quotes.destroy', $quote))
            ->assertSessionHas('success');

        $this->assertModelMissing($quote);
    }

    public function test_solo_los_administradores_gestionan_citas(): void
    {
        $editor = User::factory()->editor()->create(['email_verified_at' => now()]);

        $this->actingAs($editor)
            ->post(route('panel.backoffice.quotes.store'), ['quote' => ['es' => 'Una cita cualquiera.'], 'source_title' => 'Obra', 'source_author' => 'Autor'])
            ->assertRedirect(route('forms.request'));

        $this->assertSame(0, Quote::count());
    }

    public function test_la_lista_del_dialogo_solo_llega_al_pedirla(): void
    {
        $this->quote();

        $this->actingAs($this->admin)
            ->get(route('panel.backoffice'))
            ->assertInertia(fn ($page) => $page->where('quoteCount', 1)->missing('quotes')
                ->reloadOnly('quotes', fn ($reload) => $reload->has('quotes', 1)
                    ->where('quotes.0.quote.en', 'Silence is an answer too.')));
    }

    public function test_la_cita_compartida_es_null_sin_citas_y_traducida_con_ellas(): void
    {
        $this->get(route('main'))->assertInertia(fn ($page) => $page->where('quote', null));

        $this->quote();

        $this->withUnencryptedCookie('lang', 'en')
            ->get(route('main'))
            ->assertInertia(fn ($page) => $page->where('quote.quote', 'Silence is an answer too.')
                ->where('quote.author', 'Autora de prueba')
                ->where('quote.title', 'Obra de prueba'));
    }
}
