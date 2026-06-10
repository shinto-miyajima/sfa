<?php
    namespace App\Http\Controllers;

    use Maatwebsite\Excel\Facades\Excel;
    use Illuminate\Http\Request;
    use Illuminate\Support\Facades\DB;
    use App\Exports\ProjectTallyMonthExport;
    use App\Exports\ProjectTallyDayExport;
    use Carbon\Carbon;

    class ProjectTotalExcelController extends Controller
    {
        public function exportMonthExcel(Request $request)
        {
            $start = Carbon::parse($request->month_tally_start);
            $end   = Carbon::parse($request->month_tally_end);

            \Log::info("ProjectTotalExcelController exportMonthExcel start: {$start}, end: {$end}");

            // 集計データを再作成（あなたの既存の月集計ロジックを流用）
            $month_tally = DB::table('projects')
                ->join('users', 'projects.assignee', '=', 'users.id')
                ->whereBetween('projects.estimate_create_date', [
                    $start,
                    $end
                ])
                ->whereNull('projects.deleted_at')
                ->whereNull('users.resignation_date')
                ->get();

            $sales_staffs = DB::table('users')
                ->leftJoin('project_target as total_target', function ($join) use ($start) {
                    $join->on('users.id', '=', 'total_target.user_id')
                        ->where('total_target.target_type', 1) // 全体目標（按分）
                        ->where('total_target.target_date', '=', $start->copy()->startOfMonth()->format('Y-m-01'));
                })
                ->leftJoin('project_target as personal_target', function ($join) use ($start) {
                    $join->on('users.id', '=', 'personal_target.user_id')
                        ->where('personal_target.target_type', 2) // 個人目標
                        ->where('personal_target.target_date', '=', $start->copy()->startOfMonth()->format('Y-m-01'));
                })
                ->where('users.auth_project', 1)
                ->whereNull('users.resignation_date')
                ->select(
                    'users.id',
                    'users.last_name',
                    'users.first_name',

                    // 全体目標（按分）
                    DB::raw('COALESCE(total_target.target_count, 0) as total_target_count'),
                    DB::raw('COALESCE(total_target.target_amount, 0) as total_target_amount'),

                    // 個人目標
                    DB::raw('COALESCE(personal_target.target_count, 0) as personal_target_count'),
                    DB::raw('COALESCE(personal_target.target_amount, 0) as personal_target_amount')
                )
                ->get()
                ->sortBy(fn ($u) => $u->id == 2 ? PHP_INT_MAX : $u->id);


            // Excel ダウンロード
            return Excel::download(
                new ProjectTallyMonthExport($month_tally, $start, $end, $sales_staffs),
                'month_tally.xlsx'
            );
        }
        public function exportDayExcel(Request $request)
        {
            $start = Carbon::parse($request->day_tally_start);
            $end   = Carbon::parse($request->day_tally_end);

            // 集計データを再作成（あなたの既存の月集計ロジックを流用）
            $day_tally = DB::table('projects')
                ->join('users', 'projects.assignee', '=', 'users.id')
                ->whereBetween('projects.estimate_create_date', [
                    $start,
                    $end
                ])
                ->whereNull('projects.deleted_at')
                ->whereNull('users.resignation_date')
                ->get();

            $sales_staffs = DB::table('users')
                ->leftJoin('project_target as total_target', function ($join) use ($start) {
                    $join->on('users.id', '=', 'total_target.user_id')
                        ->where('total_target.target_type', 1) // 全体目標（按分）
                        ->where('total_target.target_date', '=', $start->copy()->startOfMonth()->format('Y-m-01'));
                })
                ->leftJoin('project_target as personal_target', function ($join) use ($start) {
                    $join->on('users.id', '=', 'personal_target.user_id')
                        ->where('personal_target.target_type', 2) // 個人目標
                        ->where('personal_target.target_date', '=', $start->copy()->startOfMonth()->format('Y-m-01'));
                })
                ->where('users.auth_project', 1)
                ->whereNull('users.resignation_date')
                ->select(
                    'users.id',
                    'users.last_name',
                    'users.first_name',

                    // 全体目標（按分）
                    DB::raw('COALESCE(total_target.target_count, 0) as total_target_count'),
                    DB::raw('COALESCE(total_target.target_amount, 0) as total_target_amount'),

                    // 個人目標
                    DB::raw('COALESCE(personal_target.target_count, 0) as personal_target_count'),
                    DB::raw('COALESCE(personal_target.target_amount, 0) as personal_target_amount')
                )
                ->get()
                ->sortBy(fn ($u) => $u->id == 2 ? PHP_INT_MAX : $u->id);



            // Excel ダウンロード
            return Excel::download(
                new ProjectTallyDayExport($day_tally, $start, $end, $sales_staffs),
                'day_tally.xlsx'
            );
        }
    }