<?php

namespace Tests\Feature;

use App\Enums\ConsentContext;
use App\Models\ConsentTerm;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Condiciones de las fichas compartidas: se piden en todos sus formularios hasta que se aceptan una vez. */
class CommunityTermsTest extends TestCase
{
    use RefreshDatabase;

    private const FORMS = ['panel.tags.manage', 'panel.works.create', 'panel.authors.create', 'panel.series.create', 'panel.media.create'];

    private User $editor;
    private ConsentTerm $term;

    protected function setUp(): void
    {
        parent::setUp();

        config(['inertia.ssr.enabled' => false]);
        Storage::fake('public');

        $this->editor = User::factory()->editor()->create();
        $this->term = ConsentTerm::create([
            'context' => ConsentContext::EntityContribution, 'body' => ['es' => 'Datos reales.', 'en' => 'Real data.'], 'active' => true,
        ]);
    }

    private function assertAsked(bool $asked): void
    {
        foreach (self::FORMS as $form) {
            $this->actingAs($this->editor->fresh())->get(route($form))->assertOk()
                ->assertInertia(fn(Assert $page) => $page->has('consentTerms', 1)->where('needsCommunityTerms', $asked));
        }
    }

    private function tag(array $data)
    {
        return $this->actingAs($this->editor->fresh())->post(route('panel.tags.store'), ['name' => ['es' => 'Misterio', 'en' => 'Mystery'], ...$data]);
    }

    public function test_se_piden_en_todas_las_fichas_hasta_aceptarlas_una_vez(): void
    {
        $this->assertAsked(true);

        $this->tag([])->assertSessionHasErrors('accept_terms');
        $this->assertSame(0, Tag::count());

        $this->tag(['accept_terms' => [$this->term->id]])->assertSessionHasNoErrors();
        $this->assertAsked(false);
    }

    public function test_si_cambian_se_vuelven_a_pedir(): void
    {
        $this->editor->acceptCommunityTerms();
        $this->assertAsked(false);

        $this->travel(1)->minutes();
        $this->term->replaceTranslations('body', ['es' => 'Datos reales y neutros.', 'en' => 'Real, neutral data.']);
        $this->term->save();

        $this->assertAsked(true);
    }
}
