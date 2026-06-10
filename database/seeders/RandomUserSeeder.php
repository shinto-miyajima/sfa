<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Workplace;
use App\Models\Department;
use App\Models\Position;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RandomUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $workplace = Workplace::all();
        $department = Department::all();
        $position = Position::all();

        User::factory()
            ->recycle($workplace)
            ->recycle($department)
            ->recycle($position)
            ->count(50)
            ->create();
    }
}
