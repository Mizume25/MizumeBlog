<?php

namespace Tests\Feature;

use App\DTO\HardCover\HardCoverWork;
use App\Enums\EntityStatus;
use App\Enums\RevisionAction;
use App\Enums\RevisionStatus;
use App\Models\Author;
use App\Models\EntityRevision;
use App\Models\Tag;
use App\Models\User;
use App\Models\Work;
use App\Services\External\Api\HardCover;
use App\Services\External\Mappers\HardCoverMapper;
use App\Services\RevisionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use App\Enums\ExternalSource;
use App\Models\ExternalReference;
use Tests\TestCase;

/**
 * Crear obras desde Hardcover. Nunca se llama a Hardcover de verdad: las respuestas se dejan en la caché
 * con las mismas claves que usa HardCover::search() y fetch(), que leen de ahí antes de llamar.
 */
class HardCoverImportTest extends TestCase
{
    use RefreshDatabase;

    private const int BOOK = 312460;

    private User $editor;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        // Sin SSR: preventStrayRequests() bloquearía la llamada de Inertia a su servidor
        config(['services.hard_cover.key' => 'test-key', 'services.hard_cover.copy_covers' => false, 'inertia.ssr.enabled' => false]);

        Storage::fake('public');
        Http::preventStrayRequests();

        $this->editor = User::factory()->editor()->create();
        $this->admin = User::factory()->admin()->create();

