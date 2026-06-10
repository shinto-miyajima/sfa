<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use App\Models\User;
use App\Models\Daily;
use App\Models\DailyWork;
use App\Models\DailyWorkContent;
use App\Models\Comment;
use App\Models\Department;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\Project;
use App\Models\Timecard;
use App\Models\LeaveType;
use App\Models\RegularDailyWork;
use App\Models\Holiday;
use App\Mail\DailyReportEmail;
use App\Helpers\Helper;
use Yasumi\Yasumi;

class DailyController extends Controller
{
    public function index(Request $request, String $type = 'own')
    {
        $user = Auth::user();
        $user_id = $user->id;
        $user_workplace_id = Auth::user()->workplace_id;
        $users = User::where('is_active', 1)
            ->where('workplace_id', $user_workplace_id)
            ->get();
        $departments = Department::where('workplace_id', $user_workplace_id)->get();

        $filters = array();
        $filters['type'] = !is_null($request->query('type')) ? $request->query('type') : null;
        $filters['date'] = !is_null($request->query('date')) ? $request->query('date') : null;
        $filters['date_val'] = $filters['date'];
        $filters['state'] = !is_null($request->query('state')) ? $request->query('state') : null;
        $filters['comment'] = !is_null($request->query('comment')) ? $request->query('comment') : null;
        $filters['department'] = !is_null($request->query('department')) ? $request->query('department') : null;
        $filters['user_id'] = !is_null($request->query('user_id')) ? $request->query('user_id') : null;

        // 日付が範囲選択された場合、配列に変換
        if(str_contains($filters['date'], 'から')) {
            $range = str_replace(' から ', ',', $filters['date']);
            $filters['date'] = null;
            $filters['range'] = explode(',', $range);
        }

        $active_own = [
            'active' => 'active',
            'show' => 'show',
        ];
        $active_whole = [
            'active' => null,
            'show' => null,
        ];
        $active_submit = [
            'active' => null,
            'show' => null,
        ];

        if($filters['type'] == 'whole' || $type == 'whole') {
            $active_own = [
                'active' => null,
                'show' => null,
            ];
            $active_whole = [
                'active' => 'active',
                'show' => 'show',
            ];
            $active_submit = [
                'active' => null,
                'show' => null,
            ];
        } else if($filters['type'] == 'submit' || $type == 'submit') {
            $active_own = [
                'active' => null,
                'show' => null,
            ];
            $active_whole = [
                'active' => null,
                'show' => null,
            ];
            $active_submit = [
                'active' => 'active',
                'show' => 'show',
            ];
        }

        $toast = array();
        $toast['msg'] = !is_null($request->session()->get('msg')) ? $request->session()->get('msg') : null;
        $toast['state'] = !is_null($request->session()->get('state')) ? $request->session()->get('state') : null;

////////// マイリスト
        $my_dailies = Daily::where('user_id', $user_id)
            ->when($filters['type'] == 'own', function ($query) use ($filters) {
                $query->filter($filters);
            })
            ->orderby('updated_at', 'desc')
            ->paginate(15, ['*'], 'own-page')
            ->appends(['own-page' => $request->input('own-page')]);

////////// 全体リスト
        $all_dailies = Daily::where('state', '!=', 0)
            ->whereHas('user', function ($query) use ($user_workplace_id) {
                $query->where('workplace_id', $user_workplace_id);
            })
            ->when($filters['type'] == 'whole', function ($query) use ($filters, $user) {
                $query->filter($filters, $user);
            })
            ->orderby('updated_at', 'desc')
            ->paginate(15, ['*'], 'whole-page')
            ->appends(['whole-page' => $request->input('whole-page')]);

////////// 提出状況
        $search_date = $request->query('submit_date') ?? null;
        if($search_date){
            $search_date = explode('～', $search_date);
            $submit_sunday = CarbonImmutable::parse($search_date[0]);

        } else {
            $today = new CarbonImmutable();
            $day_of_week = $today->dayOfWeek;

            if($day_of_week == 0) {
                $submit_sunday = $today->setTime(0, 0, 0);
            } else {
                $submit_sunday = $today->subDays($day_of_week)->setTime(0, 0, 0);
            }
        }

        $submit_saturday = $submit_sunday->addDays(6);
        $submit_date = $submit_sunday->format('Y/m/d') . '～' . $submit_saturday->format('Y/m/d');

        $holidays = Yasumi::create('Japan', $submit_sunday->year, 'ja_JP');
        $company_holidays = Holiday::whereNot('end_date', '<', $submit_sunday)->get();

        // 表示する期間のデータ取得
        for($i = 0; $i <= 6; $i++) {
            $search_date[$i] = $submit_sunday->addDays($i);
            $submit_week[$i]['day'] = $search_date[$i]->isoFormat('M月D日(ddd)');

            $submit_week[$i]['holiday'] = null;
            // 祝日の取得
            foreach($holidays as $holiday) {
                if($search_date[$i] == $holiday) {
                    $submit_week[$i]['holiday'] = $holiday->getName();

                }
            }
            // 会社指定休日の取得
            if(!$search_date[$i]->isWeekend() && $submit_week[$i]['holiday'] == null) {
                foreach($company_holidays as $holiday) {
                    $start_date = CarbonImmutable::parse($holiday->start_date);
                    $end_date = CarbonImmutable::parse($holiday->end_date);
                    if($search_date[$i] >= $start_date && $search_date[$i] <= $end_date) {
                        $submit_week[$i]['holiday'] = $holiday->holiday;
                    }
                }
            }
        }

        // ユーザーの絞り込み
        $submit_users = User::where('is_active', 1)
            ->when($filters['type'] == 'submit', function ($query) use ($filters) {
                $query->when($filters['department'] ?? null, function ($query, $department) {
                    $query->where('department_id', $department);
                })
                ->when($filters['user_id'] ?? null, function ($query, $user_id) {
                    $query->find($user_id);
                });
            })
            ->get();

        foreach($submit_users as $key => $user) {
            $submit_data[$key]['user'] = $user;

            for($i = 0; $i <= 6; $i++) {
                // 日報の取得
                $submit_data[$key]['daily'][$i] = Timecard::with(['daily'])
                    ->where('user_id', $user->id)
                    ->where('work_date', $search_date[$i])
                    ->whereHas('daily', function ($query) {
                        $query->where('state', '!=', 0);
                    })
                    ->first();

                // 休暇情報の取得
                $submit_data[$key]['leave'][$i] = LeaveRequest::where('user_id', $user->id)
                    ->where('state', 1)
                    ->whereDate('leave_start_at', $search_date[$i])
                    ->get();
            }
        }

        return view('pages.daily.list', compact(
                'filters',
                'active_own',
                'active_whole',
                'active_submit',
                'my_dailies',
                'all_dailies',
                'submit_date',
                'submit_week',
                'submit_data',
                'users',
                'departments',
                'toast'
            ),
        );
    }

