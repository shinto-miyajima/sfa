<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\LeaveType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\LeaveRequest>
 */
class LeaveRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $leave_date = new CarbonImmutable(fake()->dateTimeBetween('now', '+6 month'));

        return [
            'user_id' => User::factory(),
            'leave_type_id' => LeaveType::factory(),
            'leave_start_at' => $leave_date,
            'leave_end_at' => $leave_date->addHour(),
            'note' => fake()->realText(10),
        ];
    }
}
