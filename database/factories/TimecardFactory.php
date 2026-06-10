<?php

namespace Database\Factories;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Timecard>
 */
class TimecardFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $work_date = new CarbonImmutable(fake()->dateTimeBetween('-1year', '-1 day'));
        $start_at_hour = fake()->numberBetween(9, 10);
        $start_at = $work_date->setTime($start_at_hour, 0, 0);
        $end_at_hour = fake()->numberBetween(16, 22);
        $end_at = $work_date->setTime($end_at_hour, 0, 0);

        return [
            'user_id' => '',
            'work_date' => $work_date->addWeekday(),
            'start_at' => $start_at,
            'end_at' => $end_at,
            'working_time' => ($start_at->diffInHours($end_at) - 1) * 60,
            'rest_start_at' => $work_date->setTime(12, 0, 0),
            'rest_end_at' => $work_date->setTime(13, 0, 0),
            'rest_time' => 60,
            'core_time' => 240,
            'flex_time' => ((10 - $start_at_hour) + ($end_at_hour -16)) * 60
        ];
    }
}
