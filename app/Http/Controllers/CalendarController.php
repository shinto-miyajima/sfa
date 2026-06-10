<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use App\Models\ScheduleUsers;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yasumi\Yasumi;

class CalendarController extends Controller
{
    public function index(Request $request)
    {
        $loginUserId = Auth::id();
        $loginUser = Auth::user();
        $loginUserFullName = $loginUser->last_name . ' ' . $loginUser->first_name;

        $users = User::with('department')
            ->whereNull('resignation_date')
            ->orderByRaw(
                'CASE
                    WHEN users.id = ? THEN 1
                    WHEN users.department_id = 1 THEN 2
                    WHEN users.department_id = 2 THEN 3
                    WHEN users.department_id = 3 THEN 4
                    ELSE 5
                    END',
                [$loginUserId]
            )
            ->get();

        $departments = DB::table('departments')->get();

        $baseDateInput = $request->input('base_date') ?: $request->input('base_date_month');
        $baseDate = $baseDateInput ? Carbon::parse($baseDateInput) : Carbon::today();

        $startOfWeek = $baseDate->copy()->startOfWeek(Carbon::SUNDAY);
        $endOfWeek = $baseDate->copy()->endOfWeek(Carbon::SATURDAY);
        $startOfMonth = $baseDate->copy()->startOfMonth();
        $endOfMonth = $baseDate->copy()->endOfMonth();

        // 月間タブで表示対象にするユーザーID。
        // `month_user_id` が未指定/不正（在籍ユーザー一覧に存在しない）な場合は、
        // 画面表示と登録モーダルの整合を保つためログインユーザーIDへ戻す。
        $requestedMonthUserId = $request->input('month_user_id');
        // 月間タブの選択ユーザーはセッションにも保持し、初期表示時のJS再送信を避ける
        $monthUserId = $requestedMonthUserId !== null
            ? (int)$requestedMonthUserId
            : (int)session('schedule.month_user_id', $loginUserId);
        if (!$users->contains('id', $monthUserId)) {
            $monthUserId = $loginUserId;
        }
        session(['schedule.month_user_id' => $monthUserId]);

        $monthSelectedUser = $users->firstWhere('id', $monthUserId);
        $monthSelectedUserName = $monthSelectedUser
            ? $monthSelectedUser->last_name . $monthSelectedUser->first_name
            : $loginUserFullName;

        // 週間タブは既存仕様を維持するため、表示対象を絞らず全ユーザー分を取得する。
        // 公開予定と閲覧制限予定を別クエリで取得し、後段で結合して同じ描画ロジックへ渡す。
        $allScheduleWeek = $this->fetchSchedules($startOfWeek, $endOfWeek, false, $loginUserId);
        $secretScheduleWeek = $this->fetchSchedules($startOfWeek, $endOfWeek, true, $loginUserId);
        $mergedWeek = $allScheduleWeek->concat($secretScheduleWeek);

        // Blade 側で where や日付判定を毎セル実行すると重くなるため、
        // 事前に [userId_YYYY-mm-dd] 形式の連想配列へ変換して O(1) 参照にする。
        $schedulesByUserDateWeek = $this->buildScheduleMapByUserDate($mergedWeek, $startOfWeek, $endOfWeek);
        [$scheduleUserIdsByScheduleWeek, $scheduleUserNamesByScheduleWeek] = $this->buildScheduleParticipantMapsByScheduleIds(
            $mergedWeek->pluck('schedule_id')->filter()->unique(),
            $users
        );

        // 月間タブは1ユーザー表示のため、対象ユーザーの予定だけ取得する。
        // これにより返却件数・HTML 出力件数を減らし、初期描画とタブ切替の負荷を下げる。
        $allScheduleMonth = $this->fetchSchedules($startOfMonth, $endOfMonth, false, $loginUserId, $monthUserId);
        $secretScheduleMonth = $this->fetchSchedules($startOfMonth, $endOfMonth, true, $loginUserId, $monthUserId);
        $mergedMonth = $allScheduleMonth->concat($secretScheduleMonth);

        // 月間表示はユーザー列が無いため、キーは日付のみ [YYYY-mm-dd] とする。
        // セル描画時はこのマップを参照するだけにして、毎回の絞り込み処理をなくす。
        $schedulesByDateMonth = $this->buildScheduleMapByDate($mergedMonth, $startOfMonth, $endOfMonth);
        [$scheduleUserIdsByScheduleMonth, $scheduleUserNamesByScheduleMonth] = $this->buildScheduleParticipantMapsByScheduleIds(
            $mergedMonth->pluck('schedule_id')->filter()->unique(),
            $users
        );

        // 休暇データも予定と同じ方針で事前にマップ化して渡す。
        // 週間は [userId_日付]、月間は [日付] で保持し、テンプレート側の二重ループを最小化する。
        $usersLeaveWeek = $this->fetchLeaveRequests($startOfWeek, $endOfWeek);
        $leavesByUserDateWeek = $this->buildLeaveMapByUserDate($usersLeaveWeek, $startOfWeek, $endOfWeek);

        $usersLeaveMonth = $this->fetchLeaveRequests($startOfMonth, $endOfMonth, $monthUserId);
        $leavesByDateMonth = $this->buildLeaveMapByDate($usersLeaveMonth, $startOfMonth, $endOfMonth);

        $holidayProvider = Yasumi::create('Japan', $baseDate->year, 'ja_JP');
        $weekdays = ['日', '月', '火', '水', '木', '金', '土'];

        $weekDate = [];
        for ($i = 0; $i < 7; $i++) {
            $date = $startOfWeek->copy()->addDays($i);
            $holidayName = $this->getHolidayName($holidayProvider, $date);
            $weekDate[] = [
                'full_date' => $date->format('Y-m-d'),
                'date' => $date->format('n/j'),
                'weekday' => $weekdays[$date->dayOfWeek],
                'holiday' => $holidayProvider->isHoliday($date),
                'holiday_name' => $holidayName,
            ];
        }

        $monthDate = [];
        for ($date = $startOfMonth->copy(); $date->lte($endOfMonth); $date->addDay()) {
            $holidayName = $this->getHolidayName($holidayProvider, $date);
            $monthDate[] = [
                'full_date' => $date->format('Y-m-d'),
                'date' => $date->format('j'),
                'weekday' => $weekdays[$date->dayOfWeek],
                'holiday' => $holidayProvider->isHoliday($date),
                'holiday_name' => $holidayName,
            ];
        }

        $titleDate = $baseDate->format('Y年n月');

        return view('pages.schedule.calendar', [
            'login_userId' => $loginUserId,
            'login_userFullName' => $loginUserFullName,
            'month_selected_user_id' => $monthUserId,
            'month_selected_user_name' => $monthSelectedUserName,
            'users' => $users,
            'departments' => $departments,
            'week_date' => $weekDate,
            'month_date' => $monthDate,
            'base_date' => $baseDate,
            'schedulesByUserDate_week' => $schedulesByUserDateWeek,
            'schedulesByDate_month' => $schedulesByDateMonth,
            'scheduleUserIdsBySchedule_week' => $scheduleUserIdsByScheduleWeek,
            'scheduleUserNamesBySchedule_week' => $scheduleUserNamesByScheduleWeek,
            'scheduleUserIdsBySchedule_month' => $scheduleUserIdsByScheduleMonth,
            'scheduleUserNamesBySchedule_month' => $scheduleUserNamesByScheduleMonth,
            'leavesByUserDate_week' => $leavesByUserDateWeek,
            'leavesByDate_month' => $leavesByDateMonth,
            'title_date' => $titleDate,
        ]);
    }

