<?php

namespace Database\Seeders;

use App\Models\DailyWorkContent as Content;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DailyWorkContentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Content::create([
            'daily_work_content' => '外出対応',
            'is_outside' => '1',
        ]);
        Content::create([
            'daily_work_content' => '電話・メール対応',
            'is_outside' => '0',
        ]);
        Content::create([
            'daily_work_content' => '来客対応',
            'is_outside' => '0',
        ]);
        Content::create([
            'daily_work_content' => '社内打合せ',
            'is_outside' => '0',
        ]);
        Content::create([
            'daily_work_content' => '開発・制作',
            'is_outside' => '0',
        ]);
        Content::create([
            'daily_work_content' => 'その他',
            'is_outside' => '0',
        ]);
    }
}
