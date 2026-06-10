<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Timecard;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Daily>
 */
class DailyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'timecard_id' => Timecard::factory(),
            'state' => fake()->numberBetween(0, 1),
            'nextday_schedule' => fake()->realText(50),
        ];
    }
}
