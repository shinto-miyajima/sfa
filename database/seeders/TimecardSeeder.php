<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Timecard;
use App\Models\Daily;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Carbon\CarbonImmutable;

class TimecardSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::all();

        // 出勤日のタイムカード
        $today = new CarbonImmutable();
        $start_date = $today->subMonths(2);
        $days = $start_date->diffInWeekdays($today);

        for ($i = 1; $i <= $days; $i++)
        {
            foreach($users as $user) {
                $timecard = Timecard::factory()
                    ->create([
                        'user_id' => $user->id,
                        'work_date' => $start_date->addWeekday($i)
                    ]);

                Daily::factory()
                 ->create([
                    'user_id' => $user->id,
                    'timecard_id' => $timecard->id,
                 ]);
            }
        }

    }
}
