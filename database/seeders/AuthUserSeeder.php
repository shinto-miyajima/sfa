<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AuthUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defaultUsers = [
            [
                'email' => 'admin@example.com',
                'username' => 'admin',
                'last_name' => '管理者',
                'first_name' => 'ユーザー',
                'last_name_kana' => 'かんりしゃ',
                'first_name_kana' => 'ゆーざー',
                'workplace_id' => 1,
                'department_id' => 1,
                'position_id' => 2,
                'user_type' => 0,
                'auth_labor' => 0,
                'auth_project' => 0,
            ],
            [
                'email' => 'sales@example.com',
                'username' => 'sales',
                'last_name' => '営業部',
                'first_name' => 'ユーザー',
                'last_name_kana' => 'えいぎょうぶ',
                'first_name_kana' => 'ゆーざー',
                'workplace_id' => 1,
                'department_id' => 1,
                'position_id' => 13,
                'user_type' => 1,
                'auth_labor' => 0,
                'auth_project' => 0,
            ],
            [
                'email' => 'tech@example.com',
                'username' => 'tech',
                'last_name' => '技術部',
                'first_name' => 'ユーザー',
                'last_name_kana' => 'ぎじゅつぶ',
                'first_name_kana' => 'ゆーざー',
                'workplace_id' => 1,
                'department_id' => 2,
                'position_id' => 13,
                'user_type' => 1,
                'auth_labor' => 0,
                'auth_project' => 0,
            ],
            [
                'email' => 'labor@example.com',
                'username' => 'labor',
                'last_name' => '労務管理',
                'first_name' => 'ユーザー',
                'last_name_kana' => 'ろうむかんり',
                'first_name_kana' => 'ゆーざー',
                'workplace_id' => 1,
                'department_id' => 1,
                'position_id' => 12,
                'user_type' => 1,
                'auth_labor' => 1,
                'auth_project' => 0,
            ],
            [
                'email' => 'project@example.com',
                'username' => 'project',
                'last_name' => '案件管理',
                'first_name' => 'ユーザー',
                'last_name_kana' => 'あんけんかんり',
                'first_name_kana' => 'ゆーざー',
                'workplace_id' => 1,
                'department_id' => 1,
                'position_id' => 11,
                'user_type' => 1,
                'auth_labor' => 0,
                'auth_project' => 1,
            ],
        ];

        foreach ($defaultUsers as $userData) {
            User::updateOrCreate(
                ['email' => $userData['email']],
                array_merge($userData, [
                    'birth_date' => fake()->dateTimeBetween('-60 years', '-20 years'),
                    'password' => Hash::make('sysad1243'),
                    'joining_date' => '2024-04-01',
                ])
            );
        }
    }
}
