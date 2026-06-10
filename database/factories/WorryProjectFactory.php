<?php

namespace Database\Factories;

use App\Models\user;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Model>
 */
class WorryProjectFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $note = fake()->numberBetween(0, 200);

        return [
            'user_id' => User::factory(),
            'project_id' => Project::factory(),
            'note' => $note > 20 ? fake()->realText($note) : null,
        ];
    }
}
