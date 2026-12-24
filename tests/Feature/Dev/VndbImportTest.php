<?php

namespace Tests\Feature;

use App\DTO\Vndb\VndbWork;
use App\Enums\ExternalSource;
use App\Enums\RevisionAction;
use App\Models\Author;
use App\Models\EntityRevision;
use App\Models\Tag;
use App\Models\User;
use App\Models\Work;
use App\Services\External\Api\Vndb;
use App\Services\External\Mappers\VndbMapper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Crear novelas visuales desde VNDB. Nunca se le llama de verdad (Http::fake). */
class VndbImportTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.vndb.enabled' => true, 'services.vndb.copy_covers' => false, 'inertia.ssr.enabled' => false]);

        Storage::fake('public');
        Http::preventStrayRequests();

        $this->editor = User::factory()->editor()->create();
    }

    /** Respuesta de POST /vn con la forma real de VNDB (Steins;Gate, probada el 2026-12-20) */
    private function novel(array $overrides = []): array
    {
        return [
            'id'             => 'v2002',
            'title'          => 'STEINS;GATE',
            'alttitle'       => null,
            'released'       => '2009-10-15',
            'devstatus'      => 0,
            'length_minutes' => 2624,
            'description'    => "[b]-Decide The Fate-[/b]\nSteins;Gate follows a rag-tag band of students.[spoiler]Someone dies.[/spoiler]\n\n[From [url=https://store.steampowered.com/app/412830/]Steam[/url]]",
            'aliases'        => ['シュタゲ', 'S;G', 'steins;gate'],
            'titles'         => [
                ['lang' => 'en', 'title' => 'Steins;Gate', 'latin' => null, 'official' => true],
                ['lang' => 'es', 'title' => 'La puerta de Steins', 'latin' => null, 'official' => false],
                ['lang' => 'ko', 'title' => '슈타인즈 게이트', 'latin' => "Syutainjeu Geiteu", 'official' => true],
            ],
            'developers'     => [['id' => 'p42', 'name' => 'NITRO PLUS', 'description' => null], ['id' => 'p146', 'name' => 'MAGES.', 'description' => null]],
            'staff'          => [
                ['id' => 's552', 'eid' => null, 'role' => 'scenario', 'note' => null, 'name' => 'Hayashi Naotaka', 'description' => 'Scenario writer.'],
                ['id' => 's552', 'eid' => null, 'role' => 'scenario', 'note' => 'Main', 'name' => 'Hayashi Naotaka', 'description' => null],
                ['id' => 's1', 'eid' => null, 'role' => 'scenario', 'note' => 'Assistant', 'name' => 'Ayudante Uno', 'description' => null],
                ['id' => 's2', 'eid' => 0, 'role' => 'scenario', 'note' => null, 'name' => 'Traductor Dos', 'description' => null],
                ['id' => 's3', 'eid' => null, 'role' => 'director', 'note' => null, 'name' => 'Matsubara Tatsuya', 'description' => null],
            ],
            'tags'           => [
                ['name' => 'Low Rated', 'category' => 'cont', 'rating' => 1.1, 'spoiler' => 0, 'lie' => false],
                ['name' => 'Time Travel', 'category' => 'cont', 'rating' => 2.9, 'spoiler' => 0, 'lie' => false],
                ['name' => 'Tragedy', 'category' => 'cont', 'rating' => 3, 'spoiler' => 1, 'lie' => false],
                ['name' => 'Fake', 'category' => 'cont', 'rating' => 3, 'spoiler' => 0, 'lie' => true],
                ['name' => 'Sexual Thing', 'category' => 'ero', 'rating' => 3, 'spoiler' => 0, 'lie' => false],
                ['name' => 'Multiple Endings', 'category' => 'tech', 'rating' => 3, 'spoiler' => 0, 'lie' => false],
            ],
            'extlinks'       => [
                ['name' => 'enwiki', 'label' => 'Wikipedia (en)', 'url' => 'https://en.wikipedia.org/wiki/Steins;Gate'],
                ['name' => 'jawiki', 'label' => 'Wikipedia (ja)', 'url' => 'https://ja.wikipedia.org/wiki/STEINS;GATE'],
                ['name' => 'howlongtobeat', 'label' => 'HowLongToBeat', 'url' => 'http://howlongtobeat.com/game.php?id=9207'],
            ],
            'image'          => ['url' => 'https://t.vndb.org/cv/19/77819.jpg', 'thumbnail' => 'https://t.vndb.org/cv.t/19/77819.jpg', 'sexual' => 0, 'violence' => 0.1, 'votecount' => 14],
            ...$overrides,
        ];
    }

    private function fake(array ...$novels): void
    {
        Http::fake(['api.vndb.org/*' => Http::response(['more' => false, 'results' => $novels])]);
    }

    private function map(array $overrides = []): \App\DTO\Imported\ImportedWork
    {
        return VndbMapper::toImported(VndbWork::fromApi($this->novel($overrides)));
    }

    private function import(array $data = []): TestResponse
    {
        return $this->post(route('panel.vndb.import'), ['id' => 'v2002', ...$data]);
    }

    public function test_el_mapper_convierte_a_nuestros_campos(): void
    {
        $imported = $this->map();

        $this->assertSame('Steins;Gate', $imported->title);
        $this->assertNull($imported->titleEs, 'El español de aficionados no es el título oficial');
        $this->assertSame(['シュタゲ', 'S;G', 'La puerta de Steins', '슈타인즈 게이트', 'Syutainjeu Geiteu'], $imported->synonyms);
        $this->assertSame(['animemanga', 'novela_visual'], [$imported->category->value, $imported->medium->value]);
        $this->assertSame('2009-10-15', $imported->publishDate);
        $this->assertSame(['Time Travel', 'Low Rated'], $imported->tags);
        $this->assertSame(['duration' => 44, 'developer' => 'NITRO PLUS, MAGES.', 'state' => 'completed'], $imported->details);
        $this->assertSame([['label' => 'Wikipedia (en)', 'url' => 'https://en.wikipedia.org/wiki/Steins;Gate']], $imported->links);
        $this->assertSame('https://vndb.org/v2002', $imported->url);
        $this->assertSame('https://t.vndb.org/cv/19/77819.jpg', $imported->cover);

        // Sin códigos ni spoilers, y con la fuente
        $this->assertSame("-Decide The Fate-\nSteins;Gate follows a rag-tag band of students.\n\n[From Steam]", $imported->sinopsi);
    }

    public function test_titulo_oficial_en_espanol_y_spoiler_sin_cerrar(): void
    {
        $imported = $this->map([
            'titles'      => [['lang' => 'es', 'title' => 'Título oficial', 'latin' => null, 'official' => true]],
            'description' => 'Una descripción suficientemente larga para guardarse como sinopsis.[spoiler]El final es este',
        ]);

        $this->assertSame('STEINS;GATE', $imported->title);
        $this->assertSame('Título oficial', $imported->titleEs);
        $this->assertSame('Una descripción suficientemente larga para guardarse como sinopsis.', $imported->sinopsi);
    }

    public function test_autores_guionista_original_o_si_no_el_estudio(): void
    {
        $authors = $this->map()->authors;
        $this->assertCount(1, $authors);
        $this->assertSame(['s552', 'Hayashi Naotaka', 'Naotaka Hayashi'], [$authors[0]->externalId, $authors[0]->name, $authors[0]->alternativeName]);
        $this->assertNull($authors[0]->description, 'Demasiado corta para el formulario');

        $studios = $this->map(['staff' => []])->authors;
        $this->assertSame(['p42', 'p146'], array_column($studios, 'externalId'));
        $this->assertNull($studios[0]->alternativeName);

        $this->assertSame([], $this->map(['staff' => [], 'developers' => []])->authors);
    }

    public function test_fechas_incompletas_y_portadas_no_aptas_quedan_vacias(): void
    {
        foreach (['2009', '2009-10', 'TBA', null] as $date) {
            $this->assertNull($this->map(['released' => $date])->publishDate);
        }

        $image = $this->novel()['image'];

        foreach ([['sexual' => 0.5], ['violence' => 1.2], ['votecount' => 0], ['url' => 'https://evil.example/x.jpg']] as $bad) {
            $this->assertNull($this->map(['image' => [...$image, ...$bad]])->cover);
        }

        $this->assertNull($this->map(['image' => null])->cover);
    }

    public function test_buscar_excluye_adultos_y_devuelve_las_mismas_claves_que_hardcover(): void
    {
        Work::factory()->create(['title' => ['en' => 'Steins;Gate'], 'category' => 'animemanga', 'medium' => 'anime']);
        $this->fake($this->novel(), $this->novel(['id' => 'v17102', 'title' => 'Otra', 'titles' => [], 'released' => 'TBA', 'image' => null]));

        $this->actingAs($this->editor);

        $this->getJson(route('panel.vndb.search', ['search' => ' Steins Gate ']))
            ->assertOk()
            ->assertJsonPath('results.0', [
                'id' => 'v2002', 'title' => 'Steins;Gate', 'authors' => ['NITRO PLUS', 'MAGES.'], 'year' => 2009,
                'cover' => 'https://t.vndb.org/cv.t/19/77819.jpg', 'url' => 'https://vndb.org/v2002',
                'imported' => null, 'duplicate' => false,       // el anime del mismo título es otra obra
            ])
            ->assertJsonPath('results.1.year', null);

        // La misma búsqueda sale de la caché
        $this->getJson(route('panel.vndb.search', ['search' => 'steins gate']))->assertOk();
        Http::assertSentCount(1);

        // Solo viaja el texto: el filtro de adultos y los campos los pone el servidor
        Http::assertSent(fn(Request $request) => $request->url() === 'https://api.vndb.org/kana/vn'
            && $request['filters'] === ['and', ['search', '=', 'Steins Gate'], ['release', '!=', ['has_ero', '=', 1]]]
            && $request['results'] === 10
            && str_contains($request->header('User-Agent')[0], config('app.name')));
    }

    public function test_una_obra_para_adultos_o_que_no_existe_no_se_anade_ni_enviando_el_id(): void
    {
        $this->fake();
        $this->actingAs($this->editor);

        $this->getJson(route('panel.vndb.show', 'v11'))->assertNotFound()->assertJsonPath('message', __('entities.import.not_found_vndb'));
        $this->import(['id' => 'v11'])->assertSessionHasErrors(['id' => __('entities.import.not_found_vndb')]);

        Http::assertSent(fn(Request $request) => $request['filters'] === ['and', ['id', '=', 'v11'], ['release', '!=', ['has_ero', '=', 1]]]);
        $this->assertSame(0, Work::count());
    }

    public function test_no_acepta_ids_mal_formados_ni_listas(): void
    {
        Http::fake();
        $this->actingAs($this->editor);

        foreach (['2002', 'v0', 'v2002,v11', 'v99999999', ['v2002', 'v11'], ''] as $id) {
            $this->import(['id' => $id])->assertSessionHasErrors('id');
        }

        $this->getJson('/panel/vndb/novels/p42')->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_un_editor_importa_con_un_solo_ticket_detalles_y_enlaces(): void
    {
        $this->fake($this->novel());
        $this->actingAs($this->editor);

        $this->getJson(route('panel.vndb.show', 'v2002'))
            ->assertOk()
            ->assertJsonPath('work.external_id', 'v2002')
            ->assertJsonPath('work.details.duration', 44)
            ->assertJsonPath('work.copy_cover', false);

        // Categoría y medio son fijos: lo que mande el navegador no cuenta
        $this->import(['category' => 'literatura', 'medium' => 'libro'])->assertSessionHasNoErrors()->assertRedirect(route('panel.works.edit', Work::sole()));
        Http::assertSentCount(1);

        $work = Work::sole();
        $this->assertSame(['en' => 'Steins;Gate'], $work->getTranslations('title'));
        $this->assertSame('novela_visual', $work->medium->value);
        $this->assertEquals(['duration' => 44, 'developer' => 'NITRO PLUS, MAGES.', 'state' => 'completed'], $work->details);
        $this->assertSame('https://en.wikipedia.org/wiki/Steins;Gate', $work->links[0]->url);
        $this->assertSame(2, Tag::count());
        $this->assertSame('Hayashi Naotaka', Author::sole()->name);
        $this->assertNull($work->getFirstMedia('cover'));

        $this->assertSame(RevisionAction::Create, EntityRevision::sole()->action);
        $this->assertSame(ExternalSource::Vndb, $work->externalReference->source);
        $this->assertSame(['sinopsi.en'], $work->externalReference->locked_fields);

        // La ficha cita la fuente y su licencia
        $this->get(route('works.show', $work))->assertInertia(fn(Assert $page) => $page
            ->where('work.external_source.name', 'VNDB')
            ->where('work.external_source.url', 'https://vndb.org/v2002')
            ->where('work.external_source.license.name', 'Open Database License'));

        // Otra vez la misma: no
        $this->import(['confirm_duplicate' => '1'])->assertSessionHasErrors('id');
        $this->assertSame(1, Work::count());
    }

    public function test_guarda_el_titulo_oficial_en_espanol(): void
    {
        $this->fake($this->novel(['titles' => [
            ['lang' => 'en', 'title' => 'Steins;Gate', 'latin' => null, 'official' => true],
            ['lang' => 'es', 'title' => 'La puerta', 'latin' => null, 'official' => true],
        ]]));

        $this->actingAs($this->editor);
        $this->import()->assertSessionHasNoErrors();

        $this->assertEquals(['en' => 'Steins;Gate', 'es' => 'La puerta'], Work::sole()->getTranslations('title'));
        $this->assertNotContains('La puerta', Work::sole()->synonyms);
    }

    public function test_reconoce_al_autor_con_el_nombre_en_el_otro_orden(): void
    {
        $author = Author::factory()->verified()->create(['name' => 'Naotaka', 'last_name' => 'Hayashi', 'pseudonym' => null]);

        $this->fake($this->novel());
        $this->actingAs($this->editor);

        $this->getJson(route('panel.vndb.show', 'v2002'))->assertJsonPath('work.authors.0.existing.id', $author->id);
        $this->import()->assertSessionHasNoErrors();

        $this->assertSame(1, Author::count());
        $this->assertSame([$author->id], Work::sole()->authors()->pluck('authors.id')->all());
    }

    public function test_un_aviso_si_ya_hay_una_novela_visual_con_ese_titulo(): void
    {
        Work::factory()->create(['title' => ['en' => 'Steins;Gate'], 'category' => 'animemanga', 'medium' => 'novela_visual']);

        $this->fake($this->novel());
        $this->actingAs($this->editor);

        $this->import()->assertSessionHasErrors('confirm_duplicate');
        $this->import(['confirm_duplicate' => true])->assertSessionHasNoErrors();
        $this->assertSame(2, Work::count());
    }

    public function test_con_permiso_copia_la_portada_con_su_credito(): void
    {
        config(['services.vndb.copy_covers' => true]);
        Http::fake([
            'api.vndb.org/*' => Http::response(['results' => [$this->novel()]]),
            't.vndb.org/*'   => Http::response(UploadedFile::fake()->image('a.jpg', 300, 450)->getContent()),
        ]);

        $this->actingAs($this->editor);
        $this->import()->assertSessionHasNoErrors();

        $cover = Work::sole()->getFirstMedia('cover');
        $this->assertSame('vndb', $cover->getCustomProperty('imported_from'));
        $this->assertSame('https://vndb.org/v2002', $cover->credit['social_url']);

        // El comando de retirada también sirve para esta fuente
        $this->artisan('covers:withdraw', ['source' => 'vndb', '--replace' => true, '--force' => true])->assertSuccessful();
        $this->assertTrue(Work::sole()->getFirstMedia('cover')->isPlaceholder());
    }

    public function test_apagada_o_sin_ser_editor_no_hay_servicio(): void
    {
        Http::fake();

        $this->actingAs(User::factory()->create());
        $this->getJson(route('panel.vndb.show', 'v2002'))->assertRedirect();
        $this->import()->assertRedirect();

        config(['services.vndb.enabled' => false]);
        $this->actingAs($this->editor);
        $this->getJson(route('panel.vndb.search', ['search' => 'Steins']))->assertNotFound();
        $this->getJson(route('panel.vndb.show', 'v2002'))->assertNotFound();
        $this->import()->assertNotFound();

        Http::assertNothingSent();
        $this->assertSame(0, Work::count());
    }

    public function test_un_429_frena_las_siguientes_llamadas(): void
    {
        Http::fake(['api.vndb.org/*' => Http::response('Throttled', 429)]);
        $this->actingAs($this->editor);

        $message = __('entities.import.rate_limited', ['source' => 'VNDB', 'minutes' => 1]);

        $this->getJson(route('panel.vndb.search', ['search' => 'Steins']))->assertStatus(503)->assertJsonPath('message', $message);
        $this->getJson(route('panel.vndb.show', 'v2002'))->assertStatus(503);
        Http::assertSentCount(1);
    }

    public function test_si_vndb_falla_el_editor_lo_sabe(): void
    {
        Http::fake(['api.vndb.org/*' => Http::response('Invalid query', 400)]);
        $this->actingAs($this->editor);

        $this->import()->assertSessionHasErrors(['id' => __('entities.import.unavailable', ['source' => 'VNDB'])]);
    }
}
