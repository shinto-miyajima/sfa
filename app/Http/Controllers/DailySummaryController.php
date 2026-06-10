<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use App\Helpers\Helper;
use App\Models\User;
use App\Models\Department;
use App\Models\DailyWork;
use App\Models\Project;
use App\Models\Timecard;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class DailySummaryController extends Controller
{
    public function index(Request $request, String $type = null)
    {
        // dd($request);
        $users = User::where('is_active', 1)->get();
        $departments = Department::all();

        if($request->query('summary_type') != null) {
            $type = $request->query('summary_type');
        }

        // ユーザー情報の取得
        $user_id = $request->query('summary_user') ?? null;
        if(!$user_id) {
            $user_id = Auth::user()->id;
        }
        $summary_user = User::find($user_id);

        // 日時の取得
        $summary_date = $request->query('summary_date') ?? null;
        if($summary_date){
            $summary_date = explode('～', $summary_date);

        } else {
            $today = new CarbonImmutable();
            if($type != 'month') {
                $day_of_week = $today->dayOfWeek;
    
                if($day_of_week == 0) {
                    $summary_date[0] = $today;
                    $summary_date[1] = $today->addDays(6);
                } else if($day_of_week == 6) {
                    $summary_date[0] = $today->subDays(6);
                    $summary_date[1] = $today;
                } else {
                    $summary_date[0] = $today->subDays($day_of_week);
                    $summary_date[1] = $today->addDays(6 - $day_of_week);
                }
                $summary_date[0] = $summary_date[0]->format('Y/m/d');
                $summary_date[1] = $summary_date[1]->format('Y/m/d');

            } else {
                $summary_date[0] = $today->startOfMonth()->toDateString();
                $summary_date[1] = $today->endOfMonth()->toDateString();
            }
        }

        $summary_date_value = $summary_date[0] . '～' . $summary_date[1];

        $summary_date[0] = Carbon::parse($summary_date[0]);
        $summary_date[1] = Carbon::parse($summary_date[1])->setTime(23, 59, 59);
        // dd($summary_date);

        // 勤務時間の計算
        $timecards = Timecard::where('user_id', $user_id)
            ->whereHas('daily', function ($query) {
                $query->where('state', '!=', 0);
            })
            ->whereBetWeen('start_at', [$summary_date[0], $summary_date[1]])
            ->get();

        $total_working_time = 0;
        $total_core_time = 0;
        $total_flex_time = 0;
        foreach($timecards as $timecard) {
            $total_working_time += $timecard->working_time;
            $total_core_time += $timecard->core_time;
            $total_flex_time += $timecard->flex_time;
        }

        $total_working_time = Helper::convertMinutesToTimeFormat($total_working_time);
        $total_core_time = Helper::convertMinutesToTimeFormat($total_core_time);
        $total_flex_time = Helper::convertMinutesToTimeFormat($total_flex_time);


        // 業務の集計
        $daily_work = DailyWork::whereHas('daily', function ($query) use ($user_id) {
            $query->where('user_id', $user_id)
                ->where('state', '!=', 0);
        })
        ->whereBetWeen('start_at', [$summary_date[0], $summary_date[1]])
        ->orderBy('start_at', 'asc')
        ->get();

        $projects = array();
        $project_all_time = 0;
        $internal_work = array();
        $internal_num = 0;
        $internal_time = 0;
        $customer_work = array();
        $customer_num = 0;
        $customer_time = 0;
        $all_time = 0;

        // 選択した日にちの表記を変更
        $summary_date[0] = Carbon::parse($summary_date[0])->isoFormat('YYYY年M月D日');
        $summary_date[1] = Carbon::parse($summary_date[1])->isoFormat('YYYY年M月D日');

        if(count($daily_work) > 0) {
            foreach($daily_work as $work) {
                switch ($work->work_class) {
                    case 0: // 受注案件
                        $work_id = $work->project_id;
                        if(array_key_exists($work_id, $projects)) {
                            $projects[$work_id]['time'] += $work->work_total;
                        } else {
                            $project = Project::find($work_id);
                            if($project) {
                                $projects[$work_id]['title'] = $project->customer_name . ' / ' . $project->project_name;
                                $projects[$work_id]['time'] = $work->work_total;
                            }
                        }
                        $project_all_time += $work->work_total;
                        break;

                    case 1: // 社内業務
                        $internal_work[$internal_num]['date'] = Carbon::parse($work->start_at)->isoFormat('M月D日(ddd)');
                        $internal_work[$internal_num]['time'] = $work->work_data['start'] . '～' . $work->work_data['end'] . '(' . $work->work_data['work_total'] . ')';
                        $internal_work[$internal_num]['content'] = $work->content->daily_work_content ?? null;
                        $internal_work[$internal_num]['detail'] = $work->work_detail;
                        $internal_time += $work->work_total;
                        $internal_num++;
                        break;

                    case 2: // 顧客業務
                        $customer_work[$customer_num]['date'] = Carbon::parse($work->start_at)->isoFormat('M月D日(ddd)');
                        $customer_work[$customer_num]['time'] = $work->work_data['start'] . '～' . $work->work_data['end'] . '(' . $work->work_data['work_total'] . ')';
                        $customer_work[$customer_num]['customer'] = $work->customer_name;
                        $customer_work[$customer_num]['content'] = $work->content->daily_work_content ?? null;
                        $customer_work[$customer_num]['detail'] = $work->work_detail;
                        $customer_time += $work->work_total;
                        $customer_num++;
                        break;
                }
            }

            $all_time = $project_all_time + $internal_time + $customer_time;
            $all_time = 0 ? 1 : $all_time;

            foreach($projects as $project) {
                $labels[] = $project['title'];
                $time[] = Helper::convertMinutesToTimeFormat($project['time']);
                $data[] = round(($project['time'] / $all_time) * 100);
            }

            if($internal_num > 0) {
                $labels[] = '社内業務';
                $time[] = Helper::convertMinutesToTimeFormat($internal_time);
                $data[] = round(($internal_time / $all_time) * 100);
            }

            if($customer_num > 0) {
                $labels[] = '顧客業務';
                $time[] = Helper::convertMinutesToTimeFormat($customer_time);
                $data[] = round(($customer_time / $all_time) * 100);
            }
    
            
            $label_num = count($labels);
            $colors = array();
            for($i = 0; $i < $label_num; $i++) {
                $int1 = random_int(0, 255);
                $int2 = random_int(0, 255);
                $int3 = random_int(0, 255);
                $colors[$i] = 'rgb(' . $int1 . ',' . $int2 . ',' . $int3 .')';
            }

            return view('pages.daily.summary', compact(
                'type',
                'summary_user',
                'summary_date',
                'summary_date_value',
                'departments',
                'users',
                'labels',
                'time',
                'data',
                'colors',
                'internal_work',
                'customer_work',
                'total_working_time',
                'total_core_time',
                'total_flex_time',
            ));

        } else {
            $result = 'この期間の業務データがありません。';
            $labels = null;
            $data = null;
            $colors = null;
            $internal_work = array();
            $customer_work = array();

            return view('pages.daily.summary', compact(
                'type',
                'summary_user',
                'summary_date',
                'summary_date_value',
                'departments',
                'users',
                'labels',
                'data',
                'colors',
                'internal_work',
                'customer_work',
                'result',
                'total_working_time',
                'total_core_time',
                'total_flex_time',
            ));
        }
    }
}