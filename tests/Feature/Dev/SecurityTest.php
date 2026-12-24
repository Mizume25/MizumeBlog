<?php

namespace Tests\Feature;

use App\Http\Requests\Posts\PostMediaRequest;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Models\Work;
use App\Services\SiteContentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Fallos encontrados en la revisión de seguridad del 2026-12-21: que no vuelvan */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private const array PRIVATE_FIELDS = ['email', 'google_id', 'role', 'email_verified_at', 'featured_quota', 'community_terms_accepted_at'];

    protected function setUp(): void
    {
        parent::setUp();

        config(['inertia.ssr.enabled' => false]);
        Storage::fake('public');
        Storage::fake('local');
    }

    private function post_(User $owner, array $attributes = []): Post
    {
        return Post::factory()->create([
            'user_id' => $owner->id, 'work_id' => Work::factory()->create()->id, 'author_id' => null,
            'type' => 'article', 'publish_date' => '2020-01-01', ...$attributes,
        ]);
    }

    // --- Datos de otros usuarios ---

    public function test_las_paginas_publicas_no_ensenan_los_datos_del_administrador(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'secreto@example.com', 'google_id' => 'google-secreto']);
        app(SiteContentService::class)->install();

        foreach (['/legal/aviso-legal', '/community', '/politicas', '/politicas/create-post'] as $url) {
            $this->get($url)->assertOk()
                ->assertDontSee($admin->email)
                ->assertDontSee($admin->google_id);
        }
    }

    public function test_los_comentarios_solo_llevan_nombre_y_foto_de_quien_comenta(): void
    {
        $author = User::factory()->create();
        $reader = User::factory()->create();
        $post = $this->post_(User::factory()->editor()->create());
        $parent = Comment::create(['description' => 'Hola', 'post_id' => $post->id, 'user_id' => $reader->id]);
        Comment::create(['description' => 'Hola a ti', 'post_id' => $post->id, 'user_id' => $author->id, 'parent_id' => $parent->id]);

        $thread = Comment::threadOf($post->id)->get()->toArray();

        $this->assertEqualsCanonicalizing(['id', 'uuid', 'name', 'avatar'], array_keys($thread[0]['user']));
        $this->assertEqualsCanonicalizing(['id', 'uuid', 'name', 'avatar'], array_keys($thread[0]['replies'][0]['user']));

        // El historial propio enseña también quién ha respondido
        $this->actingAs($reader)->get('/settings/history')->assertOk()->assertDontSee($author->email);
    }

    public function test_un_usuario_convertido_en_json_no_lleva_datos_privados(): void
    {
        $user = User::factory()->admin()->create()->fresh();

        foreach ([...self::PRIVATE_FIELDS, 'password', 'remember_token', 'birth_date'] as $field) {
            $this->assertArrayNotHasKey($field, $user->toArray());
        }
    }

    // --- Roles y contenido ajeno ---

    public function test_nadie_entra_en_un_espacio_de_mas_rango(): void
    {
        $sweep = function (?User $user, string $prefix): void {
            foreach (Route::getRoutes()->getRoutes() as $route) {
                // Con {ficha} hace falta una que exista: lo cubre el test siguiente
                if (! str_starts_with($route->uri(), $prefix) || str_contains($route->uri(), '{')) {
                    continue;
                }

                $this->app['auth']->forgetGuards();
                $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
                $user && $this->actingAs($user);

                $response = $this->call($route->methods()[0], '/' . $route->uri());
                $this->assertTrue($response->isRedirect(route($user ? 'forms.request' : 'login')), "{$route->methods()[0]} {$route->uri()}");
            }
        };

        $sweep(null, 'panel/');
        $sweep(User::factory()->create(), 'panel/');
        $sweep(User::factory()->editor()->create(), 'panel/backoffice');
    }

    public function test_sin_el_rol_una_ficha_que_no_existe_responde_igual_que_una_que_si(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/panel/posts/edit/999999')->assertRedirect(route('forms.request'));

        $this->actingAs(User::factory()->editor()->create());
        $this->put('/panel/backoffice/users/00000000-0000-0000-0000-000000000000')->assertRedirect(route('forms.request'));
    }

    public function test_nadie_se_sube_el_rol(): void
    {
        foreach ([User::factory()->create(), User::factory()->editor()->create()] as $user) {
            $role = $user->role;

            $this->actingAs($user)->put(route('panel.backoffice.users.update', $user->uuid), ['role' => 'admin', 'featured_quota' => 5]);
            $this->actingAs($user)->patch('/settings/profile', ['name' => 'Ana', 'email' => $user->email, 'role' => 'admin']);

            $this->assertSame($role, $user->fresh()->role);
        }
    }

    public function test_un_borrador_ajeno_ni_se_ve_ni_se_toca_ni_se_comenta(): void
    {
        $draft = $this->post_(User::factory()->editor()->create(), ['publish_date' => null]);
        $url = "/works/{$draft->work->slug}/posts/{$draft->id}";

        $this->actingAs(User::factory()->editor()->create());

        $this->get($url)->assertNotFound();
        $this->get("/post/{$draft->id}/pdf")->assertNotFound();
        $this->getJson("/posts/{$draft->id}/versions?locale=es")->assertForbidden();
        $this->putJson("{$url}/content", ['content' => 'x', 'locale' => 'es', 'version' => 'x'])->assertForbidden();
        $this->delete("/panel/posts/delete/{$draft->id}")->assertForbidden();
        $this->post('/comentarios', ['body' => 'Hola a todos', 'post_id' => $draft->id])->assertSessionHasErrors('post_id');

        $this->assertSame(0, Comment::count());
        $this->assertNotSoftDeleted($draft);
    }

    public function test_una_respuesta_va_en_el_mismo_post_que_su_comentario(): void
    {
        $owner = User::factory()->editor()->create();
        [$one, $two] = [$this->post_($owner), $this->post_($owner)];
        $parent = Comment::create(['description' => 'Hola', 'post_id' => $one->id, 'user_id' => $owner->id]);

        $this->actingAs(User::factory()->create());

        $this->post('/comentarios', ['body' => 'Respuesta', 'post_id' => $two->id, 'parent_id' => $parent->id])->assertSessionHasErrors('parent_id');
        $this->post('/comentarios', ['body' => 'Respuesta', 'post_id' => $one->id, 'parent_id' => $parent->id])->assertSessionHasNoErrors();
    }

    // --- Cuentas ---

    public function test_cambiar_la_contrasena_cierra_las_demas_sesiones(): void
    {
        $user = User::factory()->create();

        // La sesión del intruso: abierta con la contraseña antigua
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->get('/settings/profile')->assertOk();

        // La víctima la cambia desde otro sitio
        User::whereKey($user->id)->update(['password' => Hash::make('otra-password')]);
        $this->app['auth']->forgetGuards();

        $this->get('/settings/profile')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_quien_cambia_su_contrasena_sigue_dentro(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->put('/settings/password', [
            'current_password' => 'password', 'password' => 'otra-password', 'password_confirmation' => 'otra-password',
        ])->assertSessionHasNoErrors();
        $this->app['auth']->forgetGuards();

        $this->get('/settings/profile')->assertOk();
    }

    // --- Archivos ---

    /** @return array<string, array{0: string, 1: string, 2: bool}> */
    public static function files(): array
    {
        $chunk = fn(string $type, string $data) => pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
        $png = fn(int $width, int $height) => "\x89PNG\r\n\x1a\n"
            . $chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0))
            . $chunk('IDAT', gzcompress(str_repeat("\0", ($width * 3 + 1) * min($height, 10))))
            . $chunk('IEND', '');

        return [
            'imagen correcta'      => ['a.png', $png(10, 10), true],
            'PHP disfrazado'       => ['a.jpg', '<?php echo 1;', false],
            'HTML disfrazado'      => ['a.png', '<html><script>1</script></html>', false],
            'SVG disfrazado'       => ['a.png', '<svg xmlns="http://www.w3.org/2000/svg"><script>1</script></svg>', false],
            'extensión .php'       => ['a.php', $png(10, 10), false],
            'solo la cabecera'     => ['a.jpg', "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01basura", false],
            'imagen descomunal'    => ['a.png', $png(30000, 30000), false],
        ];
    }

    #[DataProvider('files')]
    public function test_solo_se_admiten_imagenes_de_verdad(string $name, string $contents, bool $valid): void
    {
        // Archivo real: el falso de Laravel deduce el tipo por el nombre
        $path = tempnam(sys_get_temp_dir(), 'sec');
        file_put_contents($path, $contents);
        $file = new UploadedFile($path, $name, null, null, true);

        $this->assertSame($valid, Validator::make(['image' => $file], ['image' => PostMediaRequest::IMAGE_RULES])->passes());

        @unlink($path);
    }

    public function test_el_pdf_admite_una_barra_en_el_titulo(): void
    {
        $post = $this->post_(User::factory()->editor()->create(), ['title' => ['es' => 'Fate/Zero']]);

        $this->actingAs($post->user)->get("/post/{$post->id}/pdf")->assertOk();
    }

    // --- Servidor ---

    public function test_las_respuestas_llevan_las_cabeceras_de_seguridad(): void
    {
        $response = $this->get('/login')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $this->assertStringContainsString("frame-ancestors 'self'", $response->headers->get('Content-Security-Policy'));
    }

    public function test_no_hay_rutas_para_leer_ni_escribir_los_archivos_privados(): void
    {
        $uris = collect(Route::getRoutes()->getRoutes())->map->uri();

        $this->assertNotContains('storage/{path}', $uris);
        $this->assertNotContains('api/user', $uris);
    }
}
