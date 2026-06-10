<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Project;
use App\Models\ProjectStaff;
use App\Models\Department;
use App\Models\DailyWork;
use App\Models\ProjectDeliveryLog;
use Illuminate\Support\Facades\Log;

class ProjectDetailController extends Controller
{
    public function show($projectId,  Request $request)
    {
        //案件詳細
        $detail = DB::table('projects')
        ->leftJoin('project_staffs', 'projects.id', '=', 'project_staffs.project_id')
        ->leftJoin('users as staff_users', 'project_staffs.user_id', '=', 'staff_users.id')
        ->leftJoin('users as own_users', 'projects.own_reporter', '=', 'own_users.id')
        ->leftJoin('users as customer_users', 'projects.customer_reporter', '=', 'customer_users.id')
        ->where('projects.id', '=', $projectId)
        ->select(
            'projects.customer_no',
            'projects.customer_name',
            'projects.estimate_no',
            'projects.estimate_money',
            'projects.estimate_create_date',
            'projects.project_name',
            'project_staffs.user_id',
            'staff_users.last_name',
            'staff_users.first_name',
            'projects.accept',
            'projects.first_or_reissue',
            'projects.state',
            'projects.is_worry',
            'projects.worry_note',
            'projects.order_date',
            'projects.order_entry_date',
            'projects.outsourcing_cost',
            'projects.other_expenses',
            // 見積利益はDBに保存せず、画面表示時に計算する
            DB::raw('(COALESCE(projects.estimate_money, 0) - COALESCE(projects.outsourcing_cost, 0) - COALESCE(projects.other_expenses, 0)) AS profit'),
            'projects.sales_money',
            'projects.sales_ratio',
            'projects.tech_money',
            'projects.tech_ratio',
            'projects.scheduled_delivery',
            'projects.scheduled_billing',
            'projects.own_deadline',
            'projects.order_sheet_received',
            'projects.target_work_time',
            'projects.own_reporter',
            'own_users.last_name AS own_last_name',
            'own_users.first_name AS own_first_name',
            'projects.customer_reporter',
            'customer_users.last_name AS customer_last_name',
            'customer_users.first_name AS customer_first_name',
            'projects.tech_start',
            'projects.tech_end',
            'projects.tech_check_date',
            'projects.sales_check_date',
            'projects.delivery_date',
            'projects.billing_amount',
            'projects.billing_date',
            'projects.note',
        )
        ->first();

        //案件担当者
        $assignee = DB::table('projects')
        ->join('users', 'projects.assignee', '=', 'users.id')
        ->where('projects.id', $projectId)
        ->select(
            'users.id',
            'users.last_name',
            'users.first_name'
        )
        ->first();

        //案件区分
        $detail_category = DB::table('category_project')
        ->where('project_id', '=', $projectId)
        ->get();

        //技術担当者
        $detail_tech = DB::table('project_staffs')
        ->join('users', 'project_staffs.user_id', '=', 'users.id')
        ->where('project_id', '=', $projectId)
        ->where('role', '=', 1)
        ->select(
            'project_staffs.project_id',
            'project_staffs.user_id',
            'users.last_name',
            'users.first_name',
            'project_staffs.ratio',
            'project_staffs.money',
            'project_staffs.target_work_time',
            'project_staffs.role',
        )
        ->orderBy('project_staffs.user_id', 'asc')
        ->get();

        $last_name = Auth::user()->last_name;
        $first_name = Auth::user()->first_name;
        $user_name = $last_name . '&nbsp' . $first_name;
        $user = User::with('department')->get();
        $my_user = Auth::user();
        $department = Department::all();
        $user_department = Department::find($my_user->department_id);
        $sales_user = ProjectStaff::where('role', 0)->where('project_id', $projectId)->with('user')->orderBy('created_at','desc')->take(1)->get();
        $technology_user = ProjectStaff::where('role', 1)->where('project_id', $projectId)->whereNull('deleted_at')->with('user')->get();

        $sales_user_names = $sales_user->map(function($staff) {
            return $staff->user
                ? $staff->user->last_name . ' ' . $staff->user->first_name
                : '未登録 ユーザー';
        })->implode(' / ');

        $technology_user_names = $technology_user->map(function($staff){
            return $staff->user ? ($staff->user->last_name . ' ' . $staff->user->first_name) : '未登録 ユーザー';
        })->implode(' / ');
        $project = Project::findOrFail($projectId);
        $project_staffs = ProjectStaff::with('user:id,last_name')->where('project_id',$projectId)->get();

        $state = Project::where('id', $projectId)->value('state');
        $is_worry = Project::where('id', $projectId)->value('is_worry');
        $worry_note = Project::where('id', $projectId)->value('worry_note');
        $note = Project::where('id', $projectId)->value('note');

        // $currentYear = $year ?? date('Y');
        $userId = $request->query('user_id');
        $year = $request->query('year') ?? date('Y');
        //営業
        $monthlyWorkHours = [];
        $totalWorkMinutes = 0;

        for($month = 1; $month <= 12; $month++){
            $monthFormatted = sprintf('%02d', $month);

            $monthlyWorkMinutes = DailyWork::where('project_id', $projectId)
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $monthFormatted)
            ->whereHas('daily', function ($query) use ($sales_user) {
                $query->whereIn('user_id', $sales_user->pluck('user_id'));
            })->sum('work_total');

            $monthlyWorkHours[$month] = $this->convertMinutesToHoursAndMinutes($monthlyWorkMinutes);
            $totalWorkMinutes += $monthlyWorkMinutes;
        }
        $totalWorkHours = $this->convertMinutesToHoursAndMinutes($totalWorkMinutes);

