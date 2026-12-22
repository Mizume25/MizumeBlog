<?php

namespace Database\Factories;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** Facctory por defecto
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'birth_date' => fake()->dateTimeBetween('-60 years', '-19 years')->format('Y-m-d'),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::User,
            'google_id' => null,
            'avatar' => null,
            'remember_token' => Str::random(10),
        ];
    }

    
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /** Cuenta anterior a la fecha de nacimiento */
    public function withoutBirthDate(): static
    {
        return $this->state(fn (array $attributes) => [
            'birth_date' => null,
        ]);
    }

    /** Entre 14 y 17 años: no ve las obras para adultos */
    public function minor(): static
    {
        return $this->state(fn (array $attributes) => [
            'birth_date' => now()->subYears(16)->toDateString(),
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Admin,
        ]);
    }

    public function editor(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Editor,
        ]);
    }


    public function withGoogle(): static
    {
        return $this->state(fn (array $attributes) => [
            'google_id' => (string) fake()->unique()->numerify('####################'),
            'avatar' => fake()->imageUrl(200, 200, 'people'),
        ]);
    }
}
