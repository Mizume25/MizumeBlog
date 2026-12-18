<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PolicySeeder;
use Database\Seeders\SitePagesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/** Arranque de una instalación: app:create-user y después los seeders, que usan el primer administrador. */
class CreateAdminUserTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Los seeders borran carpetas del disco: nunca sobre el real
        Storage::fake('local');
        Storage::fake('public');
    }

    private function createUser(string $email = 'admin@example.com', string $repeat = 'secreta-123', string $role = 'admin', string $birthDate = '1990-01-01')
    {
        return $this->artisan('app:create-user')
            ->expectsQuestion('Nombre', 'Admin')
            ->expectsQuestion('Correo', $email)
            ->expectsQuestion('Fecha de nacimiento (AAAA-MM-DD)', $birthDate)
            ->expectsQuestion('Contraseña (no se muestra)', 'secreta-123')
            ->expectsQuestion('Repite la contraseña', $repeat)
            ->expectsQuestion('Rol', $role);
    }

    public function test_crea_un_administrador_verificado_que_puede_entrar(): void
    {
        $this->createUser()->assertSuccessful();

        $user = User::sole();
        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('secreta-123', $user->password));
    }

    public function test_no_crea_con_datos_no_validos(): void
    {
        $this->createUser(repeat: 'otra')->assertFailed();
        $this->createUser(email: 'no-es-un-correo')->assertFailed();
        $this->createUser(birthDate: '01/01/1990')->assertFailed();
        $this->assertSame(0, User::count());

        User::factory()->create(['email' => 'admin@example.com']);
        $this->createUser()->assertFailed();
        $this->assertSame(1, User::count());
    }

    public function test_sin_administrador_los_seeders_avisan_y_no_tocan_nada(): void
    {
        User::factory()->create();
        Storage::disk('local')->put('policies/x.md', 'x');

        foreach ([DatabaseSeeder::class, SitePagesSeeder::class, PolicySeeder::class] as $seeder) {
            try {
                $this->seed($seeder);
                $this->fail("{$seeder} no ha fallado");
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('app:create-user', $e->getMessage());
            }
        }

        $this->assertSame([1, 0], [User::count(), Post::count()]);
        Storage::disk('local')->assertExists('policies/x.md');
    }

    public function test_las_paginas_y_politicas_son_del_primer_administrador(): void
    {
        User::factory(2)->create();
        $first = User::factory()->admin()->create();
        User::factory()->admin()->create();

        $this->seed([SitePagesSeeder::class, PolicySeeder::class]);

        $this->assertGreaterThan(5, Post::count());
        $this->assertSame([$first->id], Post::distinct()->pluck('user_id')->all());
    }
}
