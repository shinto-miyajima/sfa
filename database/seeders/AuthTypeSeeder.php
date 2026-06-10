<?php

namespace Database\Seeders;

use App\Models\AuthType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AuthTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        AuthType::create(['auth' => '休暇承認者1']);
        AuthType::create(['auth' => '休暇承認者2']);
        AuthType::create(['auth' => '残業承認者1']);
        AuthType::create(['auth' => '残業承認者2']);
        AuthType::create(['auth' => '日報承認（総務）']);
        AuthType::create(['auth' => '日報承認（上長）']);
    }
}
