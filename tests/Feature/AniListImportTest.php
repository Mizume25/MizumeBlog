<?php

namespace Tests\Feature;

use App\DTO\AniList\AniListWork;
use App\DTO\Imported\ImportedWork;
use App\Enums\EntityStatus;
use App\Enums\ExternalSource;
use App\Enums\RevisionAction;
use App\Models\Author;
use App\Models\EntityRevision;
use App\Models\Tag;
use App\Models\User;
use App\Models\Work;
use App\Services\External\Mappers\AniListMapper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Crear anime y manga desde AniList. Nunca se le llama de verdad (Http::fake). */
class AniListImportTest extends TestCase
{
    use RefreshDatabase;

    private const string COVER = 'https://s4.anilist.co/file/anilistcdn/media/manga/cover/large/bx53390-1RsuABC34P9D.jpg';

    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.anilist.enabled' => true, 'services.anilist.link_covers' => true, 'inertia.ssr.enabled' => false]);

        Storage::fake('public');
        Http::preventStrayRequests();

        $this->editor = User::factory()->editor()->create();
    }

    private static function person(string $role, int $id, ?string $first, ?string $last, array $extra = []): array
    {
        return ['role' => $role, 'node' => ['id' => $id, 'name' => ['first' => $first, 'middle' => null, 'last' => $last], 'dateOfBirth' => ['year' => null], 'description' => null, ...$extra]];
    }

    private static function tag(string $name, int $rank, array $extra = []): array
    {
        return ['name' => $name, 'rank' => $rank, 'isMediaSpoiler' => false, 'isGeneralSpoiler' => false, 'isAdult' => false, ...$extra];
    }

    /** Respuesta con la forma real de AniList (manga 53390, probada el 2026-12-20) */
    private function media(array $overrides = []): array
    {
        return [
            'id'            => 53390,
            'type'          => 'MANGA',
            'format'        => 'MANGA',
            'status'        => 'FINISHED',
            'siteUrl'       => 'https://anilist.co/manga/53390',
            'title'         => ['romaji' => 'Shingeki no Kyojin', 'english' => 'Attack on Titan', 'native' => '進撃の巨人'],
            'synonyms'      => ['SnK', 'AoT', 'Ataque a los Titanes'],
            'description'   => "Humanity has been devastated by the bizarre, giant humanoids known as the Titans.\n<br><br>\n~!Someone dies.!~(Source: Kodansha USA)",
            'startDate'     => ['year' => 2009, 'month' => 9, 'day' => 9],
            'episodes'      => null,
            'chapters'      => 141,
            'volumes'       => 34,
            'duration'      => null,
            'genres'        => ['Action', 'Drama', 'Mystery'],
            'tags'          => [
                self::tag('Survival', 70),
                self::tag('Dystopian', 94),
                self::tag('Anti-Hero', 93, ['isMediaSpoiler' => true]),
                self::tag('Tragedy', 89, ['isGeneralSpoiler' => true]),
                self::tag('Nudity', 99, ['isAdult' => true]),
                self::tag('Cooking', 20),
            ],
            'studios'       => ['nodes' => []],
            'externalLinks' => [
                ['site' => 'Official Site', 'url' => 'http://shingeki.tv/', 'type' => 'INFO'],
                ['site' => 'Official Site', 'url' => 'https://shingeki.example/', 'type' => 'INFO'],
                ['site' => 'K MANGA', 'url' => 'https://kmanga.kodansha.com/title/10136', 'type' => 'STREAMING'],
            ],
            'coverImage'    => ['extraLarge' => self::COVER, 'large' => self::COVER],
            'staff'         => ['edges' => [
                self::person('Assistant', 98543, 'Tatsuya', 'Endou'),
                self::person('Story & Art', 106705, 'Hajime', 'Isayama', [
                    'dateOfBirth' => ['year' => 1986],
                    'description' => "[Official Blog](http://blog.livedoor.jp/isayama_(hazime)/)\n\nAfter graduating he moved to Tokyo to work as a __manga__ artist.~!Secret",
                ]),
                self::person('Translator (Polish)', 219478, 'Paweł', 'Dybała'),
            ]],
            ...$overrides,
        ];
    }

    private function anime(array $overrides = []): array
    {
        return $this->media([
            'id' => 16498, 'type' => 'ANIME', 'format' => 'TV', 'siteUrl' => 'https://anilist.co/anime/16498',
            'episodes' => 25, 'chapters' => null, 'volumes' => null, 'duration' => 24,
            'studios' => ['nodes' => [['name' => 'WIT STUDIO']]],
            ...$overrides,
        ]);
    }

    private function fake(array ...$media): void
    {
        Http::fake(['graphql.anilist.co' => Http::response(['data' => ['Page' => ['media' => $media]]])]);
    }

    private function map(array $media): ImportedWork
    {
        return AniListMapper::toImported(AniListWork::fromApi($media));
    }

    private function import(array $data = []): TestResponse
    {
        return $this->post(route('panel.anilist.import'), ['id' => 53390, 'medium' => 'manga', ...$data]);
    }

    public function test_el_mapper_convierte_a_nuestros_campos(): void
    {
        $imported = $this->map($this->media());

        $this->assertSame('Attack on Titan', $imported->title);
        $this->assertNull($imported->titleEs, 'AniList no dice el idioma de los sinónimos');
        $this->assertSame(['Shingeki no Kyojin', '進撃の巨人', 'SnK', 'AoT', 'Ataque a los Titanes'], $imported->synonyms);
        $this->assertSame(['animemanga', 'manga'], [$imported->category->value, $imported->medium->value]);
        $this->assertSame('2009-09-09', $imported->publishDate);
        $this->assertSame(['Action', 'Drama', 'Mystery', 'Dystopian', 'Survival'], $imported->tags);
        $this->assertSame(['chapters' => 141, 'volumes' => 34, 'state' => 'completed'], $imported->details);
        $this->assertSame([['label' => 'Official Site · shingeki.example', 'url' => 'https://shingeki.example/']], $imported->links);
        $this->assertSame(self::COVER, $imported->cover);

        // Sin HTML ni spoilers, y con la fuente
        $this->assertSame("Humanity has been devastated by the bizarre, giant humanoids known as the Titans.\n\n(Source: Kodansha USA)", $imported->sinopsi);
    }

    public function test_autores_sin_ayudantes_ni_traductores(): void
    {
        $authors = $this->map($this->media())->authors;

        $this->assertCount(1, $authors);
        $this->assertSame(['106705', 'Hajime', 'Isayama', 'Isayama Hajime', 1986], [$authors[0]->externalId, $authors[0]->name, $authors[0]->lastName, $authors[0]->alternativeName, $authors[0]->birthYear]);
        $this->assertSame("Official Blog\n\nAfter graduating he moved to Tokyo to work as a manga artist.", $authors[0]->description);

        // Papeles con añadidos, por orden y sin repetir a la misma persona
        $names = fn(array $edges) => array_map(fn($a) => $a->fullName(), $this->map($this->media(['staff' => ['edges' => $edges]]))->authors);

        $this->assertSame(['Kentarou Miura', 'Studio Gaga'], $names([
            self::person('Art', 1, 'Kentarou', 'Miura'),
            self::person('Story & Art (vols 1-41)', 1, 'Kentarou', 'Miura'),
            self::person('Story & Art (vols 41- )', 2, 'Studio Gaga', ''),
        ]));

        // Un anime original: quien lo dirige, no quien dirige un episodio
        $this->assertSame(['Shinichirou Watanabe'], $names([self::person('Director (ep 5)', 4, 'Otro', 'Uno'), self::person('Director', 3, 'Shinichirou', 'Watanabe')]));
        $this->assertSame([], $names([self::person('Music', 5, 'Youko', 'Kanno')]));
    }

    public function test_medio_y_detalles_segun_el_formato(): void
    {
        $tv = $this->map($this->anime(['status' => 'RELEASING']));
        $this->assertSame('anime', $tv->medium->value);
        $this->assertSame(['episodes' => 25, 'studio' => 'WIT STUDIO', 'state' => 'ongoing'], $tv->details);

        $movie = $this->map($this->anime(['format' => 'MOVIE', 'episodes' => 1, 'duration' => 107]));
        $this->assertSame('pelicula', $movie->medium->value);
        $this->assertSame(107, $movie->details['duration']);

        $this->assertSame('novela_ligera', $this->map($this->media(['format' => 'NOVEL']))->medium->value);
        $this->assertSame('manga', $this->map($this->media(['format' => null]))->medium->value);
    }

    public function test_datos_incompletos_quedan_vacios(): void
    {
        $imported = $this->map($this->media([
            'title' => ['romaji' => 'Solo romaji', 'english' => null, 'native' => null],
            'startDate' => ['year' => 2009, 'month' => 9, 'day' => null],
            'description' => null, 'staff' => ['edges' => []], 'genres' => [], 'tags' => [], 'status' => 'NOT_YET_RELEASED', 'chapters' => null, 'volumes' => null,
        ]));

        $this->assertSame('Solo romaji', $imported->title);
        $this->assertSame([null, null, [], [], []], [$imported->publishDate, $imported->sinopsi, $imported->authors, $imported->tags, $imported->details]);

        foreach (['https://evil.example/x.jpg', 'http://s4.anilist.co/x.jpg', 'https://s4.anilist.co/file/anilistcdn/media/manga/cover/medium/default.jpg', null] as $cover) {
            $this->assertNull($this->map($this->media(['coverImage' => ['extraLarge' => $cover]]))->cover);
        }
    }

    public function test_buscar_dice_el_medio_y_compara_solo_con_el_suyo(): void
    {
        Work::factory()->create(['title' => ['en' => 'Attack on Titan'], 'category' => 'animemanga', 'medium' => 'anime']);
        $this->fake($this->media(), $this->anime());

        $this->actingAs($this->editor)->getJson(route('panel.anilist.search', ['search' => 'Titan']))
            ->assertOk()
            ->assertJsonPath('results.0', [
                'id' => 53390, 'title' => 'Attack on Titan', 'authors' => ['Hajime Isayama'], 'year' => 2009,
                'cover' => self::COVER, 'url' => 'https://anilist.co/manga/53390', 'medium' => 'manga', 'is_adult' => false,
                'imported' => null, 'duplicate' => false,
            ])
            ->assertJsonPath('results.1.medium', 'anime')
            ->assertJsonPath('results.1.duplicate', true);
    }

    public function test_un_editor_importa_con_un_solo_ticket_y_la_portada_enlazada(): void
    {
        $this->fake($this->media());
        $this->actingAs($this->editor);

        $this->getJson(route('panel.anilist.show', 53390))
            ->assertOk()
            ->assertJsonPath('work.authors.0.name', 'Hajime Isayama')
            ->assertJsonPath('work.copy_cover', false)
            ->assertJsonPath('work.link_cover', true);

        $this->import(['title_es' => 'Ataque a los Titanes', 'abbreviation' => 'AoT'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('panel.works.edit', Work::sole()));

        // Una sola llamada, sin descargar la portada y solo con el id
        Http::assertSentCount(1);
        Http::assertSent(fn(Request $request) => $request['variables'] === ['id' => 53390] && str_contains($request['query'], 'isAdult: false'));

        $work = Work::sole();
        $this->assertEquals(['en' => 'Attack on Titan', 'es' => 'Ataque a los Titanes'], $work->getTranslations('title'));
        $this->assertSame('AoT', $work->abbreviation);
        $this->assertSame(['Shingeki no Kyojin', '進撃の巨人', 'SnK'], $work->synonyms);
        $this->assertEquals(['volumes' => 34, 'chapters' => 141, 'state' => 'completed'], $work->details);

        $author = Author::sole();
        $this->assertSame(['Hajime', 'Isayama', 1986], [$author->name, $author->last_name, $author->birth_year]);
        $this->assertSame(EntityStatus::Pending, $work->status);
        $this->assertSame(RevisionAction::Create, EntityRevision::sole()->action);
        $this->assertSame(ExternalSource::AniList, $work->externalReference->source);

        $this->assertNull($work->getFirstMedia('cover'));
        $this->assertSame(self::COVER, $work->cover_url);
        $this->assertArrayNotHasKey('external_reference', $work->toArray());
        $this->assertArrayNotHasKey('externalReference', $work->toArray());

        $this->get(route('works.show', $work))->assertInertia(fn(Assert $page) => $page
            ->where('work.cover_url', self::COVER)
            ->where('work.external_source.name', 'AniList')
            ->where('work.external_source.url', 'https://anilist.co/manga/53390')
            ->where('work.external_source.license', null));

        // Otra vez la misma: no
        $this->import(['confirm_duplicate' => '1'])->assertSessionHasErrors('id');
    }

    public function test_la_portada_propia_manda_y_el_interruptor_apaga_las_enlazadas(): void
    {
        $this->fake($this->media());
        $this->actingAs($this->editor);
        $this->import()->assertSessionHasNoErrors();

        config(['services.anilist.link_covers' => false]);
        $this->assertNull(Work::sole()->cover_url);

        config(['services.anilist.link_covers' => true]);
        Work::sole()->addMedia(UploadedFile::fake()->image('mia.jpg'))->toMediaCollection('cover');
        $this->assertStringNotContainsString('anilist', Work::sole()->cover_url);
    }

    public function test_las_portadas_enlazadas_no_hacen_una_consulta_por_obra(): void
    {
        foreach (Work::factory()->count(5)->create() as $i => $work) {
            $work->externalReferences()->create(['source' => 'anilist', 'external_id' => (string) ($i + 1), 'cover_url' => self::COVER]);
        }

        DB::enableQueryLog();
        $covers = Work::with('media')->get()->pluck('cover_url');

        $this->assertCount(3, DB::getQueryLog());
        $this->assertSame([self::COVER], $covers->unique()->values()->all());
    }

    public function test_retirar_las_enlazadas_pone_la_tortuga_con_su_ticket(): void
    {
        $this->fake($this->media());
        $this->actingAs($this->editor);
        $this->import()->assertSessionHasNoErrors();

        $this->artisan('covers:withdraw', ['source' => 'anilist', '--replace' => true, '--force' => true])->assertSuccessful();

        $work = Work::sole();
        $this->assertTrue($work->getFirstMedia('cover')->isPlaceholder());
        $this->assertNull($work->externalReference->cover_url);
        $this->assertSame(RevisionAction::Update, EntityRevision::latest('id')->first()->action);
    }

    public function test_el_titulo_en_espanol_y_la_abreviatura_salen_de_la_lista(): void
    {
        $this->fake($this->media());
        $this->actingAs($this->editor);

        $this->import(['title_es' => 'Uno inventado', 'abbreviation' => 'XXX'])->assertSessionHasErrors(['title_es', 'abbreviation']);
        $this->assertSame(0, Work::count());
    }

    public function test_solo_medios_de_anilist_e_ids_validos(): void
    {
        $this->fake($this->media());
        $this->actingAs($this->editor);

        foreach (['libro', 'novela_visual', '', ['manga']] as $medium) {
            $this->import(['medium' => $medium])->assertSessionHasErrors('medium');
        }

        foreach (['', 0, -1, 'v2', [53390, 16498], 99999999999] as $id) {
            $this->import(['id' => $id])->assertSessionHasErrors('id');
        }

        $this->assertSame(0, Work::count());
    }

    public function test_una_obra_para_adultos_o_que_no_existe_no_se_anade(): void
    {
        $this->fake();
        $this->actingAs($this->editor);

        $this->getJson(route('panel.anilist.show', 83271))->assertNotFound()->assertJsonPath('message', __('entities.import.not_found_anilist'));
        $this->import(['id' => 83271])->assertSessionHasErrors(['id' => __('entities.import.not_found_anilist')]);
        $this->assertSame(0, Work::count());
    }

    public function test_con_la_funcion_encendida_un_adulto_importa_obras_para_adultos_marcadas(): void
    {
        config(['content.adult_enabled' => true]);
        $this->fake($this->media(['isAdult' => true]));

        $this->actingAs($this->editor);
        $this->import()->assertSessionHasNoErrors();

        // Sin el filtro en la consulta, y la obra queda marcada
        Http::assertSent(fn(Request $request) => ! str_contains($request['query'], 'isAdult: false'));
        $this->assertTrue(Work::sole()->is_adult);
    }

    public function test_un_editor_menor_sigue_sin_ver_obras_para_adultos(): void
    {
        config(['content.adult_enabled' => true]);
        $this->fake($this->media());

        $this->actingAs(User::factory()->editor()->minor()->create());
        $this->getJson(route('panel.anilist.search', ['search' => 'Titan']))->assertOk();

        Http::assertSent(fn(Request $request) => str_contains($request['query'], 'isAdult: false'));
    }

    public function test_el_manga_y_el_anime_conviven_y_comparten_autor_aunque_coincidan_los_numeros(): void
    {
        // El anime tiene el mismo número que la persona
        Http::fakeSequence('graphql.anilist.co')
            ->push(['data' => ['Page' => ['media' => [$this->media()]]]])
            ->push(['data' => ['Page' => ['media' => [$this->anime(['id' => 106705])]]]]);

        $this->actingAs($this->editor);
        $this->import()->assertSessionHasNoErrors();
        $this->import(['id' => 106705, 'medium' => 'anime'])->assertSessionHasNoErrors();

        $this->assertSame(2, Work::count());
        $this->assertSame(1, Author::count());
        $this->assertSame(5, Tag::count());
    }

    public function test_reconoce_al_autor_que_vino_de_otra_fuente(): void
    {
        // Hardcover lo guarda entero en el nombre; VNDB, con el apellido delante
        $author = Author::factory()->verified()->create(['name' => 'Isayama Hajime', 'last_name' => null, 'pseudonym' => null]);

        $this->fake($this->media());
        $this->actingAs($this->editor);

        $this->getJson(route('panel.anilist.show', 53390))->assertJsonPath('work.authors.0.existing.id', $author->id);
        $this->import()->assertSessionHasNoErrors();
        $this->assertSame(1, Author::count());
    }

    public function test_si_anilist_falla_el_editor_lo_sabe_y_no_se_crea_nada(): void
    {
        Http::fakeSequence('graphql.anilist.co')
            ->push(['errors' => [['message' => 'boom']], 'data' => null])
            ->push(['errors' => [['message' => 'disabled']]], 403);

        $this->actingAs($this->editor);
        $this->import()->assertSessionHasErrors(['id' => __('entities.import.unavailable', ['source' => 'AniList'])]);
        $this->getJson(route('panel.anilist.show', 53390))->assertStatus(503);
        $this->assertSame(0, Work::count());
    }

    public function test_apagada_o_sin_ser_editor_no_hay_servicio(): void
    {
        Http::fake();

        $this->actingAs(User::factory()->create());
        $this->getJson(route('panel.anilist.show', 53390))->assertRedirect();

        $this->actingAs($this->editor);
        $sources = fn() => $this->get(route('panel.works.create'))->viewData('page')['props']['importSources'];
        config(['services.hard_cover.key' => 'x', 'services.vndb.enabled' => true]);
        $this->assertSame(['hardcover', 'anilist', 'vndb'], $sources());

        config(['services.anilist.enabled' => false]);
        $this->assertSame(['hardcover', 'vndb'], $sources());
        $this->getJson(route('panel.anilist.search', ['search' => 'Titan']))->assertNotFound();
        $this->getJson(route('panel.anilist.show', 53390))->assertNotFound();
        $this->import()->assertNotFound();

        Http::assertNothingSent();
    }
}