    private function fetchSchedules(
        Carbon $startDate,
        Carbon $endDate,
        bool $privateOnly,
        int $loginUserId,
        ?int $targetUserId = null
    ): Collection
    {
        // スケジュール取得の共通クエリ。
        // - $privateOnly=false: 公開予定（view_restriction = 0）
        // - $privateOnly=true : 閲覧制限予定（view_restriction <> 0 かつログインユーザーが参加）
        // - $targetUserId指定 : 指定ユーザーの紐付け予定だけに絞る（月間軽量化で使用）
        // 週間/月間で取得条件の重複実装を避け、条件差分だけ引数で切り替える。
        $query = ScheduleUsers::query()
            ->select(
                'schedule_users.schedule_id',
                'schedule_users.user_id',
                'schedules.schedule_group',
                'schedules.registrant',
                'schedules.updater',
                'schedules.schedule_title',
                'schedules.schedule_content',
                'schedules.schedule_start_date',
                'schedules.schedule_start_time',
                'schedules.schedule_end_date',
                'schedules.schedule_end_time',
                'schedules.repeat_type',
                'schedules.repeat_weeks',
                'schedules.repeat_start_date',
                'schedules.repeat_start_time',
                'schedules.repeat_end_date',
                'schedules.repeat_end_time',
                'schedules.place',
                'schedules.view_restriction',
                'schedules.color_type',
                'schedules.created_at as schedule_created_at',
                'schedules.updated_at as schedule_updated_at',
                DB::raw("CONCAT(COALESCE(reg.last_name, ''), ' ', COALESCE(reg.first_name, '')) as registrant_name"),
                DB::raw("CONCAT(COALESCE(upd.last_name, ''), ' ', COALESCE(upd.first_name, '')) as updater_name")
            )
            ->join('schedules', function ($join) {
                $join->on('schedule_users.schedule_id', '=', 'schedules.id')
                    ->whereNull('schedules.deleted_at');
            })
            ->leftJoin('users as reg', 'schedules.registrant', '=', 'reg.id')
            ->leftJoin('users as upd', 'schedules.updater', '=', 'upd.id')
            ->whereNull('schedule_users.deleted_at');

        // 月間軽量化のための絞り込み。
        // 週間呼び出しでは null を渡すためこの条件は付かず、従来どおり全ユーザー対象になる。
        if ($targetUserId !== null) {
            $query->where('schedule_users.user_id', $targetUserId);
        }

        if ($privateOnly) {
            $query->where('schedules.view_restriction', '<>', 0)
                ->whereExists(function ($sub) use ($loginUserId) {
                    $sub->select(DB::raw(1))
                        ->from('schedule_users as su2')
                        ->whereNull('su2.deleted_at')
                        ->whereColumn('su2.schedule_id', 'schedules.id')
                        ->where('su2.user_id', $loginUserId);
                });
        } else {
            $query->where('schedules.view_restriction', '=', 0);
        }

        $start = $startDate->toDateString();
        $end = $endDate->toDateString();

        $query->where(function ($outer) use ($start, $end) {
            $outer->where(function ($normal) use ($start, $end) {
                $normal->where(function ($q) {
                    $q->whereNull('schedules.repeat_type')
                        ->orWhere('schedules.repeat_type', 0);
                })
                    ->whereNotNull('schedules.schedule_start_date')
                    ->whereNotNull('schedules.schedule_end_date')
                    ->whereDate('schedules.schedule_start_date', '<=', $end)
                    ->whereDate('schedules.schedule_end_date', '>=', $start);
            })
                ->orWhere(function ($repeat) use ($start, $end) {
                    $repeat->where('schedules.repeat_type', '>', 0)
                        ->whereNotNull('schedules.repeat_start_date')
                        ->whereDate('schedules.repeat_start_date', '<=', $end)
                        ->where(function ($q) use ($start) {
                            $q->whereNull('schedules.repeat_end_date')
                                ->orWhereDate('schedules.repeat_end_date', '>=', $start);
                        });
                });
        });

        return $query->get();
    }

