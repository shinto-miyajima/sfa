<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Category::create([
            'category' => '制作',
            'note' => fake()->realText(30),
        ]);
        Category::create([
            'category' => '開発',
            'note' => fake()->realText(10),
        ]);
        Category::create([
            'category' => '作業',
            'note' => fake()->realText(20),
        ]);
        Category::create([
            'category' => 'ランニング',
            'note' => fake()->realText(25),
        ]);
        Category::create([
            'category' => 'その他',
            'note' => fake()->realText(10),
        ]);
    }
}
