<?php

namespace Tests\Feature;

use App\Enums\ConsentContext;
use App\Models\ConsentTerm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * Ciclo de vida de los términos y condiciones de uso (consent_terms) desde el backoffice:
 * crear, editar y borrar, cada acción con su mensaje (lang/{es,en}/entities.php › consent_terms).
 */
class ConsentTermLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private const BODY_ES = 'Responsabilidad. Lo que publicas es tuyo y respondes de ello.';
    private const BODY_EN = 'Responsibility. What you publish is yours and you answer for it.';

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function term(array $attributes = []): ConsentTerm
    {
        return ConsentTerm::create([
            'context'  => ConsentContext::PostCreate,
            'body'     => ['es' => self::BODY_ES, 'en' => self::BODY_EN],
            'position' => 0,
            'active'   => true,
            ...$attributes,
        ]);
    }

    /** Mismo recorte que ConsentTermController::excerpt() */
    private function excerpt(string $body): string
    {
        return Str::limit($body, 40);
    }

    public function test_admin_ve_las_paginas_de_crear_y_editar_y_la_lista(): void
    {
        $admin = $this->admin();
        $term = $this->term();

        $this->actingAs($admin)->get(route('panel.backoffice.consent-terms.create'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('panel/backoffice/consent-terms/create', false));

        $this->actingAs($admin)->get(route('panel.backoffice.consent-terms.edit', $term))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('panel/backoffice/consent-terms/edit', false)
                ->where('term.id', $term->id)
                ->where('term.body.es', self::BODY_ES)
                ->where('term.body.en', self::BODY_EN));

        $this->actingAs($admin)->get(route('panel.backoffice.accessibility'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('panel/backoffice/accessibility', false)
                ->has('termsList', 1));
    }

    public function test_crear_guarda_el_termino_vuelve_a_accesibilidad_y_avisa(): void
    {
        $this->actingAs($this->admin())
            ->post(route('panel.backoffice.consent-terms.store'), [
                'context' => 'entity_contribution',
                'body'    => ['es' => self::BODY_ES],
                'active'  => true,
                // Sin posición: el servidor pone 0
            ])
            ->assertRedirect(route('panel.backoffice.accessibility'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', __('entities.consent_terms.create', ['name' => $this->excerpt(self::BODY_ES)]));

        $term = ConsentTerm::sole();

        $this->assertSame(ConsentContext::EntityContribution, $term->context);
        $this->assertSame(0, $term->position);
        $this->assertTrue($term->active);
        $this->assertSame(['es' => self::BODY_ES], $term->getTranslations('body'));
    }

    public function test_editar_guarda_los_cambios_vuelve_atras_y_avisa(): void
    {
        $term = $this->term();
        $edit = route('panel.backoffice.consent-terms.edit', $term);

        $this->actingAs($this->admin())
            ->from($edit)
            ->put(route('panel.backoffice.consent-terms.update', $term), [
                'context'  => 'entity_contribution',
                // Se vacía el castellano: con replaceTranslations deja de existir
                'body'     => ['en' => self::BODY_EN],
                'position' => 3,
                'active'   => false,
            ])
            ->assertRedirect($edit)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', __('entities.consent_terms.edit', ['name' => $this->excerpt(self::BODY_EN)]));

        $term->refresh();

        $this->assertSame(ConsentContext::EntityContribution, $term->context);
        $this->assertSame(3, $term->position);
        $this->assertFalse($term->active);
        $this->assertSame(['en' => self::BODY_EN], $term->getTranslations('body'));
    }

    public function test_borrar_elimina_el_termino_vuelve_a_accesibilidad_y_avisa(): void
    {
        $term = $this->term();

        $this->actingAs($this->admin())
            ->delete(route('panel.backoffice.consent-terms.destroy', $term))
            ->assertRedirect(route('panel.backoffice.accessibility'))
            ->assertSessionHas('success', __('entities.consent_terms.delete', ['name' => $this->excerpt(self::BODY_ES)]));

        $this->assertModelMissing($term);
    }

    public function test_el_mensaje_sale_en_el_idioma_del_usuario(): void
    {
        $term = $this->term();

        $this->actingAs($this->admin())
            ->withUnencryptedCookie('lang', 'en')
            ->delete(route('panel.backoffice.consent-terms.destroy', $term))
            ->assertSessionHas('success', 'The term "' . $this->excerpt(self::BODY_EN) . '" has been deleted successfully.');
    }

    public function test_datos_invalidos_no_guardan_y_marcan_cada_campo(): void
    {
        $this->actingAs($this->admin())
            ->post(route('panel.backoffice.consent-terms.store'), [
                'context'  => 'nope',
                'body'     => ['es' => 'corto'],
                'position' => -1,
            ])
            ->assertSessionHasErrors(['context', 'body.es', 'position', 'active']);

        // Sin texto en ningún idioma
        $this->actingAs($this->admin())
            ->post(route('panel.backoffice.consent-terms.store'), [
                'context' => 'post_create',
                'body'    => ['es' => '', 'en' => ''],
                'active'  => true,
            ])
            ->assertSessionHasErrors(['body.es', 'body.en']);

        $this->assertDatabaseCount('consent_terms', 0);
    }

    public function test_solo_los_administradores_gestionan_los_terminos(): void
    {
        $term = $this->term();
        $editor = User::factory()->editor()->create();

        // RoleMiddleware (role:admin) no da 403: redirige a forms.request con su aviso
        $denied = fn ($response) => $response
            ->assertRedirect(route('forms.request'))
            ->assertSessionHas('error', __('access.role_denied'));

        $denied($this->actingAs($editor)->get(route('panel.backoffice.consent-terms.create')));
        $denied($this->actingAs($editor)->post(route('panel.backoffice.consent-terms.store'), [
            'context' => 'post_create', 'body' => ['es' => self::BODY_ES], 'active' => true,
        ]));
        $denied($this->actingAs($editor)->put(route('panel.backoffice.consent-terms.update', $term), [
            'context' => 'post_create', 'body' => ['es' => self::BODY_ES], 'active' => false,
        ]));
        $denied($this->actingAs($editor)->delete(route('panel.backoffice.consent-terms.destroy', $term)));

        $this->assertDatabaseCount('consent_terms', 1);

        $this->assertModelExists($term);
        $this->assertTrue($term->fresh()->active);
    }
}
