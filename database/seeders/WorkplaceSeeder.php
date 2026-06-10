<?php

namespace Database\Seeders;

use App\Models\Workplace;
use App\Models\Department;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use function PHPSTORM_META\map;

class WorkplaceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $sysad = Workplace::create(['workplace' => 'システムアドバンス']);
        $quadri = Workplace::create(['workplace' => 'クアドリフォリオ']);

        Department::create([
            'department' => 'ビジネスソリューション営業部',
            'alias' => 'BS営業部',
            'workplace_id' => $sysad->id,
        ]);
        Department::create([
            'department' => 'システムソリューション技術部',
            'alias' => 'SS技術部',
            'workplace_id' => $sysad->id,
        ]);
    }
}
