<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Yasumi\Yasumi;
class CalendarMobileController extends Controller
{
        public function mobile(Request $request)
    {

         //ユーザー
        $login_userId = Auth::id();
        $login_userFullName = Auth::user()->last_name . ' ' . Auth::user()->first_name;

        $users = \App\Models\User::with('department')
            ->whereNull('resignation_date')
            ->orderByRaw('CASE
                WHEN users.id = ? THEN 1
                WHEN users.department_id = 1 THEN 2
                WHEN users.department_id = 2 THEN 3
                WHEN users.department_id = 3 THEN 4
                ELSE 5
                END', [$login_userId])
            ->get();

        //部署
        $departments = DB::table('departments')->get();

        // --- 基準日と期間の計算は下で行うため、
        //     この位置ではまだ startOfWeek 等が未定義です。
        //     取得するユーザー ID は base_date 以降で決定します。
        
        // 休暇情報は後で取得します。
        
        // 以下で base_date, startOfWeek, endOfMonth などをセット。


            // dd($all_schedule->toArray());




        // 旧来の全件取得コードは不要になったため削除。
        // 下流で fetchSchedulesMobile によって再取得される。


    // dd($all_schedule->toArray());





        //基準日（GERリクエストがあればリクエストの日付。なければ今日）
        $base_date = $request->input('base_date') ? Carbon::parse($request->input('base_date')) : Carbon::today();
        if($request->input('base_date')){
            $base_date = $request->input('base_date') ? Carbon::parse($request->input('base_date')) : Carbon::today();
        } elseif($request->input('base_date_month')){
            $base_date = $request->input('base_date_month') ? Carbon::parse($request->input('base_date_month')) : Carbon::today();
        }

        //週の開始（日曜）
        $startOfWeek = $base_date->copy()->startOfWeek(Carbon::SUNDAY);

        //月初から月末
        $startOfMonth = $base_date->copy()->startOfMonth();
        $endOfMonth = $base_date->copy()->endOfMonth();

        //Yasumi（祝日）
        $Yasumi = Yasumi::create('Japan', $base_date->year, 'ja_JP');

        //週データ
        $week_date = [];
        $weekdays = ['日', '月', '火', '水', '木', '金', '土'];
        for ($i = 0; $i < 7; $i++) {
            $date = $startOfWeek->copy()->addDays($i);
            $holiday = $Yasumi->isHoliday($date);
            $holiday_name = null;

            foreach ($Yasumi as $h) {
                if ($h->format('Y-m-d') == $date->format('Y-m-d')) {
                    $holiday_name = $h->getName();
                    break;
                }
            }

            $week_date[] = [
                'full_date' => $date->format('Y-m-d'), //年月日
                'date' => $date->format('n/j'), // 日付
                'weekday' => $weekdays[$date->dayOfWeek], // 曜日
                'holiday' => $holiday, // 祝日
                'holiday_name' => $holiday_name, // 祝日名
            ];
        }

        //月間データ
        $month_date = [];
        for ($date = $startOfMonth->copy(); $date->lte($endOfMonth); $date->addDay()) {
            $holiday = $Yasumi->isHoliday($date);
            $holiday_name = null;

            foreach ($Yasumi as $h) {
                if ($h->format('Y-m-d') == $date->format('Y-m-d')) {
                    $holiday_name = $h->getName();
                    break;
                }
            }

            $month_date[] = [
                'full_date' => $date->format('Y-m-d'), //年月日
                'date' => $date->format('j'), // 日付
                'weekday' => $weekdays[$date->dayOfWeek], // 曜日
                'holiday' => $holiday, // 祝日
                'holiday_name' => $holiday_name, // 祝日名
            ];
        };

        //タイトルの日付
        $title_date = $base_date->format('Y年n月');

        // ここでユーザーと期間の範囲を決定してスケジュール取得
        // フィルタが無ければログインユーザーを使い、PC版の月間と同様に既定の対象を絞る。
        $selectedUserId = $request->input('user') ?? $login_userId;
        $rangeStart = $startOfWeek->toDateString();
        $rangeEnd   = $endOfMonth->toDateString();

        // 公開・非公開予定をまとめて取得
        $all_schedule = $this->fetchSchedulesMobile(
            $rangeStart,
            $rangeEnd,
            false,
            $login_userId,
            $selectedUserId
        );

        $secret_schedule = $this->fetchSchedulesMobile(
            $rangeStart,
            $rangeEnd,
            true,
            $login_userId,
            $selectedUserId
        );

        // --- 休暇情報取得も同様に絞り込み ---
        $users_leave = \App\Models\LeaveRequest::select(
                'leave_requests.*',
                'leave_types.*',
                'users.*'
            )
            ->join('leave_types', 'leave_requests.leave_type_id', '=', 'leave_types.id')
            ->join('users', 'leave_requests.user_id', '=', 'users.id')
            ->whereNull('users.resignation_date')
            ->whereNull('leave_requests.deleted_at')
            ->whereNotNull('leave_requests.confirmed1_by')
            ->whereNotNull('leave_requests.confirmed2_by')
            // 選択ユーザーで絞り込み
            ->when($selectedUserId, function($q, $uid) {
                $q->where('users.id', $uid);
            })
            // 期間が重なるものだけ
            ->whereDate('leave_requests.leave_start_at', '<=', $rangeEnd)
            ->whereDate('leave_requests.leave_end_at', '>=', $rangeStart)
            ->get();

    $baseDate = $request->input('base_date')
        ? Carbon::parse($request->input('base_date'))
        : Carbon::today();

    $startOfWeek = $baseDate->copy()->startOfWeek(Carbon::SUNDAY);
    $endOfWeek   = $baseDate->copy()->endOfWeek(Carbon::SATURDAY);


        // ここでビューを返すか、ロジックを書く
        return view('pages.schedule.calendar_mobile', compact(
            'login_userId',
            'login_userFullName',
            'users',
            'departments',
            'week_date',
            'month_date',
            'base_date',
            'all_schedule',
            'secret_schedule',
            'users_leave',
            'title_date',
            'baseDate', 'startOfWeek', 'endOfWeek'
        ));
    }

    /**
     * モバイル用スケジュール取得（PC版から複製）
     * 指定期間内・対象ユーザー・公開/非公開で絞り込み
     */
    private function fetchSchedulesMobile(
        string $startDate,
        string $endDate,
        bool $privateOnly,
        int $loginUserId,
        ?int $targetUserId = null
    ) {
        // PC版 fetchSchedules の内容をベースに、
        // モバイルでは対象ユーザー＋期間で絞り込みしつつ
        // user_ids/user_names をカンマ結合して返す。
        $query = DB::table('schedules')
            ->select(
                DB::raw('schedules.id as schedule_id'),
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
                'registrant_user.last_name as registrant_last_name',
                'registrant_user.first_name as registrant_first_name',
                'updater_user.last_name as updater_last_name',
                'updater_user.first_name as updater_first_name',
                'schedules.created_at as schedule_created_at',
                'schedules.updated_at as schedule_updated_at',
                DB::raw('COALESCE(GROUP_CONCAT(DISTINCT schedule_users.user_id), "") as user_ids'),
                DB::raw('COALESCE(GROUP_CONCAT(DISTINCT CONCAT(users.last_name, " ", users.first_name)), "") as user_names')
            )
            ->leftJoin('schedule_users', function ($join) {
                $join->on('schedules.id', '=', 'schedule_users.schedule_id')
                    ->whereNull('schedule_users.deleted_at');
            })
            ->leftJoin('users', 'schedule_users.user_id', '=', 'users.id')
            // 登録者・更新者情報
            ->leftJoin('users as registrant_user', 'schedules.registrant', '=', 'registrant_user.id')
            ->leftJoin('users as updater_user', 'schedules.updater', '=', 'updater_user.id')
            ->whereNull('schedules.deleted_at');

        // 当該ユーザー参加分だけを取得（NULLなら全員）
        if ($targetUserId !== null) {
            $query->whereExists(function($sub) use ($targetUserId) {
                $sub->select(DB::raw(1))
                    ->from('schedule_users as su3')
                    ->whereNull('su3.deleted_at')
                    ->whereColumn('su3.schedule_id', 'schedules.id')
                    ->where('su3.user_id', $targetUserId);
            });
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

        $query->where(function ($outer) use ($startDate, $endDate) {
            $outer->where(function ($normal) use ($startDate, $endDate) {
                $normal->where(function ($q) {
                    $q->whereNull('schedules.repeat_type')
                        ->orWhere('schedules.repeat_type', 0);
                })
                    ->whereNotNull('schedules.schedule_start_date')
                    ->whereNotNull('schedules.schedule_end_date')
                    ->whereDate('schedules.schedule_start_date', '<=', $endDate)
                    ->whereDate('schedules.schedule_end_date', '>=', $startDate);
            })
                ->orWhere(function ($repeat) use ($startDate, $endDate) {
                    $repeat->where('schedules.repeat_type', '>', 0)
                        ->whereNotNull('schedules.repeat_start_date')
                        ->whereDate('schedules.repeat_start_date', '<=', $endDate)
                        ->where(function ($q) use ($startDate) {
                            $q->whereNull('schedules.repeat_end_date')
                                ->orWhereDate('schedules.repeat_end_date', '>=', $startDate);
                        });
                });
        });

        $query->groupBy(
            'schedules.id',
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
            'registrant_user.last_name',
            'registrant_user.first_name',
            'updater_user.last_name',
            'updater_user.first_name',
            'schedules.created_at',
            'schedules.updated_at'
        );

        return $query->get();
    }
}