    private function fetchLeaveRequests(Carbon $startDate, Carbon $endDate, ?int $targetUserId = null): Collection
    {
        // 休暇取得の共通クエリ。
        // 承認済み・退職者除外・期間重なり判定をここで統一し、
        // $targetUserId がある場合のみ対象ユーザーへ限定する。
        $query = LeaveRequest::query()
            ->select(
                'leave_requests.user_id',
                'leave_requests.leave_start_at',
                'leave_requests.leave_end_at',
                'leave_requests.leave_type_id',
                'leave_types.is_day',
                'leave_types.is_paid',
                'leave_types.type'
            )
            ->join('leave_types', 'leave_requests.leave_type_id', '=', 'leave_types.id')
            ->join('users', 'leave_requests.user_id', '=', 'users.id')
            ->whereNull('users.resignation_date')
            ->whereNull('leave_requests.deleted_at')
            ->whereNotNull('leave_requests.confirmed1_by')
            ->whereNotNull('leave_requests.confirmed2_by')
            ->whereDate('leave_requests.leave_start_at', '<=', $endDate->toDateString())
            ->whereDate('leave_requests.leave_end_at', '>=', $startDate->toDateString());

        if ($targetUserId !== null) {
            $query->where('leave_requests.user_id', $targetUserId);
        }

        return $query->get();
    }

    private function buildScheduleMapByUserDate(Collection $schedules, Carbon $periodStart, Carbon $periodEnd): array
    {
        // 週間表示用の予定マップを作成する。
        // 形式: [userId_YYYY-mm-dd] => その日そのユーザーに表示する予定配列
        // 目的: Blade 側で毎セルごとの抽出処理を行わず、キー参照だけで描画する。
        $map = [];

        foreach ($schedules as $schedule) {
            if (empty($schedule->user_id)) {
                continue;
            }

            for ($date = $periodStart->copy(); $date->lte($periodEnd); $date->addDay()) {
                if (!$this->scheduleOccursOnDate($schedule, $date)) {
                    continue;
                }

                $key = $schedule->user_id . '_' . $date->format('Y-m-d');
                $map[$key][] = $schedule;
            }
        }

        foreach ($map as $key => $items) {
            $map[$key] = collect($items)
                ->sortBy(fn ($schedule) => $this->scheduleSortKey($schedule))
                ->values();
        }

        return $map;
    }