        $projectWithBilling = Project::with('runningBillings')->find($projectId);
        // 技術
        $monthlyWorkHours_t = [];
        $totalWorkMinutes_t = [];
        $totalWorkHours_t = [];

        foreach ($technology_user as $tech) {
            if(!$tech->user){
                continue;
            }
            $userId = $tech->user->id;

            $monthlyWorkHours_t[$userId] = [];
            $totalWorkMinutes_t[$userId] = 0;

            for ($month = 1; $month <= 12; $month++) {
                $monthFormatted_t = sprintf('%02d', $month);

                $monthlyWorkMinutes_t = DailyWork::where('project_id', $projectId)
                    ->whereYear('created_at', $year)
                    ->whereMonth('created_at', $monthFormatted_t)
                    ->whereHas('daily', function ($query) use ($tech) {
                        $query->where('user_id', $tech->user_id);
                    })->sum('work_total');

                // 各ユーザーごとに月別作業時間を格納
                $monthlyWorkHours_t[$userId][$month] = $this->convertMinutesToHoursAndMinutes($monthlyWorkMinutes_t);
                $totalWorkMinutes_t[$userId] += $monthlyWorkMinutes_t;
            }

            // 各ユーザーごとの累計作業時間を変換
            $totalWorkHours_t[$userId] = $this->convertMinutesToHoursAndMinutes($totalWorkMinutes_t[$userId]);
        }

        $projectLog = Project::with('uploadedUser')  // uploadedUser はProjectモデル内のリレーション
            ->where('id', $projectId)
            ->first();

        $uploadedUserName = $projectLog->uploadedUser
            ? $projectLog->uploadedUser->last_name . $projectLog->uploadedUser->first_name
            : '不明なユーザー';
        $uploadedAt = $projectLog->created_at;  // CSVアップロード日時のカラム

