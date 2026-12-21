<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\ViolationLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Límites de peticiones (RateLimitServiceProvider) */
class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    /** Envían datos pero no hace falta frenarlas: salir de la cuenta y dejar la fecha para después */
    private const array WITHOUT_LIMIT = ['logout', 'birth-date.skip'];

    protected function setUp(): void
    {
        parent::setUp();

        config(['inertia.ssr.enabled' => false]);
        Notification::fake();
    }

    public function test_toda_ruta_que_envia_datos_tiene_un_limite_con_nombre(): void
    {
        $missing = collect(Route::getRoutes()->getRoutes())
            ->filter(fn(RoutingRoute $route) => array_intersect($route->methods(), ['POST', 'PUT', 'PATCH', 'DELETE']) !== [])
            // Route::redirect acepta todos los métodos, pero solo redirige
            ->reject(fn(RoutingRoute $route) => str_contains($route->getActionName(), 'RedirectController'))
            ->reject(fn(RoutingRoute $route) => in_array($route->getName(), self::WITHOUT_LIMIT, true))
            ->reject(fn(RoutingRoute $route) => collect($route->gatherMiddleware())->contains(
                fn($middleware) => is_string($middleware)
                    && str_starts_with($middleware, 'throttle:')
                    && RateLimiter::limiter(substr($middleware, 9)) !== null
            ))
            ->map(fn(RoutingRoute $route) => implode('|', $route->methods()) . ' ' . $route->uri())
            ->values()->all();

        $this->assertSame([], $missing, 'Rutas sin límite');
    }

    public function test_el_registro_se_corta_y_los_errores_no_gastan_el_cupo_por_hora(): void
    {
        $register = function (string $email) {
            $this->app['auth']->forgetGuards();
            session()->flush();

            return $this->post('/register', [
                'name' => 'Ana', 'email' => $email, 'birth_date' => '2000-01-01',
                'password' => 'password-larga', 'password_confirmation' => 'password-larga',
            ]);
        };

        $register('no-es-un-correo')->assertSessionHasErrors('email');
        session()->flush();

        foreach (range(1, 5) as $i) {
            $register("ana{$i}@example.com")->assertRedirect();
        }

        $register('ana6@example.com')->assertStatus(429);
        $this->assertSame(5, User::count());
    }

    public function test_recuperar_la_contrasena_se_corta_por_destinatario(): void
    {
        foreach (range(1, 5) as $i) {
            $this->post('/forgot-password', ['email' => 'ana@example.com'])->assertRedirect();
        }

        $this->post('/forgot-password', ['email' => 'ANA@example.com'])->assertStatus(429);
        $this->post('/forgot-password', ['email' => 'otra@example.com'])->assertRedirect();
    }

    public function test_probar_muchas_cuentas_desde_una_ip_se_corta(): void
    {
        foreach (range(1, 20) as $i) {
            $this->post('/login', ['email' => "ana{$i}@example.com", 'password' => 'password'])->assertRedirect();
        }

        $this->post('/login', ['email' => 'ana21@example.com', 'password' => 'password'])->assertStatus(429);
    }

    public function test_cada_grupo_y_cada_usuario_tienen_su_contador(): void
    {
        [$ana, $luis] = User::factory()->count(2)->create();

        foreach (range(1, 10) as $i) {
            $this->actingAs($ana)->put('/settings/password', [])->assertSessionHasErrors();
        }

        $this->actingAs($ana)->put('/settings/password', [])->assertStatus(429);
        // Otro grupo, la misma persona
        $this->actingAs($ana)->delete('/comentarios')->assertRedirect();
        // Otra persona, la misma IP
        $this->actingAs($luis)->put('/settings/password', [])->assertSessionHasErrors();
    }

    public function test_un_formulario_frenado_recibe_un_aviso_traducido_y_no_otra_pagina(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 10) as $i) {
            $this->actingAs($user)->put('/settings/password', []);
        }

        $response = $this->actingAs($user)
            ->withUnencryptedCookie('lang', 'en')
            ->put('/settings/password', [], ['X-Inertia' => 'true'])
            ->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertHeaderMissing('X-Inertia');

        $this->assertStringStartsWith('You are going too fast', $response->json('message'));
    }

    public function test_guardar_un_texto_muchas_veces_no_suma_faltas(): void
    {
        $editor = User::factory()->editor()->create();

        Route::middleware(['web', 'auth', 'throttle:content'])->put('/_limit/content', fn() => 'ok');

        foreach (range(1, 45) as $i) {
            $last = $this->actingAs($editor)->put('/_limit/content');
        }

        $last->assertStatus(429);
        $this->assertSame(0, ViolationLog::count());
    }
}
