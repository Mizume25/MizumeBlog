<?php

namespace Tests\Feature\Auth;

use App\Http\Controllers\Auth\GoogleController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function fakeGoogle(): void
    {
        $google = (new GoogleUser)->map(['id' => '123', 'name' => 'Ana', 'email' => 'ana@example.com', 'avatar' => 'https://google.test/ana.jpg']);
        Socialite::shouldReceive('driver->user')->andReturn($google);
    }

    public function test_new_user_gives_the_birth_date_before_the_account_is_created(): void
    {
        $this->fakeGoogle();

        $this->get('/auth/google/callback')->assertRedirect(route('birth-date.create'));
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);

        $this->get('/birth-date')->assertOk();
        $this->post('/birth-date', ['birth_date' => 'ayer'])->assertSessionHasErrors('birth_date');
        $this->assertDatabaseCount('users', 0);

        $this->post('/birth-date', ['birth_date' => '2000-05-10'])
            ->assertRedirect('/')
            ->assertSessionHas('success', __('auth.registered'))
            ->assertSessionMissing(GoogleController::PENDING);

        $this->assertAuthenticated();
        $user = User::sole();
        $this->assertSame(['ana@example.com', '123', '2000-05-10'], [$user->email, $user->google_id, $user->birth_date->toDateString()]);
        $this->assertTrue($user->hasVerifiedEmail());
    }

    public function test_under_14_leaves_no_account_and_no_data(): void
    {
        $this->fakeGoogle();
        $this->get('/auth/google/callback');

        $this->post('/birth-date', ['birth_date' => today()->subYears(13)->toDateString()])
            ->assertRedirect(route('login'))
            ->assertSessionHas('error')
            ->assertSessionMissing(GoogleController::PENDING);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
        $this->get('/birth-date')->assertRedirect(route('login'));
    }

    public function test_verified_account_keeps_its_password_name_and_avatar(): void
    {
        $this->fakeGoogle();
        $user = User::factory()->create(['email' => 'ana@example.com', 'name' => 'Mi nombre', 'avatar' => 'mia.jpg', 'password' => 'la-mia-123']);

        $this->get('/auth/google/callback')->assertRedirect('/')->assertSessionMissing('success');

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);
        $user->refresh();
        $this->assertTrue(Hash::check('la-mia-123', $user->password));
        $this->assertSame(['Mi nombre', 'mia.jpg', '123'], [$user->name, $user->avatar, $user->google_id]);
    }

    /** Alguien pudo registrarse antes con el correo de otra persona: pierde la contraseña y las sesiones abiertas. */
    public function test_unverified_account_loses_its_password_and_sessions(): void
    {
        $this->fakeGoogle();
        config(['session.driver' => 'database']);
        $user = User::factory()->unverified()->create(['email' => 'ana@example.com', 'password' => 'del-intruso']);
        DB::table('sessions')->insert(['id' => 'intruso', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

        $this->get('/auth/google/callback')->assertRedirect('/');

        $user->refresh();
        $this->assertFalse(Hash::check('del-intruso', $user->password));
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertDatabaseMissing('sessions', ['id' => 'intruso']);
    }

    /** Con el Socialite real: sin el `state` de esta sesión no se entra (antes, stateless() lo permitía). */
    public function test_a_forged_callback_is_rejected(): void
    {
        $this->withSession(['state' => 'el-bueno'])
            ->get('/auth/google/callback?code=x&state=otro')
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', __('auth.google_failed'));

        $this->assertGuest();
    }

    public function test_the_redirect_sends_a_state_and_cancelling_returns_to_login(): void
    {
        config(['services.google' => ['client_id' => 'id', 'client_secret' => 'secreto', 'redirect' => 'http://localhost/auth/google/callback']]);

        $this->assertStringContainsString('state=', $this->get('/auth/google')->headers->get('Location'));
        $this->get('/auth/google/callback?error=access_denied')->assertRedirect(route('login'));
    }
}
