<?php

namespace Database\Seeders;

use App\Models\ProjectTarget;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class ProjectTargetSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::query()
            ->whereNull('resignation_date')
            ->where(function ($query) {
                $query->where('auth_project', 1)
                    ->orWhere('user_type', 0);
            })
            ->get(['id']);

        if ($users->isEmpty()) {
            $users = User::query()->limit(5)->get(['id']);
        }

        if ($users->isEmpty()) {
            return;
        }

        $targetMonths = [
            CarbonImmutable::now()->subMonth()->startOfMonth(),
            CarbonImmutable::now()->startOfMonth(),
            CarbonImmutable::now()->addMonth()->startOfMonth(),
        ];

        foreach ($users as $user) {
            foreach ($targetMonths as $month) {
                $totalCount = fake()->numberBetween(20, 80);
                $totalAmount = fake()->numberBetween(3000000, 20000000);
                $personalCount = fake()->numberBetween(8, min(40, $totalCount));
                $personalAmount = fake()->numberBetween(800000, min(12000000, $totalAmount));

                ProjectTarget::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'target_type' => 1,
                        'target_date' => $month->toDateString(),
                    ],
                    [
                        'target_count' => $totalCount,
                        'target_amount' => $totalAmount,
                    ]
                );

                ProjectTarget::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'target_type' => 2,
                        'target_date' => $month->toDateString(),
                    ],
                    [
                        'target_count' => $personalCount,
                        'target_amount' => $personalAmount,
                    ]
                );
            }
        }
    }
}