        return view('pages.order.project_detail',
        compact('detail','projectWithBilling' ,'detail_category','detail_tech','user','sales_user','sales_user_names','technology_user','technology_user_names','user_name',
        'department','project','project_staffs','user_name','my_user','user_department','note',
        'state','is_worry','worry_note','monthlyWorkHours','totalWorkHours','monthlyWorkHours_t','totalWorkHours_t','year', 'uploadedUserName', 'uploadedAt', 'assignee'));
    }

    public function fetchWorkData(Request $request, $projectId){
        $currentYear = $year ?? date('Y');
        $userId = $request->query('user_id');
        $year = $request->query('year') ?? date('Y');

        $sales_user = ProjectStaff::where('role', 0)->where('project_id', $projectId)->with('user')->get();
        $technology_user = ProjectStaff::where('role', 1)->where('project_id', $projectId)->with('user')->get();

        //営業
        $monthlyWorkHours = [];
        $totalWorkMinutes = 0;

        for($month = 1; $month <= 12; $month++){
            $monthFormatted = sprintf('%02d', $month);

            $monthlyWorkMinutes = DailyWork::where('project_id', $projectId)
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $monthFormatted)
            ->whereHas('daily', function ($query) use ($sales_user) {
                $query->whereIn('user_id', $sales_user->pluck('user_id'));
            })->sum('work_total');

            $monthlyWorkHours[$month] = $this->convertMinutesToHoursAndMinutes($monthlyWorkMinutes);
            $totalWorkMinutes += $monthlyWorkMinutes;
        }
        $totalWorkHours = $this->convertMinutesToHoursAndMinutes($totalWorkMinutes);

        // 技術
        $monthlyWorkHours_t = [];
        $totalWorkMinutes_t = [];
        $totalWorkHours_t = [];

        foreach ($technology_user as $tech) {
            if(!$tech->user){
                continue;
            }
            $userId = $tech->user->id;

            $monthlyWorkHours_t[$userId] = [];
            $totalWorkMinutes_t[$userId] = 0;

            for ($month = 1; $month <= 12; $month++) {
                $monthFormatted_t = sprintf('%02d', $month);

                $monthlyWorkMinutes_t = DailyWork::where('project_id', $projectId)
                    ->whereYear('created_at', $year)
                    ->whereMonth('created_at', $monthFormatted_t)
                    ->whereHas('daily', function ($query) use ($tech) {
                        $query->where('user_id', $tech->user_id);
                    })->sum('work_total');

                // 各ユーザーごとに月別作業時間を格納
                $monthlyWorkHours_t[$userId][$month] = $this->convertMinutesToHoursAndMinutes($monthlyWorkMinutes_t);
                $totalWorkMinutes_t[$userId] += $monthlyWorkMinutes_t;
            }

            // 各ユーザーごとの累計作業時間を変換
            $totalWorkHours_t[$userId] = $this->convertMinutesToHoursAndMinutes($totalWorkMinutes_t[$userId]);
        }
        return response()->json([
            'monthlyWorkHours' => $monthlyWorkHours,
            'totalWorkHours' => $totalWorkHours,
            'monthlyWorkHours_t' => $monthlyWorkHours_t,
            'totalWorkHours_t' => $totalWorkHours_t,
            'year' => $year
        ]);
    }

    private function convertMinutesToHoursAndMinutes($totalMinutes) {
        $hours = str_pad(floor($totalMinutes / 60), 2, '0', STR_PAD_LEFT);
        $minutes = str_pad($totalMinutes % 60, 2, '0', STR_PAD_LEFT);
        return "{$hours}:{$minutes}";
    }

    public function update(Request $request, $id)
    {
        if ($request->has('worry_btn')) {
            DB::beginTransaction();
            try{
                $project = Project::findOrFail($id);
                $oldIsWorry = (int) $project->is_worry;
                $newIsWorry = (int) $request->input('is_worry');
                $activeTab = null;
                $activeTab = $request->input('tab_id');

                $project->update([
                    'state' => $request->input('state'),
                    'is_worry' => $request->input('is_worry'),
                    'worry_note' => $request->input('worry_note'),
                    'note' => $request->input('note'),
                ]);

                if((int) $oldIsWorry !== (int) $newIsWorry){
                    $project->update(['is_worry' => $newIsWorry]);
                    $project->refresh();

                    $existingLog = ProjectDeliveryLog::where('project_id', $project->id)
                    ->where('old_is_worry', $oldIsWorry)
                    ->where('new_is_worry', $newIsWorry)
                    ->where('changed_by', auth()->id())
                    ->where('changed_at', now()->format('Y-m-d H:i:s'))
                    ->first();

                    if (!$existingLog) {
                        ProjectDeliveryLog::create([
                            'project_id' => $project->id,
                            'old_is_worry' => $oldIsWorry,
                            'new_is_worry' => $newIsWorry,
                            'changed_by' => auth()->id(),
                            'changed_at' => now(),
                        ]);
                    }
                }
                DB::commit();
                return redirect()->back()->with('success', '懸念・備考を更新しました。')->with('active_tab', $activeTab);
            } catch (\Exception $e) {
                return redirect()->back()->with('error', '懸念・備考の更新ができませんでした。<br>入力内容を確認してください。');
            }
        }
    }
}
