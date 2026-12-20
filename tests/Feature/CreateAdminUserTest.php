<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Post;
use App\Models\User;
use App\Services\ContentHistoryService;
use App\Services\MarkdownService;
use App\Services\SiteContentService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PolicySeeder;
use Database\Seeders\SitePagesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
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

        // Con el primer administrador se suben todos los textos del sitio, en los dos idiomas
        $pages = json_decode(file_get_contents(database_path('recipes/default.json')), true)['pages'];
        $this->assertSame(count($pages), Post::count());

        foreach (Post::all() as $post) {
            $this->assertSame(['es' => true, 'en' => true], app(MarkdownService::class)->locales($post), $post->code);
            $this->assertNotNull($post->publish_date);
        }

        auth()->logout();
        $this->get(route('community'))->assertOk();
        $this->get(route('legality.show', 'aviso-legal'))->assertOk();
        $this->get(route('policies.show', 'strikes'))->assertOk();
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

    public function test_repetirlo_no_duplica_ni_pisa_lo_editado(): void
    {
        $this->createUser()->assertSuccessful();
        $markdown = app(MarkdownService::class);
        $count = Post::count();

        $edited = Post::firstWhere('code', 'comments');
        $edited->update(['title' => ['es' => 'Cambiado', 'en' => 'Changed']]);
        $markdown->import($edited, 'es', 'Texto editado en la web');
        Post::firstWhere('code', 'reports')->delete();
        Storage::disk('local')->put('policies/otra/content.md', 'x');

        $this->seed([SitePagesSeeder::class, PolicySeeder::class]);
        $this->artisan('app:site-content')->assertSuccessful();

        $this->assertSame([$count - 1, $count], [Post::count(), Post::withTrashed()->count()]);
        $this->assertSame('Cambiado', $edited->fresh()->getTranslation('title', 'es'));
        $this->assertSame('Texto editado en la web', $markdown->raw($edited)['es']);
        Storage::disk('local')->assertExists('policies/otra/content.md');

        // Sobrescribir hay que pedirlo, y el texto anterior queda en sus versiones
        $this->artisan('app:site-content --overwrite')->expectsConfirmation('Se sustituirán los textos editados en la web. ¿Continuar?', 'no')->assertFailed();
        $this->assertSame('Texto editado en la web', $markdown->raw($edited)['es']);

        $this->artisan('app:site-content --overwrite --force')->assertSuccessful();
        $this->assertSame('Comentarios', $edited->fresh()->getTranslation('title', 'es'));
        $this->assertStringContainsString('# Comentarios', $markdown->raw($edited)['es']);
        $this->assertContains('Texto editado en la web', array_column(app(ContentHistoryService::class)->all($edited, 'es'), 'content'));
        $this->assertSoftDeleted('posts', ['code' => 'reports']);
    }

    public function test_exportar_guarda_lo_de_la_web_en_la_receta(): void
    {
        $this->createUser()->assertSuccessful();

        $root = storage_path('framework/testing/recipes-' . uniqid());
        File::copyDirectory(database_path('recipes'), $root);

        try {
            $content = new SiteContentService(app(MarkdownService::class), $root);
            $content->export();

            // Sin cambios en la web, la receta queda igual
            $this->assertJsonStringEqualsJsonFile(database_path('recipes/default.json'), file_get_contents("{$root}/default.json"));

            $post = Post::firstWhere('code', 'comments');
            app(MarkdownService::class)->import($post, 'es', 'Nuevo texto');
            $post->update(['title' => ['es' => 'Nuevo', 'en' => 'New']]);
            $content->export();

            $this->assertSame('Nuevo texto', file_get_contents("{$root}/content/comments/content_es.md"));
            $this->assertStringContainsString('"Nuevo"', file_get_contents("{$root}/default.json"));
        } finally {
            File::deleteDirectory($root);
        }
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
