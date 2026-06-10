<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            WorkplaceSeeder::class,
            AuthTypeSeeder::class,
            LeaveTypeSeeder::class,
            DailyWorkContentSeeder::class,
            PositionSeeder::class,
            AuthUserSeeder::class,
            RandomUserSeeder::class,
            ScheduleSeeder::class,
            CategorySeeder::class,
            ProjectSeeder::class,
            ProjectTargetSeeder::class,
            LeaveRequestSeeder::class,
            OvertimeRequestSeeder::class,
            TimecardSeeder::class,
        ]);
    }
}
