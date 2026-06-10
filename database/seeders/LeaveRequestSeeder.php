<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\LeaveType;
use App\Models\LeaveRequest;
use Carbon\CarbonImmutable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class LeaveRequestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::all();
        $paid_day_leave = LeaveType::where('is_paid', 1)->where('is_day', 1)->get(); // 一日有休
        $paid_time_leave = LeaveType::where('is_paid', 1)->where('is_day', 0)->get(); // 時間有休
        $unpaid_day_leave = LeaveType::where('is_paid', 0)->where('is_day', 1)->get(); // 一日無給
        $unpaid_time_leave = LeaveType::where('is_paid', 0)->where('is_day', 0)->get(); // 時間無給

        $today = new CarbonImmutable();
    
        // 一日有休
        LeaveRequest::factory()->recycle($user)->recycle($paid_day_leave)
            ->create(['leave_start_at' => $today->addWeekdays(3)->setTime(9, 0, 0), 'leave_end_at' => $today->addWeekdays(3)->setTime(18, 0, 0)]);
        LeaveRequest::factory()->recycle($user)->recycle($paid_day_leave)
            ->create(['leave_start_at' => $today->addWeekdays(10)->setTime(9, 0, 0), 'leave_end_at' => $today->addWeekdays(12)->setTime(18, 0, 0)]);
        LeaveRequest::factory()->recycle($user)->recycle($paid_day_leave)
            ->create(['leave_start_at' => $today->addWeek()->setTime(9, 0, 0), 'leave_end_at' => $today->addWeek()->setTime(18, 0, 0)]);
        LeaveRequest::factory()->recycle($user)->recycle($paid_day_leave)
            ->create(['leave_start_at' => $today->addWeeks(2)->setTime(9, 0, 0), 'leave_end_at' => $today->addWeeks(2)->setTime(18, 0, 0)]);
        LeaveRequest::factory()->recycle($user)->recycle($paid_day_leave)
            ->create(['leave_start_at' => $today->addWeeks(4)->setTime(9, 0, 0), 'leave_end_at' => $today->addWeek(4)->setTime(18, 0, 0)]);

        // 時間有休
        LeaveRequest::factory()->recycle($user)->recycle($paid_time_leave)
            ->create(['leave_start_at' => $today->addWeekdays(3)->setTime(11, 0, 0), 'leave_end_at' => $today->addWeekdays(3)->setTime(16, 0, 0)]);
        LeaveRequest::factory()->recycle($user)->recycle($paid_time_leave)
            ->create(['leave_start_at' => $today->addWeekdays(7)->setTime(11, 0, 0), 'leave_end_at' => $today->addWeekdays(7)->setTime(12, 0, 0)]);
        LeaveRequest::factory()->recycle($user)->recycle($paid_time_leave)
                ->create(['leave_start_at' => $today->addWeekdays(20)->setTime(11, 0, 0), 'leave_end_at' => $today->addWeekdays(20)->setTime(13, 0, 0)]);
        LeaveRequest::factory()->recycle($user)->recycle($paid_time_leave)
            ->create(['leave_start_at' => $today->addWeeks(4)->setTime(13, 0, 0), 'leave_end_at' => $today->addWeeks(4)->setTime(16, 0, 0)]);
        LeaveRequest::factory()->recycle($user)->recycle($paid_time_leave)
            ->create(['leave_start_at' => $today->addWeeks(2)->setTime(15, 0, 0), 'leave_end_at' => $today->addWeeks(2)->setTime(16, 0, 0)]);

        // 一日無給
        LeaveRequest::factory()->recycle($user)->recycle($unpaid_day_leave)
            ->create(['leave_start_at' => $today->addWeekdays(4)->setTime(9, 0, 0), 'leave_end_at' => $today->addWeekdays(4)->setTime(18, 0, 0)]);
        LeaveRequest::factory()->recycle($user)->recycle($unpaid_day_leave)
            ->create(['leave_start_at' => $today->addWeek()->setTime(9, 0, 0), 'leave_end_at' => $today->addWeek()->setTime(18, 0, 0)]);
        LeaveRequest::factory()->recycle($user)->recycle($unpaid_day_leave)
            ->create(['leave_start_at' => $today->addWeeks(2)->setTime(9, 0, 0), 'leave_end_at' => $today->addWeeks(2)->setTime(18, 0, 0)]);
        LeaveRequest::factory()->recycle($user)->recycle($unpaid_day_leave)
            ->create(['leave_start_at' => $today->addWeekdays(18)->setTime(9, 0, 0), 'leave_end_at' => $today->addWeekdays(18)->setTime(18, 0, 0)]);

        // 時間無給
        LeaveRequest::factory()->recycle($user)->recycle($unpaid_time_leave)
            ->create(['leave_start_at' => $today->addWeekdays(3)->setTime(11, 0, 0), 'leave_end_at' => $today->addWeekdays(3)->setTime(12, 0, 0)]);
        LeaveRequest::factory()->recycle($user)->recycle($unpaid_time_leave)
            ->create(['leave_start_at' => $today->addWeekdays(20)->setTime(14, 0, 0), 'leave_end_at' => $today->addWeekdays(20)->setTime(16, 0, 0)]);
        LeaveRequest::factory()->recycle($user)->recycle($unpaid_time_leave)
            ->create(['leave_start_at' => $today->addWeek()->setTime(13, 0, 0), 'leave_end_at' => $today->addWeek()->setTime(14, 0, 0)]);
        LeaveRequest::factory()->recycle($user)->recycle($unpaid_time_leave)
            ->create(['leave_start_at' => $today->addWeeks(3)->setTime(14, 0, 0), 'leave_end_at' => $today->addWeeks(3)->setTime(16, 0, 0)]);
    }
}
