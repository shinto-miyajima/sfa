<?php

namespace Database\Seeders;

use App\Models\LeaveType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class LeaveTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        LeaveType::create([
            'type' => '有給休暇',
            'is_paid' => 1,
            'is_day' => 1,
        ]);
        LeaveType::create([
            'type' => 'BD有給休暇',
            'is_paid' => 1,
            'is_day' => 1,
        ]);
        LeaveType::create([
            'type' => 'Ref有給休暇',
            'is_paid' => 1,
            'is_day' => 1,
        ]);
        LeaveType::create([
            'type' => '時間有休',
            'is_paid' => 1,
            'is_day' => 0,
        ]);
        LeaveType::create([
            'type' => '特別休暇',
            'is_paid' => 0,
            'is_day' => 1,
        ]);
        LeaveType::create([
            'type' => '慶弔休暇',
            'is_paid' => 0,
            'is_day' => 1,
        ]);
        LeaveType::create([
            'type' => '欠勤',
            'is_paid' => 0,
            'is_day' => 1,
        ]);
        LeaveType::create([
            'type' => '外出',
            'is_paid' => 0,
            'is_day' => 0,
        ]);
        LeaveType::create([
            'type' => '遅刻',
            'is_paid' => 0,
            'is_day' => 0,
        ]);
        LeaveType::create([
            'type' => '早退',
            'is_paid' => 0,
            'is_day' => 0
        ]);
    }
}