        Cache::put(HardCover::BOOK_CACHE . self::BOOK, HardCoverWork::fromApi($this->book()));
    }

    /** Respuesta de books(where: {id}) con la forma real de Hardcover (Dune, probada el 2026-12-17) */
    private function book(array $overrides = []): array
    {
        return [
            'id'               => self::BOOK,
            'title'            => 'Dune',
            'book_category_id' => 1,
            'description'      => 'Set on the desert planet Arrakis, Dune is the story of the boy Paul Atreides,<br>heir to a noble family.',
            'release_date'     => '1965-06-01',
            'image'            => ['url' => 'https://assets.hardcover.app/edition/1/dune.jpg'],
            'cached_tags'      => [
                'Genre'           => [['tag' => 'Science Fiction'], ['tag' => 'Classics'], ['tag' => 'science fiction']],
                'Content Warning' => [['tag' => 'Violence'], ['tag' => 'Death']],
            ],
            'contributions'    => [
                ['author' => ['id' => 171873, 'name' => 'Frank Herbert', 'bio' => 'Frank Herbert (1920-86) was born in Tacoma, Washington, and worked as a reporter.', 'born_year' => 1920]],
            ],
            'editions'         => [['title' => 'Duna'], ['title' => 'Dune']],
            ...$overrides,
        ];
    }

    private function import(array $data = []): \Illuminate\Testing\TestResponse
    {
        return $this->post(route('panel.hardcover.import'), [
            'id'       => self::BOOK,
            'category' => 'literatura',
            'medium'   => 'libro',
            ...$data,
        ]);
    }

    public function test_el_mapper_convierte_a_nuestros_campos(): void
    {
        $imported = HardCoverMapper::toImported(HardCoverWork::fromApi($this->book()));

        $this->assertSame('Dune', $imported->title);
        $this->assertSame('literatura', $imported->category->value);
        $this->assertSame('libro', $imported->medium->value);
        $this->assertSame('1965-06-01', $imported->publishDate);
        $this->assertStringContainsString("Atreides,\nheir", $imported->sinopsi);
        $this->assertSame(['Science Fiction', 'Classics'], $imported->tags);
        $this->assertSame(['Duna'], $imported->synonyms);
        $this->assertSame('Frank Herbert', $imported->authors[0]->name);
        $this->assertSame(1920, $imported->authors[0]->birthYear);
        $this->assertSame('https://hardcover.app/id/book/' . self::BOOK, $imported->url);
        $this->assertSame(['Violence', 'Death'], $imported->contentWarnings);
        $this->assertFalse($imported->isVolume);

        // Manga y novela ligera por tomos: aviso
        $this->assertTrue(HardCoverMapper::toImported(HardCoverWork::fromApi($this->book(['title' => 'Overlord, Vol. 3'])))->isVolume);
        $this->assertTrue(HardCoverMapper::toImported(HardCoverWork::fromApi($this->book(['book_category_id' => 10])))->isVolume);
    }

    public function test_lo_que_no_encaja_queda_vacio_para_el_editor(): void
    {
        $imported = HardCoverMapper::toImported(HardCoverWork::fromApi($this->book([
            'book_category_id' => 4,          // Novela gráfica: lo elige el editor
            'description'      => 'Too short.',
            'release_date'     => '1965-02-30',
            'contributions'    => [['author' => ['id' => 1, 'name' => 'Anon', 'bio' => null, 'born_year' => 3000]]],
        ])));

        $this->assertNull($imported->category);
        $this->assertNull($imported->medium);
        $this->assertNull($imported->sinopsi);
        $this->assertNull($imported->publishDate);
        $this->assertNull($imported->authors[0]->birthYear);
        $this->assertNull($imported->authors[0]->description);
    }

    public function test_buscar_y_elegir_devuelven_json_para_el_dialogo(): void
    {
        Work::factory()->create(['title' => ['en' => 'Dune'], 'category' => 'literatura', 'medium' => 'novela']);
        $tag = Tag::factory()->create(['name' => ['es' => 'Ciencia ficción', 'en' => 'Science Fiction']]);

        Cache::put('hardcover.search.' . md5('dune'), ['hits' => [
            ['document' => ['id' => (string) self::BOOK, 'title' => 'Dune', 'author_names' => ['Frank Herbert'], 'release_year' => 1965]],
            ['document' => ['id' => '427393', 'title' => 'Dune Messiah', 'author_names' => ['Frank Herbert'], 'release_year' => 1969]],
        ]]);

        $this->actingAs($this->editor);

        $this->getJson(route('panel.hardcover.search', ['search' => 'Dune']))
            ->assertOk()
            ->assertJsonPath('results.0.id', self::BOOK)
            ->assertJsonPath('results.0.duplicate', true)
            ->assertJsonPath('results.1.duplicate', false);

        $this->getJson(route('panel.hardcover.show', self::BOOK))
            ->assertOk()
            ->assertJsonPath('work.title', 'Dune')
            ->assertJsonPath('work.authors.0.existing', null)
            ->assertJsonPath('work.tags.0.existing.id', $tag->id)
            ->assertJsonPath('work.tags.1.existing', null)
            ->assertJsonCount(1, 'work.duplicates');
    }

    public function test_un_editor_importa_con_un_solo_ticket_y_textos_en_ingles(): void
    {
        $reused = $this->verifiedTag('Clásicos', 'Classics');

        $this->actingAs($this->editor);

        $response = $this->import();

        $work = Work::sole();
        $author = Author::sole();
        $created = Tag::whereKeyNot($reused->id)->sole();

        $response->assertRedirect(route('panel.works.edit', $work));

        // Solo inglés, tal como llega
        $this->assertSame(['en' => 'Dune'], $work->getTranslations('title'));
        // Las ediciones con otro título pasan a títulos alternativos
        $this->assertSame(['Duna'], $work->synonyms);
        $this->assertSame(['en'], array_keys($work->getTranslations('sinopsi')));
        $this->assertSame(['en' => 'Science Fiction'], $created->getTranslations('name'));
        $this->assertSame('Frank Herbert', $author->name);
        $this->assertSame(1920, $author->birth_year);
        $this->assertSame(['en'], array_keys($author->getTranslations('description')));
        $this->assertSame('1965-06-01', $work->publish_date->format('Y-m-d'));

        $this->assertEqualsCanonicalizing([$created->id, $reused->id], $work->tags()->pluck('tags.id')->all());
        $this->assertSame([$author->id], $work->authors()->pluck('authors.id')->all());

        // Un solo ticket, el de la obra, con sus autores y etiquetas
        $ticket = EntityRevision::sole();
        $this->assertTrue($ticket->revisable->is($work));
        $this->assertSame(RevisionAction::Create, $ticket->action);
        $this->assertSame(RevisionStatus::Pending, $ticket->status);
        $this->assertSame([$author->id], $ticket->diff()['authors']['new']);

        // Lo nuevo, sin moderar; lo reutilizado, como estaba
        $this->assertSame(EntityStatus::Pending, $work->status);
        $this->assertSame(EntityStatus::Pending, $author->fresh()->status);
        $this->assertSame(EntityStatus::Pending, $created->fresh()->status);
        $this->assertSame(EntityStatus::Verified, $reused->fresh()->status);
    }

    public function test_aceptar_el_ticket_verifica_lo_creado_en_la_importacion(): void
    {
        // Etiqueta sin moderar con su propio ticket: se revisa en el suyo, no en el de la obra
        $this->actingAs($this->editor);
        $other = app(RevisionService::class)->record(new Tag, RevisionAction::Create, fn(Tag $tag) => $tag->fill(['name' => ['en' => 'Classics']])->save());

        $this->import();

        $ticket = EntityRevision::where('revisable_type', (new Work)->getMorphClass())->sole();

        $this->assertTrue(app(RevisionService::class)->approve($ticket, $this->admin));

        $this->assertSame(EntityStatus::Verified, Work::sole()->status);
        $this->assertSame(EntityStatus::Verified, Author::sole()->status);
        $this->assertSame(EntityStatus::Verified, Tag::whereKeyNot($other->id)->sole()->status);
        $this->assertSame(EntityStatus::Pending, $other->fresh()->status);
    }

    public function test_un_administrador_lo_deja_todo_verificado(): void
    {
        $this->actingAs($this->admin);

        $this->import()->assertRedirect();

        $this->assertSame(RevisionStatus::Approved, EntityRevision::sole()->status);
        $this->assertSame(EntityStatus::Verified, Work::sole()->status);
        $this->assertSame(EntityStatus::Verified, Author::sole()->status);
        $this->assertTrue(Tag::all()->every(fn(Tag $tag) => $tag->status === EntityStatus::Verified));
    }

    public function test_reutiliza_el_autor_que_ya_existe(): void
    {
        $author = Author::factory()->verified()->create(['name' => 'Frank', 'last_name' => 'Herbert', 'pseudonym' => null]);

        $this->actingAs($this->editor);
        $this->import();

        $this->assertSame(1, Author::count());
        $this->assertSame([$author->id], Work::sole()->authors()->pluck('authors.id')->all());
        $this->assertSame(EntityStatus::Verified, $author->fresh()->status);
    }

    public function test_el_editor_elige_categoria_y_medio(): void
    {
        $this->actingAs($this->editor);

        $this->import(['category' => 'animemanga', 'medium' => 'novela_ligera']);

        $this->assertSame('novela_ligera', Work::sole()->medium->value);
        $this->import(['category' => 'otra'])->assertSessionHasErrors('category');
    }

    public function test_posible_duplicado_hasta_que_lo_confirma(): void
    {
        Work::factory()->create(['title' => ['en' => 'Dune'], 'category' => 'literatura', 'medium' => 'libro']);

        $this->actingAs($this->editor);

        $this->import()->assertSessionHasErrors('confirm_duplicate');
        $this->assertSame(1, Work::count());

        $this->import(['confirm_duplicate' => true])->assertSessionHasNoErrors();
        $this->assertSame(2, Work::count());
    }

    public function test_solo_editores_y_administradores_y_solo_con_clave(): void
    {
        // Usuario común: role:editor lo saca del panel, como en el resto del taller
        $this->actingAs(User::factory()->create());

        $this->getJson(route('panel.hardcover.show', self::BOOK))->assertRedirect();
        $this->import()->assertRedirect();
        $this->assertSame(0, Work::count());

        config(['services.hard_cover.key' => null]);
        $this->actingAs($this->editor);

        $this->getJson(route('panel.hardcover.show', self::BOOK))->assertNotFound();
        $this->import()->assertNotFound();
        $this->assertSame(0, Work::count());
    }

    public function test_sin_permiso_no_se_copia_la_portada(): void
    {
        Http::fake();
        $this->actingAs($this->editor);

        $this->getJson(route('panel.hardcover.show', self::BOOK))->assertJsonPath('work.copy_cover', false);
        $this->import();

        Http::assertNothingSent();
        $this->assertNull(Work::sole()->getFirstMedia('cover'));
    }

    public function test_con_permiso_copia_la_portada_en_el_mismo_ticket_y_con_credito(): void
    {
        config(['services.hard_cover.copy_covers' => true]);
        Http::fake(['assets.hardcover.app/*' => Http::response(UploadedFile::fake()->image('dune.jpg', 300, 450)->getContent(), 200, ['Content-Type' => 'image/jpeg'])]);

        $this->actingAs($this->editor);
        $this->getJson(route('panel.hardcover.show', self::BOOK))->assertJsonPath('work.copy_cover', true);
        $this->import();

        $cover = Work::sole()->getFirstMedia('cover');

        $this->assertNotNull($cover);
        $this->assertSame('cover.jpg', $cover->file_name);
        $this->assertSame('Hardcover', $cover->credit['artist']);
        $this->assertSame('https://hardcover.app/id/book/' . self::BOOK, $cover->credit['social_url']);
        $this->assertFalse($cover->isVerified());

        // Sigue siendo un solo ticket, y la portada va dentro
        $this->assertArrayHasKey('cover', EntityRevision::sole()->diff());
        // La ficha pública enseña el crédito, con el enlace a Hardcover
        $this->get(route('works.show', Work::sole()))
            ->assertInertia(fn(Assert $page) => $page
                ->where('work.cover_credit.artist', 'Hardcover')
                ->where('work.cover_credit.social_url', 'https://hardcover.app/id/book/' . self::BOOK));
    }

    public function test_si_no_es_una_imagen_la_obra_se_crea_sin_portada(): void
    {
        config(['services.hard_cover.copy_covers' => true]);
        Http::fake(['assets.hardcover.app/*' => Http::response('<html>no</html>', 200, ['Content-Type' => 'image/jpeg'])]);

        $this->actingAs($this->editor);
        $this->import()->assertRedirect();

        $this->assertSame(1, Work::count());
        $this->assertNull(Work::sole()->getFirstMedia('cover'));
    }

    public function test_solo_se_descarga_del_servidor_de_hardcover(): void
    {
        config(['services.hard_cover.copy_covers' => true]);
        Cache::put(HardCover::BOOK_CACHE . self::BOOK, HardCoverWork::fromApi($this->book(['image' => ['url' => 'https://evil.example/x.jpg']])));
        Http::fake();

        $this->actingAs($this->editor);
        $this->import();

        Http::assertNothingSent();
        $this->assertNull(Work::sole()->getFirstMedia('cover'));
    }

    public function test_el_comando_sustituye_por_la_tortuga_solo_las_portadas_de_hardcover(): void
    {
        config(['services.hard_cover.copy_covers' => true]);
        Http::fake(['assets.hardcover.app/*' => Http::response(UploadedFile::fake()->image('dune.jpg')->getContent(), 200)]);

        $this->actingAs($this->editor);
        $this->import();
        $imported = Work::sole();
        $this->assertSame('hardcover', $imported->getFirstMedia('cover')->getCustomProperty('imported_from'));

        // Copiada antes de existir la marca: solo con el crédito
        $legacy = Work::factory()->create();
        $legacy->addMedia(UploadedFile::fake()->image('old.jpg'))
            ->withCustomProperties(['credit' => ['artist' => 'Hardcover', 'social' => 'https://hardcover.app/id/book/1']])
            ->toMediaCollection('cover');

        // Subida a mano: no se toca, aunque su crédito diga «Hardcover»
        $manual = Work::factory()->create();
        $mine = $manual->addMedia(UploadedFile::fake()->image('mine.jpg'))
            ->withCustomProperties(['credit' => ['artist' => 'Hardcover', 'social' => '@alguien']])
            ->toMediaCollection('cover');

        auth()->logout();
        EntityRevision::query()->delete();

        // Sin --replace solo lista
        $this->artisan('covers:withdraw', ['source' => 'hardcover'])->expectsOutputToContain('2 portadas copiadas de Hardcover')->assertSuccessful();

        // Sin --force pregunta; diciendo que no, no cambia nada
        $this->artisan('covers:withdraw', ['source' => 'hardcover', '--replace' => true])
            ->expectsConfirmation('¿Sustituir 2 portadas de Hardcover por la tortuga invisible? Las originales se borran.', 'no')
            ->assertFailed();
        $this->assertFalse($imported->fresh()->getFirstMedia('cover')->isPlaceholder());

        $this->artisan('covers:withdraw', ['source' => 'hardcover', '--replace' => true, '--force' => true])->assertSuccessful();

        // Las dos obras de Hardcover tienen la tortuga, con su marca; ninguna se queda sin portada
        foreach ([$imported, $legacy] as $work) {
            $cover = $work->fresh()->getFirstMedia('cover');
            $this->assertTrue($cover->isPlaceholder());
            $this->assertSame('hardcover', $cover->getCustomProperty('replaced.source'));
            $this->assertSame('missing.png', $cover->file_name);
            $this->assertNull($cover->getCustomProperty('imported_from'));
            $this->assertNull($cover->credit);
            $this->assertNotNull($work->fresh()->cover_url);
        }

        $this->assertSame(0, ExternalReference::whereNotNull('cover_url')->count());

        // La subida a mano sigue igual
        $this->assertSame($mine->id, $manual->fresh()->getFirstMedia('cover')->id);

        // Un ticket de sistema, ya cerrado, por obra
        $tickets = EntityRevision::all();
        $this->assertCount(2, $tickets);
        $this->assertTrue($tickets->every(fn(EntityRevision $t) => $t->action === RevisionAction::Update && $t->status === RevisionStatus::Approved));
        $this->assertArrayHasKey('cover', $tickets->first()->diff());

        // Guard: los sustitutos no se vuelven a tocar
        $this->artisan('covers:withdraw', ['source' => 'hardcover'])->expectsOutput('No hay portadas de Hardcover. Ya sustituidas: 2.')->assertSuccessful();
        $this->assertSame(2, \App\Models\Media::replacedFrom('hardcover')->count());
    }

    public function test_el_comando_retira_la_portada_de_una_sola_obra(): void
    {
        $covers = Work::factory(2)->create()->map(function (Work $work, int $i) {
            $work->externalReferences()->create(['source' => 'hardcover', 'external_id' => (string) $i, 'cover_url' => 'https://assets.hardcover.app/x.jpg']);

            return $work->addMedia(UploadedFile::fake()->image('a.jpg'))->withCustomProperties(['imported_from' => 'hardcover'])->toMediaCollection('cover');
        });

        $this->artisan('covers:withdraw', ['source' => 'otra'])->assertExitCode(2);
        $this->artisan('covers:withdraw', ['source' => 'hardcover', '--work' => 999])->assertExitCode(2);

        $this->artisan('covers:withdraw', ['source' => 'hardcover', '--work' => $covers[0]->model_id, '--replace' => true, '--force' => true])->assertSuccessful();

        $this->assertTrue(Work::find($covers[0]->model_id)->getFirstMedia('cover')->isPlaceholder());
        $this->assertSame($covers[1]->id, Work::find($covers[1]->model_id)->getFirstMedia('cover')->id);
        $this->assertSame([$covers[1]->model_id], ExternalReference::whereNotNull('cover_url')->pluck('referenceable_id')->all());
    }

    public function test_un_anime_con_el_mismo_titulo_no_es_un_posible_duplicado(): void
    {
        Work::factory()->create(['title' => ['en' => 'Dune'], 'category' => 'animemanga', 'medium' => 'anime']);
        Cache::put('hardcover.search.' . md5('dune'), ['hits' => [['document' => ['id' => (string) self::BOOK, 'title' => 'Dune']]]]);

        $this->actingAs($this->editor);
        $this->getJson(route('panel.hardcover.search', ['search' => 'Dune']))->assertJsonPath('results.0.duplicate', false);
        $this->getJson(route('panel.hardcover.show', self::BOOK))->assertJsonCount(0, 'work.duplicates');

        $this->import()->assertSessionHasNoErrors();
        $this->assertSame(['dune', 'dune-libro'], Work::orderBy('id')->pluck('slug')->all());
    }

    public function test_busca_en_hardcover_con_la_clave_y_nuestro_user_agent(): void
    {
        config(['services.external_api.contact' => 'contacto@mizumeblog.es']);
        Http::fake(['api.hardcover.app/*' => Http::response(['data' => ['search' => ['results' => ['hits' => [
            ['document' => ['id' => '1', 'title' => 'Neuromancer', 'author_names' => ['William Gibson'], 'release_year' => 1984]],
        ]]]]])]);

        $this->actingAs($this->editor);

        $this->getJson(route('panel.hardcover.search', ['search' => 'Neuromancer']))
            ->assertOk()
            ->assertJsonPath('results.0.title', 'Neuromancer');

        Http::assertSent(fn($request) => $request->hasHeader('Authorization', 'Bearer test-key')
            && str_contains($request->header('User-Agent')[0], 'contacto@mizumeblog.es'));
    }

    public function test_un_429_frena_las_llamadas_de_toda_la_web_hasta_que_pasa_retry_after(): void
    {
        Http::fake(['api.hardcover.app/*' => Http::response('', 429, ['Retry-After' => '120'])]);

        $this->actingAs($this->editor);

        $this->getJson(route('panel.hardcover.search', ['search' => 'Dune']))
            ->assertStatus(503)
            ->assertJsonPath('message', __('entities.import.rate_limited', ['source' => 'Hardcover', 'minutes' => 2]));

        // Otro editor, otra búsqueda: no sale ninguna llamada mientras dure la pausa
        $this->actingAs(User::factory()->editor()->create());
        $this->getJson(route('panel.hardcover.search', ['search' => 'Foundation']))->assertStatus(503);

        Http::assertSentCount(1);

        // Pasado Retry-After, se vuelve a llamar
        $this->travel(121)->seconds();
        $this->getJson(route('panel.hardcover.search', ['search' => 'Hyperion']))->assertStatus(503);
        Http::assertSentCount(2);
    }

    public function test_con_el_tope_diario_alcanzado_no_se_llama(): void
    {
        Http::fake();
        Cache::put('external-api.hardcover.calls.' . now()->format('Ymd'), 1000, now()->endOfDay());

        $this->actingAs($this->editor);

        $this->getJson(route('panel.hardcover.search', ['search' => 'Dune']))->assertStatus(503);
        Http::assertNothingSent();
    }

    public function test_clave_rechazada_y_errores_dentro_de_un_200(): void
    {
        Http::fakeSequence('api.hardcover.app/*')
            ->push('', 401)
            ->push(['errors' => [['message' => 'boom']]], 200);

        $this->actingAs($this->editor);

        $this->getJson(route('panel.hardcover.search', ['search' => 'Dune']))
            ->assertStatus(503)
            ->assertJsonPath('message', __('entities.import.unauthorized', ['source' => 'Hardcover']));

        $this->travel(2)->seconds();

        $this->getJson(route('panel.hardcover.search', ['search' => 'Foundation']))
            ->assertStatus(503)
            ->assertJsonPath('message', __('entities.import.unavailable', ['source' => 'Hardcover']));
    }

    public function test_una_ficha_fusionada_se_cambia_por_la_buena_y_una_borrada_no_existe(): void
    {
        Http::fakeSequence('api.hardcover.app/*')
            ->push(['data' => ['books' => [$this->book(['id' => 500, 'title' => 'Code version 2.0', 'canonical_id' => 16, 'book_status_id' => 4])]]])
            ->push(['data' => ['books' => [$this->book(['id' => 16, 'title' => 'Code', 'canonical_id' => null, 'book_status_id' => 1])]]])
            ->push(['data' => ['books' => [$this->book(['id' => 600, 'canonical_id' => null, 'book_status_id' => 3])]]]);

        $this->actingAs($this->editor);

        $this->getJson(route('panel.hardcover.show', 500))
            ->assertOk()
            ->assertJsonPath('work.external_id', '16')
            ->assertJsonPath('work.title', 'Code');

        $this->getJson(route('panel.hardcover.show', 600))->assertNotFound();
    }

    public function test_la_importacion_deja_referencias_y_no_se_repite(): void
    {
        $this->actingAs($this->editor);
        $this->import()->assertSessionHasNoErrors();

        $work = Work::sole();
        $author = Author::sole();

        $reference = $work->externalReference;
        $this->assertSame(ExternalSource::Hardcover, $reference->source);
        $this->assertSame((string) self::BOOK, $reference->external_id);
        $this->assertSame('https://hardcover.app/id/book/' . self::BOOK, $reference->url);
        $this->assertSame(['sinopsi.en'], $reference->locked_fields);
        $this->assertSame($this->editor->id, $reference->user_id);
        $this->assertSame(['description.en'], $author->externalReference->locked_fields);
        $this->assertSame('171873', $author->externalReference->external_id);

        // Vista previa y búsqueda lo avisan
        $this->getJson(route('panel.hardcover.show', self::BOOK))
            ->assertJsonPath('work.imported.id', $work->id);

        // Otra vez el mismo libro: no
        $this->import(['confirm_duplicate' => '1'])->assertSessionHasErrors('id');
        $this->assertSame(1, Work::withTrashed()->count());

        // Tampoco si está en la papelera
        $work->delete();
        $this->import(['confirm_duplicate' => '1'])->assertSessionHasErrors(['id' => __('entities.import.already_trashed', ['name' => 'Dune'])]);

        // Borrada para siempre (hoy no hay purga: se sueltan antes sus autores y etiquetas, como haría ella),
        // su referencia se va con ella y se puede volver a importar
        $work->authors()->detach();
        $work->tags()->detach();
        $work->forceDelete();
        $this->assertSame(1, ExternalReference::count());
        $this->import(['confirm_duplicate' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(1, Work::count());
    }

    public function test_el_autor_se_reutiliza_por_su_id_de_hardcover_aunque_cambie_el_nombre(): void
    {
        $this->actingAs($this->editor);
        $this->import()->assertSessionHasNoErrors();
        $herbert = Author::sole();

        // Otro libro del mismo autor, con el nombre escrito de otra forma
        Cache::put(HardCover::BOOK_CACHE . 999, HardCoverWork::fromApi($this->book([
            'id'            => 999,
            'title'         => 'Children of Dune',
            'editions'      => [],
            'contributions' => [['author' => ['id' => 171873, 'name' => 'F. Herbert', 'bio' => null, 'born_year' => null]]],
        ])));

        $this->import(['id' => 999])->assertSessionHasNoErrors();

        $this->assertSame(1, Author::count());
        $this->assertSame([$herbert->id], Work::where('id', '!=', Work::min('id'))->sole()->authors->modelKeys());
    }

    public function test_un_editor_no_cambia_el_ingles_importado_pero_si_anade_el_espanol(): void
    {
        $this->actingAs($this->editor);
        $this->import()->assertSessionHasNoErrors();
        $work = Work::sole();
        $english = $work->getTranslation('sinopsi', 'en');

        // La edición lo marca en solo lectura
        $this->get(route('panel.works.edit', $work))
            ->assertInertia(fn(Assert $page) => $page->where('imported.fields', ['sinopsi.en'])->where('imported.source', 'Hardcover'));

        $payload = fn(array $sinopsi) => [
            'title'    => ['en' => 'Dune'],
            'category' => 'literatura',
            'medium'   => 'libro',
            'authors'  => $work->authors->modelKeys(),
            'tags'     => $work->tags->modelKeys(),
            'sinopsi'  => $sinopsi,
        ];

        // Cambiarlo o vaciarlo: no
        $this->put(route('panel.works.update', $work), $payload(['en' => 'Otra cosa que no es la sinopsis original de Hardcover, ni de lejos.']))
            ->assertSessionHasErrors('sinopsi.en');
        $this->put(route('panel.works.update', $work), $payload(['en' => '']))->assertSessionHasErrors('sinopsi.en');
        $this->assertSame($english, $work->fresh()->getTranslation('sinopsi', 'en'));

        // Añadir el español, con el inglés tal cual (aunque llegue con \r\n): sí, y es otro ticket
        $tickets = EntityRevision::count();
        $spanish = 'En el planeta desértico Arrakis, Paul Atreides, heredero de una familia noble, lucha por sobrevivir.';
        $this->put(route('panel.works.update', $work), $payload(['en' => str_replace("\n", "\r\n", $english), 'es' => $spanish]))
            ->assertSessionHasNoErrors();
        $this->assertSame($spanish, $work->fresh()->getTranslation('sinopsi', 'es'));
        $this->assertSame($tickets + 1, EntityRevision::count());

        // El autor importado, igual con su descripción
        $author = Author::sole();
        $this->put(route('panel.authors.update', $author), [
            'name'        => $author->name,
            'description' => ['en' => 'Una descripción distinta de la importada que tiene más de cincuenta caracteres.'],
        ])->assertSessionHasErrors('description.en');

        // Un administrador sí puede (p. ej., tras una reclamación), y no ve el bloqueo
        $this->actingAs($this->admin)->get(route('panel.works.edit', $work))
            ->assertInertia(fn(Assert $page) => $page->where('imported', null));
        $this->put(route('panel.works.update', $work), $payload(['en' => '', 'es' => $spanish]))->assertSessionHasNoErrors();
        $this->assertSame('', $work->fresh()->getTranslation('sinopsi', 'en', false));
    }

    public function test_la_ficha_y_el_ticket_dicen_de_donde_vino(): void
    {
        $this->actingAs($this->editor);
        $this->import()->assertSessionHasNoErrors();
        $work = Work::sole();

        $this->get(route('works.show', $work))
            ->assertInertia(fn(Assert $page) => $page
                ->where('work.external_source.name', 'Hardcover')
                ->where('work.external_source.url', 'https://hardcover.app/id/book/' . self::BOOK));

        $this->actingAs($this->admin)->get(route('panel.backoffice.tickets.show', EntityRevision::sole()))
            ->assertInertia(fn(Assert $page) => $page->where('ticket.imported_from', 'Hardcover'));
    }

    public function test_un_libro_sin_sinopsis_y_un_autor_sin_biografia_tambien_se_crean(): void
    {
        Cache::put(HardCover::BOOK_CACHE . self::BOOK, HardCoverWork::fromApi($this->book([
            'description'   => null,
            'contributions' => [['author' => ['id' => 5, 'name' => 'Anónimo Sin Bio', 'bio' => null, 'born_year' => null]]],
        ])));

        $this->actingAs($this->editor);
        $this->import()->assertSessionHasNoErrors();

        $author = Author::sole();
        $this->assertSame([], $author->getTranslations('description'));
        $this->assertSame([], $author->externalReference->locked_fields);
        $this->assertSame([], Work::sole()->externalReference->locked_fields);
    }

    private function verifiedTag(string $es, string $en): Tag
    {
        $tag = Tag::factory()->create(['name' => ['es' => $es, 'en' => $en]]);
        $tag->markAsVerified();
        EntityRevision::query()->delete();

        return $tag->fresh();
    }
}
