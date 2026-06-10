<?php

namespace Database\Seeders;

use App\Models\Position;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PositionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Position::create([ 'position' => '会長' ]);
        Position::create([ 'position' => '社長' ]);
        Position::create([ 'position' => '執行役員' ]);
        Position::create([ 'position' => '本部長' ]);
        Position::create([ 'position' => '統括部長' ]);
        Position::create([ 'position' => '部長' ]);
        Position::create([ 'position' => '部長代理' ]);
        Position::create([ 'position' => '課長' ]);
        Position::create([ 'position' => '課長代理' ]);
        Position::create([ 'position' => '係長' ]);
        Position::create([ 'position' => '班長' ]);
        Position::create([ 'position' => '主任' ]);
        Position::create([ 'position' => '一般' ]);
    }
}
