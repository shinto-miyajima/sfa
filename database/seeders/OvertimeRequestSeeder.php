<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\OvertimeRequest;
use Carbon\CarbonImmutable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class OvertimeRequestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::all();
        $today = new CarbonImmutable();

        OvertimeRequest::factory()->recycle($user)
            ->create(['overtime_start_at' => $today->addWeek()->setTime(17, 0, 0), 'overtime_end_at' => $today->addWeek()->setTime(19, 0, 0)]);
        OvertimeRequest::factory()->recycle($user)
            ->create(['overtime_start_at' => $today->addWeek()->setTime(10, 0, 0), 'overtime_end_at' => $today->addWeek()->setTime(11, 0, 0)]);
        OvertimeRequest::factory()->recycle($user)
            ->create(['overtime_start_at' => $today->addWeekdays(10)->setTime(9, 0, 0), 'overtime_end_at' => $today->addWeekdays(10)->setTime(11, 0, 0)]);
        OvertimeRequest::factory()->recycle($user)
            ->create(['overtime_start_at' => $today->addWeeks(3)->setTime(16, 0, 0), 'overtime_end_at' => $today->addWeeks(3)->setTime(18, 0, 0)]);
        OvertimeRequest::factory()->recycle($user)
            ->create(['overtime_start_at' => $today->addWeekdays(18)->setTime(16, 0, 0), 'overtime_end_at' => $today->addWeekdays(18)->setTime(20, 0, 0)]);
        OvertimeRequest::factory()->recycle($user)
            ->create(['overtime_start_at' => $today->addWeekdays(3)->setTime(9, 0, 0), 'overtime_end_at' => $today->addWeekdays(3)->setTime(11, 0, 0)]);
        OvertimeRequest::factory()->recycle($user)
            ->create(['overtime_start_at' => $today->addWeekdays(3)->setTime(16, 0, 0), 'overtime_end_at' => $today->addWeekdays(3)->setTime(18, 0, 0)]);
        OvertimeRequest::factory()->recycle($user)
            ->create(['overtime_start_at' => $today->addWeekdays(5)->setTime(17, 0, 0), 'overtime_end_at' => $today->addWeekdays(5)->setTime(18, 0, 0)]);
        OvertimeRequest::factory()->recycle($user)
            ->create(['overtime_start_at' => $today->addWeekdays(25)->setTime(16, 0, 0), 'overtime_end_at' => $today->addWeekdays(25)->setTime(17, 0, 0)]);
        OvertimeRequest::factory()->recycle($user)
            ->create(['overtime_start_at' => $today->addMonth()->setTime(18, 0, 0), 'overtime_end_at' => $today->addMonth()->setTime(22, 0, 0)]);
    }
}
