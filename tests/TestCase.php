<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Sin esto, las páginas dan 500 si no hay compilación ni `npm run dev`
        $this->withoutVite();
    }
}
