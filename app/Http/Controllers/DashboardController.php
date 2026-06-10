<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Carbon\Carbon;
use App\Models\Daily;
use Yasumi\Yasumi;

class DashboardController extends Controller
{
    public function index()
    {
        $week = array ("日", "月", "火", "水", "木", "金", "土");

        $login_user = Auth::user();
        $login_userId = Auth::id();

        //祝日の取得
        $now = now();
        $holidays = Yasumi::create('Japan', $now->year, 'ja_JP');

        $nationalHolidayDates = [];

        $years = [
            $now->year - 1,
            $now->year,
            $now->year + 1,
        ];

        foreach ($years as $year) {
            $holidays = Yasumi::create('Japan', $year, 'ja_JP');

            foreach ($holidays->getHolidays() as $holiday) {
                $nationalHolidayDates[] = $holiday->format('Y-m-d');
            }
        }

        // 重複防止（年またぎ期間対策）
        $nationalHolidayDates = array_values(array_unique($nationalHolidayDates));


        

        //担当案件
        $user_project = DB::table('projects')
            ->leftJoin('project_staffs', 'projects.id', '=', 'project_staffs.project_id')
            ->whereIn('projects.accept', [0, 1])
            ->where('projects.state', '!=', 3)
            ->where(function($query) use ($login_userId) {
                $query->where('projects.assignee', $login_userId)
                        ->orWhere('project_staffs.user_id', $login_userId);
            })
            ->select(
                'projects.id as project_id',
                'projects.customer_name',
                'projects.project_name',
                'projects.order_date',
                'projects.estimate_money',
                'projects.scheduled_delivery',
                'projects.state',
                'projects.accept'
            )
            ->distinct()
            ->orderBy('scheduled_delivery', 'asc')
            ->get();

        // 営業担当一覧（role = 0 のみ）
        $sales_managers = DB::table('projects')
            ->join('users', 'projects.assignee', '=', 'users.id')
            ->select(
                'projects.id as project_id',
                'users.last_name',
                'users.first_name'
            )
            ->whereNotNull('projects.assignee') // 担当者が設定されているもののみ
            ->get();


        //案件作業時間
        $work_project = DB::table('daily_works')
            ->join('dailies', 'daily_works.daily_id', '=', 'dailies.id')
            ->select(
                'dailies.user_id',
                'daily_works.project_id',
                DB::raw('SUM(daily_works.work_total) AS total_work_total')
            )
            ->whereNotNull('daily_works.project_id')
            ->groupBy('dailies.user_id', 'daily_works.project_id')
            ->get();

        //新着日報
        $new_daily = Daily::with(['timecard', 'user'])
            // 欠損参照（user/timecard が存在しない日報）を除外して表示エラーを防ぐ
            ->whereHas('user')
            // 日報一覧で timecard を必ず参照するため、関連があるデータのみ取得する
            ->whereHas('timecard')
            ->where('dailies.created_at', '>=', Carbon::now()->subDays(14))
            ->whereIn('state', [1, 3])
            ->when($login_user->daily_auth != 'labor', function ($query) use ($login_userId) {
                $query->where('user_id', '!=', $login_userId);
            })
            ->orderByDesc(DB::raw("(SELECT work_date FROM timecards WHERE timecards.id = dailies.timecard_id)"))
            ->get();
        //新着案件
        $new_project = DB::table('projects')
            ->join('users', 'projects.assignee', '=', 'users.id') // ← assignee 経由でユーザー名を取得
            ->where('projects.accept', 1)
            ->where('projects.created_at', '>=', Carbon::now()->subDays(7))
            ->select(
                'projects.customer_name',
                'projects.project_name',
                'projects.id as project_id',
                'projects.assignee as user_id',
                'users.last_name',
                'users.first_name',
                'projects.order_date',
                'projects.estimate_money',
                'projects.scheduled_delivery',
                'projects.accept',
                'projects.updated_at'
            )
            ->orderBy('projects.order_date', 'asc')
            ->get();
        //休暇申請
        $leave_req = DB::table('leave_requests')
            ->join('users', 'leave_requests.user_id', '=', 'users.id')
            ->join('leave_types', 'leave_requests.leave_type_id', '=', 'leave_types.id')
            ->join('departments', 'users.department_id', '=', 'departments.id')

           // 承認者1
            ->leftJoin('users as u1', 'u1.id', '=', 'leave_requests.confirmed1_by')
            // 承認者2
            ->leftJoin('users as u2', 'u2.id', '=', 'leave_requests.confirmed2_by')

            ->select(
                'leave_requests.id',
                'leave_requests.user_id',
                'users.last_name',
                'users.first_name',
                'leave_types.type',
                'leave_requests.leave_type_id',
                'leave_requests.leave_start_at AS start_at',
                'leave_requests.leave_end_at AS end_at',
                'leave_requests.note',
                'leave_requests.state',
                'leave_types.is_day',
                'leave_types.is_paid',
                'leave_requests.confirmed1_by',
                'leave_requests.confirmed1_at',
                'leave_requests.confirmed2_by',
                'leave_requests.confirmed2_at',
                'leave_requests.created_at',
                'leave_requests.updated_at',
                'leave_requests.deleted_at',
                DB::raw("'leave' AS request_type"),
                'departments.department',

                // ★承認者名を追加
                DB::raw("CONCAT(u1.last_name, u1.first_name) AS confirmed1_name"),
                DB::raw("CONCAT(u2.last_name, u2.first_name) AS confirmed2_name")
            )
            ->where('leave_requests.state', 0)
            ->whereNull('leave_requests.deleted_at');

        //残業申請
        $overtime_req = DB::table('overtime_requests')
            ->join('users', 'overtime_requests.user_id', '=', 'users.id')
            ->join('departments', 'users.department_id', '=', 'departments.id')
            // 承認者1
            ->leftJoin('users as u1', 'u1.id', '=', 'overtime_requests.confirmed1_by')
            // 承認者2
            ->leftJoin('users as u2', 'u2.id', '=', 'overtime_requests.confirmed2_by')

            ->select(
                'overtime_requests.id',
                'overtime_requests.user_id',
                'users.last_name',
                'users.first_name',
                DB::raw('NULL AS type'),
                DB::raw('NULL AS leave_type_id'),
                'overtime_requests.overtime_start_at AS start_at',
                'overtime_requests.overtime_end_at AS end_at',
                'overtime_requests.note',
                'overtime_requests.state',
                DB::raw('NULL AS is_day'),
                DB::raw('NULL AS is_paid'),
                'overtime_requests.confirmed1_by',
                'overtime_requests.confirmed1_at',
                'overtime_requests.confirmed2_by',
                'overtime_requests.confirmed2_at',
                'overtime_requests.created_at',
                'overtime_requests.updated_at',
                'overtime_requests.deleted_at',
                DB::raw("'overtime' AS request_type"),
                'departments.department',
                   // ★承認者名を追加
                DB::raw("CONCAT(u1.last_name, u1.first_name) AS confirmed1_name"),
                DB::raw("CONCAT(u2.last_name, u2.first_name) AS confirmed2_name")
            )
            ->where('overtime_requests.state', 0)
            ->whereNull('overtime_requests.deleted_at');

        //休暇申請＋残業申請
        $req = $leave_req
            ->unionAll($overtime_req)
            ->orderBy('created_at', 'desc')
            ->get();

        //休暇承認
        $leave_approval = DB::table('leave_requests')
            ->join('users', 'leave_requests.user_id', '=', 'users.id')
            ->join('leave_types', 'leave_requests.leave_type_id', '=', 'leave_types.id')
            ->join('departments', 'users.department_id', '=', 'departments.id')
            // 承認者1
            ->leftJoin('users as u1', 'u1.id', '=', 'leave_requests.confirmed1_by')
            // 承認者2
            ->leftJoin('users as u2', 'u2.id', '=', 'leave_requests.confirmed2_by')

            ->select(
                'leave_requests.id',
                'leave_requests.user_id',
                'users.last_name',
                'users.first_name',
                'leave_types.type',
                'leave_requests.leave_type_id',
                'leave_requests.leave_start_at AS start_at',
                'leave_requests.leave_end_at AS end_at',
                'leave_requests.note',
                'leave_requests.state',
                'leave_types.is_day',
                'leave_types.is_paid',
                'leave_requests.confirmed1_by',
                'leave_requests.confirmed1_at',
                'leave_requests.confirmed2_by',
                'leave_requests.confirmed2_at',
                'leave_requests.created_at',
                'leave_requests.updated_at',
                'leave_requests.deleted_at',
                DB::raw("'leave' AS request_type"),
                'departments.department',
                DB::raw("CONCAT(u1.last_name, u1.first_name) AS confirmed1_name"),
                DB::raw("CONCAT(u2.last_name, u2.first_name) AS confirmed2_name")
            )
            ->whereIn('leave_requests.state', [1, 2])
            ->where('leave_requests.updated_at', '>=', now()->subWeek())
            ->whereNull('leave_requests.deleted_at');

        //残業承認
        $overtime_approval = DB::table('overtime_requests')
            ->join('users', 'overtime_requests.user_id', '=', 'users.id')
            ->join('departments', 'users.department_id', '=', 'departments.id')
              // 承認者1
            ->leftJoin('users as u1', 'u1.id', '=', 'overtime_requests.confirmed1_by')
            // 承認者2
            ->leftJoin('users as u2', 'u2.id', '=', 'overtime_requests.confirmed2_by')
            ->select(
                'overtime_requests.id',
                'overtime_requests.user_id',
                'users.last_name',
                'users.first_name',
                DB::raw('NULL AS type'),
                DB::raw('NULL AS leave_type_id'),
                'overtime_requests.overtime_start_at AS start_at',
                'overtime_requests.overtime_end_at AS end_at',
                'overtime_requests.note',
                'overtime_requests.state',
                DB::raw('NULL AS is_day'),
                DB::raw('NULL AS is_paid'),
                'overtime_requests.confirmed1_by',
                'overtime_requests.confirmed1_at',
                'overtime_requests.confirmed2_by',
                'overtime_requests.confirmed2_at',
                'overtime_requests.created_at',
                'overtime_requests.updated_at',
                'overtime_requests.deleted_at',
                DB::raw("'overtime' AS request_type"),
                'departments.department',
                 DB::raw("CONCAT(u1.last_name, u1.first_name) AS confirmed1_name"),
                DB::raw("CONCAT(u2.last_name, u2.first_name) AS confirmed2_name")
            )
            ->whereIn('overtime_requests.state', [1, 2])
            ->where('overtime_requests.updated_at', '>=', now()->subWeek())
            ->whereNull('overtime_requests.deleted_at');

        //休暇承認＋残業承認
        $approval = $leave_approval
            ->unionAll($overtime_approval)
            ->orderBy('created_at', 'DESC')
            ->get();

        //出勤時間
        $working = DB::table('timecards')
            ->where('user_id', '=', $login_userId)
            ->get();

        //休暇テーブル
        $leave_requests = DB::table('leave_requests')
            ->where('user_id', '=', $login_userId)
            ->where('state', '=', 1)
            ->whereNull('deleted_at')
            ->get();

        //休暇取得
        $leave_get = DB::table('users')
            ->join('leave_requests', 'users.id', '=', 'leave_requests.user_id')
            ->join('leave_types', 'leave_requests.leave_type_id', '=', 'leave_types.id')
            ->select(
                'users.id',
                'leave_requests.leave_type_id',
                'leave_types.type',
                'leave_types.id',
                'leave_types.is_day',
                'leave_types.is_paid',
                'leave_requests.leave_start_at',
                'leave_requests.leave_end_at',
                'leave_requests.state',
                'leave_requests.deleted_at'
            )
            ->where('users.id', '=', $login_userId)
            ->where('leave_requests.state', '=', 1)
            ->whereNull('leave_requests.deleted_at')
            ->whereDate('leave_requests.leave_end_at', '>=', now()->toDateString())
            ->orderBy('leave_requests.leave_start_at', 'ASC')
            ->get();

        //休暇タイプ
        $leave_types = DB::table('leave_types')->get();

        //承認権限
        $auth_type_user = DB::table('auth_type_user')
            ->where('auth_type_user.user_id', '=', $login_userId)
            ->get();


        //日報の提出状況
        $today = date('Y-m-d');
        $today_daily = Daily::where('user_id', $login_userId)
                ->whereHas('timecard', function($query) use ($today) {
                    $query->where('work_date', $today);
                })
                ->first();

        return view('pages.home.dashboard', compact(
            'login_userId',
            'week',
            'user_project',
            'sales_managers',
            'work_project',
            'new_daily',
            'new_project',
            'leave_req',
            'req',
            'approval',
            'working',
            'leave_requests',
            'leave_get',
            'leave_types',
            'auth_type_user',
            'today_daily',
            'nationalHolidayDates'
        ));
    }

}