    public function create(Request $request)
    {
        $form_title = '日報作成';
        $form_type = 'create';

        $user = Auth::user();
        $user_id = $user->id;
        $create_date = new Carbon();
        $day_of_week = $create_date->dayOfWeekIso;

        // すでに作成済みのデータがあるか確認
        $timecard = TimeCard::whereDate('work_date', $create_date)
            ->where('user_id', $user_id)
            ->where('start_at', '!=', null)
            ->where('end_at', '!=', null)
            ->first();
        $daily_check = $timecard ? true : false;

        // 申請済みの当日の時間有休
        $today_leave_request = LeaveRequest::where('user_id', $user_id)
            ->where('state', 1)
            ->whereDate('leave_start_at', $create_date)
            ->whereHas('leave_type', function ($query) {
                $query->where('is_day', 0);
            })
            ->get();
        $is_today_leave = false;
        $today_leave = null;
        if($today_leave_request->count() > 0) {
            foreach($today_leave_request as $key => $leave) {
                $today_leave[$key] = [
                    'start' => $leave->leave_format['start'],
                    'end' => $leave->leave_format['end'],
                    'type' => $leave->leave_type->id,
                    'type_name' => $leave->leave_type->type,
                    'time' => $leave->leave_format['leave_time'],
                    'minutes' => $leave->leave_format['minutes'],
                ];
            }
            $is_today_leave = true;
        }

        // 休暇取得予定
        $leave_requests = LeaveRequest::where('user_id', $user_id)
            ->where('state', 1)
            ->whereDate('leave_start_at', '>', $create_date)
            ->get();
        // デバッグ：取得件数と内容
        \Log::debug('leave_requests count: ' . $leave_requests->count());
        \Log::debug('leave_requests data: ', $leave_requests->toArray());


        // 申請済みの残業
        $today_overtime_requests = OvertimeRequest::where('user_id', $user_id)
        ->where('state', 1)
        ->whereDate('overtime_start_at', $create_date)
        ->get();

        // デバッグ：取得件数と内容
        \Log::debug('create_date: ' . $create_date);
        \Log::debug('today_overtime_requests count: ' . $today_overtime_requests->count());
        \Log::debug('today_overtime_requests data: ', $today_overtime_requests->toArray());


        $is_today_overtime = false;
        $today_overtime = null;
        $total_overtime_minutes = 0;

        $defaultRestStart = '12:00';
        $defaultRestEnd   = '13:00';

        if ($today_overtime_requests->count() > 0) {
            foreach ($today_overtime_requests as $key => $overtime) {
                $overtime_start = new Carbon($overtime->overtime_start_at);
                $overtime_end   = new Carbon($overtime->overtime_end_at);

                // 基本の残業時間
                $overtimeMinutes = intval($overtime_start->diffInMinutes($overtime_end));

                // --- 休憩控除 ---
                if ($timecard) {
                    // タイムカードの休憩時間を使用
                    $restStart = new Carbon($timecard->timecard_format['rest_start_at']);
                    $restEnd   = new Carbon($timecard->timecard_format['rest_end_at']);
                } else {
                    // デフォルト休憩時間
                    $restStart = new Carbon($create_date->format('Y-m-d') . ' ' . $defaultRestStart);
                    $restEnd   = new Carbon($create_date->format('Y-m-d') . ' ' . $defaultRestEnd);
                }

                $deduction = 0;
                $overlapStart = $overtime_start->max($restStart);
                $overlapEnd   = $overtime_end->min($restEnd);
                if ($overlapStart < $overlapEnd) {
                    $deduction = $overlapStart->diffInMinutes($overlapEnd);
                    $overtimeMinutes -= $deduction;
                }

                $total_hour = Helper::convertMinutesToTimeFormat($overtimeMinutes);
                \Log::debug("Overtime #{$key}: start={$overtime_start}, end={$overtime_end}, overlap={$overlapStart}-{$overlapEnd}, deduction={$deduction}, minutes={$overtimeMinutes}, formatted={$total_hour}");


                $today_overtime[$key] = [
                    'start'   => $overtime->overtime_format['start'],
                    'end'     => $overtime->overtime_format['end'],
                    'time'    => $total_hour,
                ];
            }
            $is_today_overtime = true;
        }

        // 納期一覧（担当案件）
        $all_my_projects = $user->my_projects();
        $my_projects = $all_my_projects->unique('id');
        // 懸念案件
        $worry_projects = $user->worry_projects->map(function ($project) {
            // 気がかり案件の備考は中間テーブル(worry_projects.note)を優先して表示する。
            $project->note = $project->pivot->note ?? null;
            return $project;
        });

        // 業務「受注案件」で選択できる案件　「失注」でない、または「完了」でない案件のみ
        $projects = Project::where(function ($query) use ($user_id) {
                $query->whereHas('project_staffs', function ($q) use ($user_id) {
                    $q->where('user_id', $user_id);
                })
                ->orWhere('assignee', $user_id); // ← 営業担当者としても対象
            })
            ->whereIn('accept', [0, 1])
            ->where('state', '!=', 3)
            ->get();

        $daily_work_contents = DailyWorkContent::all();

        // 前日の日報をコピー
        $last_daily = $request->session()->get('last_daily') ?? null;
        $copy_error = false;
        $last_daily_works = null;
        $today_works = null;
        if($last_daily == 'error'){
            $copy_error = true;

        } else if($last_daily) {
            $last_daily_works = $last_daily->daily_works != null ? $last_daily->daily_works : null;

            // 前日コピー時は、前日に保存した気がかり案件を優先表示する。
            // 画面側は create 分岐で `project_name` / `customer_name` を参照するためキーを補完する。
            if (!empty($last_daily->worry_project) && is_array($last_daily->worry_project)) {
                $worry_projects = array_map(function ($project) {
                    $obj = (object) $project;
                    $obj->project_name = $obj->project_name ?? ($obj->project ?? null);
                    $obj->customer_name = $obj->customer_name ?? ($obj->customer ?? null);
                    $obj->own_deadline = $obj->own_deadline ?? null;
                    $obj->scheduled_delivery = $obj->scheduled_delivery ?? null;
                    $obj->note = $obj->note ?? null;
                    return $obj;
                }, $last_daily->worry_project);
            }

        } else {
            $regular_works = RegularDailyWork::whereHas('users', function($query) use ($user_id) {
                    $query->where('user_id', $user_id);
                })
                ->get();
    
            foreach($regular_works as $work) {
                if(str_contains($work->day_of_week, $day_of_week)) {
                    $today_works[] = $work;
                }
            }
        }

        return view('pages.daily.form', compact(
            'daily_check',
            'form_title',
            'form_type',
            'today_leave',
            'is_today_leave',
            'leave_requests',
            'is_today_overtime',
            'today_overtime',
            'projects',
            'my_projects',
            'worry_projects',
            'daily_work_contents',
            'copy_error',
            'last_daily',
            'last_daily_works',
            'today_works',
            'user', 
        ));
    }

