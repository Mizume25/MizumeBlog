<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Services\TurtleService;
use Tests\TestCase;

/** Borrar las imágenes de la mascota no rompe nada: en su lugar sale smile.png */
class TurtleTest extends TestCase
{
    public function test_una_imagen_borrada_se_sustituye_por_smile(): void
    {
        $response = $this->get('/Icons/turtle/borrada.png')->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->assertSame(public_path(TurtleService::SAFE), $response->baseResponse->getFile()->getPathname());
        $this->assertEmpty($response->headers->getCookies());
        $this->get('/Icons/turtle/load-borrada.gif')->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_solo_nombres_de_imagen(): void
    {
        $this->get('/Icons/turtle/otro.php')->assertNotFound();
        $this->assertSame(public_path(TurtleService::SAFE), TurtleService::path('../../.env'));
    }

    public function test_la_portada_retirada_ensena_la_imagen_de_public(): void
    {
        $media = (new Media)->setCustomProperty(Media::REPLACED, ['source' => 'hardcover']);

        $this->assertSame(asset(Media::PLACEHOLDER), $media->getUrl());
    }
}
