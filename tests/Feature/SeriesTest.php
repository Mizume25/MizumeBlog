<?php

namespace Tests\Feature;

use App\Enums\EntityStatus;
use App\Enums\RevisionAction;
use App\Models\Author;
use App\Models\EntityRevision;
use App\Models\Series;
use App\Models\Tag;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Series que agrupan obras y universos que agrupan series (una sola tabla, dos niveles). Se gestionan en el taller. */
class SeriesTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;
    private User $admin;
    private Author $author;
    private Tag $tag;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        config(['inertia.ssr.enabled' => false]);

        $this->editor = User::factory()->editor()->create();
        $this->admin = User::factory()->admin()->create(['email_verified_at' => now()]);
        $this->author = Author::factory()->verified()->create();
        $this->tag = Tag::factory()->create();

        $this->actingAs($this->editor);
    }

    private function workForm(array $overrides = []): array
    {
        return [
            'title'    => ['es' => 'Umineko', 'en' => 'Umineko'],
            'category' => 'animemanga',
            'medium'   => 'manga',
            'authors'  => [$this->author->id],
            'tags'     => [$this->tag->id],
            ...$overrides,
        ];
    }

    private function work(string $title, ?Series $series = null, string $medium = 'novela_visual', ?string $date = null): Work
    {
        return Work::factory()->create([
            'title' => ['es' => $title, 'en' => $title], 'category' => 'animemanga', 'medium' => $medium,
            'series_id' => $series?->id, 'publish_date' => $date ?? '2015-01-01', 'synonyms' => [],
        ]);
    }

    private function store(array $data)
    {
        return $this->post(route('panel.series.store'), $data);
    }

    private function update(Series $root, array $data)
    {
        return $this->put(route('panel.series.update', $root), $data);
    }

    public function test_sin_universo_se_crea_una_serie_con_sus_obras_y_un_ticket(): void
    {
        [$uta, $toki] = [$this->work('Sakura no Uta'), $this->work('Sakura no Toki')];
        EntityRevision::query()->delete();

        $this->store(['universe' => '', 'series' => [[
            'name' => ' Sakura no  Series ', 'works' => [$uta->id, $toki->id], 'cover' => UploadedFile::fake()->image('cover.jpg'),
        ]]])->assertSessionHasNoErrors()->assertRedirect(route('panel.series.edit', Series::sole()));

        $series = Series::sole();
        $this->assertSame('Sakura no Series', $series->name);
        $this->assertNull($series->parent_id);
        $this->assertNotNull($series->cover_url);
        $this->assertSame(EntityStatus::Pending, $series->status);
        $this->assertSame($this->editor->id, $series->created_by);
        $this->assertSame(2, $series->works()->count());

        $ticket = EntityRevision::sole();
        $this->assertSame(['series', RevisionAction::Create], [$ticket->revisable_type, $ticket->action]);
        $this->assertEqualsCanonicalizing(['name', 'works', 'cover'], $ticket->changedFields());

        // El administrador lo ve con los títulos y, al aceptarlo, la serie queda moderada
        $this->actingAs($this->admin)->get(route('panel.backoffice.tickets.show', $ticket))->assertInertia(fn(Assert $page) => $page
            ->where('ticket.name', 'Sakura no Series')
            ->where('ticket.edit_url', route('panel.series.edit', $series))
            ->where('ticket.changes', fn($changes) => collect($changes)->firstWhere('field', 'works')['new'] === ['Sakura no Uta', 'Sakura no Toki']));
        $this->get(route('panel.backoffice.tickets', ['type' => 'series', 'search' => 'sakura']))->assertOk();
        $this->put(route('panel.backoffice.tickets.approve', $ticket));
        $this->assertTrue($series->fresh()->isVerified());
    }

    public function test_con_universo_agrupa_varias_series(): void
    {
        $night = $this->work('Fate/stay night');
        $moon = $this->work('Tsukihime');

        // Sin nombre de universo no puede haber varias
        $this->store(['series' => [['name' => 'Fate'], ['name' => 'Tsukihime']]])->assertSessionHasErrors('series');

        $this->store(['universe' => 'Nasuverso', 'series' => [
            ['name' => 'Fate', 'works' => [$night->id]],
            ['name' => 'Tsukihime', 'works' => [$moon->id]],
        ]])->assertSessionHasNoErrors();

        $universe = Series::named('nasuverso')->sole();
        $this->assertSame(['Fate', 'Tsukihime'], $universe->children()->orderBy('name')->pluck('name')->all());
        $this->assertSame('Fate', $night->fresh()->series->name);

        // Una serie del universo abre el formulario de su universo
        $fate = Series::named('fate')->sole();
        $this->get(route('panel.series.edit', $fate))->assertRedirect(route('panel.series.edit', $universe));
        $this->get(route('panel.series.edit', $universe))->assertInertia(fn(Assert $page) => $page
            ->where('record.universe.name', 'Nasuverso')
            ->has('record.series', 2)
            ->where('record.series.0.works', [$night->id])
            // Un universo no admite obras: no sale en los selectores
            ->where('options', fn($options) => collect($options)->pluck('name')->all() === ['Fate', 'Tsukihime']));

        $this->get(route('panel.workshop.series', ['search' => 'tsuki']))->assertInertia(fn(Assert $page) => $page
            ->has('paginated.data', 1)
            ->where('paginated.data.0.name', 'Nasuverso')
            ->where('paginated.data.0.children.0.works_count', 1));
    }

    public function test_una_serie_suelta_entra_en_un_universo_y_vuelve_a_salir(): void
    {
        $work = $this->work('Fate/Zero');
        $this->store(['series' => [['name' => 'Fate', 'works' => [$work->id]]]]);
        $fate = Series::sole();
        EntityRevision::query()->delete();

        // Se escribe el universo al editarla: la serie es la misma, ahora dentro
        $this->update($fate, ['universe' => 'Nasuverso', 'series' => [
            ['id' => $fate->id, 'name' => 'Fate', 'works' => [$work->id]],
            ['name' => 'Mahoyo', 'works' => []],
        ]])->assertSessionHasNoErrors();
        $universe = Series::named('Nasuverso')->sole();
        $this->assertSame($universe->id, $fate->fresh()->parent_id);
        $this->assertSame($fate->id, $work->fresh()->series_id);
        // Un ticket por ficha que cambia
        $this->assertSame(3, EntityRevision::count());

        // Guardar sin cambios no deja tickets
        EntityRevision::query()->delete();
        $mahoyo = Series::named('Mahoyo')->sole();
        $this->update($universe, ['universe' => 'Nasuverso', 'series' => [
            ['id' => $fate->id, 'name' => 'Fate', 'works' => [$work->id]], ['id' => $mahoyo->id, 'name' => 'Mahoyo'],
        ]])->assertSessionHasNoErrors();
        $this->assertSame(0, EntityRevision::count());

        // Quitarla del formulario la deja suelta, con sus obras
        $this->update($universe, ['universe' => 'Nasuverso', 'series' => [['id' => $mahoyo->id, 'name' => 'Mahoyo']]])->assertSessionHasNoErrors();
        $this->assertNull($fate->fresh()->parent_id);
        $this->assertSame($fate->id, $work->fresh()->series_id);

        // Vaciar el universo: se borra y queda su serie
        $this->update($universe, ['universe' => '', 'series' => [['id' => $mahoyo->id, 'name' => 'Mahoyo']]])
            ->assertSessionHasNoErrors()->assertRedirect(route('panel.series.edit', $mahoyo));
        $this->assertSoftDeleted($universe);
        $this->assertNull($mahoyo->fresh()->parent_id);
    }

    public function test_no_repite_nombres_ni_mueve_series_de_otro_universo(): void
    {
        $this->store(['universe' => 'Nasuverso', 'series' => [['name' => 'Fate']]]);
        $universe = Series::named('Nasuverso')->sole();
        $fate = Series::named('Fate')->sole();

        $this->store(['series' => [['name' => 'FATE']]])->assertSessionHasErrors('series.0.name');
        $this->store(['universe' => 'nasuverso', 'series' => [['name' => 'Otra']]])->assertSessionHasErrors('universe');
        $this->store(['universe' => 'X1', 'series' => [['name' => 'A1'], ['name' => 'a1']]])->assertSessionHasErrors('series.1.name');
        // Ni la de otro universo ni un universo entero
        $this->store(['universe' => 'X1', 'series' => [['id' => $fate->id, 'name' => 'Fate']]])->assertSessionHasErrors('series.0.name');
        $this->store(['universe' => 'X1', 'series' => [['id' => $universe->id, 'name' => 'Nasuverso']]])->assertSessionHasErrors('series.0.name');
        // La misma obra en dos series
        $work = $this->work('Tsukihime');
        $this->store(['universe' => 'X1', 'series' => [['name' => 'A1', 'works' => [$work->id]], ['name' => 'B1', 'works' => [$work->id]]]])->assertSessionHasErrors('series.0.works.0');

        $this->assertSame(2, Series::count());
    }

    public function test_borrar_no_borra_lo_que_contiene_y_se_puede_restaurar(): void
    {
        $work = $this->work('Tsukihime');
        $this->store(['series' => [['name' => 'Tsukihime', 'works' => [$work->id]]]]);
        $series = Series::sole();

        $this->delete(route('panel.series.destroy', $series))->assertRedirect(route('panel.workshop.series'));
        $this->assertSoftDeleted($series);
        $this->assertNull($work->fresh()->series);

        // Guardar la obra mientras tanto no pierde la serie; su nombre queda libre
        $this->put(route('panel.works.update', $work), $this->workForm(['title' => ['es' => 'Tsukihime', 'en' => 'Tsukihime'], 'medium' => 'novela_visual']))->assertSessionHasNoErrors();

        $ticket = EntityRevision::where('action', RevisionAction::Delete)->sole();
        $this->actingAs($this->admin)->put(route('panel.backoffice.tickets.restore', $ticket));
        $this->assertSame($series->id, $work->fresh()->series->id);
    }

    public function test_solo_editores_y_administradores(): void
    {
        $series = Series::create(['name' => 'Fate']);

        $this->actingAs(User::factory()->create());
        $this->get(route('panel.workshop.series'))->assertRedirect();
        $this->store(['series' => [['name' => 'Otra']]]);
        $this->delete(route('panel.series.destroy', $series));

        $this->assertSame(['Fate'], Series::pluck('name')->all());
    }

    public function test_la_obra_elige_una_serie_que_existe(): void
    {
        $universe = Series::create(['name' => 'When They Cry']);
        $series = Series::create(['name' => 'Umineko', 'parent_id' => $universe->id]);

        $this->post(route('panel.works.store'), $this->workForm(['series_id' => $universe->id]))->assertSessionHasErrors('series_id');
        $this->post(route('panel.works.store'), $this->workForm(['series_id' => 9999]))->assertSessionHasErrors('series_id');
        $this->post(route('panel.works.store'), $this->workForm(['series_id' => $series->id]))->assertSessionHasNoErrors();

        // Misma historia, otro medio: es otra obra y no salta el aviso de duplicado
        $this->post(route('panel.works.store'), $this->workForm(['medium' => 'anime', 'series_id' => $series->id]))->assertSessionHasNoErrors();
        $this->assertSame(2, $series->works()->count());

        // Mismo medio: sí salta
        $this->post(route('panel.works.store'), $this->workForm())->assertSessionHasErrors('confirm_duplicate');

        // En literatura el medio no distingue: el mismo texto puede estar como libro o como novela
        $novel = ['title' => ['es' => 'Dune', 'en' => 'Dune'], 'category' => 'literatura'];
        $this->post(route('panel.works.store'), $this->workForm([...$novel, 'medium' => 'novela']))->assertSessionHasNoErrors();
        $this->post(route('panel.works.store'), $this->workForm([...$novel, 'medium' => 'libro']))->assertSessionHasErrors('confirm_duplicate');
    }

    public function test_cambiar_de_serie_desde_la_obra_queda_en_su_ticket_con_el_nombre(): void
    {
        $work = $this->work('Sakura no Uta');
        $series = Series::create(['name' => 'Sakura no Series']);
        EntityRevision::query()->delete();

        $this->put(route('panel.works.update', $work), $this->workForm(['title' => ['es' => 'Sakura no Uta', 'en' => ''], 'series_id' => $series->id]))->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->get(route('panel.backoffice.tickets.show', EntityRevision::sole()))
            ->assertInertia(fn(Assert $page) => $page->where('ticket.changes', fn($changes) => collect($changes)->contains(
                fn($change) => $change['field'] === 'series_id' && $change['old'] === null && $change['new'] === 'Sakura no Series',
            )));

        // Vaciar el campo la saca de la serie
        $this->put(route('panel.works.update', $work), $this->workForm(['series_id' => '']))->assertSessionHasNoErrors();
        $this->assertNull($work->fresh()->series_id);
    }

    public function test_la_ficha_ensena_su_serie_y_su_universo(): void
    {
        $universe = Series::create(['name' => 'Nasuverso']);
        $fate = Series::create(['name' => 'Fate', 'parent_id' => $universe->id]);
        $witch = Series::create(['name' => 'Mahoyo', 'parent_id' => $universe->id]);
        Series::create(['name' => 'Vacía', 'parent_id' => $universe->id]);

        $zero = $this->work('Fate/Zero', $fate, 'novela_ligera', '2006-12-29');
        $night = $this->work('Fate/stay night', $fate, 'novela_visual', '2004-01-30');
        $this->work('Witch on the Holy Night', $witch);

        $this->get(route('works.show', $zero))->assertInertia(fn(Assert $page) => $page
            ->has('work.groups', 2)
            // Su serie, por fecha
            ->where('work.groups.0.name', 'Fate')
            ->where('work.groups.0.works.0.id', $night->id)
            ->where('work.groups.0.works.1.year', 2006)
            // El universo: las otras series con obras; ni la propia ni las vacías
            ->where('work.groups.1.name', 'Nasuverso')
            ->has('work.groups.1.series', 1)
            ->where('work.groups.1.series.0', ['id' => $witch->id, 'name' => 'Mahoyo', 'total' => 1]));

        // El listado de un universo trae las obras de sus series; el buscador lo encuentra por nombre
        $this->get(route('works.index', ['series' => $fate->id]))->assertInertia(fn(Assert $page) => $page->has('paginated.data', 2)
            // El filtro ofrece series y universos; las vacías no
            ->where('series', fn($options) => collect($options)->pluck('universe', 'name')->all() === ['Fate' => false, 'Mahoyo' => false, 'Nasuverso' => true]));
        $this->get(route('works.index', ['series' => $universe->id]))->assertInertia(fn(Assert $page) => $page->has('paginated.data', 3));
        $this->get(route('works.index', ['search' => 'nasuverso']))->assertInertia(fn(Assert $page) => $page->has('paginated.data', 3));
    }

    public function test_un_titulo_repetido_se_distingue_por_su_medio_en_los_selectores(): void
    {
        $this->work('Umineko', null, 'manga');
        $this->work('Umineko', null, 'novela_visual');
        $this->work('Dune', null, 'pelicula');

        $this->assertEqualsCanonicalizing(['Dune', 'Umineko · Manga', 'Umineko · Novela visual'], Work::options()->pluck('title')->all());
    }
}
