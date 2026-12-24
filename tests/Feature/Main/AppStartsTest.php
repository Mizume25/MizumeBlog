<?php

namespace Tests\Feature\Main;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lo mínimo para desplegar: las migraciones se aplican, las páginas principales abren y se puede entrar.
 * tests/Feature/Main es lo que se ejecuta antes de publicar (.github/workflows/deploy.yml).
 */
class AppStartsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['inertia.ssr.enabled' => false]);
    }

    public function test_las_paginas_publicas_abren(): void
    {
        foreach (['/', '/login', '/register', '/works', '/authors'] as $url) {
            $this->assertSame(200, $this->get($url)->status(), $url);
        }
    }

    public function test_un_usuario_puede_entrar(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_el_backoffice_es_solo_para_administradores(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs(User::factory()->create())->get(route('panel.backoffice'))->assertRedirect();
        $this->actingAs($admin)->get(route('panel.backoffice'))->assertOk();
    }
}