    private function buildScheduleMapByDate(Collection $schedules, Carbon $periodStart, Carbon $periodEnd): array
    {
        // 月間表示用の予定マップを作成する。
        // 形式: [YYYY-mm-dd] => その日の予定配列（対象ユーザー1名分）
        // 目的: カレンダー各日セルで即時参照できる形にして描画を軽くする。
        $map = [];

        foreach ($schedules as $schedule) {
            for ($date = $periodStart->copy(); $date->lte($periodEnd); $date->addDay()) {
                if (!$this->scheduleOccursOnDate($schedule, $date)) {
                    continue;
                }

                $key = $date->format('Y-m-d');
                $map[$key][] = $schedule;
            }
        }

        foreach ($map as $key => $items) {
            $map[$key] = collect($items)
                ->sortBy(fn ($schedule) => $this->scheduleSortKey($schedule))
                ->values();
        }

        return $map;
    }

    private function buildScheduleParticipantMapsByScheduleIds(Collection $scheduleIds, Collection $users): array
    {
        $targetIds = $scheduleIds
            ->map(fn ($id) => (int)$id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($targetIds)) {
            return [[], []];
        }

        $usersById = $users->keyBy('id');
        $scheduleUsers = [];

        $rows = ScheduleUsers::query()
            ->select('schedule_id', 'user_id')
            ->whereNull('deleted_at')
            ->whereIn('schedule_id', $targetIds)
            ->get();

        foreach ($rows as $row) {
            $scheduleId = (string)($row->schedule_id ?? '');
            $userId = (int)($row->user_id ?? 0);
            if ($scheduleId === '' || $userId <= 0) {
                continue;
            }
            $scheduleUsers[$scheduleId][$userId] = true;
        }

        $idsMap = [];
        $namesMap = [];

        foreach ($scheduleUsers as $scheduleId => $userIdSet) {
            $userIds = array_map('intval', array_keys($userIdSet));
            sort($userIds);

            $idsMap[$scheduleId] = implode(',', $userIds);
            $namesMap[$scheduleId] = implode(
                ',',
                collect($userIds)
                    ->map(function ($userId) use ($usersById) {
                        $user = $usersById->get($userId);
                        return $user ? $user->last_name . ' ' . $user->first_name : null;
                    })
                    ->filter()
                    ->values()
                    ->all()
            );
        }

        return [$idsMap, $namesMap];
    }

    private function buildLeaveMapByUserDate(Collection $leaveRequests, Carbon $periodStart, Carbon $periodEnd): array
    {
        // 週間表示用の休暇マップを作成する。
        // 形式: [userId_YYYY-mm-dd] => その日の休暇配列
        // 休暇期間を表示範囲内に切り詰めてから日単位で展開する。
        $map = [];

        foreach ($leaveRequests as $leave) {
            if (empty($leave->user_id) || empty($leave->leave_start_at) || empty($leave->leave_end_at)) {
                continue;
            }

            $start = Carbon::parse($leave->leave_start_at)->startOfDay();
            $end = Carbon::parse($leave->leave_end_at)->startOfDay();

            if ($start->lt($periodStart)) {
                $start = $periodStart->copy();
            }
            if ($end->gt($periodEnd)) {
                $end = $periodEnd->copy();
            }
            if ($end->lt($start)) {
                continue;
            }

            $payload = $this->toLeavePayload($leave);
            for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
                $key = $payload['user_id'] . '_' . $date->format('Y-m-d');
                $map[$key][] = $payload;
            }
        }

