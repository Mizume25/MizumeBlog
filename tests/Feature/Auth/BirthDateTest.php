<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Edad mínima de 14 años y fecha de nacimiento en las cuentas. */
class BirthDateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function register(?string $birthDate)
    {
        return $this->post('/register', [
            'name' => 'Ana', 'email' => 'ana@example.com', 'birth_date' => $birthDate,
            'password' => 'password-larga', 'password_confirmation' => 'password-larga',
        ]);
    }

    public static function edges(): array
    {
        return [
            'el día antes de cumplir 14' => ['2026-12-14', '2012-12-15', false],
            'el día que cumple 14'       => ['2026-12-14', '2012-12-14', true],
            'nacido el 29/02, el 28'     => ['2026-02-28', '2012-02-29', false],
            'nacido el 29/02, el 1/03'   => ['2026-03-01', '2012-02-29', true],
            'nacido el 1/03, el 29/02'   => ['2028-02-29', '2014-03-01', false],
            'fecha futura'               => ['2026-12-14', '2027-01-01', false],
            'fecha imposible'            => ['2026-12-14', '2000-02-31', false],
            'otro formato'               => ['2026-12-14', '10/05/2000', false],
        ];
    }

    #[DataProvider('edges')]
    public function test_registration_checks_the_minimum_age(string $today, string $birthDate, bool $allowed): void
    {
        $this->travelTo($today);

        $response = $this->register($birthDate);

        $this->assertDatabaseCount('users', $allowed ? 1 : 0);

        if ($allowed) {
            $this->assertSame($birthDate, User::sole()->birth_date->toDateString());
        } else {
            $response->assertSessionHasErrors('birth_date');
            $this->assertArrayNotHasKey('birth_date', session()->getOldInput());
            $this->assertGuest();
        }
    }

    public function test_the_birth_date_is_required_to_register(): void
    {
        $this->register(null)->assertSessionHasErrors('birth_date');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_an_older_account_is_asked_on_login_and_then_goes_where_it_wanted(): void
    {
        $user = User::factory()->withoutBirthDate()->create();

        $this->get('/settings/password')->assertRedirect('/login');
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('birth-date.create'));
        $this->get('/birth-date')->assertInertia(fn (Assert $page) => $page->component('auth/birth-date')->where('canSkip', true));

        $this->post('/birth-date', ['birth_date' => today()->subYears(13)->toDateString()])->assertSessionHasErrors('birth_date');
        $this->assertNull($user->fresh()->birth_date);

        $this->post('/birth-date', ['birth_date' => '2000-05-10'])->assertRedirect('/settings/password');
        $this->assertSame('2000-05-10', $user->fresh()->birth_date->toDateString());
    }

    public function test_it_can_be_left_for_later(): void
    {
        $user = User::factory()->withoutBirthDate()->create();

        $this->actingAs($user)->post('/birth-date/skip')->assertRedirect('/');
        $this->assertNull($user->fresh()->birth_date);
    }

    public function test_it_is_changed_in_settings_and_only_sent_there(): void
    {
        $user = User::factory()->create(['birth_date' => '2000-05-10']);
        $data = ['name' => $user->name, 'email' => $user->email];
        $this->actingAs($user);

        $this->get('/settings/profile')->assertInertia(fn (Assert $page) => $page->where('birthDate', '2000-05-10')->missing('auth.user.birth_date'));
        $this->assertArrayNotHasKey('birth_date', $user->toArray());

        $this->patch('/settings/profile', [...$data, 'birth_date' => '1999-01-02'])->assertSessionHasNoErrors();
        $this->assertSame('1999-01-02', $user->fresh()->birth_date->toDateString());

        foreach (['', today()->subYears(13)->toDateString()] as $invalid) {
            $this->patch('/settings/profile', [...$data, 'birth_date' => $invalid])->assertSessionHasErrors('birth_date');
        }
        $this->assertSame('1999-01-02', $user->fresh()->birth_date->toDateString());
    }

    public function test_the_page_is_not_shown_when_there_is_nothing_to_ask(): void
    {
        $this->get('/birth-date')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/birth-date')->assertRedirect('/');
    }
}
