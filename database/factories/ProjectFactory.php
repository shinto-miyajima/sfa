<?php

namespace Database\Factories;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Project>
 */
class ProjectFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $estimate_money = fake()->numberBetween(10000, 100000000);
        $percentage = fake()->numberBetween(5, 95);
        $ratio = $percentage / 100;
        $project_name = fake()->numberBetween(10, 100);
        $order_date = new CarbonImmutable(fake()->dateTimeBetween('-1 year', 'now'));
        $scheduled_date = new CarbonImmutable(fake()->dateTimeBetween('now', '+3 year'));
        $own_deadline = $scheduled_date->subMonth();
        $estimate_create_date = $order_date->subDays(fake()->numberBetween(0, 14));
        $order_entry_date = $order_date->addDays(fake()->numberBetween(0, 7));
        $state = fake()->randomElement([0, 1, 2, 3]);
        $completed_at = $state === 3 ? fake()->dateTimeBetween($order_date, 'now') : null;
        $note = fake()->numberBetween(0, 200);
        $is_worry = fake()->boolean();
        $worry_note = fake()->numberBetween(0, 200);

        return [
            'estimate_no' => 'EST-' . strtoupper(Str::random(10)),
            'customer_name' => fake()->company(),
            'estimate_money' => $estimate_money,
            'sales_ratio' => $percentage,
            'sales_money' => $estimate_money * $ratio,
            'tech_ratio' => 100 - $percentage,
            'tech_money' => $estimate_money * (1 - $ratio),
            'project_name' => fake()->realText($project_name),
            'order_date' => $order_date,
            'estimate_create_date' => $estimate_create_date,
            'order_entry_date' => $order_entry_date,
            'scheduled_delivery' => $scheduled_date,
            'scheduled_billing' => $scheduled_date,
            'own_deadline' => $own_deadline,
            'target_work_time' => fake()->numberBetween(600, 18000),
            'note' => $note > 10 ? fake()->realText($note) : null,
            'assignee' => User::factory(),
            'own_reporter' => User::factory(),
            'customer_reporter' => User::factory(),
            'created_user_id' => User::factory(),
            'uploaded_by' => User::factory(),
            'uploaded_at' => fake()->dateTimeBetween($order_date, 'now'),
            'state' => $state,
            'completed_at' => $completed_at,
            'issue' => fake()->optional(0.4)->numberBetween(0, 1),
            'is_worry' => $is_worry,
            'worry_note' => $is_worry && $worry_note > 10 ? fake()->realText($worry_note) : null,
            'sales_class_id' => fake()->optional(0.6)->numberBetween(1, 5),
        ];
    }
}
