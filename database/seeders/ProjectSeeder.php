<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Project;
use App\Models\ProjectStaff;
use App\Models\WorryProject;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class ProjectSeeder extends Seeder
{
    public function run(): void
    {
        // 全ユーザー
        $users = User::all();

        // 営業部（案件作成用）
        $salesUsers = $users->where('department_id', 1)->values();

        // 技術部（担当者用）
        $techUsers = $users->where('department_id', 2)->values();

        // 案件作成（営業担当つける）
        $projects = Project::factory()
            ->count(100)
            ->make()
            ->each(function ($project) use ($salesUsers) {

                $sales = $salesUsers->random();

                $project->assignee = $sales->id;

                // --- 全部埋める ---
                $project->estimate_create_date = fake()->dateTimeBetween('2026-01-01', '2026-05-30');
                $project->estimate_money = fake()->numberBetween(10000, 1000000);
                $project->customer_no = fake()->unique()->randomNumber(8);

                $project->order_date = fake()->optional()->dateTimeBetween('2026-01-01', '2026-05-30');
                $project->order_entry_date = fake()->optional()->dateTimeBetween('2026-01-01', '2026-05-30');

                $project->outsourcing_cost = fake()->numberBetween(0, 100000);
                $project->other_expenses = fake()->numberBetween(0, 50000);

                $project->sales_ratio = fake()->numberBetween(10, 90);
                $project->tech_ratio = 100 - $project->sales_ratio;

                $project->sales_money = (int) ($project->estimate_money * ($project->sales_ratio / 100));
                $project->tech_money  = (int) ($project->estimate_money * ($project->tech_ratio / 100));
                
                $project->state = fake()->numberBetween(0, 3);
                $project->accept = fake()->randomElement([0, 1, 2, 3, null]);

                $project->save();
            });

        // --- 案件ごとに技術者を4人割り当て ---
        foreach ($projects as $project) {

            // 技術部からランダム2人
            $assignedUsers = $techUsers->random(2);

            foreach ($assignedUsers as $user) {
                ProjectStaff::factory()->create([
                    'project_id' => $project->id,
                    'user_id' =>fake()->numberBetween(1, 27),
                    'role' => 1, // 技術者
                    'ratio' => fake()->numberBetween(1, 100),
                    'money' => fake()->numberBetween(1000, 500000),
                    'target_work_time' => fake()->numberBetween(1, 100),
                ]);
            }
        }

        // WorryProject
        WorryProject::factory()
            ->recycle($projects)
            ->recycle($users)
            ->count(20)
            ->create();
    }
}