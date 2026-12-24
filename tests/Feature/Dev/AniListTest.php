<?php

namespace Tests\Feature;

use App\Services\External\Api\AniList;
use App\Services\External\ApiAuthException;
use App\Services\External\ApiRateLimitedException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

/** Buscar en AniList. Nunca se le llama de verdad (Http::fake). */
class AniListTest extends TestCase
{
    private const array MEDIA = [['id' => 53390, 'type' => 'MANGA', 'format' => 'MANGA', 'title' => ['romaji' => 'Shingeki no Kyojin', 'english' => 'Attack on Titan']]];

    private function fake(mixed $body = ['data' => ['Page' => ['media' => self::MEDIA]]], int $status = 200, array $headers = []): void
    {
        Http::preventStrayRequests();
        Http::fake(['graphql.anilist.co' => Http::response($body, $status, $headers)]);
    }

    public function test_busca_el_texto_sin_adultos_ni_clave_y_lo_guarda_en_cache(): void
    {
        $this->fake();

        $this->assertSame(self::MEDIA, (new AniList)->search(' Shingeki no Kyojin '));
        $this->assertSame(self::MEDIA, (new AniList)->search('shingeki no kyojin'));

        Http::assertSentCount(1);
        // Sin tipo, la variable no va: con null AniList no devuelve nada
        Http::assertSent(fn(Request $request) => $request['variables'] === ['search' => 'Shingeki no Kyojin']
            && str_contains($request['query'], 'isAdult: false')
            && ! $request->hasHeader('Authorization')
            && str_contains($request->header('User-Agent')[0], config('app.name')));
    }

    public function test_por_tipo(): void
    {
        $this->fake();
        (new AniList)->search('Dune', AniList::MANGA);

        Http::assertSent(fn(Request $request) => $request['variables'] === ['search' => 'Dune', 'type' => 'MANGA']);
    }

    public function test_un_429_frena_las_siguientes_llamadas(): void
    {
        $this->fake([], 429, ['Retry-After' => '30']);

        foreach (['uno', 'dos'] as $search) {
            try {
                (new AniList)->search($search);
                $this->fail('Debía frenar');
            } catch (ApiRateLimitedException) {
            }
        }

        Http::assertSentCount(1);
    }

    public function test_un_403_avisa_y_no_se_guarda(): void
    {
        $this->fake([], 403);
        $this->expectException(ApiAuthException::class);
        (new AniList)->search('uno');
    }

    public function test_un_error_dentro_de_un_200_no_pasa_por_resultado_vacio(): void
    {
        $this->fake(['data' => null, 'errors' => [['message' => 'boom']]]);
        $this->expectException(RuntimeException::class);
        (new AniList)->search('uno');
    }
}