    public function copy()
    {
        $today = new Carbon();
        $user_id = Auth::user()->id;
        $last_timecard = Timecard::where('user_id', $user_id)
            ->whereHas('daily', function ($query) {
                $query->where('state', '!=', '0');
            })
            ->where('work_date', '<', $today)
            ->orderBy('work_date', 'desc')
            ->first();

        $last_daily = $last_timecard ? $last_timecard->daily : 'error';

        return redirect()->route('daily.create')->with('last_daily', $last_daily);
    }

    public function get_data()
    {
        $data = json_decode(file_get_contents('php://input'), true);

        // デバッグ表示
        \Log::info('フロントから送られた勤務データ: ', $data);
        $user_id = Auth::user()->id;
        $create_date = new Carbon($data['date']);
        $day_of_week = $create_date->dayOfWeekIso;

        $timecardQuery = TimeCard::whereDate('work_date', $create_date)
            ->where('user_id', $user_id)
            ->where('start_at', '!=', null)
            ->where('end_at', '!=', null);
        // 編集済みの日報ではフロント側が自身のIDを送信してくるので、それを
        // 除外して確認を行う。さもないと編集中のレコード自身がヒットし続けて
        // `daily_check` が常に true になり、休憩時間変更時に「すでに作成されて
        // います」警告が出てしまう。
        if (isset($data['daily_id']) && $data['daily_id']) {
            $existing = Daily::find($data['daily_id']);
            if ($existing && $existing->timecard) {
                $timecardQuery->where('id', '!=', $existing->timecard->id);
            }
        }
        $timecard = $timecardQuery->first();
        $data['daily_check'] = $timecard ? true : false;

        $today_leave = LeaveRequest::where('user_id', $user_id)
            ->where('state', 1)
            ->whereDate('leave_start_at', $create_date)
            ->whereHas('leave_type', function ($query) {
                $query->where('is_day', 0);
            })
            ->get();

        $data['is_today_leave'] = false;
        $data['today_leave'] = null;
        if($today_leave->count() > 0) {
            foreach($today_leave as $key => $leave) {
                $data['today_leave'][$key] = [
                    'start' => $leave->leave_format['start'],
                    'end' => $leave->leave_format['end'],
                    'type' => $leave->leave_type_id,
                    'type_name' => $leave->leave_type->type,
                    'time' => $leave->leave_format['leave_time'],
                    'minutes' => $leave->leave_format['minutes']
                ];
            }
            $data['is_today_leave'] = true;
        }

        $overtime_requests = OvertimeRequest::where('user_id', $user_id)
        ->where('state', 1)
        ->whereDate('overtime_start_at', $create_date)
        ->get();

        // \Log::debug('get_data overtime_requests count: ' . $overtime_requests->count());
        // \Log::debug('get_data input data: ', $data);

        $data['overtime_total'] = 0;
        $data['overtime_request'] = null;
        if($overtime_requests->count() > 0) {
            foreach($overtime_requests as $key => $overtime){
                $overtime_start = new Carbon($overtime->overtime_start_at);
                $overtime_end   = new Carbon($overtime->overtime_end_at);
                $minutes        = intval($overtime_start->diffInMinutes($overtime_end));

                \Log::debug("before deduction", [
                    'overtime_start' => $overtime_start,
                    'overtime_end'   => $overtime_end,
                    'minutes'        => $minutes,
                ]);

                // --- 休憩控除 ---
                if(!empty($data['rest_start']) && !empty($data['rest_end'])) {
                    $restStart = Carbon::parse($create_date->format('Y-m-d') . ' ' . $data['rest_start']);
                    $restEnd   = Carbon::parse($create_date->format('Y-m-d') . ' ' . $data['rest_end']);

                    // \log::debug("休憩時間控除", [
                    //     'overtime_start' => $overtime_start,
                    //     'overtime_end'   => $overtime_end,
                    //     'rest_start'     => $restStart,
                    //     'rest_end'       => $restEnd,
                    // ]);

                    $overlapStart = $overtime_start->max($restStart);
                    $overlapEnd   = $overtime_end->min($restEnd);

                    if ($overlapStart < $overlapEnd) {
                        $deduction = $overlapStart->diffInMinutes($overlapEnd);
                        $minutes -= $deduction;

                        // \Log::debug("deduction applied", [
                        //     'rest_start'   => $restStart,
                        //     'rest_end'     => $restEnd,
                        //     'deduction'    => $deduction,
                        //     'after_minutes'=> $minutes,
                        // ]);
                    }
                }

                $total_hour = Helper::convertMinutesToTimeFormat($minutes);

                $data['overtime_request'][$key] = [
                    'start'   => $overtime->overtime_format['start'],
                    'end'     => $overtime->overtime_format['end'],
                    'time'    => $total_hour,
                    'minutes' => $minutes,
                ];
                $data['overtime_total'] += $minutes;
            }
        }

        // \Log::debug('get_data overtime_request result: ', $data['overtime_request']);
        // \Log::debug('get_data overtime_total: ' . $data['overtime_total']);

        $data['leave_requests'] = null;
        $leave_requests = LeaveRequest::where('user_id', $user_id)
            ->where('state', 1)
            ->whereDate('leave_start_at', '>', $create_date)
            ->get();
        foreach($leave_requests as $key => $leave) {
            $data['leave_requests'][$key]['id'] = $leave->id;
            $data['leave_requests'][$key]['type_id'] = $leave->leave_type_id;
            $data['leave_requests'][$key]['type'] = $leave->leave_type->type;
            $data['leave_requests'][$key]['date'] = $leave->leave_format['leave_date'];
        }

        $regular_works = RegularDailyWork::whereHas('users', function($query) use ($user_id) {
            $query->where('user_id', $user_id);
        })
        ->get();

        $data['today_works'] = null;
        foreach($regular_works as $work) {
            if(str_contains($work->day_of_week, $day_of_week)) {
                $data['today_works'][] = $work;
            }
        }

        echo json_encode($data);
    }

