<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $google = (new GoogleUser)->map(['id' => '123', 'name' => 'Ana', 'email' => 'ana@example.com', 'avatar' => null]);
        Socialite::shouldReceive('driver->stateless->user')->andReturn($google);
    }

    public function test_first_login_registers_and_shows_the_message(): void
    {
        $this->get('/auth/google/callback')
            ->assertRedirect('/')
            ->assertSessionHas('success', __('auth.registered'));

        $this->assertAuthenticated();
    }

    public function test_existing_user_logs_in_without_the_register_message(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        $this->get('/auth/google/callback')->assertRedirect('/')->assertSessionMissing('success');

        $this->assertAuthenticated();
        $this->assertDatabaseCount('users', 1);
    }
}