        return $map;
    }

    private function buildLeaveMapByDate(Collection $leaveRequests, Carbon $periodStart, Carbon $periodEnd): array
    {
        // 月間表示用の休暇マップを作成する。
        // 形式: [YYYY-mm-dd] => その日の休暇配列（対象ユーザー1名分）
        // セル描画時に期間計算を再実行しないよう、日単位へ前展開して返す。
        $map = [];

        foreach ($leaveRequests as $leave) {
            if (empty($leave->leave_start_at) || empty($leave->leave_end_at)) {
                continue;
            }

            $start = Carbon::parse($leave->leave_start_at)->startOfDay();
            $end = Carbon::parse($leave->leave_end_at)->startOfDay();

            if ($start->lt($periodStart)) {
                $start = $periodStart->copy();
            }
            if ($end->gt($periodEnd)) {
                $end = $periodEnd->copy();
            }
            if ($end->lt($start)) {
                continue;
            }

            $payload = $this->toLeavePayload($leave);
            for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
                $key = $date->format('Y-m-d');
                $map[$key][] = $payload;
            }
        }

        return $map;
    }

    private function toLeavePayload($leave): array
    {
        return [
            'user_id' => (int)($leave->user_id ?? 0),
            'leave_start_at' => $leave->leave_start_at,
            'leave_end_at' => $leave->leave_end_at,
            'is_day' => (int)($leave->is_day ?? 0),
            'is_paid' => (int)($leave->is_paid ?? 0),
            'leave_type_id' => (int)($leave->leave_type_id ?? 0),
            'type' => (string)($leave->type ?? ''),
            'badge_color' => $this->resolveLeaveBadgeColor($leave),
        ];
    }

    private function resolveLeaveBadgeColor($leave): string
    {
        $isDay = (int)($leave->is_day ?? 0);
        $isPaid = (int)($leave->is_paid ?? 0);
        $leaveTypeId = (int)($leave->leave_type_id ?? 0);

        if ($isDay === 0 && $isPaid === 0) {
            return '#ff3c00';
        }

        if ($isDay === 1 && $isPaid === 0) {
            if ($leaveTypeId === 5) {
                return '#6c757d';
            }
            return '#3258ff';
        }

        if ($isDay === 0 && $isPaid === 1) {
            return '#FFBB00';
        }

        return '#3ec1d3';
    }

    private function scheduleOccursOnDate($schedule, Carbon $targetDate): bool
    {
        $repeatType = (int)($schedule->repeat_type ?? 0);

        if ($repeatType === 0) {
            if (empty($schedule->schedule_start_date) || empty($schedule->schedule_end_date)) {
                return false;
            }

            $start = Carbon::parse($schedule->schedule_start_date)->startOfDay();
            $end = Carbon::parse($schedule->schedule_end_date)->startOfDay();

            return $targetDate->between($start, $end);
        }

        if (empty($schedule->repeat_start_date)) {
            return false;
        }

        $repeatStart = Carbon::parse($schedule->repeat_start_date)->startOfDay();
        if ($targetDate->lt($repeatStart)) {
            return false;
        }

        if (!empty($schedule->repeat_end_date)) {
            $repeatEnd = Carbon::parse($schedule->repeat_end_date)->startOfDay();
            if ($targetDate->gt($repeatEnd)) {
                return false;
            }
        }

        if ($repeatType === 1) {
            return true;
        }

        if ($repeatType === 2) {
            $repeatWeeks = collect(explode(',', (string)$schedule->repeat_weeks))
                ->map(fn ($day) => trim($day))
                ->filter()
                ->values()
                ->all();

            return in_array($targetDate->format('D'), $repeatWeeks, true);
        }

        if ($repeatType === 3) {
            return $targetDate->day === $repeatStart->day;
        }

        if ($repeatType === 4) {
            return $targetDate->format('m-d') === $repeatStart->format('m-d');
        }

        return false;
    }

    private function scheduleSortKey($schedule): string
    {
        if (!empty($schedule->repeat_start_date) && empty($schedule->repeat_start_time)) {
            $sortNumber = 1;
            $time = Carbon::parse($schedule->repeat_start_date)->startOfDay();
        } elseif (!empty($schedule->repeat_start_date) && !empty($schedule->repeat_start_time)) {
            $sortNumber = 2;
            $time = Carbon::parse($schedule->repeat_start_date . ' ' . $schedule->repeat_start_time);
        } elseif (!empty($schedule->schedule_start_date) && empty($schedule->schedule_start_time)) {
            $sortNumber = 3;
            $time = Carbon::parse($schedule->schedule_start_date)->startOfDay();
        } elseif (!empty($schedule->schedule_start_date) && !empty($schedule->schedule_start_time)) {
            $sortNumber = 4;
            $time = Carbon::parse($schedule->schedule_start_date . ' ' . $schedule->schedule_start_time);
        } else {
            $sortNumber = 99;
            $time = Carbon::now()->addYears(100);
        }

        return $sortNumber . $time->format('YmdHi');
    }

    private function getHolidayName($holidayProvider, Carbon $date): ?string
    {
        foreach ($holidayProvider as $holiday) {
            if ($holiday->format('Y-m-d') === $date->format('Y-m-d')) {
                return $holiday->getName();
            }
        }

        return null;
    }
}