    public function store(Request $request)
    {
        try{
            DB::beginTransaction();
            // dd($request);
            $user = Auth::user();
            $user_id = $user->id;

            $work_date = $request->input('d_work_date') ?? date('Y-m-d');
            $working_time = $request->input('d_working_time') ?? null;
            $overtime_total = $request->input('d_overtime_time') ?? null;
            $request_core_time = $request->input('d_core_time') ?? null;
            $request_flex_time = $request->input('d_flex_time') ?? null;

            $work_start = Helper::mergeInputTimeToDatetime($work_date, $request->input('d_work_start') ?? null);
            $work_end = Helper::mergeInputTimeToDatetime($work_date, $request->input('d_work_end') ?? null);
            $work_end = $work_end ? Helper::adjustStartEnd($work_start, $work_end) : null;

            $rest_start = Helper::mergeInputTimeToDatetime($work_date, $request->input('d_rest_start') ?? null);
            $rest_end = Helper::mergeInputTimeToDatetime($work_date, $request->input('d_rest_end') ?? null);
            $rest_end = $rest_end ? Helper::adjustStartEnd($rest_start, $rest_end) : null;

            $overtime1_start = Helper::mergeInputTimeToDatetime($work_date, $request->input('d_overtime1_start') ?? null);
            $overtime1_end = Helper::mergeInputTimeToDatetime($work_date, $request->input('d_overtime1_end') ?? null);
            $overtime1_end = Helper::adjustStartEnd($overtime1_start, $overtime1_end);

            $overtime2_start = Helper::mergeInputTimeToDatetime($work_date, $request->input('d_overtime2_start') ?? null);
            $overtime2_end = Helper::mergeInputTimeToDatetime($work_date, $request->input('d_overtime2_end') ?? null);
            $overtime2_end = Helper::adjustStartEnd($overtime2_start, $overtime2_end);

            $leave1_start = Helper::mergeInputTimeToDatetime($work_date, $request->input('d_leave1_start') ?? null);
            $leave1_end = Helper::mergeInputTimeToDatetime($work_date, $request->input('d_leave1_end') ?? null);
            $leave1_end = Helper::adjustStartEnd($leave1_start, $leave1_end);
            $leave1_time = $request->input('d_leave1_time') ?? null;
            $leave1_paid = $request->input('d_leave1_type') ?? null;

            $leave2_start = Helper::mergeInputTimeToDatetime($work_date, $request->input('d_leave2_start') ?? null);
            $leave2_end = Helper::mergeInputTimeToDatetime($work_date, $request->input('d_leave2_end') ?? null);
            $leave2_end = Helper::adjustStartEnd($leave2_start, $leave2_end);
            $leave2_time = $request->input('d_leave2_time') ?? null;
            $leave2_paid = $request->input('d_leave2_type') ?? null;

            $time_calc = Helper::workTimeCalculation($work_date, $work_end, $working_time, $overtime1_end, $overtime2_end, $overtime_total);

            // 備考だけ入力された既存データがあるか確認（timecardsテーブル）
            $existing_timecard = Timecard::where('user_id', $user_id)
                ->where('work_date', $work_date)
                ->first();

            // タイムカード
            $timecard = $existing_timecard ?? new Timecard();

            $timecard->user_id = $user_id;
            $timecard->work_date = $work_date;
            $timecard->start_at = $work_start;
            $timecard->end_at = $work_end;
            $timecard->working_time = $working_time;
            $timecard->rest_start_at = $rest_start;
            $timecard->rest_end_at = $rest_end;
            $timecard->rest_time = $request->input('d_rest_time') ?? null;
            $timecard->overtime1_start_at = $overtime1_start;
            $timecard->overtime1_end_at = $overtime1_end;
            $timecard->overtime2_start_at = $overtime2_start;
            $timecard->overtime2_end_at = $overtime2_end;
            $timecard->overtime_total = $overtime_total;
            $timecard->leave1_start_at = $leave1_start;
            $timecard->leave1_end_at = $leave1_end;
            $timecard->leave1_time = $leave1_time;
            $timecard->leave1_paid = $leave1_paid;
            $timecard->leave2_start_at = $leave2_start;
            $timecard->leave2_end_at = $leave2_end;
            $timecard->leave2_time = $leave2_time;
            $timecard->leave2_paid = $leave2_paid;

            if($time_calc['company_holiday']) { // 会社指定休日であればすべてフレキシブルタイム
                $timecard->core_time = 0;
                $timecard->flex_time = $request_core_time + $request_flex_time;
            } else {
                $timecard->core_time = $request_core_time;
                $timecard->flex_time = $request_flex_time;
            }

            $timecard->night_work = $time_calc['night_work'];
            $timecard->night_overtime = $time_calc['night_overtime'];
            $timecard->holiday_work = $time_calc['holiday_work'];
            $timecard->holiday_overtime = $time_calc['holiday_overtime'];
            $timecard->statutory_holidays_work = $time_calc['statutory_holidays_work'];
            $timecard->statutory_holidays_overtime = $time_calc['statutory_holidays_overtime'];
            $timecard->save();

            // 納期一覧
            $project_num = $request->input('project_num');
            for($i = 0; $i <= $project_num; $i++){
                if($request->input('my_project' . $i) != null){
                    $request_my_project = $request->input('my_project' . $i);

                    $own_reporter = User::find($request_my_project['own_reporter']);
                    $request_my_project['own_reporter_name'] = $own_reporter->full_name ?? '';

                    $customer_reporter = User::find($request_my_project['customer_reporter']);
                    $request_my_project['customer_reporter_name'] = $customer_reporter->full_name ?? '';

                    $my_project[] = $request_my_project;
                }
            }
            // 懸念案件
            $worry_project_num = $request->input('worry_project_num');
            for($i = 0; $i <= $worry_project_num; $i++){
                if($request->input('worry_project' . $i) != null){
                    $request_worry_project = $request->input('worry_project' . $i);

                    if($request_worry_project['id'] != 0){
                        $needsProjectMaster = empty($request_worry_project['project'])
                            || empty($request_worry_project['customer'])
                            || empty($request_worry_project['own_deadline'])
                            || empty($request_worry_project['scheduled_delivery']);

                        if($needsProjectMaster){
                            $project = Project::find($request_worry_project['id']);
                            $request_worry_project['project'] = !empty($request_worry_project['project']) ? $request_worry_project['project'] : ($project?->project_name ?? null);
                            $request_worry_project['customer'] = !empty($request_worry_project['customer']) ? $request_worry_project['customer'] : ($project?->customer_name ?? null);
                            $request_worry_project['own_deadline'] = !empty($request_worry_project['own_deadline']) ? $request_worry_project['own_deadline'] : ($project?->own_deadline ?? null);
                            $request_worry_project['scheduled_delivery'] = !empty($request_worry_project['scheduled_delivery']) ? $request_worry_project['scheduled_delivery'] : ($project?->scheduled_delivery ?? null);
                        }

                        $worry_project[] = $request_worry_project;
                    }
                }
            }
            // 休暇予定
            $leave_num = $request->input('leave_num');
            for($i = 0; $i <= $leave_num; $i++) {
                if($request->input('leave_schedule' . $i) != null){
                    $request_leave_schedule = $request->input('leave_schedule' . $i);

                    $leave_type_id = $request_leave_schedule['leave_type'];
                    $leave_type = LeaveType::find($leave_type_id);
                    $request_leave_schedule['leave_name'] = $leave_type->type;

                    $leave_schedule[] = $request_leave_schedule;
                }
            }

            // 備考だけ入力された既存データがあるか確認（dailiesテーブル）
            $existing_daily = Daily::where('timecard_id', $timecard->id)
                ->where('state', '99')
                ->first();

            // 日報
            $daily = $existing_daily ?? new Daily();

            $daily->user_id = $user_id;
            $daily->timecard_id = $timecard->id;
            $daily->state = $request->input('daily_btn') ?? 0;
            $daily->outside_worktime = $request->input('d_outside_time') ?? null;
            $daily->inside_worktime = $request->input('d_inside_time') ?? null;
            $daily->project_worktime = $request->input('d_project_time') ?? null;
            $daily->customer_worktime = $request->input('d_customer_time') ?? null;
            $daily->internal_worktime = $request->input('d_internal_time') ?? null;
            $daily->nextday_schedule = $request->input('nextday_schedule') ?? null;
            $daily->deadline_list = $my_project ?? null;
            $daily->worry_project = $worry_project ?? null;
            $daily->leave_schedule = $leave_schedule ?? null;
            $daily->save();

            // 日報の業務報告
            $work_card_num = $request->input('work_card_num');
            for($i = 0; $i <= $work_card_num; $i++) {
                if($request->input('work_card' . $i) != null){
                    $request_work_card = $request->input('work_card' . $i);

                    $daily_work_start = $request_work_card['start'] != null ? new CarbonImmutable($work_date . $request_work_card['start']) : null;
                    $daily_work_end = $request_work_card['end'] != null ? new CarbonImmutable($work_date . $request_work_card['end']) : null;

                    $daily_work = new DailyWork();
                    $daily_work->daily_id = $daily->id;
                    $daily_work->work_class = $request_work_card['type'];
                    $daily_work->daily_work_content_id = $request_work_card['content'] ?? null;
                    $daily_work->project_id = $request_work_card['project'] ?? null;
                    $daily_work->customer_name = $request_work_card['customer'] ?? null;
                    $daily_work->start_at = $daily_work_start;
                    $daily_work->end_at = $daily_work_end;
                    $daily_work->work_total = $request_work_card['time'] ?? null;
                    $daily_work->work_detail = $request_work_card['detail'] ?? null;
                    $daily_work->save();
                }
            }

            $daily_work_out = DailyWork::where('daily_id', $daily->id)
                ->wherehas('content', function ($query) {
                    $query->where('is_outside', 1);
                })
                ->orderBy('start_at', 'asc')
                ->get();

            $daily_work_in = DailyWork::where('daily_id', $daily->id)
                ->wherehas('content', function ($query) {
                    $query->where('is_outside', 0);
                })
                ->orderBy('start_at', 'asc')
                ->get();

            if($daily->state != 0) {
                Mail::to(config('mail.to_address'))->send(new DailyReportEmail($user, $timecard, $daily, $daily_work_out, $daily_work_in));
            }

            DB::commit();

            $work_date = $timecard->timecard_format['work_date'];

            if($daily->state == 0) {
                return redirect()->route('daily.list')->with([
                    'msg' => $work_date . 'の日報を下書き保存しました。',
                    'state' => 'success'
                ]);
            } else {
                return redirect()->route('daily.list')->with([
                    'msg' => $work_date . 'の日報を提出しました。',
                    'state' => 'success'
                ]);
            }

        } catch (Exception $e) {
            DB::rollback();

            return redirect()->route('daily.list')->with([
                'msg' => '日報の作成に失敗しました。',
                'state' => 'error'
            ]);
        }
    }

