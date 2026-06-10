<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Project;
use App\Models\WorryProject;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class WorryProjectSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::all();
        $project = Project::all();

        WorryProject::factory()
            ->recycle($user)
            ->recycle($project)
            ->count(10)
            ->create();
    }
}
