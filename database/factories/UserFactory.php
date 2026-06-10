<?php

namespace Database\Factories;

use App\Models\Workplace;
use App\Models\Department;
use App\Models\Position;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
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
        $usernameBase = fake()->userName();
        $username = Str::lower(Str::limit($usernameBase . '.' . Str::random(6), 50, ''));
        return [
            'last_name' => fake()->lastName(),
            'first_name' =>fake()->firstName(),
            'last_name_kana' => fake()->lastKanaName(),
            'first_name_kana' => fake()->firstKanaName(),
            'birth_date' => fake()->dateTimeBetween('-60 years' , '-20 years'),
            'username' => $username,
            'email' => $username . '@example.com',
            'email_verified_at' => now(),
            'password' => Hash::make('sysad1243'),
            'remember_token' => Str::random(10),
            'joining_date' => fake()->dateTimeBetween('-10 years', 'now'),
            'workplace_id' => Workplace::factory(),
            'department_id' => Department::factory(),
            'position_id' => Position::factory(),
            'user_type' => fake()->numberBetween(0, 1),
            'auth_labor' => fake()->boolean(),
            'auth_project' => fake()->boolean(),
            'trial_period' => true,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
