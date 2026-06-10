<?php

namespace Database\Seeders;

use App\Models\Schedule;
use App\Models\ScheduleUsers;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class ScheduleSeeder extends Seeder
{
    /**
     * AuthUserSeeder で作成している固定ログインユーザー
     */
    private const LOGIN_USERNAMES = ['admin', 'sales', 'tech', 'labor', 'project'];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $allUserIds = User::query()->pluck('id')->values();

        if ($allUserIds->isEmpty()) {
            return;
        }

        $configuredLoginUsernames = collect(
            explode(',', (string) env('SCHEDULE_SEED_LOGIN_USERNAMES', implode(',', self::LOGIN_USERNAMES)))
        )
            ->map(fn ($name) => trim($name))
            ->filter()
            ->values()
            ->all();

        $loginUsers = User::query()
            ->whereIn('username', $configuredLoginUsernames)
            ->pluck('id')
            ->values();

        // 上記ユーザー名が見つからない場合は、管理者/権限ユーザーを優先して採用
        if ($loginUsers->isEmpty()) {
            $loginUsers = User::query()
                ->where(function ($query) {
                    $query->where('user_type', 0)
                        ->orWhere('auth_labor', 1)
                        ->orWhere('auth_project', 1);
                })
                ->pluck('id')
                ->take(5)
                ->values();
        }

        // それでも空なら先頭ユーザーでフォールバック
        if ($loginUsers->isEmpty()) {
            $loginUsers = $allUserIds->take(min(5, $allUserIds->count()))->values();
        }

        // .env で調整可能: 1ログインユーザーあたりの作成件数
        $perLoginUserCount = max(1, (int) env('SCHEDULE_SEED_PER_LOGIN_USER', 80));
        // .env で調整可能: 実行日を中心に何日前後へ作るか
        $windowDays = max(1, (int) env('SCHEDULE_SEED_WINDOW_DAYS', 14));
        $baseDate = CarbonImmutable::today();

        $colorTypes = [
            '#3f936aff;',
            '#ba3017;',
            '#314c9a;',
            '#e73fb3;',
            '#865234;',
        ];

        $places = [0, 1, 2, 3];
        $weekdays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        $titles = [
            '定例ミーティング',
            '顧客打ち合わせ',
            '進捗確認',
            '設計レビュー',
            '見積確認',
            '月次報告',
            '社内勉強会',
            '1on1',
            '作業予定',
            '訪問予定',
        ];
        $contents = [
            '案件の進捗状況を確認し、次のアクションを整理します。',
            '顧客要望のヒアリングと対応方針のすり合わせを行います。',
            'タスクの優先度を見直し、担当者を再調整します。',
            '設計内容のレビューを実施し、修正点を洗い出します。',
            '見積条件の確認と提出前チェックを行います。',
            '関係者間で予定を共有し、認識合わせを実施します。',
            '当日の対応事項をまとめ、完了後に結果を記録します。',
            '定期確認のため、進行状況と課題を報告します。',
        ];

        foreach ($loginUsers as $loginUserId) {
            for ($i = 1; $i <= $perLoginUserCount; $i++) {
                // すべての予定がログインユーザー関連になるよう、必ず先頭にログインユーザーを含める
                $selectedUserIds = collect([$loginUserId]);
                $additionalPool = $allUserIds
                    ->reject(fn ($id) => $id === $loginUserId)
                    ->values();

                if ($additionalPool->isNotEmpty()) {
                    $maxAdditional = min(2, $additionalPool->count());
                    $additionalCount = fake()->numberBetween(0, $maxAdditional);

                    if ($additionalCount > 0) {
                        $selectedUserIds = $selectedUserIds->merge(
                            collect($additionalPool->random($additionalCount))->flatten()
                        );
                    }
                }

                $selectedUserIds = $selectedUserIds->unique()->values();
                $selectedCount = $selectedUserIds->count();
                $ownerId = $loginUserId;

                $isRepeat = fake()->boolean(45);
                $scheduleStartDate = null;
                $scheduleStartTime = null;
                $scheduleEndDate = null;
                $scheduleEndTime = null;
                $repeatType = 0;
                $repeatWeeks = null;
                $repeatStartDate = null;
                $repeatStartTime = null;
                $repeatEndDate = null;
                $repeatEndTime = null;

                if (!$isRepeat) {
                    // 実行日を中心とした前後 windowDays 日に集中
                    $start = $baseDate->addDays(fake()->numberBetween(-$windowDays, $windowDays));
                    $end = $start->addDays(fake()->numberBetween(0, 2));
                    $hasTime = fake()->boolean(80);

                    $scheduleStartDate = $start->toDateString();
                    $scheduleEndDate = $end->toDateString();

                    if ($hasTime) {
                        $startHour = fake()->numberBetween(8, 18);
                        $startMinute = fake()->randomElement([0, 30]);
                        $startAt = CarbonImmutable::createFromTime($startHour, $startMinute, 0);
                        $endAt = $startAt->addHours(fake()->numberBetween(1, 3));

                        $scheduleStartTime = $startAt->format('H:i:s');
                        $scheduleEndTime = $endAt->format('H:i:s');
                    }
                } else {
                    // 実行日周辺で有効な繰り返し予定を多めに作る
                    $repeatType = fake()->randomElement([1, 1, 1, 2, 2, 2, 3, 4]);
                    $repeatStart = $baseDate->subDays(fake()->numberBetween(0, $windowDays));
                    $hasRepeatEnd = fake()->boolean(65);
                    $hasTime = fake()->boolean(60);

                    $repeatStartDate = $repeatStart->toDateString();
                    $repeatEndDate = $hasRepeatEnd
                        ? $baseDate->addDays(fake()->numberBetween(7, $windowDays * 3))->toDateString()
                        : null;

                    if ($repeatType === 2) {
                        // 週次は今日の曜日を含めて、実行日周辺で表示されやすくする
                        $todayWeekday = $baseDate->format('D');
                        $extraWeekdays = collect($weekdays)
                            ->reject(fn ($day) => $day === $todayWeekday)
                            ->shuffle()
                            ->take(fake()->numberBetween(0, 2))
                            ->values()
                            ->all();
                        $repeatWeeks = implode(',', collect([$todayWeekday])->merge($extraWeekdays)->unique()->all());
                    }

                    if ($hasTime) {
                        $startHour = fake()->numberBetween(8, 18);
                        $startMinute = fake()->randomElement([0, 30]);
                        $startAt = CarbonImmutable::createFromTime($startHour, $startMinute, 0);
                        $endAt = $startAt->addHours(fake()->numberBetween(1, 3));

                        $repeatStartTime = $startAt->format('H:i:s');
                        $repeatEndTime = $endAt->format('H:i:s');
                    }
                }

                $viewRestriction = ($selectedCount === 1 && fake()->boolean(35))
                    ? $ownerId
                    : 0;

                $schedule = Schedule::create([
                    'schedule_group' => $selectedCount >= 2 ? 0 : null,
                    'registrant' => $ownerId,
                    'updater' => fake()->boolean(70) ? $ownerId : $selectedUserIds->random(),
                    'schedule_title' => fake()->randomElement($titles) . '（' . $i . '）',
                    'schedule_content' => fake()->boolean(75) ? fake()->randomElement($contents) : null,
                    'schedule_start_date' => $scheduleStartDate,
                    'schedule_start_time' => $scheduleStartTime,
                    'schedule_end_date' => $scheduleEndDate,
                    'schedule_end_time' => $scheduleEndTime,
                    'repeat_type' => $repeatType,
                    'repeat_weeks' => $repeatWeeks,
                    'repeat_start_date' => $repeatStartDate,
                    'repeat_start_time' => $repeatStartTime,
                    'repeat_end_date' => $repeatEndDate,
                    'repeat_end_time' => $repeatEndTime,
                    'place' => fake()->randomElement($places),
                    'view_restriction' => $viewRestriction,
                    'color_type' => fake()->randomElement($colorTypes),
                ]);

                foreach ($selectedUserIds as $userId) {
                    ScheduleUsers::create([
                        'schedule_id' => $schedule->id,
                        'user_id' => $userId,
                    ]);
                }
            }
        }
    }
}
