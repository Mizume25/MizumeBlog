<?php

namespace Tests\Feature;

use App\Enums\RevisionAction;
use App\Models\Author;
use App\Models\EntityRevision;
use App\Models\Tag;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Títulos alternativos de las obras.
 * Tildes y mayúsculas en MariaDB se probaron a mano (SQLite no las trata igual): aquí, ASCII y kanji.
 */
class WorkSynonymsTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;
    private Author $author;
    private Tag $tag;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        config(['inertia.ssr.enabled' => false]);

        $this->editor = User::factory()->editor()->create();
        $this->author = Author::factory()->verified()->create();
        $this->tag = Tag::factory()->create();

        $this->actingAs($this->editor);
    }

    private function work(array $overrides = []): array
    {
        return [
            'title'    => ['es' => 'Ataque a los titanes', 'en' => 'Attack on Titan'],
            'abbreviation' => 'AOT',
            'category' => 'animemanga',
            'medium'   => 'manga',
            'authors'  => [$this->author->id],
            'tags'     => [$this->tag->id],
            ...$overrides,
        ];
    }

    public function test_se_guardan_limpios_y_sin_escapar(): void
    {
        $this->post(route('panel.works.store'), $this->work(['synonyms' => [
            '  Shingeki   no Kyojin ', 'SHINGEKI NO KYOJIN', '', 'attack on titan', 'aot', '進撃の巨人', 'Fate/zero',
        ]]))->assertSessionHasNoErrors();

        $work = Work::sole();

        // Sin espacios sobrantes, vacíos, repetidos ni iguales al título o a la abreviatura
        $this->assertSame(['Shingeki no Kyojin', '進撃の巨人', 'Fate/zero'], $work->synonyms);
        $this->assertSame('["Shingeki no Kyojin","進撃の巨人","Fate/zero"]', DB::table('works')->value('synonyms'));
    }

    public function test_una_obra_sin_titulos_alternativos_funciona_igual(): void
    {
        $this->post(route('panel.works.store'), $this->work())->assertSessionHasNoErrors();

        $work = Work::sole();
        $this->assertSame([], $work->synonyms);
        $this->assertNull(DB::table('works')->value('synonyms'));

        $this->get(route('panel.works.edit', $work))->assertOk();
        $this->get(route('works.show', $work))->assertInertia(fn(Assert $page) => $page->where('work.synonyms', []));
        $this->get(route('works.index', ['search' => 'titan']))->assertInertia(fn(Assert $page) => $page->where('paginated.total', 1));
    }

    public function test_limites(): void
    {
        $this->post(route('panel.works.store'), $this->work(['synonyms' => array_map(fn($i) => "Nombre {$i}", range(1, 31))]))
            ->assertSessionHasErrors('synonyms');

        $this->post(route('panel.works.store'), $this->work(['synonyms' => [str_repeat('a', 151)]]))
            ->assertSessionHasErrors('synonyms.0');

        $this->assertSame(0, Work::count());
    }

    public function test_se_encuentra_por_titulo_abreviatura_y_titulo_alternativo(): void
    {
        Work::factory()->create(['title' => ['en' => 'Attack on Titan'], 'abbreviation' => 'AOT', 'synonyms' => ['Shingeki no Kyojin', '進撃の巨人'], 'medium' => 'manga', 'category' => 'animemanga']);
        Work::factory()->create(['title' => ['en' => 'Dune'], 'synonyms' => [], 'medium' => 'libro', 'category' => 'literatura']);

        foreach (['titan' => 1, 'aot' => 1, 'shingeki' => 1, 'KYOJIN' => 1, '進撃' => 1, 'dune' => 1, '"' => 0, ',' => 0, '%' => 0, '[' => 0] as $term => $total) {
            $this->assertSame($total, Work::search($term)->count(), "Buscar «{$term}»");
        }

        // Junto con los filtros de categoría y medio
        $this->get(route('works.index', ['search' => 'shingeki', 'medium' => 'manga']))
            ->assertInertia(fn(Assert $page) => $page->where('paginated.total', 1));
        $this->get(route('works.index', ['search' => 'shingeki', 'medium' => 'libro']))
            ->assertInertia(fn(Assert $page) => $page->where('paginated.total', 0));
    }

    public function test_avisa_del_duplicado_por_titulo_alternativo_en_los_dos_sentidos(): void
    {
        Work::factory()->create(['title' => ['es' => 'Ataque a los titanes'], 'synonyms' => ['Shingeki no Kyojin', 'SnK'], 'category' => 'animemanga', 'medium' => 'manga']);

        // El título nuevo coincide con un alternativo guardado
        $this->post(route('panel.works.store'), $this->work(['title' => ['en' => 'Shingeki no Kyojin'], 'abbreviation' => null]))
            ->assertSessionHasErrors('confirm_duplicate');

        // Un alternativo nuevo coincide con el título guardado (SQLite distingue mayúsculas al comparar títulos; MariaDB no)
        $this->post(route('panel.works.store'), $this->work(['title' => ['en' => 'AoT'], 'abbreviation' => null, 'synonyms' => ['Ataque a los titanes']]))
            ->assertSessionHasErrors('confirm_duplicate');

        // Siglas cortas o coincidencias parciales: no
        $this->post(route('panel.works.store'), $this->work(['title' => ['en' => 'Saturday Night Kids'], 'abbreviation' => null, 'synonyms' => ['SnK', 'Shingeki']]))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Work::count());
    }

    public function test_cambiar_la_lista_deja_un_ticket_legible(): void
    {
        $this->post(route('panel.works.store'), $this->work(['synonyms' => ['Shingeki no Kyojin']]))->assertSessionHasNoErrors();
        $work = Work::sole();
        EntityRevision::query()->delete();

        $this->put(route('panel.works.update', $work), $this->work(['synonyms' => ['Shingeki no Kyojin', 'Ataque dos Titãs']]))
            ->assertSessionHasNoErrors();

        $ticket = EntityRevision::sole();
        $this->assertSame(RevisionAction::Update, $ticket->action);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('panel.backoffice.tickets.show', $ticket))
            ->assertInertia(fn(Assert $page) => $page->where('ticket.changes', fn($changes) => collect($changes)->contains(fn($change) =>
                $change['field'] === 'synonyms'
                && $change['old'] === 'Shingeki no Kyojin'
                && $change['new'] === 'Shingeki no Kyojin · Ataque dos Titãs')));

        // Vaciarla también
        $this->actingAs($this->editor)->put(route('panel.works.update', $work), $this->work())->assertSessionHasNoErrors();
        $this->assertSame([], $work->fresh()->synonyms);
    }
}
