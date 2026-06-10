<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\User;
use App\Models\Daily;
use App\Models\DailyWorkContent;
use App\Models\Project;
use App\Models\LeaveType;
use App\Helpers\Helper;

class DailyConfirmController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->all();

        $work_date = $data['d_work_date'];
        $work_data_format = Carbon::parse($work_date)->isoFormat('YYYY年M月D日(ddd)');
        $user_id = Auth::user()->id;
        $working_system = $data['working_system'];

        // 同日付のデータが存在するかチェック
        if($data['form_type'] == 'create') {
            $submit_data = Daily::where('user_id', $user_id)
            ->whereHas('timecard', function ($query) use ($work_date) {
                $query->where('work_date', $work_date)
                        ->whereNotNull('start_at')
                        ->whereNotNull('end_at');
            })
            ->exists();

            if($submit_data) {
                $data['state'] = 'error';
                $data['msg'] = $work_data_format . "の日報はすでに作成済みです。提出済みまたは下書きのデータを編集するか、削除してから新しく作成してください。";

                return json_encode($data);
            }
        }

        $work_start = Helper::mergeInputTimeToDatetime($work_date, $data['d_work_start']);
        $work_end = Helper::mergeInputTimeToDatetime($work_date, $data['d_work_end']);
        $work_end = Helper::adjustStartEnd($work_start, $work_end);

        $rest_start = Helper::mergeInputTimeToDatetime($work_date, $data['d_rest_start']);
        $rest_end = Helper::mergeInputTimeToDatetime($work_date, $data['d_rest_end']);
        $rest_end = Helper::adjustStartEnd($rest_start, $rest_end);

        $leave1_start = isset($data['d_leave1_start']) ? Helper::mergeInputTimeToDatetime($work_date, $data['d_leave1_start']) : null;
        $leave1_end = isset($data['d_leave1_end']) ? Helper::mergeInputTimeToDatetime($work_date, $data['d_leave1_end']) : null;
        if($leave1_end != null) {
            $leave1_end = Helper::adjustStartEnd($leave1_start, $leave1_end);
        }

        $leave2_start = isset($data['d_leave2_start']) ? Helper::mergeInputTimeToDatetime($work_date, $data['d_leave2_start']) : null;
        $leave2_end = isset($data['d_leave2_end']) ? Helper::mergeInputTimeToDatetime($work_date, $data['d_leave2_end']) : null;
        if($leave2_end != null) {
            $leave2_end = Helper::adjustStartEnd($leave2_start, $leave2_end);
        }

        $overtime1_start = isset($data['d_overtime1_start']) ? Helper::mergeInputTimeToDatetime($work_date, $data['d_overtime1_start']) : null;
        $overtime1_end = isset($data['d_overtime1_end']) ? Helper::mergeInputTimeToDatetime($work_date, $data['d_overtime1_end']) : null;
        if($overtime1_end != null) {
            $overtime1_end = Helper::adjustStartEnd($overtime1_start, $overtime1_end);
        }

        $overtime2_start = isset($data['d_overtime2_start']) ? Helper::mergeInputTimeToDatetime($work_date, $data['d_overtime2_start']) : null;
        $overtime2_end = isset($data['d_overtime2_end']) ? Helper::mergeInputTimeToDatetime($work_date, $data['d_overtime2_end']) : null;
        if($overtime2_end != null) {
            $overtime2_end = Helper::adjustStartEnd($overtime2_start, $overtime2_end);
        }


        // 入力チェック ////////////
        $rest_time_val = null;
        $overtime_val = null;
        if($work_start && $work_end) {

            if($rest_start && $rest_end) {
                if($rest_start < $work_start || $rest_end > $work_end) {
                    $rest_time_val = '休憩時間は勤務時間内に設定してください。';
                }
            }
            // if($overtime1_start != null && $overtime1_end != null) {
            //     if($overtime1_start < $work_start || $overtime1_end > $work_end) {
            //         $overtime_val = '残業時間は勤務時間内に設定してください。';
            //     }
            // }
            // if($overtime2_start != null && $overtime2_end != null) {
            //     if($overtime2_start < $work_start || $overtime2_end > $work_end) {
            //         $overtime_val = '残業時間は勤務時間内に設定してください。';
            //     }
            // }
        }

        $rest_legal_val = null;
        // if($data['d_working_time'] > 480 && $data['d_rest_time'] < 60) {
        //     $rest_legal_val = '労働時間が8時間を超える場合、60分以上の休憩が必要です。';
        // } else if($data['d_working_time'] > 360 && $data['d_rest_time'] < 45) {
        //     $rest_legal_val = '労働時間が6時間を超える場合、45分以上の休憩が必要です。';
        // }

        $work_card_val = null;
        $work_card_time_val = null;
        $work_card_time_calc = null;
        $work_card_project_val = null;
        $work_card_customer_val = null;
        $work_card_content_val = null;
        $work_time_check = null;

        $work_card_num = $data['work_card_num'];
        $work_total_time = 0;
        for($i = 0; $i <= $work_card_num; $i++) {
            $work_card_name = 'work_card' . $i;
            
            if(!empty($data[$work_card_name])){
                $work_card = $data[$work_card_name];

                if($work_card['start'] == '' && $work_card['end'] == '') {
                    $work_card_val = '業務の作業時間を入力してください。';

                } else if($work_start && $work_end && $work_card['start'] && $work_card['end']) {
                    $work_card_start = Helper::mergeInputTimeToDatetime($work_date, $work_card['start']);
                    $work_card_end = Helper::mergeInputTimeToDatetime($work_date, $work_card['end']);
                    $work_card_end = Helper::adjustStartEnd($work_card_start, $work_card_end);
                    
                    if($work_card_start < $work_start || $work_card_end > $work_end) {
                        $work_card_time_val = '業務の作業時間は勤務時間内に設定してください。';
                    }
                }
                if($work_card['time'] == '' && $work_card_val == null) {
                    $work_card_time_calc = '0時間になっている作業があります。お手数ですが時刻を入力し直して再計算してください。';
                }

                if(isset($work_card['project']) && $work_card['project'] == 0) {
                    $work_card_project_val = '受注案件を選択してください。';
                }
                if(isset($work_card['customer']) && $work_card['customer'] == '') {
                    $work_card_customer_val = '顧客名を入力してください。';
                }
                if($work_card['content'] == 0) {
                    $work_card_content_val = '業務内容を選択してください。';
                }
                $work_total_time += $work_card['time'];
            }
        }

        if($work_total_time > 0) {
            if($data['d_working_time'] > $work_total_time) {
                $work_time_check = '業務の合計作業時間が勤務時間を満たしていません。';
            } else if($data['d_working_time'] < $work_total_time) {
                $work_time_check = '業務の合計作業時間が勤務時間を超えています。';
            }
        }

        $worry_project_val = null;
        $worry_project_num = $data['worry_project_num'] ?? null;
        for($i = 0; $i <= $worry_project_num; $i++) {
            $worry_project_name = 'worry_project' . $i;

            if(!empty($data[$worry_project_name])) {
                $worry_project = $data[$worry_project_name];

                if($worry_project['id'] == 0){
                    $worry_project_val = '懸念案件を選択してください。';
                }
            }
        }

        $data['validate'] = array(
            $data['d_work_date'] == null ? '勤務日を入力してください' : null,
            $data['d_work_start'] == null ? '勤務開始時間を入力してください' : null,
            $data['d_work_end'] == null ? '勤務終了時間を入力してください' : null,
            $rest_legal_val,
            $rest_time_val,
            $overtime_val,
            $work_card_val,
            $work_card_time_val,
            $work_card_time_calc,
            $work_card_project_val,
            $work_card_customer_val,
            $work_card_content_val,
            $work_time_check,
            $worry_project_val,
        );

        $data['d_work_date'] = $work_data_format;
        $data['d_work_start'] = $data['d_work_start'] != null ? $data['d_work_start'] : '00:00';
        $data['d_work_end'] = $data['d_work_end'] != null ? $data['d_work_end'] : '00:00';
        $data['d_working_time'] = $data['d_working_time'] ? Helper::convertMinutesToTimeFormat($data['d_working_time']) : '0時間00分';
        $data['d_core_time'] = $data['d_core_time'] ? Helper::convertMinutesToTimeFormat($data['d_core_time']) : '0時間00分';
        $data['d_flex_time'] = $data['d_flex_time'] ? Helper::convertMinutesToTimeFormat($data['d_flex_time']) : '0時間00分';
        $data['d_outside_time'] = $data['d_outside_time'] ? Helper::convertMinutesToTimeFormat($data['d_outside_time']) : '0時間00分';
        $data['d_inside_time'] = $data['d_inside_time'] ? Helper::convertMinutesToTimeFormat($data['d_inside_time']) : '0時間00分';

        if($leave1_start != null && $leave1_end != null) {
            $data['leave1_time'] = isset($data['d_leave1_time']) ? Helper::convertMinutesToTimeFormat($data['d_leave1_time']) : 0;

            $leave_type = LeaveType::find($data['d_leave1_type']);
            $data['d_leave1_type'] = $leave_type->type;
        }
        if($leave2_start != null && $leave2_end != null) {
            $data['leave2_time'] = isset($data['d_leave2_time']) ?  Helper::convertMinutesToTimeFormat($data['d_leave2_time']) : 0;

            $leave_type = LeaveType::find($data['d_leave2_type']);
            $data['d_leave2_type'] = $leave_type->type;
        }
        
        $data['d_overtime_time'] = $data['d_overtime_time'] ? Helper::convertMinutesToTimeFormat($data['d_overtime_time']) : null;

        for($i = 0; $i <= $work_card_num; $i++) {
            $work_card_name = 'work_card' . $i;
            
            if(!empty($data[$work_card_name])) {
                $work_card = $data[$work_card_name];

                if($work_card['start'] != null && $work_card['end'] != null) {
                    $work_card_content = DailyWorkContent::find($work_card['content']);
                    $data[$work_card_name]['content'] = $work_card_content != null ? $work_card_content->daily_work_content : '';
                    $data[$work_card_name]['is_outside'] = $work_card_content != null ? $work_card_content->is_outside : '';
    
                    if(isset($work_card['project']) && $work_card['project'] != 0){
                        $work_card_project = Project::find($work_card['project']);
                        $project_name = $work_card_project->project_name;
                        $project_customer = $work_card_project->customer_name;
    
                        $data[$work_card_name]['project'] = $project_customer . ' / ' . $project_name;
                    } else {
                        $data[$work_card_name]['project'] = null;
                    }
    
                    $data[$work_card_name]['time'] = Helper::convertMinutesToTimeFormat($work_card['time']);
                    $data['work_array'][] = $data[$work_card_name];
                } else {
                    unset($data[$work_card_name]);
                }

                // 作業時間の早い順に並び替え
                if(isset($data['work_array'])) {
                    array_multisort(array_column($data['work_array'], 'start'), SORT_ASC, $data['work_array']);
                }
            }
        }

        $my_project_num = $data['project_num'] ?? null;
        for($i = 0; $i <= $my_project_num; $i++) {
            $my_project_name = 'my_project' . $i;

            if(!empty($data[$my_project_name])){
                $my_project = $data[$my_project_name];
                $customer_reporter_name = User::find($my_project['customer_reporter']);
                $customer_reporter_name = $customer_reporter_name->full_name ?? '';
                $own_reporter_name = User::find($my_project['own_reporter']);
                $own_reporter_name = $own_reporter_name->full_name ?? '';

                $data[$my_project_name]['customer_reporter'] = $customer_reporter_name ?? '';
                $data[$my_project_name]['own_reporter'] = $own_reporter_name ?? '';

                $data[$my_project_name]['scheduled_delivery'] = Carbon::parse($my_project['scheduled_delivery'])->isoFormat('YYYY年M月D日(ddd)');
                $data[$my_project_name]['own_deadline'] = Carbon::parse($my_project['own_deadline'])->isoFormat('YYYY年M月D日(ddd)');
            }
        }

        for($i = 0; $i <= $worry_project_num; $i++) {
            $worry_project_name = 'worry_project' . $i;

            if(!empty($data[$worry_project_name])) {
                $worry_project = $data[$worry_project_name];

                if(($worry_project['project'] == null || $worry_project['customer'] == null) && $worry_project['id'] != 0){
                    $worry_project_data = Project::find($worry_project['id']);

                    $data[$worry_project_name]['project'] = $worry_project_data->project_name;
                    $data[$worry_project_name]['customer'] = $worry_project_data->customer_name;
                } else if($worry_project['id'] == 0) {
                    unset($data[$worry_project_name]);
                }
            }
        }

        $leave_schedule_num = $data['leave_num'] ?? null;
        for($i = 0; $i <= $leave_schedule_num; $i++) {
            $leave_schedule_name = 'leave_schedule' . $i;

            if(!empty($data[$leave_schedule_name])) {
                $leave_schedule = $data[$leave_schedule_name];
                $leave_type = LeaveType::find($leave_schedule['leave_type']);

                $data[$leave_schedule_name]['type_name'] = $leave_type->type;
            }
        }
        echo json_encode($data);
    }
}