    public function approval()
    {
        $data = json_decode(file_get_contents('php://input'), true);
        $daily_id = $data['id'];
        $approval = $data['approval'];
        $auth_type = $data['auth_type'];
        $content = $data['comment'] ?? null;

        $user_id = Auth::user()->id;

        $daily = Daily::find($daily_id);
        $timecard = $daily->timecard;

        try {
            DB::beginTransaction();

            if($content) {
                $comment = new Comment();
                $comment->daily_id = $daily_id;
                $comment->user_id = $user_id;
                $comment->comment = $content;
                $comment->read = null;
                $comment->save();
            }

            if($approval != null){
                // $approval = 1（承認）、$approval = 0（取消）
                if($auth_type == 'labor'){
                    $timecard->approval_labor_by = $approval == 1 ? $user_id : null;
                    $timecard->approval_labor_at = $approval == 1 ? now() : null;
                    $timecard->timestamps = false;
                    $timecard->save();
                } else if($auth_type == 'manager') {
                    $timecard->approval_manager_by = $approval == 1 ? $user_id : null;
                    $timecard->approval_manager_at = $approval == 1 ? now() : null;
                    $timecard->timestamps = false;
                    $timecard->save();
                }

                if($timecard->approval_labor_at != null && $timecard->approval_manager_at != null) {
                    if($daily) {
                        $daily->state = 2;
                        $daily->timestamps = false;
                        $daily->save();
                    }
                } else {
                    if($daily && $approval == 0) {
                        $daily->state = 1;
                        $daily->timestamps = false;
                        $daily->save();
                    }
                }

                DB::commit();

                $data['state_id'] = $daily->state;
                $data['state_name'] = $daily->state_name;
                $data['result'] = '承認済み';
                echo json_encode($data);

            } else {
                DB::commit();

                $data['result'] = 'コメント送信完了';
                echo json_encode($data);
            }

        } catch (Exception $e) {
            DB::rollback();

            $data['result'] = '通信エラー';
            echo json_encode($data['result']);
        }

    }

}
