<?php

namespace Tests\Feature;

use App\DTO\Imported\ImportedAuthor;
use App\DTO\Imported\ImportedWork;
use App\Enums\EntityStatus;
use App\Enums\WorkCategory;
use App\Enums\WorkMedium;
use App\Models\Author;
use App\Models\EntityRevision;
use App\Models\User;
use App\Models\Work;
use App\Services\External\ApiImportService;
use App\Services\External\ApiRateLimitedException;
use App\Services\External\ApiSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Lo común a todas las API (ApiSource + ApiImportService), con una API inventada: lo que falle aquí
 * fallaría también en AniList o VNDB. Lo propio de Hardcover está en HardCoverImportTest.
 */
class ApiImportTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();

        $this->editor = User::factory()->editor()->create();
    }

    /** Una API cualquiera: su propio nombre, su URL y sus límites */
    private function source(string $name, int $dailyMax = 1000): ApiSource
    {
        return new class($name, $dailyMax) extends ApiSource {
            public function __construct(string $name, int $dailyMax)
            {
                parent::__construct($name, 'https://' . strtolower($name) . '.test/api');
                $this->minInterval = 0;
                $this->dailyMax = $dailyMax;
            }

            public function search(string $search): array
            {
                $this->waitTurn();
                $response = $this->http()->get($this->url, ['q' => $search]);

                if ($response->status() === 429) {
                    throw $this->pause($response->header('Retry-After'));
                }

                return $response->json();
            }

            public function attribution(): void {}
        };
    }

    /** Lo que devolvería el mapper de otra API. La fuente tiene que existir en ExternalSource */
    private function imported(array $overrides = []): ImportedWork
    {
        return new ImportedWork(...[
            'source'      => 'Hardcover',
            'externalId'  => 'fake-1',
            'url'         => 'https://fake.test/works/1',
            'title'       => 'The Left Hand of Darkness',
            'sinopsi'     => 'An envoy visits a winter planet.',
            'publishDate' => '1969-03-01',
            'category'    => null,
            'medium'      => null,
            'authors'     => [new ImportedAuthor('fake-a1', 'Ursula K. Le Guin', 1929, null)],
            'tags'        => ['Science Fiction'],
            'synonyms'    => ['Winter Planet'],
            'cover'       => 'https://fake.test/cover.jpg',
            ...$overrides,
        ]);
    }

    public function test_el_limite_de_una_api_no_frena_a_las_demas(): void
    {
        Http::fake([
            'uno.test/*' => Http::response('', 429, ['Retry-After' => '60']),
            'dos.test/*' => Http::response(['ok' => true]),
        ]);

        $one = $this->source('Uno');

        foreach ([1, 2] as $attempt) {
            try {
                $one->search('dune');
                $this->fail("Intento {$attempt}: debía estar limitada");
            } catch (ApiRateLimitedException) {
                // La segunda vez ni siquiera se llama
            }
        }

        $this->assertSame(['ok' => true], $this->source('Dos')->search('dune'));
        Http::assertSentCount(2);
    }

    public function test_el_tope_diario_es_de_cada_api(): void
    {
        Http::fake(['*' => Http::response([])]);

        $source = $this->source('Tope', dailyMax: 1);
        $source->search('dune');

        $this->expectException(ApiRateLimitedException::class);
        $source->search('dune');
    }

    public function test_el_alta_solo_necesita_una_obra_importada(): void
    {
        $this->actingAs($this->editor);

        $work = app(ApiImportService::class)->import($this->imported(), WorkCategory::Literatura, WorkMedium::Novela);

        $this->assertSame('The Left Hand of Darkness', $work->getTranslation('title', 'en', false));
        $this->assertSame(['Winter Planet'], $work->synonyms);
        $this->assertSame(EntityStatus::Pending, $work->fresh()->status);
        $this->assertSame(1, $work->tags()->count());
        $this->assertSame('Ursula K. Le Guin', $work->authors()->first()->name);

        // Un solo ticket, y sin servidores permitidos no se descarga la portada
        $this->assertSame(1, EntityRevision::count());
        $this->assertFalse($work->hasMedia('cover'));
        Http::assertNothingSent();
    }

    public function test_si_el_alta_falla_a_medias_no_queda_nada(): void
    {
        $this->actingAs($this->editor);
        $service = app(ApiImportService::class);

        $service->import($this->imported(), WorkCategory::Literatura, WorkMedium::Novela);

        // Misma ficha, otro autor: choca con la referencia única después de crear la obra y el autor
        try {
            $service->import(
                $this->imported(['authors' => [new ImportedAuthor('fake-a2', 'Otra Persona', null, null)]]),
                WorkCategory::Literatura,
                WorkMedium::Novela,
            );
            $this->fail('La misma ficha no se puede importar dos veces');
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
        }

        $this->assertSame(1, Work::count());
        $this->assertSame(1, Author::count());
        $this->assertSame(1, EntityRevision::count());
    }
}
