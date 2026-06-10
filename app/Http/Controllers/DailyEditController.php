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
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\Project;
use App\Mail\DailyReportEmail;
use App\Models\LeaveType;
use App\Helpers\Helper;

class DailyEditController extends Controller
{
    public function edit(Daily $daily)
    {
        $form_title = '日報編集';
        $form_type = 'edit';

        $user = Auth::user();
        $user_id = $user->id;
        $timecard = $daily->timecard;
        $create_date = $timecard->work_date;
        $daily_check = false;

        $daily_works = $daily->daily_works->sortBy('start_at');

        // 納期一覧、懸念案件、休暇取得予定⇒提出済みなら保存データ、下書き再開なら最新のデータを取得
        if($daily->state == 0) {
            // 納期一覧（担当案件）は常に最新の担当案件リストを表示
            $all_my_projects = $user->my_projects();
            $my_projects = $all_my_projects->unique('id');

            // 懸念案件
            // ------------------------------------------------------------------------------------------------
            // 下書きの編集中は、以前にこの日報で登録した懸念案件を表示・再利用させたい。
            // しかし従来の実装ではユーザーの全懸念リスト `$user->worry_projects` を常に渡して
            // しまっていたため、下書きを保存してから再度開くと内容が消える現象が発生していた。
            //
            // そこで、日報に保存された懸念案件があればそれを優先してフォームへ渡す。保存データは
            // JSON カラムなので配列として復元されるので、ビューではオブジェクトプロパティで
            // 参照されるため stdClass に変換しておく。
            // ------------------------------------------------------------------------------------------------
            if ($daily->worry_project !== null) {
                $worry_projects = array_map(function ($p) {
                    $obj = (object) $p;
                    // ビューの create/edit (state=0) 側では `project_name` / `customer_name`
                    // というプロパティでアクセスしているので、元の配列キーに基づいて
                    // 同名エイリアスを追加しておく。
                    if (!isset($obj->project_name) && isset($obj->project)) {
                        $obj->project_name = $obj->project;
                    }
                    if (!isset($obj->customer_name) && isset($obj->customer)) {
                        $obj->customer_name = $obj->customer;
                    }
                    if (!isset($obj->project) && isset($obj->project_name)) {
                        $obj->project = $obj->project_name;
                    }
                    if (!isset($obj->customer) && isset($obj->customer_name)) {
                        $obj->customer = $obj->customer_name;
                    }
                    $obj->own_deadline = $obj->own_deadline ?? null;
                    $obj->scheduled_delivery = $obj->scheduled_delivery ?? null;
                    $obj->note = $obj->note ?? null;
                    return $obj;
                }, $daily->worry_project);
            } else {
                $worry_projects = $user->worry_projects->map(function ($project) {
                    // 気がかり案件の備考は中間テーブル(worry_projects.note)を優先して表示する。
                    $project->note = $project->pivot->note ?? null;
                    return $project;
                });
            }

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
                        'type' => $leave->leave_type_id,
                        'type_name' => $leave->leave_type->type,
                        'time' => $leave->leave_format['leave_time'],
                        'minutes' => $leave->leave_format['minutes']
                    ];
                }
                $is_today_leave = true;
            }

            // 休暇取得予定
            $leave_requests = LeaveRequest::where('user_id', $user_id)
            ->where('state', 1)
            ->whereDate('leave_start_at', '>', $create_date)
            ->get();

            // 申請済みの残業
            $today_overtime_requests = OvertimeRequest::where('user_id', $user_id)
            ->where('state', 1)
            ->whereDate('overtime_start_at', $create_date)
            ->get();
    
            // 残業時間取得（edit用に休憩控除を再計算）
        $today_overtime = null;
        $is_today_overtime = false;

        if ($timecard->overtime1_start_at && $timecard->overtime1_end_at) {
            $overtime_start = new Carbon($timecard->overtime1_start_at);
            $overtime_end   = new Carbon($timecard->overtime1_end_at);

            // タイムカードの休憩をチェック
            if ($timecard->rest_start_at && $timecard->rest_end_at) {
                $restStart = new Carbon($timecard->rest_start_at);
                $restEnd   = new Carbon($timecard->rest_end_at);
            } else {
                // デフォルト休憩（12:00–13:00）
                $restStart = $overtime_start->copy()->setTime(12, 0, 0);
                $restEnd   = $overtime_start->copy()->setTime(13, 0, 0);
            }

            // 残業分数
            $overtimeMinutes = $overtime_start->diffInMinutes($overtime_end);

            // 休憩と重なる部分を控除
            $overlapStart = $overtime_start->max($restStart);
            $overlapEnd   = $overtime_end->min($restEnd);

            if ($overlapStart < $overlapEnd) {
                $overtimeMinutes -= $overlapStart->diffInMinutes($overlapEnd);
            }

            // フォーマット済み時間
            $total_hour = Helper::convertMinutesToTimeFormat($overtimeMinutes);

            $today_overtime[0] = [
                'start' => $timecard->timecard_format['overtime1_start_at'],
                'end'   => $timecard->timecard_format['overtime1_end_at'],
                'time'  => $total_hour,
            ];

            $is_today_overtime = true;
        }

        if ($timecard->overtime2_start_at && $timecard->overtime2_end_at) {
            $overtime_start = new Carbon($timecard->overtime2_start_at);
            $overtime_end   = new Carbon($timecard->overtime2_end_at);

            if ($timecard->rest_start_at && $timecard->rest_end_at) {
                $restStart = new Carbon($timecard->rest_start_at);
                $restEnd   = new Carbon($timecard->rest_end_at);
            } else {
                $restStart = $overtime_start->copy()->setTime(12, 0, 0);
                $restEnd   = $overtime_start->copy()->setTime(13, 0, 0);
            }

            $overtimeMinutes = $overtime_start->diffInMinutes($overtime_end);

            $overlapStart = $overtime_start->max($restStart);
            $overlapEnd   = $overtime_end->min($restEnd);

            if ($overlapStart < $overlapEnd) {
                $overtimeMinutes -= $overlapStart->diffInMinutes($overlapEnd);
            }

            $total_hour = Helper::convertMinutesToTimeFormat($overtimeMinutes);

            $today_overtime[1] = [
                'start' => $timecard->timecard_format['overtime2_start_at'],
                'end'   => $timecard->timecard_format['overtime2_end_at'],
                'time'  => $total_hour,
            ];

            $is_today_overtime = true;
        }


        } else {
            $my_projects = $daily->deadline_list != null ? $daily->deadline_list : array();
            $worry_projects = $daily->worry_project != null ? $daily->worry_project : array();

            $leave_requests = $daily->leave_schedule != null ? $daily->leave_schedule : array();
            foreach($leave_requests as $key => $leave) {
                $leave_type_name = LeaveType::find($leave['leave_type']);
                $leave_type_name = $leave_type_name->type;
                $leave_requests[$key]['leave_type_name'] = $leave_type_name;
            }

            // 時間有休取得
            $is_today_leave = false;
            $today_leave = null;
            if($timecard->leave1_start_at && $timecard->leave1_end_at) {
                $leave_type = LeaveType::find($timecard->leave1_paid);
                $today_leave[0] = [
                    'start' => $timecard->timecard_format['leave1_start_at'],
                    'end' => $timecard->timecard_format['leave1_end_at'],
                    'type' => $timecard->leave1_paid,
                    'type_name' => $leave_type->type,
                    'time' => $timecard->timecard_calc['leave1_time'],
                    'minutes' => $timecard->leave1_time
                ];
                $is_today_leave = true;
            }
            if($timecard->leave2_start_at && $timecard->leave2_end_at) {
                $leave_type = LeaveType::find($timecard->leave2_paid);
                $today_leave[1] = [
                    'start' => $timecard->timecard_format['leave2_start_at'],
                    'end' => $timecard->timecard_format['leave2_end_at'],
                    'type' => $timecard->leave2_paid,
                    'type_name' => $leave_type->type,
                    'time' => $timecard->timecard_calc['leave2_time'],
                    'minutes' => $timecard->leave2_time
                ];
                $is_today_leave = true;
            }

            // 申請済みの休暇の時間
            $today_leave_request = LeaveRequest::where('user_id', $user_id)
                ->where('state', 1)
                ->whereDate('leave_start_at', $create_date)
                ->whereIn('leave_type_id', [4, 8, 9, 10])
                ->get();


                $today_overtime = [];
                $is_today_overtime = false;

                // 配列で時間休をまとめる
                $leaves = [];
                if ($timecard->leave1_start_at && $timecard->leave1_end_at) {
                    $leaves[] = [
                        'start' => new Carbon($timecard->leave1_start_at),
                        'end'   => new Carbon($timecard->leave1_end_at)
                    ];
                }
                if ($timecard->leave2_start_at && $timecard->leave2_end_at) {
                    $leaves[] = [
                        'start' => new Carbon($timecard->leave2_start_at),
                        'end'   => new Carbon($timecard->leave2_end_at)
                    ];
                }

                // 残業用の休憩時間
                if ($timecard->rest_start_at && $timecard->rest_end_at) {
                    $restStart = new Carbon($timecard->rest_start_at);
                    $restEnd   = new Carbon($timecard->rest_end_at);
                } else {
                    // デフォルト休憩
                    $restStart = (new Carbon($timecard->overtime1_start_at))->setTime(12,0,0);
                    $restEnd   = (new Carbon($timecard->overtime1_start_at))->setTime(13,0,0);
                }

                // 残業計算関数
                $calculateOvertime = function($start, $end) use ($restStart, $restEnd, $leaves) {
                    $overtime_start = new Carbon($start);
                    $overtime_end   = new Carbon($end);

                    $overtimeMinutes = $overtime_start->diffInMinutes($overtime_end);

                    // 休憩控除
                    $overlapStart = $overtime_start->max($restStart);
                    $overlapEnd   = $overtime_end->min($restEnd);
                    if ($overlapStart < $overlapEnd) {
                        $overtimeMinutes -= $overlapStart->diffInMinutes($overlapEnd);
                    }

                    // 時間休控除
                    foreach ($leaves as $leave) {
                        $overlapStart = $overtime_start->max($leave['start']);
                        $overlapEnd   = $overtime_end->min($leave['end']);
                        if ($overlapStart < $overlapEnd) {
                            $overtimeMinutes -= $overlapStart->diffInMinutes($overlapEnd);
                        }
                    }
                    return Helper::convertMinutesToTimeFormat(max($overtimeMinutes,0));
                };

                // 残業1
                if ($timecard->overtime1_start_at && $timecard->overtime1_end_at) {
                    $today_overtime[0] = [
                        'start' => $timecard->timecard_format['overtime1_start_at'],
                        'end'   => $timecard->timecard_format['overtime1_end_at'],
                        'time'  => $calculateOvertime($timecard->overtime1_start_at, $timecard->overtime1_end_at),
                    ];
                    $is_today_overtime = true;
                }

                // 残業2
                if ($timecard->overtime2_start_at && $timecard->overtime2_end_at) {
                    $today_overtime[1] = [
                        'start' => $timecard->timecard_format['overtime2_start_at'],
                        'end'   => $timecard->timecard_format['overtime2_end_at'],
                        'time'  => $calculateOvertime($timecard->overtime2_start_at, $timecard->overtime2_end_at),
                    ];
                    $is_today_overtime = true;
                }
        }
    
        // 業務「受注案件」で選択できる案件　「成約」かつ「完了」でない案件のみ
        $projects = Project::where(function ($query) use ($user_id) {
                $query->whereHas('project_staffs', function ($q) use ($user_id) {
                    $q->where('user_id', $user_id);
                })
                ->orWhere('assignee', $user_id); // ← 営業担当者としても対象
            })
            ->where('accept', 1)
            ->where('state', '!=', 3)
            ->get();

        $daily_work_contents = DailyWorkContent::all();

        return view('pages.daily.form', compact(
            'daily_check',
            'form_title',
            'user',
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
            'daily',
            'daily_works',
            'timecard',
        ));
    }

    public function update(Request $request, Daily $daily)
    {
        try{
            DB::beginTransaction();
            // dd($request);
            $user = Auth::user();
            $user_id = $user->id;

            // タイムカード
            $timecard = $daily->timecard;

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

            // 承認の取り消し
            $timecard->approval_labor_by = null;
            $timecard->approval_labor_at = null;
            $timecard->approval_manager_by = null;
            $timecard->approval_manager_at = null;
            $timecard->save();

            // 日報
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

            if($daily->state == 0) { // 下書き状態の場合
                $daily->state = $request->input('daily_btn') == 1 ? 1 : 0;
            } else { // 提出済みの場合
                $daily->state = $request->input('daily_btn') == 1 ? 3 : 0;
            }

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
            $prev_daily_work = $daily->daily_works;
            foreach($prev_daily_work as $work) { // 元のdaily_workを一旦ソフトデリートする
                $work->delete();
            }
            
            $work_card_num = $request->input('work_card_num');
            for($i = 0; $i <= $work_card_num; $i++) {
                if($request->input('work_card' . $i) != null){
                    $request_work_card = $request->input('work_card' . $i);

                    $daily_work_start = $request_work_card['start'] != null ? new CarbonImmutable($work_date . $request_work_card['start']) : null;
                    $daily_work_end = $request_work_card['end'] != null ? new CarbonImmutable($work_date . $request_work_card['end']) : null;

                    if(!isset($request_work_card['id'])) { // DBに元のデータが無い場合は新規作成
                        $daily_work = new DailyWork;
                        $daily_work->daily_id = $daily->id;
                        $daily_work->work_class = $request_work_card['type'];
                    } else { // 該当idあれば復元して更新
                        $daily_work = DailyWork::withTrashed()->find($request_work_card['id']);
                        $daily_work->restore();
                    }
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
                $msg =  $work_date . 'の日報を下書き保存しました。';
            } if($daily->state == 1) {
                $msg =  $work_date . 'の日報を提出しました。';
            } else {
                $msg = $work_date . 'の日報を修正しました。';
            }
            
            return redirect()->route('daily.list')->with([
                'msg' => $msg,
                'state' => 'success'
            ]);

        } catch (Exception $e) {
            DB::rollback();

            return redirect()->route('daily.list')->with([
                'msg' => '日報の保存に失敗しました。',
                'state' => 'error'
            ]);
        }
    }

    public function delete(Daily $daily)
    {
        try{
            DB::beginTransaction();

            $timecard = $daily->timecard;
            $work_date = Carbon::parse($timecard->work_date)->isoFormat('YYYY年M月D日(ddd)');

            $daily_works = $daily->daily_works()->withTrashed()->get();
            if($daily_works) {
                foreach($daily_works as $work) {
                    $work->forceDelete();
                }
            }

            $comments = $daily->comments;
            if($comments){
                foreach($comments as $comment) {
                    $comment->forceDelete();
                }
            }

            $daily->forceDelete();
            $timecard->delete();
    
            DB::commit();

            return redirect()->route('daily.list')->with([
                'msg' => $work_date . 'の日報を削除しました。',
                'state' => 'success'
            ]);

        } catch (Exception $e) {
            DB::rollback();
            return redirect()->route('daily.list')->with([
                'msg' => $work_date . 'の日報の削除に失敗しました。',
                'state' => 'success'
            ]);
        }
    }

}
