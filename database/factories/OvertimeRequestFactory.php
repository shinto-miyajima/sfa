<?php

namespace Database\Factories;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\OvertimeRequest>
 */
class OvertimeRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $overtime_date = new CarbonImmutable(fake()->dateTimeBetween('now', '+3 month'));

        return [
            'user_id' => User::factory(),
            'overtime_start_at' => $overtime_date,
            'overtime_end_at' => $overtime_date->addHour(),
            'note' => fake()->realText(10),
        ];
    }
}
