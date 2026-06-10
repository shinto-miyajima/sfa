<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Workplace;
use App\Models\Department;
use App\Models\LeaveType;
use App\Models\LeaveInfo;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\SystemSetting;
use App\Services\LeaveBalanceCalculator;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Carbon\CarbonInterval;
use Yasumi\Yasumi;
use function Illuminate\Log\log;

class LeaveController extends Controller
{
    private const ADDED_FIRST_LEAVE_CUTOFF_DATE = '2026-04-16';

    public function index(Request $request)
    {

        $workplaces = Workplace::all();
        $departments = Department::all();
        $loginUserId = Auth::id();
        $selectedWorkplaceId = $request->get('workplace_id') ;
        $selectedDepartmentId = $request->get('department_id');
        $selectedUserId = $request->get('user_id') ?? $loginUserId;
        $selectedUser = User::find($selectedUserId) ?? User::find($loginUserId);
        $loginUser = Auth::user();
        $canViewEmployeeTab = (int) ($loginUser->user_type ?? 1) === 0 || (int) ($loginUser->auth_labor ?? 0) === 1;
        $availableTabs = $canViewEmployeeTab ? ['employee', 'leave', 'person', 'calendar'] : ['leave', 'person', 'calendar'];
        if ((int) ($loginUser->user_type ?? 1) === 2) {
            $availableTabs[] = 'leave-log';
        }

        $defaultActiveTab = $canViewEmployeeTab ? 'employee' : 'leave';
        $activeTab = $request->input('active_tab', session('active_tab', $defaultActiveTab));
        if (!in_array($activeTab, $availableTabs, true)) {
            $activeTab = $defaultActiveTab;
        }



        // 基準期間の判定（例：2024年4月16日〜2025年4月15日）
        $today = now();
        $currentYear = $today->year;
        $baseDate = Carbon::create($currentYear, 4, 16); // 基準開始日

        $defaultYear = ($today->between(
            Carbon::create($currentYear, $baseDate->month, $baseDate->day),
            Carbon::create($currentYear + 1, $baseDate->month - 1, 15)
        )) ? $currentYear : $currentYear - 1;

        // 選択された年を取得（デフォルトは基準期間の年）
        $selectedYear = $request->input('year', $defaultYear);
        $leaveConsumptionOrder = SystemSetting::leaveConsumptionOrder();
        $leaveInfoEditEnabled = SystemSetting::leaveInfoEditEnabled();
        

        // 休暇タイプをデータベースから取得
        $leave_types = LeaveType::all(); 

        // ユーザーのフィルタリング
        $query = User::query();
        $query->whereNull('deleted_at')
            ->where('is_active', 1)
            ->where(function ($query) use ($today) {
                $query->whereNull('resignation_date')
                    ->orWhere('resignation_date', '>', $today);
            })
            ->orderByRaw('CASE WHEN department_id = 3 THEN 1 ELSE 0 END'); // 3番が後に来るように


        if ($selectedWorkplaceId) {
            $query->where('workplace_id', $selectedWorkplaceId);
        }

        if ($selectedDepartmentId) {
            $query->where('department_id', $selectedDepartmentId);
        }

        $users = $query->get();


        // *社員管理一覧表
        // デフォルトで現在の年を選択
        $display_selectedYear = $request->input('year', date('Y')); //社員管理一覧表用year



        // 存在するデータの年数を取得
        $availableYears = LeaveInfo::selectRaw('YEAR(base_date) as year')
            ->groupBy('year')
            ->orderBy('year', 'desc')
            ->pluck('year');

        $employeeListDefaultYear = Carbon::today()->lt(Carbon::create($currentYear, 9, 16))
            ? $currentYear - 1
            : $currentYear;
        $display_selectedYear = (int) $request->input('year', $employeeListDefaultYear);

            $allUsers = User::whereNull('deleted_at')
                ->where(function ($query) use ($today) {
                    $query->whereNull('resignation_date')
                        ->orWhere('resignation_date', '>', $today);//ここで退職社を期間になってたら非表示にする
                })
                ->where('is_active', 1)
                ->whereNull('deleted_at') // LaravelのSoftDeletes対応
                ->orderByRaw('CASE WHEN department_id = 3 THEN 1 ELSE 0 END')
                ->get()
                // 2. department_id = 3 のユーザーを最後に回す
                ->sortBy(function($user) {
                    return $user->department_id === 3 ;
                })
                ->values();  // インデックスを詰め直し
            // LeaveInfoに仮のオブジェクトを作る
            $leaveInfos = $allUsers->map(function ($user) use($display_selectedYear, $leaveConsumptionOrder) {
                
                $user_list_id = $user->id;
                $hireDate = User::where('id', $user_list_id )->value('joining_date');
                if ($hireDate) {
                    $hireDate = Carbon::parse($hireDate);
                    
                    // 2019年11月4日より前かどうか
                    $fixedBaseDateStart = Carbon::create($display_selectedYear, 8, 16);
                    $fixedBaseDateEnd = $fixedBaseDateStart->copy()->addYear()->subDay();
    
                    if ($hireDate->lt(Carbon::create(2019, 11, 4))) {
                        // 古い入社者は固定基準期間（8/16〜翌年8/15）
                        $baseDate = $fixedBaseDateStart;
                        $baseDateEnd = $fixedBaseDateEnd;
                    } else {
                        // 正しい基準年を決定する
                        $adjustedHireDate = $hireDate->copy()->year( (int)$display_selectedYear);
                        
                        // 6ヶ月後の日付
                        $sixMonthsAfter = $adjustedHireDate->copy()->addMonths(6);
                    
                        // 基準年の判定（6ヶ月後が選択された年の範囲内にあるか）
                        if ($sixMonthsAfter->year > $display_selectedYear) {
                            $adjustedHireDate->subYear();
                            $sixMonthsAfter = $adjustedHireDate->copy()->addMonths(6);
                        }
                    
                        // 基準日計算
                        if ($sixMonthsAfter->day < 16) {
                            $baseDate = $sixMonthsAfter->copy()->subMonth()->day(16);
                        } else {
                            $baseDate = $sixMonthsAfter->copy()->day(16);
                        }
                    
                        $baseDateEnd = $baseDate->copy()->addYear()->subDay();
                    }
                    $today       = Carbon::today();                          // 実際の今日
                    $reference   = Carbon::create($display_selectedYear,              // 年は選択された年
                                                $today->month,               // 月は今日の月
                                                $today->day);                // 日は今日の日

                    if ($baseDateEnd->lt($reference)) {
                        $baseDate    = $baseDate->copy()->addYear();
                        $baseDateEnd = $baseDate->copy()->addYear()->subDay();
                    }
                    
                    // 勤続年数計算
                    $yearsWorked = $hireDate->floatDiffInYears($baseDate);
                    if (
                        $hireDate->lt(Carbon::parse('2019-11-04')) &&
                        ($hireDate->month >= 7 && $hireDate->month <= 12)
                    ) {
                        $yearsWorked += 1;
                    }
                    $addedLeaves = match (true) {
                        $yearsWorked < 0.42 => 0,
                        $yearsWorked < 1 => 10,
                        $yearsWorked < 2 => 11,
                        $yearsWorked < 3 => 12,
                        $yearsWorked < 4 => 14,
                        $yearsWorked < 5 => 16,
                        $yearsWorked < 6 => 18,
                        default => 20,
                    };
                }

                //*******ここから前年の繰越数計算***************
                // 前年の基準日
                $previousBaseDate = $baseDate->copy()->subYear();
                $previousOneYearEnd = $previousBaseDate->copy()->addYear()->subDay()->endOfDay();

                // 2. 前年の休暇情報を取得
                $previousLeaveInfo = LeaveInfo::where('base_date', $previousBaseDate->format('Y-m-d'))
                    ->where('user_id', $user_list_id)
                    ->first();
        
                if ($previousLeaveInfo) {
                    // 今年のデータが無い場合、前年の繰越データを使用
                $previousTotalLeaves = $previousLeaveInfo->added_leaves ?? 0;
                $previousCarryInLeaves = $previousLeaveInfo->carried_leaves ?? 0;


                } else {
                    // 前年の勤続年数を計算
                    $previousYearsWorked = $hireDate->floatDiffInYears($previousBaseDate->format('Y-m-d'));
                
                    if (
                        $hireDate->lt(Carbon::parse('2019-11-04')) &&
                        ($hireDate->month >= 7 && $hireDate->month <= 12)
                    ) {
                        $previousYearsWorked += 1;
                    }
                    // 前年の付与日数を計算
                    $previousTotalLeaves = match (true) {
                        $previousYearsWorked < 0.42 => 0,
                        $previousYearsWorked < 1 => 10,
                        $previousYearsWorked < 2 => 11,
                        $previousYearsWorked < 3 => 12,
                        $previousYearsWorked < 4 => 14,
                        $previousYearsWorked < 5 => 16,
                        $previousYearsWorked < 6 => 18,
                        default => 20,
                    };
                    $previousCarryInLeaves = 0;
                }

                // 前年の消化数計算
                $previousDailyLeaveRequests = LeaveRequest::where('user_id', $user_list_id)
                ->whereHas('leave_type', function ($query) {
                    $query->where('is_day', 1)->where('is_paid', 1);
                })
                ->where(function ($query) use ($previousBaseDate, $previousOneYearEnd) {
                    $query->whereBetween('leave_start_at', [$previousBaseDate, $previousOneYearEnd]) // 開始日が範囲内
                        ->orWhereBetween('leave_end_at', [$previousBaseDate, $previousOneYearEnd]) // 終了日が範囲内
                        ->orWhere(function ($query) use ($previousBaseDate, $previousOneYearEnd) { // 期間が完全に範囲をまたぐ
                                $query->where('leave_start_at', '<', $previousBaseDate)
                                    ->where('leave_end_at', '>', $previousOneYearEnd);
                        });
                })
                ->where('state', 1)
                ->whereNull('deleted_at')
                ->get();
            
                // 消化日数の集計
                $previousUniqueLeaveDays = collect();
                foreach ($previousDailyLeaveRequests as $leave) {
                    $start = Carbon::parse($leave->leave_start_at);
                    $end   = Carbon::parse($leave->leave_end_at);

                    // 期間外の休暇を調整
                    if ($start->lt($previousBaseDate)) {
                        $start = $previousBaseDate->copy();
                    }
                    if ($end->gt($previousOneYearEnd)) {
                        $end = $previousOneYearEnd->copy();
                    }

                    // 期間内の全日付を収集
                    for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
                        $previousUniqueLeaveDays->push($date->toDateString());
                    }
                }

                // 重複を削除し、ユニークな日数をカウント
                $previousDailyLeavesTotal = $previousUniqueLeaveDays->unique()->count();

                // 4. 前年の時間有給を計算
                $previousHourlyLeaveRequests = LeaveRequest::where('user_id', $user_list_id)
                    ->whereHas('leave_type', function ($query) {
                        $query->where('is_day', 0)->where('is_paid', 1);
                    })
                    ->whereBetween('leave_start_at',  [$previousBaseDate, $previousOneYearEnd])
                    ->where('state', 1)
                    ->whereNull('deleted_at')
                    ->get();

                $previousHourlyLeavesTotal = 0;
                foreach ($previousHourlyLeaveRequests as $leave) {
                    $start = Carbon::parse($leave->leave_start_at);
                    $end   = Carbon::parse($leave->leave_end_at);

                    // 分単位で取得し、60で割った後に切り捨てる
                    $hours = floor($start->diffInMinutes($end) / 60);
                    
                    // 12:00〜13:00 をまたぐか確認
                    $noonStart = Carbon::parse($start->format('Y-m-d') . ' 12:00:00');
                    $noonEnd   = Carbon::parse($start->format('Y-m-d') . ' 13:00:00');

                    if ($start->lessThan($noonEnd) && $end->greaterThan($noonStart)) {
                        $hours = max(0, $hours - 1); 
                    }

                    $previousHourlyLeavesTotal += $hours;
                }
               // 時間有給の一日有給換算データベースより
               $workingHourSeconds = strtotime($user->working_hour) - strtotime('00:00:00'); // 秒で取得
               $workingHourInHours = $workingHourSeconds / 3600; // 時間に変換（例：6時間）

                // 時間有給を8時間ごとに1日有給としてカウント
                $previousConvertedFullDays = ceil($previousHourlyLeavesTotal / $workingHourInHours);

                // 前年の消化数
                $previousTotalConsumedLeaves = $previousDailyLeavesTotal + $previousConvertedFullDays;

                // 5. 繰り越し日数を計算
                $previousCarriedLeaves = SystemSetting::carriedLeavesAfterConsumption(
                    $previousTotalLeaves,
                    $previousTotalConsumedLeaves,
                    $previousCarryInLeaves,
                    $leaveConsumptionOrder,
                    20
                );

                // 7. 今年の繰り越し日数を決定
                $currentCarriedLeaves = $previousCarriedLeaves;
                $totalLeave = $currentCarriedLeaves + $addedLeaves;
                
                // 現在の日付
                $today = Carbon::now();

                if ($baseDate) {
                    // 基準日をフォーマット
                    $formattedBaseDate = $baseDate->format('Y/m/d');
                } else {
                    $formattedBaseDate = '-/-/-'; // 入社日が取得できない場合
                }
                // \Log::info('========================社員管理表=================================');
                // \Log::info('前年の勤続年数計算:', [
                //     'hireDate' => $hireDate->format('Y-m-d'),
                //     'previousBaseDate' => $previousBaseDate->format('Y-m-d'),
                //     'previousYearsWorked' => $previousYearsWorked,
                // ]);
                // \Log::info('前年の休暇情報:', [
                //     'previousLeaveInfo' => $previousLeaveInfo,
                //     'previousTotalLeaves' => $previousTotalLeaves
                // ]);
                
                // \Log::info('前年の消化数:', [
                //     'previousDailyLeavesTotal' => $previousDailyLeavesTotal,
                //     'previousConvertedFullDays' => $previousConvertedFullDays,
                //     'previousTotalConsumedLeaves' => $previousTotalConsumedLeaves
                // ]);
                
                // \Log::info('前年の繰り越し計算:', [
                //     'previousCarriedLeaves' => $previousCarriedLeaves,
                //     'twoYearsAgoCarriedLeaves' => $twoYearsAgoCarriedLeaves,
                //     'currentCarriedLeaves' => $currentCarriedLeaves
                // ]);
                
                // \Log::info('前年の基準日計算:', [
                //     'previousBaseDate ' => $previousBaseDate ,
                //     'previousOneYearEnd ' => $previousOneYearEnd 
                // ]);
                // \Log::info('基準日計算:', [
                //     'baseDate' => $baseDate,
                //     'formattedBaseDate' => $formattedBaseDate
                // ]);
                
                
                //**********今年の計算*********
                // 基準日($baseDate)から1年後の前日を取得（例：2024/04/16〜2025/04/15）
                $oneYearEnd = $baseDate->copy()->addYear()->subDay()->endOfDay();

                // 一日有給（full-day leave）の取得
                $dailyLeaveRequests = LeaveRequest::where('user_id', $user_list_id)
                    ->whereHas('leave_type', function ($query) {
                        $query->where('is_day', 1)->where('is_paid', 1);
                    })
                    ->where(function ($query) use ($baseDate, $oneYearEnd) {
                        $query->whereBetween('leave_start_at', [$baseDate, $oneYearEnd]) // 開始日が範囲内
                            ->orWhereBetween('leave_end_at', [$baseDate, $oneYearEnd]) // 終了日が範囲内
                            ->orWhere(function ($query) use ($baseDate, $oneYearEnd) { // 期間が完全に範囲をまたぐ
                                    $query->where('leave_start_at', '<', $baseDate)
                                        ->where('leave_end_at', '>', $oneYearEnd);
                            });
                    })
                    ->where('state', 1)
                    ->whereNull('deleted_at')
                    ->get();
                $uniqueLeaveDays = collect();
                
                foreach ($dailyLeaveRequests as $leave) {
                    $start = Carbon::parse($leave->leave_start_at);
                    $end   = Carbon::parse($leave->leave_end_at);
                    
                    // 期間外の休暇を調整
                    if ($start->lt($baseDate)) {
                        $start = $baseDate->copy(); // 期間の開始日を基準日とする
                    }
                    if ($end->gt($oneYearEnd)) {
                        $end = $oneYearEnd->copy(); // 期間の終了日を1年後の前日にする
                    }


                    // 期間内の全日付を収集
                    for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
                        $uniqueLeaveDays->push($date->toDateString());
                    }
                }
            
                // 重複を削除し、ユニークな日数をカウント
                $dailyLeavesTotal = $uniqueLeaveDays->unique()->count();

                // 時間有給（hourly leave）の取得
                $hourlyLeaveRequests = LeaveRequest::where('user_id', $user_list_id)
                    ->whereHas('leave_type', function ($query) {
                        $query->where('is_day', 0)->where('is_paid', 1);
                    })
                    ->whereBetween('leave_start_at', [$baseDate, $oneYearEnd])
                    ->where('state', 1)
                    ->whereNull('deleted_at')
                    ->get();

                $hourlyLeavesTotal = 0;
                foreach ($hourlyLeaveRequests as $leave) {
                    $start = Carbon::parse($leave->leave_start_at);
                    $end   = Carbon::parse($leave->leave_end_at);
                
                    // 分単位で取得し、60で割った後に切り捨てる
                    $hours = floor($start->diffInMinutes($end) / 60);
                    // 12:00〜13:00 をまたぐか確認
                    $noonStart = Carbon::parse($start->format('Y-m-d') . ' 12:00:00');
                    $noonEnd   = Carbon::parse($start->format('Y-m-d') . ' 13:00:00');

                    if ($start->lessThan($noonEnd) && $end->greaterThan($noonStart)) {
                        $hours = max(0, $hours - 1); 
                    }
                
                    $hourlyLeavesTotal += $hours;
                }

                // 時間有給を8時間ごとに1日有給としてカウント
                $convertedFullDays = ceil($hourlyLeavesTotal / $workingHourInHours);
                $totalConsumedLeaves = $dailyLeavesTotal + $convertedFullDays;

                
                // 選択された年に基づいて、まず LeaveInfo を１件取得する
                $leaveInfo = LeaveInfo::with('user')
                ->where('user_id', $user_list_id)
                ->whereYear('base_date', $display_selectedYear)
                ->first();

                // LeaveInfo があればそちらの値を使い、なければ計算済みの値を使う
                if ($leaveInfo) {
                $addedLeaves    = $leaveInfo->added_leaves;
                $totalLeave = $currentCarriedLeaves + $addedLeaves;
                } 

                return (object) [
                    'user' => $user,
                    'carried_leaves' => $currentCarriedLeaves,
                    'added_leaves' =>  $addedLeaves,
                    'total_leaves' => $totalLeave,
                    'daily_leaves_taken' => $totalConsumedLeaves,
                    'hourly_leaves_taken' => $hourlyLeavesTotal,
                    'total_token' => $totalConsumedLeaves,
                    
                ];
            });

                //*****************************休暇情報************************************
            // 入社日取得
            // Leave info summary for the selected user
            $hireDate = User::where('id', $selectedUserId)->value('joining_date');

            if ($hireDate) {
                $hireDate = Carbon::parse($hireDate);
            
                $selectedYear = $request->input('year', $selectedYear);
                // dd($selectedYear);
                // 2019年11月4日より前かどうか
                $fixedBaseDateStart = Carbon::create($selectedYear, 8, 16);
                
                $fixedBaseDateEnd = $fixedBaseDateStart->copy()->addYear()->subDay();

                if ($hireDate->lt(Carbon::create(2019, 11, 4))) {
                    // 古い入社者は固定基準期間（8/16〜翌年8/15）
                    $baseDate = $fixedBaseDateStart;
                    $baseDateEnd = $fixedBaseDateEnd;
                } else {
                    // 正しい基準年を決定する
                    $adjustedHireDate = $hireDate->copy()->year((int)$selectedYear);
                
                    // 6ヶ月後の日付
                    $sixMonthsAfter = $adjustedHireDate->copy()->addMonths(6);
                
                    // 基準年の判定（6ヶ月後が選択された年の範囲内にあるか）
                    if ($sixMonthsAfter->year > $selectedYear) {
                        $adjustedHireDate->subYear();
                        $sixMonthsAfter = $adjustedHireDate->copy()->addMonths(6);
                    }
                
                    // 基準日計算
                    if ($sixMonthsAfter->day < 16) {
                        $baseDate = $sixMonthsAfter->copy()->subMonth()->day(16);
                    } else {
                        $baseDate = $sixMonthsAfter->copy()->day(16);
                    }
                
                    $baseDateEnd = $baseDate->copy()->addYear()->subDay()->endOfDay();
                }

                $leaveInfo = LeaveInfo::where('base_date', 'LIKE', "{$selectedYear}-%")
                    ->where('user_id', $selectedUserId)
                    ->first();
                
                // 勤続年数計算
                $yearsWorked = $hireDate->floatDiffInYears($baseDate);
                if (
                    $hireDate->lt(Carbon::parse('2019-11-04')) &&
                    ($hireDate->month >= 7 && $hireDate->month <= 12)
                ) {
                    $yearsWorked += 1;
                }
                $addedLeaves = match (true) {
                    $yearsWorked < 0.42 => 0,
                    $yearsWorked < 1 => 10,
                    $yearsWorked < 2 => 11,
                    $yearsWorked < 3 => 12,
                    $yearsWorked < 4 => 14,
                    $yearsWorked < 5 => 16,
                    $yearsWorked < 6 => 18,
                    default => 20,
                };
            }
                    //         \Log::info('計算:', [
                    //     'baseDate' => $baseDate,
                    //     'hireDate' => $hireDate,
                    //     'selectedYear' => $selectedYear,
                    //     'addedLeaves' => $addedLeaves,
                    //     'yearsWorked' => $yearsWorked,
                        
                    // ]);
        
            //*******ここから前年の繰越数計算***************
            // 前年の基準日
            $previousBaseDate = $baseDate->copy()->subYear();
            $previousOneYearEnd = $previousBaseDate->copy()->addYear()->subDay()->endOfDay();

            // 2. 前年の休暇情報を取得
            $previousLeaveInfo = LeaveInfo::where('base_date', $previousBaseDate->format('Y-m-d'))
                ->where('user_id', $selectedUserId)
                ->first();
        
                if ($previousLeaveInfo) {
                    // 今年のデータが無い場合、前年の繰越データを使用
                $previousTotalLeaves = $previousLeaveInfo->added_leaves ?? 0;
                $previousCarryInLeaves = $previousLeaveInfo->carried_leaves ?? 0;


                } else {
                    // 前年の勤続年数を計算
                    $previousYearsWorked = $hireDate->floatDiffInYears($previousBaseDate->format('Y-m-d'));
                    if (
                        $hireDate->lt(Carbon::parse('2019-11-04')) &&
                        ($hireDate->month >= 7 && $hireDate->month <= 12)
                    ) {
                        $previousYearsWorked += 1;
                    }
                    // 前年の付与日数を計算
                    $previousTotalLeaves = match (true) {
                        $previousYearsWorked < 0.42 => 0,
                        $previousYearsWorked < 1 => 10,
                        $previousYearsWorked < 2 => 11,
                        $previousYearsWorked < 3 => 12,
                        $previousYearsWorked < 4 => 14,
                        $previousYearsWorked < 5 => 16,
                        $previousYearsWorked < 6 => 18,
                        default => 20,
                    };
                    $previousCarryInLeaves = 0;
                }

            // 前年の消化数計算
            $previousDailyLeaveRequests = LeaveRequest::where('user_id', $selectedUserId)
            ->whereHas('leave_type', function ($query) {
                $query->where('is_day', 1)->where('is_paid', 1);
            })
            ->where(function ($query) use ($previousBaseDate, $previousOneYearEnd) {
                $query->whereBetween('leave_start_at', [$previousBaseDate, $previousOneYearEnd]) // 開始日が範囲内
                      ->orWhereBetween('leave_end_at', [$previousBaseDate, $previousOneYearEnd]) // 終了日が範囲内
                      ->orWhere(function ($query) use ($previousBaseDate, $previousOneYearEnd) { // 期間が完全に範囲をまたぐ
                            $query->where('leave_start_at', '<', $previousBaseDate)
                                ->where('leave_end_at', '>', $previousOneYearEnd);
                    });
            })
            ->where('state', 1)
            ->whereNull('deleted_at')
            ->get();
        
            // 消化日数の集計
            $previousUniqueLeaveDays = collect();
            foreach ($previousDailyLeaveRequests as $leave) {
                $start = Carbon::parse($leave->leave_start_at);
                $end   = Carbon::parse($leave->leave_end_at);

                // 期間外の休暇を調整
                if ($start->lt($previousBaseDate)) {
                    $start = $previousBaseDate->copy();
                }
                if ($end->gt($previousOneYearEnd)) {
                    $end = $previousOneYearEnd->copy();
                }

                // 期間内の全日付を収集
                for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
                    $previousUniqueLeaveDays->push($date->toDateString());
                }
            }

            // 重複を削除し、ユニークな日数をカウント
            $previousDailyLeavesTotal = $previousUniqueLeaveDays->unique()->count();

            // 4. 前年の時間有給を計算
            $previousHourlyLeaveRequests = LeaveRequest::where('user_id', $selectedUserId)
                ->whereHas('leave_type', function ($query) {
                    $query->where('is_day', 0)->where('is_paid', 1);
                })
                ->whereBetween('leave_start_at',  [$previousBaseDate, $previousOneYearEnd])
                ->where('state', 1)
                ->whereNull('deleted_at')
                ->get();

            $previousHourlyLeavesTotal = 0;
            foreach ($previousHourlyLeaveRequests as $leave) {
                $start = Carbon::parse($leave->leave_start_at);
                $end   = Carbon::parse($leave->leave_end_at);

                // 分単位で取得し、60で割った後に切り捨てる
                $hours = floor($start->diffInMinutes($end) / 60);
                
                // 12:00〜13:00 をまたぐか確認
                $noonStart = Carbon::parse($start->format('Y-m-d') . ' 12:00:00');
                $noonEnd   = Carbon::parse($start->format('Y-m-d') . ' 13:00:00');

                if ($start->lessThan($noonEnd) && $end->greaterThan($noonStart)) {
                    $hours = max(0, $hours - 1); 
                }

                $previousHourlyLeavesTotal += $hours;
            }
               // 時間有給の一日有給換算データベースより
               $workingHourSeconds = strtotime($selectedUser->working_hour) - strtotime('00:00:00'); // 秒で取得
               $workingHourInHours = $workingHourSeconds / 3600; // 時間に変換（例：6時間）

            // 時間有給を8時間ごとに1日有給としてカウント
            $previousConvertedFullDays = ceil($previousHourlyLeavesTotal / $workingHourInHours);

            // 前年の消化数
            $previousTotalConsumedLeaves = $previousDailyLeavesTotal + $previousConvertedFullDays;

            // 5. 繰り越し日数を計算
            $previousCarriedLeaves = SystemSetting::carriedLeavesAfterConsumption(
                $previousTotalLeaves,
                $previousTotalConsumedLeaves,
                $previousCarryInLeaves,
                $leaveConsumptionOrder,
                20
            );
            // 7. 今年の繰り越し日数を決定
            $currentCarriedLeaves = $previousCarriedLeaves;
            $totalLeave = $currentCarriedLeaves + $addedLeaves;
            
            // 現在の日付
            $today = Carbon::now();

            if ($baseDate) {
                // 基準日をフォーマット
                $formattedBaseDate = $baseDate->format('Y/m/d');
            } else {
                $formattedBaseDate = '-/-/-'; // 入社日が取得できない場合
            }
            \Log::info('=================================================================');
            // \Log::info('前年の勤続年数計算:', [
            //     'hireDate' => $hireDate->format('Y-m-d'),
            //     'previousBaseDate' => $previousBaseDate->format('Y-m-d'),
            //     'previousYearsWorked' => $previousYearsWorked,
            // ]);
            // \Log::info('前年の休暇情報:', [
            //     'previousLeaveInfo' => $previousLeaveInfo,
            //     'previousTotalLeaves' => $previousTotalLeaves
            // ]);
            
            // \Log::info('前年の消化数:', [
            //     'previousDailyLeavesTotal' => $previousDailyLeavesTotal,
            //     'previousConvertedFullDays' => $previousConvertedFullDays,
            //     'previousTotalConsumedLeaves' => $previousTotalConsumedLeaves
            // ]);
            
            // \Log::info('前年の繰り越し計算:', [
            //     'previousCarriedLeaves' => $previousCarriedLeaves,
            //     'twoYearsAgoCarriedLeaves' => $twoYearsAgoCarriedLeaves,
            //     'currentCarriedLeaves' => $currentCarriedLeaves
            // ]);
            
            // \Log::info('前年の基準日計算:', [
            //     'previousBaseDate ' => $previousBaseDate ,
            //     'previousOneYearEnd ' => $previousOneYearEnd 
            // ]);
            // \Log::info('基準日計算:', [
            //     'baseDate' => $baseDate,
            //     'formattedBaseDate' => $formattedBaseDate
            // ]);
            
            
            //**********今年の計算*********
            // 基準日($baseDate)から1年後の前日を取得（例：2024/04/16〜2025/04/15）
            $oneYearEnd = $baseDate->copy()->addYear()->subDay()->endOfDay();

            // 一日有給（full-day leave）の取得
            $dailyLeaveRequests = LeaveRequest::where('user_id', $selectedUserId)
                ->whereHas('leave_type', function ($query) {
                    $query->where('is_day', 1)->where('is_paid', 1);
                })
                ->where(function ($query) use ($baseDate, $oneYearEnd) {
                    $query->whereBetween('leave_start_at', [$baseDate, $oneYearEnd]) // 開始日が範囲内
                        ->orWhereBetween('leave_end_at', [$baseDate, $oneYearEnd]) // 終了日が範囲内
                        ->orWhere(function ($query) use ($baseDate, $oneYearEnd) { // 期間が完全に範囲をまたぐ
                                $query->where('leave_start_at', '<', $baseDate)
                                    ->where('leave_end_at', '>', $oneYearEnd);
                        });
                })
                ->where('state', 1)
                ->whereNull('deleted_at')
                ->get();
            $uniqueLeaveDays = collect();
            
            foreach ($dailyLeaveRequests as $leave) {
                $start = Carbon::parse($leave->leave_start_at);
                $end   = Carbon::parse($leave->leave_end_at);
                
                // 期間外の休暇を調整
                if ($start->lt($baseDate)) {
                    $start = $baseDate->copy(); // 期間の開始日を基準日とする
                }
                if ($end->gt($oneYearEnd)) {
                    $end = $oneYearEnd->copy(); // 期間の終了日を1年後の前日にする
                }


                // 期間内の全日付を収集
                for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
                    $uniqueLeaveDays->push($date->toDateString());
                }
            }
        
            // 重複を削除し、ユニークな日数をカウント
            $dailyLeavesTotal = $uniqueLeaveDays->unique()->count();

            // 時間有給（hourly leave）の取得
            $hourlyLeaveRequests = LeaveRequest::where('user_id', $selectedUserId)
                ->whereHas('leave_type', function ($query) {
                    $query->where('is_day', 0)->where('is_paid', 1);
                })
                ->whereBetween('leave_start_at', [$baseDate, $oneYearEnd])
                ->where('state', 1)
                ->whereNull('deleted_at')
                ->get();

            $hourlyLeavesTotal = 0;
            foreach ($hourlyLeaveRequests as $leave) {
                $start = Carbon::parse($leave->leave_start_at);
                $end   = Carbon::parse($leave->leave_end_at);
            
                // 分単位で取得し、60で割った後に切り捨てる
                $hours = floor($start->diffInMinutes($end) / 60);
                 // 12:00〜13:00 をまたぐか確認
                $noonStart = Carbon::parse($start->format('Y-m-d') . ' 12:00:00');
                $noonEnd   = Carbon::parse($start->format('Y-m-d') . ' 13:00:00');

                if ($start->lessThan($noonEnd) && $end->greaterThan($noonStart)) {
                    $hours = max(0, $hours - 1); 
                }
            
                $hourlyLeavesTotal += $hours;
            }

            // 時間有給を8時間ごとに1日有給としてカウント
            $convertedFullDays = ceil($hourlyLeavesTotal / $workingHourInHours);
            $totalConsumedLeaves = $dailyLeavesTotal + $convertedFullDays;

            
            // 最大の時間有給（例：40時間）
            $maxLeaveHours = $workingHourInHours * 5;

            // 残時間の計算（40時間から時間有給を引く）
            $remainingLeaveHours = max(0, $maxLeaveHours - $hourlyLeavesTotal);

            $remaining_leave_days = max(0, $totalLeave - $totalConsumedLeaves);

            // 月別勤務情報が存在しない場合は、デフォルト値として各合計値をセット
            $leaveInfo = (object) [
                'base_date' => $baseDate,
                'carried_leaves' => $previousCarriedLeaves, // 今年の繰り越し日数
                'added_leaves'   => $addedLeaves, //付与日数
                'total_leaves'   => $totalLeave,// 繰り越し分を足した合計
                'total_token' => $totalConsumedLeaves,  // 消化数
                'daily_leaves_taken'   => $dailyLeavesTotal,    //消化一日休暇
                'hourly_leaves_taken'  => $hourlyLeavesTotal,      //消化時間有給
                'remaining_leave_days'   => $remaining_leave_days, // 残日数
                'remaining_leave_hours' => $remainingLeaveHours,  //残時間
            ];
            // Log::info('Debugging $leaveInfo:', (array) $leaveInfo);

        // **最終確認**
        // Log::info("【デバッグ終了】 leaveInfo:", (array) $leaveInfo);

        //dd($baseDate, $oneYearEnd);
        $pendingRequests = LeaveRequest::where('state', 0)
        ->with(['confirmed1User', 'confirmed2User']) // 追加でconfirmed2Userもロード
        ->where('user_id', $selectedUserId) 
        ->whereNull('deleted_at')
        ->where(function($query) use ($baseDate, $oneYearEnd) {
            $oneYearEnd->setTime(23, 59, 0); //20250711岡部追加
            $query  ->whereBetween('leave_start_at', [$baseDate, $oneYearEnd])
                    ->orWhereBetween('leave_end_at', [$baseDate, $oneYearEnd]);
        })
        ->orderBy('leave_start_at', 'desc') 
        ->get();
        $approvedRequests = LeaveRequest::where('state', 1 )
        ->with(['confirmed1User', 'confirmed2User']) 
        ->where('user_id', $selectedUserId) 
        ->whereNull('deleted_at')
        ->where(function($query) use ($baseDate, $oneYearEnd) {
            $query  ->whereBetween('leave_start_at', [$baseDate, $oneYearEnd])
                    ->orWhereBetween('leave_end_at', [$baseDate, $oneYearEnd]);
        })
        ->orderBy('leave_start_at', 'desc') 
        ->get();
        


        //個人管理表
        $currentYear = Carbon::now()->year;
        $years = collect(range($currentYear - 3, $currentYear + 3));

        // 入社日
        $hireDate = User::where('id', $selectedUserId)->value('joining_date');
        $hireDate = Carbon::parse($hireDate);

        if ($hireDate->lt(Carbon::parse('2019-11-04'))) {
            $baseDate = Carbon::create(null, 8, 16); // 年は必要に応じて追加
        } else {
            // 入社日から6か月後
            $sixMonthsAfter = $hireDate->copy()->addMonths(6);

            // その日より前の最も近い16日を算出
            if ($sixMonthsAfter->day < 16) {
                $baseDate = $sixMonthsAfter->copy()->subMonth()->day(16);
            } else {
                $baseDate = $sixMonthsAfter->copy()->day(16);
            }
        }

        // データベースから基準日の情報を取得
        $leavePersonInfos = LeaveInfo::whereBetween('base_date', [
            Carbon::create($currentYear - 3, 1, 1)->startOfDay(),
            Carbon::create($currentYear + 3, 12, 31)->endOfDay()
        ])->where('user_id', $selectedUserId)
        ->get();

        // 年ごとの有給データを取得
        $leaveTypeData = DB::table('leave_types')
            ->where('is_paid', 1)
            ->pluck('is_day', 'id')
            ->toArray();

        $leaveRequests = LeaveRequest::where('user_id', $selectedUserId)
            ->whereIn('leave_type_id', array_keys($leaveTypeData))
            ->where('state', 1)
            ->whereNull('deleted_at')
            ->get();

        $leaveConsumptionOrder = SystemSetting::leaveConsumptionOrder();
        $previousYearCarryOut = null;

        $data = $years->mapWithKeys(function ($year) use ($selectedUser, $leavePersonInfos, $leaveRequests, $hireDate, $leaveTypeData, $leaveConsumptionOrder, &$previousYearCarryOut, $baseDate) {
            // 各年の基準日を修正
            $baseDateForYear = Carbon::create($year, $baseDate->month, $baseDate->day, 0, 0, 0);
            $endDate = Carbon::create($year + 1, $baseDate->month, 15, 23, 59, 59);
            $workingHour = $selectedUser->working_hour
            ? Carbon::parse($selectedUser->working_hour)->hour
            : 8;

            $yearlyLeaves = collect();
            $hourlyLeaveGroups = collect();
            $totalLeaveHours = 0;
        
            foreach ($leaveRequests as $request) {
                $start = Carbon::parse($request->leave_start_at);
                $end = Carbon::parse($request->leave_end_at);
        
                // 期間の調整
                if ($start->lessThan($baseDateForYear) && $end->greaterThan($endDate)) {
                    $start = $baseDateForYear;
                    $end = $endDate;
                } elseif ($start->lessThan($baseDateForYear)) {
                    $start = $baseDateForYear;
                } elseif ($end->greaterThan($endDate)) {
                    $end = $endDate;
                }
                
                if ($leaveTypeData[$request->leave_type_id] == 1) {
                    // 一日有給
                    $dates = collect();
                    $currentDate = $start->copy();
                    
                    while ($currentDate <= $end) {
                        $dates->push($currentDate->format('Y/m/d'));
                        $currentDate->addDay();
                    }
                    
                    $yearlyLeaves = $yearlyLeaves->merge($dates);
                } else {
                    // 時間有給
                    $hours = $start->diffInHours($end);
        
                    if ($start->hour <= 12 && $end->hour > 12) {
                        $hours = max(0, $hours - 1);
                    }
        
                    for ($i = 0; $i < $hours; $i++) {
                        $totalLeaveHours++;
                        $groupIndex = intdiv($totalLeaveHours - 1, $workingHour);
                        $groupName = chr(65 + $groupIndex);
                        if (!$hourlyLeaveGroups->has($groupName)) {
                            $hourlyLeaveGroups[$groupName] = $start->format('Y/m/d');
                        }
                    }
                }
                
            }
            $dailyLeaveDates = $yearlyLeaves->unique()->sort()->values();
            $consumedLeavesUntilCutoff = $this->countLeaveTokensUntilAddedFirstCutoff($dailyLeaveDates, $hourlyLeaveGroups);
            $yearlyLeaves = $dailyLeaveDates->toArray();
        
            foreach ($hourlyLeaveGroups as $groupName => $date) {
                $yearlyLeaves[] = "時間有給 {$groupName}";
            }
        
            // 各年の基準日を適用
            $leaveInfo = $leavePersonInfos->firstWhere('base_date', $baseDateForYear->format('Y-m-d'))
                ?? $leavePersonInfos->first(function ($info) use ($year) {
                    return $info->base_date && Carbon::parse($info->base_date)->year === (int) $year;
                });
        
            if ($leaveInfo) {
                $addedLeaves = $leaveInfo->added_leaves ?? 0;
            } else {
                $yearsWorked = $hireDate->floatDiffInYears($baseDateForYear);
                // 2019/9/1以前入社 ＆ 基準日が8/16より前の場合、1年繰り上げる
                if (
                    $hireDate->lt(Carbon::parse('2019-11-04')) &&
                    ($hireDate->month >= 7 && $hireDate->month <= 12)
                ) {
                    $yearsWorked += 1;
                }
                $addedLeaves = match (true) {
                    $yearsWorked < 0.42 => 0, // 入社1年未満は0日
                    $yearsWorked < 1 => 10, // 最初の基準日で10日付与
                    $yearsWorked < 2 => 11,
                    $yearsWorked < 3 => 12,
                    $yearsWorked < 4 => 14,
                    $yearsWorked < 5 => 16,
                    $yearsWorked < 6 => 18,
                    default => 20, // 6.5年以上で20日
                };
                // デバッグログ出力
            Log::debug('年次休暇計算ログ', [
                '入社日' => $hireDate->toDateString(),
                '基準日' => $baseDateForYear->toDateString(),
                '経過年数' => $yearsWorked,
                '付与日数' => $addedLeaves,
            ]);
            }

            if ($leaveInfo && $leaveInfo->carried_leaves !== null) {
                $carriedLeaves = (int) $leaveInfo->carried_leaves;
            } else {
                $carriedLeaves = (int) ($previousYearCarryOut ?? 0);
            }

            $totalLeaves = $leaveInfo && $leaveInfo->total_leaves !== null
                ? (int) $leaveInfo->total_leaves
                : $carriedLeaves + $addedLeaves;
            $consumedLeaves = count($yearlyLeaves);
            $remainingLeaves = max(0, $totalLeaves - $consumedLeaves);
            $consumptionBaseDate = $leaveInfo && $leaveInfo->base_date
                ? Carbon::parse($leaveInfo->base_date)
                : $baseDateForYear;
            $effectiveLeaveConsumptionOrder = $this->leaveConsumptionOrderForBaseDate($consumptionBaseDate, $leaveConsumptionOrder);
            $consumptionBoundaryRow = $effectiveLeaveConsumptionOrder === SystemSetting::ORDER_CARRIED_FIRST
                ? $carriedLeaves
                : $addedLeaves;

            $previousYearCarryOut = $this->carriedLeavesAfterDatedConsumption(
                $addedLeaves,
                $consumedLeaves,
                $consumedLeavesUntilCutoff,
                $carriedLeaves,
                $leaveConsumptionOrder,
                20
            );


            
            return [
                $year => [
                    'base_date' => $leaveInfo && $leaveInfo->base_date
                        ? Carbon::parse($leaveInfo->base_date)->format('Y-m-d')
                        : $baseDateForYear->format('Y-m-d'),
                    'has_leave_info' => (bool) $leaveInfo,
                    'carried_leaves' => $carriedLeaves,//テーブルがあるときはそちらから表示
                    'added_leaves' => $addedLeaves,//テーブルがあっても元の計算
                    'total_leaves' => $totalLeaves,//ここは $carriedLeaves + $addedLeaves;
                    'leave_dates' => $yearlyLeaves,
                    'consumption_boundary_row' => $consumptionBoundaryRow,
                    'leave_consumption_order' => $effectiveLeaveConsumptionOrder,
                    'remaining_leaves' => $remainingLeaves,
                ],
            ];
        });

        $calculatedSelectedLeaveInfo = $data->get((int) $selectedYear);
        if (isset($leaveInfo) && $calculatedSelectedLeaveInfo) {
            $calculatedTotalToken = count($calculatedSelectedLeaveInfo['leave_dates'] ?? []);

            $leaveInfo->carried_leaves = $calculatedSelectedLeaveInfo['carried_leaves'];
            $leaveInfo->added_leaves = $calculatedSelectedLeaveInfo['added_leaves'];
            $leaveInfo->total_leaves = $calculatedSelectedLeaveInfo['total_leaves'];
            $leaveInfo->total_token = $calculatedTotalToken;
            $leaveInfo->remaining_leave_days = max(0, $leaveInfo->total_leaves - $calculatedTotalToken);
        }
        
        //dd($year);
        


        // 過去3年から未来3年までの年を取得
        $availableYears = range($currentYear - 3, $currentYear + 3);
        // 現在の日付
        $today = Carbon::today();

       // 現在の基準期間を判定（例：2024年4月16日〜2025年4月15日）
        $defaultYear = ($today->between(Carbon::create($currentYear, $baseDate->month, $baseDate->day), Carbon::create($currentYear + 1, $baseDate->month - 1, 15)))
        ? $currentYear
        : $currentYear - 1;

        // 選択された年（デフォルトは現在の年）
        $availableselectedYear = $request->input('year', $defaultYear);

        // 選択された年の基準日を設定（例：2024年なら2024年4月16日〜2025年4月15日）
        $baseDate = Carbon::create($availableselectedYear, $baseDate->month, $baseDate->day, 0, 0, 0);
        $baseDateEnd = $baseDate->copy()->addYear()->subDay()->endOfDay();
        $endDate = $baseDateEnd->copy();
        $canViewCalendarBaseDateAll = $canViewEmployeeTab;

        $calendarBaseDateUsers = User::whereNull('deleted_at')
            ->where('is_active', 1)
            ->where(function ($query) use ($today) {
                $query->whereNull('resignation_date')
                    ->orWhere('resignation_date', '>', $today);
            })
            ->when(!$canViewCalendarBaseDateAll, function ($query) use ($loginUserId) {
                $query->where('id', $loginUserId);
            })
            ->orderByRaw('CASE WHEN department_id = 3 THEN 1 ELSE 0 END')
            ->orderBy('department_id')
            ->orderBy('id')
            ->get();

        $calendarBaseDateInfos = LeaveInfo::whereIn('user_id', $calendarBaseDateUsers->pluck('id'))
            ->whereYear('base_date', (int) $availableselectedYear)
            ->get()
            ->keyBy('user_id');

        $calendarBaseDateEnds = $calendarBaseDateUsers
            ->map(function ($user) use ($calendarBaseDateInfos, $availableselectedYear) {
                $baseDateForUser = null;
                $baseDateEndForUser = null;
                $leaveInfo = $calendarBaseDateInfos->get($user->id);

                if ($leaveInfo && $leaveInfo->base_date) {
                    $baseDateForUser = Carbon::parse($leaveInfo->base_date)->startOfDay();
                } elseif ($user->joining_date) {
                    $baseDateForUser = $this->resolveEmployeeBaseDateForYear(
                        Carbon::parse($user->joining_date),
                        (int) $availableselectedYear
                    );
                }

                if ($baseDateForUser) {
                    $baseDateEndForUser = $baseDateForUser->copy()->addYear()->subDay()->startOfDay();
                }

                return [
                    'user_id' => $user->id,
                    'name' => $user->full_name,
                    'base_date' => $baseDateForUser,
                    'base_date_display' => $baseDateForUser ? $baseDateForUser->format('Y/m/d') : '-/-/-',
                    'base_date_end' => $baseDateEndForUser,
                    'base_date_end_key' => $baseDateEndForUser ? $baseDateEndForUser->toDateString() : null,
                    'base_date_end_display' => $baseDateEndForUser ? $baseDateEndForUser->format('Y/m/d') : '-/-/-',
                ];
            })
            ->values();

        // 有給のタイプIDを取得 (`is_paid` = 1, `is_day` = 0)
        $paidTypeIds = LeaveType::where('is_paid', 1)
        ->where('is_day', 0)
        ->pluck('id');

        // 無給のタイプIDを取得 (`is_paid` = 0, `is_day` = 0)
        $unpaidTypeIds = LeaveType::where('is_paid', 0)

        ->pluck('id');

        // フィルタリングしてデータ取得（基準日範囲で絞り込み）
        //時間有給
        $paidLeaves = LeaveRequest::whereIn('leave_type_id', $paidTypeIds)
        ->where('user_id', $selectedUserId)
        ->whereBetween('leave_start_at', [$baseDate, $endDate])
        ->where('state', 1)
        ->whereNull('deleted_at')
        ->get();

        //無給
        $unpaidLeaves = LeaveRequest::whereIn('leave_type_id', $unpaidTypeIds)
        ->where('user_id', $selectedUserId)
        ->whereNotIn('leave_type_id', [5])
        ->whereBetween('leave_start_at', [$baseDate, $endDate])
        ->where('state', 1)
        ->whereNull('deleted_at')
        ->get();

        //その他
        $othersLeaves = LeaveRequest::whereIn('leave_type_id',  [5])
        ->where('user_id', $selectedUserId)
        ->whereBetween('leave_start_at', [$baseDate, $endDate])
        ->where('state', 1)
        ->whereNull('deleted_at')
        ->get();

        // カレンダー

        $currentMonthInput = $request->input('month');


        // 入力値を標準のフォーマット（YYYY-MM）に変換
        if ($currentMonthInput) {
            try {
                // 日本語形式のパース試行
                $formattedMonth = Carbon::createFromFormat('Y年n月', $currentMonthInput)->format('Y-m');
                $currentMonth = Carbon::parse($formattedMonth);
                $selectedMonthRaw = $currentMonthInput; // ここで元の入力値を保持
            } catch (\Exception $e) {
                $currentMonth = Carbon::now();
                $selectedMonthRaw = $currentMonth->format('Y年n月'); // デフォルト値
            }
        } else {
            $currentMonth = Carbon::now();
            $selectedMonthRaw = $currentMonth->format('Y年n月'); // デフォルト値
        }

    // 月の日付を収集
    $daysInMonth = collect();
    for ($day = 1; $day <= $currentMonth->daysInMonth; $day++) {
        $daysInMonth->push($currentMonth->copy()->day($day));
    }

    
    $currentYear = $currentMonth->year;
    $holidays = Yasumi::create('Japan', $currentYear, 'ja')->getHolidayDates();

    $companyHolidays = Holiday::whereNull('deleted_at')->get();

    $companyHolidayDates = collect();

    foreach ($companyHolidays as $holiday) {
        $start = Carbon::parse($holiday->start_date);
        $end = Carbon::parse($holiday->end_date);
        $date = $start->copy(); 

        while ($date->lte($end)) {
            $companyHolidayDates->push($date->toDateString());
            $date->addDay();
        }
    }
  


    // 該当月の休暇データを取得

    $leaveRequestCalendars = LeaveRequest::whereDate('leave_start_at', '<=', $currentMonth->copy()->endOfMonth())
        ->whereDate('leave_end_at', '>=', $currentMonth->copy()->startOfMonth())
        ->where('state', 1)
        ->whereNull('deleted_at')
        ->with(['user']) // 関連読み込み
        ->get()
        ->flatMap(function ($leave) {
            $start = Carbon::parse($leave->leave_start_at);
            $end = Carbon::parse($leave->leave_end_at);

            $dates = [];

            // 日毎に分割
            $current = $start->copy();
            while ($current->lte($end)) {
                $dates[] = (object)[
                    'date' => $current->toDateString(),
                    'leave_type' => $leave->leave_type,
                    'is_paid' => $leave->is_paid,
                    'is_day' => $leave->is_day,
                    'user' => $leave->user,
                    'leave_start_at' => Carbon::parse($leave->leave_start_at),
                    'leave_end_at' => Carbon::parse($leave->leave_end_at),
                ];
                $current->addDay();
            }

            return collect($dates);
        });






        $allUsers = $users
            ->sortBy(function ($user) {
                return $user->department_id === 3;
            })
            ->values();

        $leaveInfos = $allUsers
            ->map(function ($user) use ($display_selectedYear) {
                return $this->buildEmployeeLeaveInfo($user, (int) $display_selectedYear);
            })
            ->filter()
            ->values();

        return view('pages.labor.leave', compact(
            'currentMonth',
            'selectedMonthRaw' , 
            'activeTab',
            'daysInMonth', 
            'leave_types',
            'baseDate',
            'baseDateEnd',
            'calendarBaseDateEnds',
            'canViewCalendarBaseDateAll',
            'leaveInfos',
            'leaveInfo',
            'availableYears',
            'currentYear',
            'selectedYear',
            'display_selectedYear',
            'pendingRequests',
            'approvedRequests',
            'workplaces', 
            'departments', 
            'users', 
            'selectedWorkplaceId', 
            'selectedDepartmentId', 
            'selectedUserId',
            'selectedUser',
            'data',
            'years',
            'availableYears',
            'availableselectedYear',
            'paidLeaves', 
            'unpaidLeaves',
            'othersLeaves',
            'leavePersonInfos',
            'leaveRequestCalendars',
            'leaveConsumptionOrder',
            'leaveInfoEditEnabled',
            'holidays',                // ← Yasumiの祝日
            'companyHolidayDates'      // ← DBからの会社休日

        ));
        
    }
    public function destroy($id)
    {
        $leaveRequest = LeaveRequest::findOrFail($id);

        if (!$leaveRequest) {
            Log::debug('申請が見つかりませんでした。ID: ' . $id);
            return response()->json(['message' => '申請が見つかりませんでした。'], 404);
        }

        // 日付の取得と整形
        $startDate = $leaveRequest->leave_start_at;
        $userId = $leaveRequest->user_id;

        // Log::debug('削除処理対象の申請', [
        //     'user_id' => $userId,
        //     'start_date' => $startDate,
        //     'leave_type_id' => $leaveRequest->leave_type_id ?? null,
        // ]);

        // 該当タイムカード取得
        $timecard = \DB::table('timecards')
            ->where('user_id', $userId)
            ->whereDate('work_date',  Carbon::parse($startDate)->toDateString())
            ->first();

        // Log::debug('取得したタイムカード', [
        //     'timecard' => $timecard
        // ]);

        if ($timecard) {
            $updates = [];

        // Log::debug('削除処理対象の申請', [
        //     'leave1_start_at' =>  Carbon::parse($timecard->leave1_start_at)->toDateString(), 
        //     'start_date' => $startDate,

        // ]);

            $leave1Match = $timecard->leave1_start_at  === $startDate;
            $leave2Match = $timecard->leave2_start_at  === $startDate;

            // Log::debug('日付一致判定', [
            //     'leave1_start_at' => $timecard->leave1_start_at,
            //     'leave1_match' => $leave1Match,
            //     'leave2_start_at' => $timecard->leave2_start_at,
            //     'leave2_match' => $leave2Match,
            // ]);

            if ($leave1Match || $leave2Match) {
            $workStart = Carbon::parse($timecard->start_at);
            $workEnd = Carbon::parse($timecard->end_at);
            $leaveStart = Carbon::parse($leaveRequest->leave_start_at);
            $leaveEnd = Carbon::parse($leaveRequest->leave_end_at);
            $coreStart = Carbon::parse($workStart->format('Y-m-d') . ' 10:00:00');
            $coreEnd = Carbon::parse($workStart->format('Y-m-d') . ' 16:00:00');

            // 勤務時間との重なり
            $overlapStart = $leaveStart->greaterThan($workStart) ? $leaveStart : $workStart;
            $overlapEnd = $leaveEnd->lessThan($workEnd) ? $leaveEnd : $workEnd;
            $overlapMinutes = $overlapEnd->gt($overlapStart) ? $overlapStart->diffInMinutes($overlapEnd) : 0;

            // コアタイムとの重なり
            $coreOverlapStart = $overlapStart->greaterThan($coreStart) ? $overlapStart : $coreStart;
            $coreOverlapEnd = $overlapEnd->lessThan($coreEnd) ? $overlapEnd : $coreEnd;
            $coreOverlapMinutes = $coreOverlapEnd->gt($coreOverlapStart) ? $coreOverlapStart->diffInMinutes($coreOverlapEnd) : 0;

            // 休憩時間との重なり
            $restOverlapMinutes = 0;
            if ($timecard->rest_start_at && $timecard->rest_end_at) {
                $restStart = Carbon::parse($timecard->rest_start_at);
                $restEnd = Carbon::parse($timecard->rest_end_at);
                $restOverlapStart = $leaveStart->greaterThan($restStart) ? $leaveStart : $restStart;
                $restOverlapEnd = $leaveEnd->lessThan($restEnd) ? $leaveEnd : $restEnd;
                $restOverlapMinutes = $restOverlapEnd->gt($restOverlapStart) ? $restOverlapStart->diffInMinutes($restOverlapEnd) : 0;
            }

            // 実際に戻す勤務時間
            $actualOverlapMinutes = max($overlapMinutes - $restOverlapMinutes, 0);
            $actualCoreOverlapMinutes = max(0, $coreOverlapMinutes - $restOverlapMinutes);

            $actualFlexMinutes = $actualOverlapMinutes - $actualCoreOverlapMinutes;

            if ($leave1Match) {
                $updates = [
                    'leave1_start_at' => null,
                    'leave1_end_at' => null,
                    'leave1_time' => null,
                    'leave1_paid' => null,
                    'working_time' => ($timecard->working_time ?? 0) + $actualOverlapMinutes,
                    'core_time' => ($timecard->core_time ?? 0) + $actualCoreOverlapMinutes,
                    'flex_time' => ($timecard->flex_time ?? 0) + $actualFlexMinutes,
                ];
            } elseif ($leave2Match) {
                $updates = [
                    'leave2_start_at' => null,
                    'leave2_end_at' => null,
                    'leave2_time' => null,
                    'leave2_paid' => null,
                    'working_time' => ($timecard->working_time ?? 0) + $actualOverlapMinutes,
                    'core_time' => ($timecard->core_time ?? 0) + $actualCoreOverlapMinutes,
                    'flex_time' => ($timecard->flex_time ?? 0) + $actualFlexMinutes,
                ];
            }
        }


            if (!empty($updates)) {
                $updates['updated_at'] = now();
                \DB::table('timecards')->where('id', $timecard->id)->update($updates);
                // Log::debug('タイムカードを更新', $updates);
            } else {
                Log::debug('更新対象の leave 情報が見つかりませんでした。');
            }
        } else {
            Log::debug('該当するタイムカードが見つかりません。');
        }

        // ソフトデリート
        $leaveRequest->deleted_at = now();
        $leaveRequest->save();

        // Log::debug('申請を削除完了', [
        //     'leave_request_id' => $leaveRequest->id,
        // ]);

        return response()->json(['message' => '休暇が削除されました。'], 200);
    }
    public function update(Request $request)
    {
        try {
            // バリデーションルールを定義
            $rulesDate = [
                'id' => 'required|exists:leave_requests,id',
                'leave_start_date' => 'nullable|date',
                'leave_end_date' => 'nullable|date|after_or_equal:leave_start_date',
                'note' => 'nullable|string|max:255',
            ];    
        
            $rulesTime = [
                'leave_date' => 'nullable|date',
                'leave_start_time' => 'nullable|date_format:H:i',
                'leave_end_time' => 'nullable|date_format:H:i|after:leave_start_time',
            ];
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::error('バリデーションエラー', $e->errors());
            return response()->json(['errors' => $e->errors()], 422);
        }
    
        // バリデーション実行
        $validator = Validator::make($request->all(), array_merge($rulesDate, $rulesTime));
    
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
    
        $validated = $validator->validated();
    
        // レコードの取得
        $requestRecord = LeaveRequest::find($validated['id']);
    
        if (!$requestRecord) {
            return response()->json(['error' => 'Leave request not found'], 404);
        }
    
        // `is_day` の判定
        $isDay = isset($validated['leave_start_date']) && isset($validated['leave_end_date']) 
                    && empty($validated['leave_start_time']) && empty($validated['leave_end_time']);
    
        if ($isDay) {
            // 1日休暇（時間なし）
            $requestRecord->leave_start_at = date('Y-m-d 00:00:00', strtotime($validated['leave_start_date']));
            $requestRecord->leave_end_at = date('Y-m-d 23:59:59', strtotime($validated['leave_end_date']));
        } else {
            // 時間休暇（時間あり）
            $requestRecord->leave_start_at = $validated['leave_date'] . ' ' . $validated['leave_start_time'] . ':00';
            $requestRecord->leave_end_at = $validated['leave_date'] . ' ' . $validated['leave_end_time'] . ':00';
        }
    
        // その他のフィールドを更新
        $requestRecord->note = $validated['note'] ?? null;
        $requestRecord->save();
    
        return response()->json(['success' => true]);
    }

    public function updateInfo(Request $request)
    {
        $loginUser = Auth::user();
        $canManageLeaveInfo = $loginUser
            && (int) ($loginUser->user_type ?? 1) === 0
            && (int) ($loginUser->auth_labor ?? 0) === 1
            && SystemSetting::leaveInfoEditEnabled();

        if (!$canManageLeaveInfo) {
            return response()->json(['message' => '権限がありません。'], 403);
        }

        $validator = Validator::make($request->all(), [
            'user_id' => 'required|integer|exists:users,id',
            'base_date' => 'required|date',
            'field' => 'required|in:base_date,added_leaves,carried_leaves,total_leaves',
            'value' => 'required',
            'added_leaves' => 'nullable|integer|min:0|max:127',
            'carried_leaves' => 'nullable|integer|min:0|max:127',
            'total_leaves' => 'nullable|integer|min:0|max:127',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $field = $request->input('field');
        $valueValidator = Validator::make(
            ['value' => $request->input('value')],
            ['value' => $field === 'base_date' ? 'required|date' : 'required|integer|min:0|max:127']
        );

        if ($valueValidator->fails()) {
            return response()->json(['errors' => $valueValidator->errors()], 422);
        }

        $userId = (int) $request->input('user_id');
        $baseDate = Carbon::parse($request->input('base_date'))->toDateString();

        $leaveInfo = LeaveInfo::where('user_id', $userId)
            ->whereDate('base_date', $baseDate)
            ->first();

        if (!$leaveInfo) {
            $leaveInfo = new LeaveInfo();
            $leaveInfo->user_id = $userId;
            $leaveInfo->base_date = $baseDate;
            $leaveInfo->added_leaves = (int) ($request->input('added_leaves') ?? 0);
            $leaveInfo->carried_leaves = (int) ($request->input('carried_leaves') ?? 0);
            $leaveInfo->total_leaves = (int) ($request->input('total_leaves') ?? ($leaveInfo->added_leaves + $leaveInfo->carried_leaves));
        }

        if ($field === 'base_date') {
            $leaveInfo->base_date = Carbon::parse($request->input('value'))->toDateString();
        } else {
            $leaveInfo->{$field} = (int) $request->input('value');

            if (in_array($field, ['added_leaves', 'carried_leaves'], true)) {
                $leaveInfo->total_leaves = (int) ($leaveInfo->added_leaves ?? 0)
                    + (int) ($leaveInfo->carried_leaves ?? 0);
            }
        }

        if ($leaveInfo->total_leaves === null) {
            $leaveInfo->total_leaves = (int) ($leaveInfo->added_leaves ?? 0)
                + (int) ($leaveInfo->carried_leaves ?? 0);
        }

        $leaveInfo->save();

        return response()->json([
            'success' => true,
            'base_date' => Carbon::parse($leaveInfo->base_date)->toDateString(),
            'base_date_display' => Carbon::parse($leaveInfo->base_date)->format('Y/m/d'),
            'added_leaves' => (int) ($leaveInfo->added_leaves ?? 0),
            'carried_leaves' => (int) ($leaveInfo->carried_leaves ?? 0),
            'total_leaves' => (int) ($leaveInfo->total_leaves ?? 0),
        ]);
    }

    
    
    public function registration(Request $request)
    {

        $messages = [
            'leave_type_id.required' => '休暇の種類を選択してください。',
            'leave_type_id.exists' => '指定された休暇の種類が存在しません。',

        ];
        
        $validator = Validator::make($request->all(), [

            'leave_type_id' => 'required|exists:leave_types,id',
        ], $messages);
        
        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)   // ← バリデーションエラーをセッションにフラッシュ
                ->withInput();
        }

        $loginUserId = Auth::id();

        // 初期化
        $startDate = null;
        $endDate = null;

        // ユーザーの入社日を取得
        $hireDate = User::where('id', $request->user_id)->value('joining_date');
        $hireDate = Carbon::parse($hireDate);


        if ($hireDate->lt(Carbon::parse('2019-11-04'))) {
            $baseDate = Carbon::create(null, 8, 16); // 年は必要に応じて追加
        } else {
            // 入社日から6か月後
            $sixMonthsAfter = $hireDate->copy()->addMonths(6);

            // その日より前の最も近い16日を算出
            if ($sixMonthsAfter->day < 16) {
                $baseDate = $sixMonthsAfter->copy()->subMonth()->day(16);
            } else {
                $baseDate = $sixMonthsAfter->copy()->day(16);
            }
        }
        if ($baseDate->gt(Carbon::today())) {
            $baseDate->subYear();
        }
        // 日付処理
        if ($request->day === 'day') {
            $startDate = Carbon::parse($request->leave_date_day)->startOfDay();
            $endDate = $startDate->copy()->setTime(23, 59, 59);
        } elseif ($request->day === 'range') {
            $dateRange = explode(' から ', $request->leave_range_day);
            $startDate = Carbon::parse(trim($dateRange[0]))->startOfDay();
            $endDate = Carbon::parse(trim($dateRange[1]))->endOfDay();
        }

        if ($request->leave_date_hour) {
            $leaveDateHour = Carbon::createFromFormat('Y-m-d', $request->leave_date_hour);
            $startDate = Carbon::parse($leaveDateHour->format('Y-m-d') . ' ' . $request->leave_start);
            $endDate = Carbon::parse($leaveDateHour->format('Y-m-d') . ' ' . $request->leave_end);
        }

        if (!$startDate || !$endDate) {
            return redirect()->back()->with('error', '休暇申請に必要な日付情報が不足しています。')->withInput();
        }


        
        $base = $baseDate->copy(); // ← ループ用の基準日

        while (!($startDate->between($base, $base->copy()->addYear()->subDay()) ||
                $endDate->between($base, $base->copy()->addYear()->subDay()))) {

            $baseEndDate = $base->copy()->addYear()->subDay()->endOfDay();

            if ($startDate->gt($baseEndDate)) {
                $base->addYear();
            } elseif ($endDate->lt($base)) {
                $base->subYear();
            } else {
                break; // 万一念のため
            }
        }
        // ↓ ループのあとにこれを追加
        $baseDate = $base->copy();


        // 休暇申請の検証範囲（基準日から1年間）
        $baseEndDate = $baseDate->copy()->addYear()->subDay()->endOfDay();

        $user = User::find($request->user_id);
        if (!$user) {
            return redirect()->back()->with('error', 'ユーザーが見つかりません。')->withInput();
        }

        $workingHourInHours = $this->workingHourInHoursForUser($user);
        $registrationLeaveSummary = $this->buildLeaveUsageSummary($user, (int) $baseDate->year);

        Log::debug("最終決定された期間: {$baseDate} ～ {$baseEndDate}");


        // **申請する日が属する年度の基準日を決定**
        $year = ($startDate->month >= 9 && $startDate->day >= 16) ? $startDate->year : $startDate->year - 1;

        // **年間のtotal_leavesを取得**
        $leaveInfo = LeaveInfo::where('user_id', $request->user_id)
            ->whereDate('base_date', $baseDate->format('Y-m-d'))
            ->first();

        if ($leaveInfo) {
            $addedLeaves = $leaveInfo->added_leaves ?? 0;
            $totalLeaves = $addedLeaves;
            \Log::info("LeaveInfo から added_leaves を取得: " . $leaveInfo->added_leaves);
        } else {
            // **total_leavesがデータベースにない場合、先ほどのロジックを使って計算**
            $yearsWorked = $hireDate->floatDiffInYears($baseDate);
            if (
                $hireDate->lt(Carbon::parse('2019-11-04')) &&
                ($hireDate->month >= 7 && $hireDate->month <= 12)
            ) {
                $yearsWorked += 1;
            }
            $addedLeaves = match (true) {
                $yearsWorked < 0.42 => 0,
                $yearsWorked < 1 => 10,
                $yearsWorked < 2 => 11,
                $yearsWorked < 3 => 12,
                $yearsWorked < 4 => 14,
                $yearsWorked < 5 => 16,
                $yearsWorked < 6 => 18,
                default => 20,
            };

            $totalLeaves = $addedLeaves;

            // \Log::info("LeaveInfo データが存在しないため total_leaves を計算");
            // \Log::info("経過年数: " . $yearsWorked);
            // \Log::info("算出された total_leaves: " . $totalLeaves);
        }
        // \Log::info("基準日: {$baseDate} ～ {$baseEndDate}");

        // **期間内の一日有給の取得数をカウント**
        $totalDayLeavesUsed = 0; // 初期化

        $leaveRequests = LeaveRequest::where('user_id', $request->user_id)
        ->where(function ($query) use ($baseDate, $baseEndDate) {
            $query->whereBetween('leave_start_at', [$baseDate, $baseEndDate])
                    ->orWhereBetween('leave_end_at', [$baseDate, $baseEndDate])
                    ->orWhere(function ($query2) use ($baseDate, $baseEndDate) {
                        $query2->where('leave_start_at', '<', $baseDate)
                                ->where('leave_end_at', '>', $baseEndDate);
                    });
        })
            ->whereHas('leave_Type', function ($query) {
                $query->where('is_day', 1)->where('is_paid', 1);
            })
            ->where('state', 1)
            ->whereNull('deleted_at')
            ->get();

            if ($leaveRequests->isNotEmpty()) {
                // \Log::info("=== 対象となった有給申請一覧 ===");
            
                // ① すべてのカウント対象日を入れる配列を用意
                $allDates = [];
            
                foreach ($leaveRequests as $leave) {
                    $leaveStart = Carbon::parse($leave->leave_start_at)->startOfDay();
                    $leaveEnd   = Carbon::parse($leave->leave_end_at)->startOfDay();
            
                    // 基準期間との重複範囲
                    $overlapStart = $leaveStart->greaterThan($baseDate) ? $leaveStart : $baseDate;
                    $overlapEnd   = $leaveEnd->lessThan($baseEndDate)   ? $leaveEnd   : $baseEndDate;
            
                    if ($overlapStart->lte($overlapEnd)) {
                        // ② 重複部分の各日付を allDates に追加
                        $period = new \DatePeriod(
                            $overlapStart,
                            new \DateInterval('P1D'),
                            $overlapEnd->copy()->addDay()
                        );
                        foreach ($period as $date) {
                            $allDates[] = $date->format('Y-m-d');
                            // \Log::info("ID: {$leave->id} のカウント対象日 → " . $date->format('Y-m-d'));
                        }
                    } else {
                        \Log::info("ID: {$leave->id} は基準期間と重複なし");
                    }
                }
            
                // ③ 重複を排除して日数を数える
                $uniqueDates = array_unique($allDates);
                $totalDayLeavesUsed = count($uniqueDates);
            
                // \Log::info("=== 重複排除後の一日有給日数: {$totalDayLeavesUsed} ===");
                // \Log::info("=== カウントされたユニーク日付一覧 ===");
                // foreach ($uniqueDates as $d) {
                //     \Log::info(" - {$d}");
                // }
            }

            // 時間有給の一日有給換算データベースより
            $user = User::find($request->user_id);
            $workingHourSeconds = strtotime($user->working_hour) - strtotime('00:00:00'); // 秒で取得
            $workingHourInHours = $workingHourSeconds / 3600; // 時間に変換（例：6時間）

        // **期間内の時間有給の合計を取得（$workingHourInHours時間で1日換算）**
        $workingHourInHours = $this->workingHourInHoursForUser($user);

        $totalHoursUsed = LeaveRequest::where('user_id', $request->user_id)
            ->whereBetween('leave_start_at', [$baseDate, $baseEndDate])
            ->whereHas('leave_Type', function ($query) {
                $query->where('is_day', 0)->where('is_paid', 1);
            })
            ->where('state', 1)
            ->whereNull('deleted_at')
            ->get()
            ->sum(function ($leave) {
                $start = Carbon::parse($leave->leave_start_at);
                $end = Carbon::parse($leave->leave_end_at);
                $hours = $start->diffInHours($end);

                // **12:00～13:00が範囲内なら1時間引く**
                if ($start->lt(Carbon::parse($start->format('Y-m-d') . ' 13:00')) && 
                    $end->gt(Carbon::parse($end->format('Y-m-d') . ' 12:00'))) {
                    $hours -= 1;
                }

                return max(0, $hours);
            });
            // \Log::info("休暇を取得するユーザー " . $request->user_id);
            // \Log::info("取得済みごうけい: " . $totalDayLeavesUsed);

            // 前年度の基準日
            $prevBaseDate = $baseDate->copy()->subYear();
            $prevBaseEndDate = $baseEndDate->copy()->subYear();

            // 前年度に付与された有給日数（採用年数で再計算）
            $prevYearsWorked = $hireDate->diffInYears($prevBaseDate);
            if (
                $hireDate->lt(Carbon::parse('2019-11-04')) &&
                ($hireDate->month >= 7 && $hireDate->month <= 12)
            ) {
                $prevYearsWorked += 1;
            }
            $prevAddedLeaves = match (true) {
                $prevYearsWorked < 0.42 => 0,
                $prevYearsWorked < 1 => 10,
                $prevYearsWorked < 2 => 11,
                $prevYearsWorked < 3 => 12,
                $prevYearsWorked < 4 => 14,
                $prevYearsWorked < 5 => 16,
                $prevYearsWorked < 6 => 18,
                default => 20,
            };

            // 前年度の取得済み日数（時間有給含む）
            $prevLeaveRequests = LeaveRequest::where('user_id', $request->user_id)
                ->where(function ($query) use ($prevBaseDate, $prevBaseEndDate) {
                    $query->whereBetween('leave_start_at', [$prevBaseDate, $prevBaseEndDate])
                        ->orWhereBetween('leave_end_at', [$prevBaseDate, $prevBaseEndDate])
                        ->orWhere(function ($query2) use ($prevBaseDate, $prevBaseEndDate) {
                            $query2->where('leave_start_at', '<', $prevBaseDate)
                                    ->where('leave_end_at', '>', $prevBaseEndDate);
                        });
                })
                ->whereHas('leave_Type', function ($query) {
                    $query->where('is_paid', 1);
                })
                ->where('state', 1)
                ->whereNull('deleted_at')
                ->get();

            $prevDayUsed = 0;
            $prevHourUsed = 0;

            foreach ($prevLeaveRequests as $leave) {
                $leaveStart = Carbon::parse($leave->leave_start_at)->startOfDay();
                $leaveEnd = Carbon::parse($leave->leave_end_at)->startOfDay();

                $overlapStart = $leaveStart->greaterThan($prevBaseDate) ? $leaveStart : $prevBaseDate;
                $overlapEnd = $leaveEnd->lessThan($prevBaseEndDate) ? $leaveEnd : $prevBaseEndDate;

                if ($overlapStart->lte($overlapEnd)) {
                    if ($leave->leave_Type->is_day) {
                        $days = $overlapStart->diffInDays($overlapEnd) + 1;
                        $prevDayUsed += $days;
                    } else {
                        $start = Carbon::parse($leave->leave_start_at);
                        $end = Carbon::parse($leave->leave_end_at);
                        $hours = $start->diffInHours($end);
                        if ($start->lt(Carbon::parse($start->format('Y-m-d') . ' 13:00')) && 
                            $end->gt(Carbon::parse($end->format('Y-m-d') . ' 12:00'))) {
                            $hours -= 1;
                        }
                        $prevHourUsed += max(0, $hours);
                    }
                }
            }

            // 時間有給を日数に変換
            $prevHourUsedAsDay = ceil($prevHourUsed / $workingHourInHours);


            // 前年度の消化数合計
            $totalPrevUsed = $prevDayUsed + $prevHourUsedAsDay;

            $prevLeaveInfo = LeaveInfo::where('user_id', $request->user_id)
                ->whereDate('base_date', $prevBaseDate->format('Y-m-d'))
                ->first();
            $prevStartCarriedLeaves = $prevLeaveInfo->carried_leaves ?? 0;

            $prevLeaveInfo = LeaveInfo::where('user_id', $request->user_id)
                ->whereDate('base_date', $prevBaseDate->format('Y-m-d'))
                ->first();
            $prevStartCarriedLeaves = $prevLeaveInfo->carried_leaves ?? 0;

            // DBに旧方式の繰越が残っていても、基準日まで年ごとに再計算する。
            $leaveBalance = LeaveBalanceCalculator::totalLeavesForBaseDate(
                (int) $request->user_id,
                $baseDate,
                $hireDate,
                $workingHourInHours,
                [1]
            );
            $addedLeaves = $leaveBalance['added_leaves'];
            $prevCarriedLeaves = $leaveBalance['carried_leaves'];
            $totalLeaves = $leaveBalance['total_leaves'];

            // ログ出力
            \Log::info("===== 前年度繰越の計算 =====");
            \Log::info("前年度の期間: {$prevBaseDate} ～ {$prevBaseEndDate}");
            \Log::info("前年度の付与日数: {$prevAddedLeaves}");
            \Log::info("前年度の取得（日）: {$prevDayUsed}");
            \Log::info("前年度の取得（時間→日）: {$prevHourUsedAsDay}");
            \Log::info("前年度の使用合計: {$totalPrevUsed}");
            \Log::info("算出された繰越日数（最大20日）: {$prevCarriedLeaves}");
            \Log::info("======================================");


       // **LeaveTypeのチェック**
        if ($registrationLeaveSummary) {
            $addedLeaves = $registrationLeaveSummary->added_leaves;
            $prevCarriedLeaves = $registrationLeaveSummary->carried_leaves;
            $totalLeaves = $registrationLeaveSummary->total_leaves;
            $totalDayLeavesUsed = $registrationLeaveSummary->full_day_leaves_taken;
            $totalHoursUsed = $registrationLeaveSummary->hourly_leaves_taken;
        }

        $isPaidLeave = LeaveType::where('id', $request->leave_type_id)
        ->where('is_paid', 1)
        ->exists();


        $totalLeaves = $totalLeaves ?? (($leaveInfo->added_leaves ?? 0) + $prevCarriedLeaves);
        \Log::info("システム設定を反映した total_leaves: " . $totalLeaves);
        $totalLeaveDaysUsed = 0;

        // **有給申請のチェックが通る場合のみ処理を実行**
        if ($isPaidLeave) {
            // **最大取得可能な時間（時間単位）を計算**
            $remainingLeaveDays = $totalLeaves - $totalDayLeavesUsed;  // 残りの有給日数
            $remainingLeaveHours = $remainingLeaveDays * $workingHourInHours;  // 1日＝$workingHourInHours(8)時間換算

            $totalAdditionalDays = ceil($totalHoursUsed/ $workingHourInHours);
            $temporaryRemainingHours = $totalHoursUsed % $workingHourInHours;
            $remainingHours = $workingHourInHours - $temporaryRemainingHours;


            // もし remainingLeaveHours よりも多く時間を取得しているなら調整
            if ($totalAdditionalDays > $remainingLeaveDays) {
                $totalAdditionalDays = $remainingLeaveDays;
                $remainingHours = min($totalHoursUsed - ($totalAdditionalDays* $workingHourInHours), $remainingLeaveHours % $workingHourInHours);
            }

            // **最終的な取得可能な有給日数**
            $totalLeaveDaysUsed = $totalDayLeavesUsed + $totalAdditionalDays;
            // **ログで情報を表示**
            \Log::info("===== ユーザー {$request->user_id} の有給チェック =====");
            \Log::info("基準日: {$baseDate} ～ {$baseEndDate}");
            \Log::info("算出された total_leaves: " . $totalLeaves);
            \Log::info("取得済み一日有給数: " . $totalDayLeavesUsed);
            \Log::info('Leave Request IDs: ', $leaveRequests->pluck('id')->toArray());
            \Log::info("時間有給の合計時間: " . $totalHoursUsed);
            \Log::info("最大取得可能時間: " . $remainingLeaveHours);
            \Log::info("時間有給換算日数 (8時間換算): " . $totalAdditionalDays);
            \Log::info("残り時間有給 (8時間未満): " . $remainingHours);
            \Log::info("１日稼働時間: " . $workingHourInHours);
            \Log::info("総取得済み有給日数: " . $totalLeaveDaysUsed);
            \Log::info("======================================================");

            if ($remainingLeaveHours <= 0) {
                return redirect()->back()->with('error', '年間の日数を超えているため、申請できません。無給休暇を申請してください')->withInput();
            }
            
            // **年間の日数は超えているが、時間有給の余りがある場合は利用する**
            if ($totalLeaveDaysUsed >= $totalLeaves && $remainingHours <= 0) {
                return redirect()->back()->with('error', '残りの有給時間がなくなったため、申請できません。')->withInput();
            }

            // **余りがある場合、その時間のみ申請可能**
            if ($remainingHours > 0 && $totalLeaveDaysUsed < $totalLeaves) {
                \Log::info("残りの有給時間 (".$workingHourInHours."時間未満): " . $remainingHours . "時間のみ申請可能");
            }

            
        } 


        // **新規申請の取得日数（または時間）を計算**
        $requestedLeaveDays = 0;
        $requestedLeaveHours = 0;


        // **今回の申請が有給かどうかを判定**
        $isFullDayLeave = LeaveType::where('id', $request->leave_type_id)
            ->where('is_day', 1)   
            ->where('is_paid', 1)
            ->exists();

        // \Log::info("一日有給申請判定: " . ($isFullDayLeave ? "はい" : "いいえ"));

        if ($isFullDayLeave) {
            // \Log::info("一日有給休暇の申請日: " . $startDate->format('Y-m-d'));

            // **同じ日に既に一日有給の申請があるか確認**
            $existingLeave = LeaveRequest::where('user_id', $request->user_id)
            ->where(function ($query) use ($startDate, $endDate) {
                $query->where(function ($q) use ($startDate, $endDate) {
                    $q->where('leave_end_at', '>=', $startDate)
                    ->where('leave_start_at', '<=', $endDate);
                });
            })
            ->whereNull('deleted_at')
            ->first();

            if ($existingLeave) {
                // \Log::info("既に同じ日に一日有給の申請があります: " . $existingLeave->leave_start_at);
                return redirect()->back()->with('error', '既に同じ日に休暇の申請があります。')->withInput();
            } else {
                // \Log::info("同じ日に一日有給の申請はありません");
            }
            if ($totalLeaveDaysUsed >= $totalLeaves) {
                return redirect()->back()->with('error', '年間の日数を超えているため、有給休暇は申請できません。')->withInput();
            }
            if ($isFullDayLeave) {
                $startDate = $startDate->startOfDay();
                $endDate = $endDate->startOfDay();
                // 今回申請する日数を算出
                $requestedLeaveDays = $startDate->diffInDays($endDate) + 1;
            
                // 申請後の合計日数
                $afterRequestTotalLeaveDays = $totalLeaveDaysUsed + $requestedLeaveDays;
            
                // \Log::info("今回申請する一日有給日数: {$requestedLeaveDays}");
                // \Log::info("有給取得後の有給日数: {$afterRequestTotalLeaveDays}");
            
                if ($afterRequestTotalLeaveDays > $totalLeaves) {
                    return redirect()->back()
                        ->with('error', '年間の有給付与日数を超えるため、有給休暇は申請できません。')
                        ->withInput();
                }
            }
        } else {
            // **時間有給の場合は時間数を計算**
            $requestedLeaveHours = $startDate->diffInHours($endDate);
        
            // **12:00～13:00が範囲内なら1時間引く**
            if ($startDate->lt(Carbon::parse($startDate->format('Y-m-d') . ' 13:00')) && 
                $endDate->gt(Carbon::parse($endDate->format('Y-m-d') . ' 12:00'))) {
                $requestedLeaveHours -= 1;
            }
        
            $requestedLeaveHours = max(0, $requestedLeaveHours);
        }



        // \Log::info('基準日: ' . $baseDate->format('Y-m-d'));
        // \Log::info('基準日から1年後: ' . $baseEndDate->format('Y-m-d'));


                // **申請する日（$startDate）が属する年度の範囲を決定**
        $year = ($startDate->month >= 9 && $startDate->day >= 16) ? $startDate->year : $startDate->year - 1;
        $baseDate = Carbon::create($year, $baseDate->month, $baseDate->day);
        $baseEndDate = $baseDate->copy()->addYear()->subDay()->endOfDay();

        // **期間内の時間有給の合計を取得**
        $totalHoursUsed = LeaveRequest::where('user_id', $request->user_id)
            ->whereBetween('leave_start_at', [$baseDate, $baseEndDate]) 
            ->whereHas('leave_Type', function ($query) {
                $query->where('is_day', 0)->where('is_paid', 1);
            })
            ->where('state', 1)
            ->whereNull('deleted_at')
            ->get()
            ->sum(function ($leave) {
                $start = Carbon::parse($leave->leave_start_at);
                $end = Carbon::parse($leave->leave_end_at);
                $hours = $start->diffInHours($end);

                // **12:00～13:00が範囲内なら1時間引く**
                if ($start->lt(Carbon::parse($start->format('Y-m-d') . ' 13:00')) && 
                    $end->gt(Carbon::parse($end->format('Y-m-d') . ' 12:00'))) {
                    $hours -= 1;
                }

                return max(0, $hours);
            });

            // \Log::info("ユーザーID: " . $request->user_id);
            // \Log::info("基準日: " . $baseDate->format('Y-m-d'));
            // \Log::info("基準日から1年後: " . $baseEndDate->format('Y-m-d'));

        // **今回の申請が時間有給かどうかを判定**
        $totalHoursUsed = $registrationLeaveSummary
            ? $registrationLeaveSummary->hourly_leaves_taken
            : $totalHoursUsed;

        $isHourlyLeave = LeaveType::where('id', $request->leave_type_id)
            ->where('is_day', 0)
            ->where('is_paid', 1)
            ->exists();

        if ($isHourlyLeave) {
            $newLeaveHours = $startDate->diffInHours($endDate);

            // **12:00～13:00が範囲内なら1時間引く**
            if ($startDate->lt(Carbon::parse($startDate->format('Y-m-d') . ' 13:00')) && $endDate->gt(Carbon::parse($endDate->format('Y-m-d') . ' 12:00'))) {
                $newLeaveHours -= 1;
            }
            \Log::info("時間有給申請の開始時刻: " . $startDate->format('Y-m-d H:i'));
            \Log::info("時間有給申請の終了時刻: " . $endDate->format('Y-m-d H:i'));

            // 時間有給申請時にも一日有給が存在するかチェック
            $fullDayLeaveExists = LeaveRequest::where('user_id', $request->user_id)
                ->where(function ($query) use ($startDate, $endDate) {
                    $query->where(function ($q) use ($startDate, $endDate) {
                        $q->where('leave_end_at', '>=', $startDate)
                        ->where('leave_start_at', '<=', $endDate);
                    });
                })
                ->whereHas('leave_Type', function ($q) {
                    $q->where('is_day', 1); // 一日有給のみ対象
                })
                ->whereNull('deleted_at')
                ->exists();

            if ($fullDayLeaveExists) {
                return redirect()->back()->with('error', 'この日に既に一日有給の申請があるため、時間有給を申請できません。')->withInput();
            }


            // **年間の日数を超えている場合の時間有給制限**
            if ($totalLeaveDaysUsed >= $totalLeaves) {
                // 残り時間（$workingHourInHours時間未満）のみ申請可能
                if ($newLeaveHours > $remainingHours) {
                    return redirect()->back()->with('error', "年間の日数を超えているため、申請できるのは {$remainingHours} 時間までです。")->withInput();
                }
            }

            // **同じ時間帯に既に時間有給の申請があるか確認**
            $existingLeave = LeaveRequest::where('user_id', $request->user_id)
                ->where(function ($query) use ($startDate, $endDate) {
                    $query->where('leave_end_at', '>', $startDate)
                        ->where('leave_start_at', '<', $endDate);
                })
                ->whereNull('deleted_at')
                ->first();
            
            if ($existingLeave) {
                \Log::info("既に同じ時間帯に時間有給の申請があります: " . $existingLeave->leave_start_at . " - " . $existingLeave->leave_end_at);
                return redirect()->back()->with('error', '同じ時間帯に既に休暇の申請があります。')->withInput();
            } else {
                // \Log::info("同じ時間帯に時間有給の申請はありません");
            }

            // **1時間未満の時間有給は申請不可**
            if ($newLeaveHours < 1) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', '時間有給は1時間以上で申請してください。');
            }

            // ユーザー情報を取得
            $user = User::find($request->user_id);

            if (!$user) {
                return redirect()->back()->with('error', 'ユーザーが見つかりません。')->withInput();
            }

            // working_hour（例: 08:00:00）を CarbonInterval でパース
            $dailyWorkingHour = CarbonInterval::createFromFormat('H:i:s', $user->working_hour);

            // 分単位に変換
            $dailyWorkingMinutes = $dailyWorkingHour->totalMinutes;

            // 上限は「1日の労働時間 × 5日」
            $annualLimitMinutes = $dailyWorkingMinutes * 5;
            $annualLimitDays = $annualLimitMinutes /60;

            // 今回申請後の合計時間が上限を超えていたらエラー
            if (($totalHoursUsed + $newLeaveHours) > $annualLimitDays) {
                return redirect()->back()->with('error', '年間の時間有給の上限（' . $annualLimitDays . '時間）を超えるため申請できません。')->withInput();
            }
        }

        // leave_types テーブルから is_day を取得
        $leaveType = \DB::table('leave_types')->where('id', $request->leave_type_id)->first();

        if ($leaveType && $leaveType->is_day == 0) {
            $timecard = \DB::table('timecards')
                ->where('user_id', $request->user_id)
                ->whereDate('work_date', $startDate)
                ->first();

                $leavetimeTotal = Carbon::parse($startDate)->diffInMinutes(Carbon::parse($endDate));

            $leavePaidValue = $leaveType->is_paid == 1 ? 1 : 3;



            if ($timecard) {
                
            $workStart = Carbon::parse($timecard->start_at);
            $workEnd = Carbon::parse($timecard->end_at);
            $reportLeaveStart = Carbon::parse($startDate);
            $reportLeaveEnd = Carbon::parse($endDate);

            // 休憩時間
            $restStart = $timecard->rest_start_at ? Carbon::parse($timecard->rest_start_at) : null;
            $restEnd = $timecard->rest_end_at ? Carbon::parse($timecard->rest_end_at) : null;

            $leavetime1Start = $timecard->leave1_start_at;
            $leavetime1End = $timecard->leave1_end_at;
            $leavetime2Start = $timecard->leave2_start_at;
            $leavetime2End = $timecard->leave2_end_at;

            // 勤務時間と有休の重なりを計算
            $overlapStart = $reportLeaveStart->greaterThan($workStart) ? $reportLeaveStart : $workStart;
            $overlapEnd = $reportLeaveEnd->lessThan($workEnd) ? $reportLeaveEnd : $workEnd;
            $overlapMinutes = $overlapEnd->gt($overlapStart) ? $overlapStart->diffInMinutes($overlapEnd) : 0;

            // 有休と休憩の重なりを計算（重なっていれば減らす）
            $restOverlapMinutes = 0;
            if ($restStart && $restEnd) {
                $restOverlapStart = $overlapStart->greaterThan($restStart) ? $overlapStart : $restStart;
                $restOverlapEnd = $overlapEnd->lessThan($restEnd) ? $overlapEnd : $restEnd;
                $restOverlapMinutes = $restOverlapEnd->gt($restOverlapStart) ? $restOverlapStart->diffInMinutes($restOverlapEnd) : 0;
            }

            // 実際に差し引くべき時間（休憩を除く）
            $actualOverlapMinutes = max(0, $overlapMinutes - $restOverlapMinutes);

            // コアタイム（10:00〜16:00）
            $coreStart = Carbon::parse($workStart->format('Y-m-d') . ' 10:00:00');
            $coreEnd = Carbon::parse($workStart->format('Y-m-d') . ' 16:00:00');

            $coreOverlapStart = $overlapStart->greaterThan($coreStart) ? $overlapStart : $coreStart;
            $coreOverlapEnd = $overlapEnd->lessThan($coreEnd) ? $overlapEnd : $coreEnd;

            $coreOverlapMinutes = $coreOverlapEnd->gt($coreOverlapStart)
                ? max(0, $coreOverlapStart->diffInMinutes($coreOverlapEnd) - $restOverlapMinutes)
                : 0;

            // フレックスタイムは残り
            $flexOverlapMinutes = $actualOverlapMinutes - $coreOverlapMinutes;

            // 更新値
            $newWorkingTime = max(0, $timecard->working_time - $actualOverlapMinutes);
            $newCoreTime = max(0, $timecard->core_time - $coreOverlapMinutes);
            $newFlexTime = max(0, $timecard->flex_time - $flexOverlapMinutes);


                if (!$leavetime1Start && !$leavetime1End) {
                    \DB::table('timecards')
                        ->where('id', $timecard->id)
                        ->update([
                            'leave1_start_at' => $startDate,
                            'leave1_end_at' => $endDate,
                            'leave1_time' => $leavetimeTotal,
                            'leave1_paid' => $leavePaidValue,
                            'working_time' => $newWorkingTime,
                            'core_time' => $newCoreTime,
                            'flex_time' => $newFlexTime,
                            'updated_at' => now(),
                        ]);
                } elseif (!$leavetime2Start && !$leavetime2End) {
                    \DB::table('timecards')
                        ->where('id', $timecard->id)
                        ->update([
                            'leave2_start_at' => $startDate,
                            'leave2_end_at' => $endDate,
                            'leave2_time' => $leavetimeTotal,
                            'leave2_paid' => $leavePaidValue,
                            'working_time' => $newWorkingTime,
                            'core_time' => $newCoreTime,
                            'flex_time' => $newFlexTime,
                            'updated_at' => now(),
                        ]);
                } else {
                    return redirect()->back()
                        ->with('error', '休暇の登録ができませんでした。既に同じ日に2件の休暇記録があります。')->withInput();
                }
            }
        }
        // \Log::info("======================================================");

        if($isFullDayLeave){
            $endDate = $endDate->copy()->setTime(23, 59, 59);
        }
        // 休暇申請の保存
        $leaveRequest = new LeaveRequest();
        $leaveRequest->user_id = $request->user_id;
        $leaveRequest->leave_type_id = $request->leave_type_id;
        $leaveRequest->leave_start_at = $startDate;
        $leaveRequest->leave_end_at = $endDate;
        $leaveRequest->note = '【管理者直接登録】' . $request->note;
        $leaveRequest->state = 1;
        $leaveRequest->confirmed1_by = $loginUserId;
        $leaveRequest->confirmed1_at = now();
        $leaveRequest->confirmed2_by = $loginUserId;
        $leaveRequest->confirmed2_at = now();
        $leaveRequest->save();

        return redirect()->route('labor.leave',  [ 'active_tab' => 'person','user_id' => $request->user_id])->with('success', '休暇登録が完了しました');
    }

    private function buildEmployeeLeaveInfo(User $user, int $displayYear): ?object
    {
        if (!$user->joining_date) {
            return null;
        }

        $hireDate = Carbon::parse($user->joining_date);
        $baseDateTemplate = $this->resolveEmployeeBaseDateTemplate($hireDate);
        $currentYear = Carbon::now()->year;
        $startYear = min($currentYear - 3, $displayYear);
        $endYear = max($currentYear + 3, $displayYear);
        $workingHour = $user->working_hour
            ? Carbon::parse($user->working_hour)->hour
            : 8;
        $workingHour = max(1, $workingHour);
        $leaveConsumptionOrder = SystemSetting::leaveConsumptionOrder();

        $leavePersonInfos = LeaveInfo::whereBetween('base_date', [
            Carbon::create($startYear, 1, 1)->startOfDay(),
            Carbon::create($endYear, 12, 31)->endOfDay(),
        ])
            ->where('user_id', $user->id)
            ->get();

        $leaveTypeData = DB::table('leave_types')
            ->where('is_paid', 1)
            ->pluck('is_day', 'id')
            ->toArray();

        $leaveRequests = LeaveRequest::where('user_id', $user->id)
            ->whereIn('leave_type_id', array_keys($leaveTypeData))
            ->where('state', 1)
            ->whereNull('deleted_at')
            ->get();

        $previousYearCarryOut = null;

        for ($year = $startYear; $year <= $endYear; $year++) {
            $baseDateForYear = Carbon::create($year, $baseDateTemplate->month, $baseDateTemplate->day, 0, 0, 0);
            $endDate = Carbon::create($year + 1, $baseDateTemplate->month, 15, 23, 59, 59);
            $yearlyLeaves = collect();
            $hourlyLeaveGroups = collect();
            $totalLeaveHours = 0;
            $hourlyLeavesTotal = 0;

            foreach ($leaveRequests as $request) {
                $start = Carbon::parse($request->leave_start_at);
                $end = Carbon::parse($request->leave_end_at);

                if ($start->lessThan($baseDateForYear) && $end->greaterThan($endDate)) {
                    $start = $baseDateForYear;
                    $end = $endDate;
                } elseif ($start->lessThan($baseDateForYear)) {
                    $start = $baseDateForYear;
                } elseif ($end->greaterThan($endDate)) {
                    $end = $endDate;
                }

                if (($leaveTypeData[$request->leave_type_id] ?? null) == 1) {
                    $currentDate = $start->copy();

                    while ($currentDate <= $end) {
                        $yearlyLeaves->push($currentDate->format('Y/m/d'));
                        $currentDate->addDay();
                    }

                    continue;
                }

                $hours = $start->diffInHours($end);

                if ($start->hour <= 12 && $end->hour > 12) {
                    $hours = max(0, $hours - 1);
                }

                $hourlyLeavesTotal += $hours;

                for ($i = 0; $i < $hours; $i++) {
                    $totalLeaveHours++;
                    $groupIndex = intdiv($totalLeaveHours - 1, $workingHour);
                    $groupName = chr(65 + $groupIndex);

                    if (!$hourlyLeaveGroups->has($groupName)) {
                        $hourlyLeaveGroups[$groupName] = $start->format('Y/m/d');
                    }
                }
            }

            $dailyLeaveDates = $yearlyLeaves->unique()->sort()->values();
            $consumedLeavesUntilCutoff = $this->countLeaveTokensUntilAddedFirstCutoff($dailyLeaveDates, $hourlyLeaveGroups);
            $yearlyLeaves = $dailyLeaveDates->toArray();

            foreach ($hourlyLeaveGroups as $groupName => $date) {
                $yearlyLeaves[] = "時間有給 {$groupName}";
            }

            $leaveInfo = $leavePersonInfos->firstWhere('base_date', $baseDateForYear->format('Y-m-d'))
                ?? $leavePersonInfos->first(function ($info) use ($year) {
                    return $info->base_date && Carbon::parse($info->base_date)->year === (int) $year;
                });
            $addedLeaves = $leaveInfo
                ? (int) ($leaveInfo->added_leaves ?? 0)
                : LeaveBalanceCalculator::addedLeavesForBaseDate($hireDate, $baseDateForYear);

            if ($leaveInfo && $leaveInfo->carried_leaves !== null) {
                $carriedLeaves = (int) $leaveInfo->carried_leaves;
            } else {
                $carriedLeaves = (int) ($previousYearCarryOut ?? 0);
            }

            $totalLeaves = $leaveInfo && $leaveInfo->total_leaves !== null
                ? (int) $leaveInfo->total_leaves
                : $carriedLeaves + $addedLeaves;
            $totalConsumedLeaves = count($yearlyLeaves);
            $remainingLeaveDays = max(0, $totalLeaves - $totalConsumedLeaves);
            $consumptionBaseDate = $leaveInfo && $leaveInfo->base_date
                ? Carbon::parse($leaveInfo->base_date)
                : $baseDateForYear;
            $effectiveLeaveConsumptionOrder = $this->leaveConsumptionOrderForBaseDate($consumptionBaseDate, $leaveConsumptionOrder);

            $previousYearCarryOut = $this->carriedLeavesAfterDatedConsumption(
                $addedLeaves,
                $totalConsumedLeaves,
                $consumedLeavesUntilCutoff,
                $carriedLeaves,
                $leaveConsumptionOrder,
                20
            );

            if ($year === $displayYear) {
                return (object) [
                    'user' => $user,
                    'base_date' => $leaveInfo && $leaveInfo->base_date
                        ? Carbon::parse($leaveInfo->base_date)
                        : $baseDateForYear,
                    'carried_leaves' => $carriedLeaves,
                    'added_leaves' => $addedLeaves,
                    'total_leaves' => $totalLeaves,
                    'daily_leaves_taken' => $totalConsumedLeaves,
                    'hourly_leaves_taken' => $hourlyLeavesTotal,
                    'total_token' => $totalConsumedLeaves,
                    'remaining_leave_days' => $remainingLeaveDays,
                ];
            }
        }

        return null;
    }

    private function buildLeaveUsageSummary(User $user, int $displayYear): ?object
    {
        if (!$user->joining_date) {
            return null;
        }

        $hireDate = Carbon::parse($user->joining_date);
        $baseDateTemplate = $this->resolveEmployeeBaseDateTemplate($hireDate);
        $currentYear = Carbon::now()->year;
        $startYear = min($currentYear - 3, $displayYear);
        $endYear = max($currentYear + 3, $displayYear);
        $workingHour = $user->working_hour
            ? Carbon::parse($user->working_hour)->hour
            : 8;
        $workingHour = max(1, $workingHour);
        $leaveConsumptionOrder = SystemSetting::leaveConsumptionOrder();

        $leavePersonInfos = LeaveInfo::whereBetween('base_date', [
            Carbon::create($startYear, 1, 1)->startOfDay(),
            Carbon::create($endYear, 12, 31)->endOfDay(),
        ])
            ->where('user_id', $user->id)
            ->get();

        $leaveTypeData = DB::table('leave_types')
            ->where('is_paid', 1)
            ->pluck('is_day', 'id')
            ->toArray();

        $leaveRequests = LeaveRequest::where('user_id', $user->id)
            ->whereIn('leave_type_id', array_keys($leaveTypeData))
            ->where('state', 1)
            ->whereNull('deleted_at')
            ->get();

        $previousYearCarryOut = null;

        for ($year = $startYear; $year <= $endYear; $year++) {
            $baseDate = Carbon::create($year, $baseDateTemplate->month, $baseDateTemplate->day, 0, 0, 0);
            $baseEndDate = Carbon::create($year + 1, $baseDateTemplate->month, 15, 23, 59, 59);
            $yearlyLeaves = collect();
            $hourlyLeaveGroups = collect();
            $totalLeaveHours = 0;
            $hourlyLeavesTaken = 0;

            foreach ($leaveRequests as $request) {
                $start = Carbon::parse($request->leave_start_at);
                $end = Carbon::parse($request->leave_end_at);

                if ($start->lessThan($baseDate) && $end->greaterThan($baseEndDate)) {
                    $start = $baseDate;
                    $end = $baseEndDate;
                } elseif ($start->lessThan($baseDate)) {
                    $start = $baseDate;
                } elseif ($end->greaterThan($baseEndDate)) {
                    $end = $baseEndDate;
                }

                if (($leaveTypeData[$request->leave_type_id] ?? null) == 1) {
                    $currentDate = $start->copy();

                    while ($currentDate <= $end) {
                        $yearlyLeaves->push($currentDate->format('Y/m/d'));
                        $currentDate->addDay();
                    }

                    continue;
                }

                $hours = $start->diffInHours($end);

                if ($start->hour <= 12 && $end->hour > 12) {
                    $hours = max(0, $hours - 1);
                }

                $hourlyLeavesTaken += $hours;

                for ($i = 0; $i < $hours; $i++) {
                    $totalLeaveHours++;
                    $groupIndex = intdiv($totalLeaveHours - 1, $workingHour);
                    $groupName = chr(65 + $groupIndex);

                    if (!$hourlyLeaveGroups->has($groupName)) {
                        $hourlyLeaveGroups[$groupName] = $start->format('Y/m/d');
                    }
                }
            }

            $dailyLeaveDates = $yearlyLeaves->unique()->sort()->values();
            $consumedLeavesUntilCutoff = $this->countLeaveTokensUntilAddedFirstCutoff($dailyLeaveDates, $hourlyLeaveGroups);
            $fullDayLeavesTaken = $dailyLeaveDates->count();
            $hourlyLeaveEquivalentDays = $hourlyLeaveGroups->count();
            $totalConsumedLeaves = $fullDayLeavesTaken + $hourlyLeaveEquivalentDays;

            $leaveInfo = $leavePersonInfos->firstWhere('base_date', $baseDate->format('Y-m-d'))
                ?? $leavePersonInfos->first(function ($info) use ($year) {
                    return $info->base_date && Carbon::parse($info->base_date)->year === (int) $year;
                });
            $addedLeaves = $leaveInfo
                ? (int) ($leaveInfo->added_leaves ?? 0)
                : LeaveBalanceCalculator::addedLeavesForBaseDate($hireDate, $baseDate);

            if ($leaveInfo && $leaveInfo->carried_leaves !== null) {
                $carriedLeaves = (int) $leaveInfo->carried_leaves;
            } else {
                $carriedLeaves = (int) ($previousYearCarryOut ?? 0);
            }

            $totalLeaves = $leaveInfo && $leaveInfo->total_leaves !== null
                ? (int) $leaveInfo->total_leaves
                : $carriedLeaves + $addedLeaves;
            $remainingLeaveDays = max(0, $totalLeaves - $totalConsumedLeaves);
            $consumptionBaseDate = $leaveInfo && $leaveInfo->base_date
                ? Carbon::parse($leaveInfo->base_date)
                : $baseDate;
            $effectiveLeaveConsumptionOrder = $this->leaveConsumptionOrderForBaseDate($consumptionBaseDate, $leaveConsumptionOrder);

            $previousYearCarryOut = $this->carriedLeavesAfterDatedConsumption(
                $addedLeaves,
                $totalConsumedLeaves,
                $consumedLeavesUntilCutoff,
                $carriedLeaves,
                $leaveConsumptionOrder,
                20
            );

            if ($year !== $displayYear) {
                continue;
            }

            return (object) [
                'user' => $user,
                'base_date' => $leaveInfo && $leaveInfo->base_date
                    ? Carbon::parse($leaveInfo->base_date)
                    : $baseDate,
                'base_end_date' => $baseEndDate,
                'carried_leaves' => $carriedLeaves,
                'added_leaves' => $addedLeaves,
                'total_leaves' => $totalLeaves,
                'full_day_leaves_taken' => $fullDayLeavesTaken,
                'hourly_leaves_taken' => $hourlyLeavesTaken,
                'hourly_leave_equivalent_days' => $hourlyLeaveEquivalentDays,
                'total_consumed_leaves' => $totalConsumedLeaves,
                'remaining_leave_days' => $remainingLeaveDays,
            ];
        }

        return null;
    }

    private function resolveEmployeeBaseDateForYear(Carbon $hireDate, int $displayYear): Carbon
    {
        $baseDateTemplate = $this->resolveEmployeeBaseDateTemplate($hireDate);

        return Carbon::create($displayYear, $baseDateTemplate->month, $baseDateTemplate->day, 0, 0, 0);
    }

    private function leaveConsumptionOrderForBaseDate(Carbon $baseDate, string $defaultOrder): string
    {
        return $baseDate->copy()->startOfDay()->lte(Carbon::parse(self::ADDED_FIRST_LEAVE_CUTOFF_DATE)->startOfDay())
            ? SystemSetting::ORDER_ADDED_FIRST
            : $defaultOrder;
    }

    private function countLeaveTokensUntilAddedFirstCutoff(iterable $dailyLeaveDates, iterable $hourlyLeaveGroups): int
    {
        $cutoffDate = Carbon::parse(self::ADDED_FIRST_LEAVE_CUTOFF_DATE)->startOfDay();
        $count = 0;

        foreach ($dailyLeaveDates as $date) {
            if (Carbon::parse(str_replace('/', '-', $date))->startOfDay()->lte($cutoffDate)) {
                $count++;
            }
        }

        foreach ($hourlyLeaveGroups as $date) {
            if (Carbon::parse(str_replace('/', '-', $date))->startOfDay()->lte($cutoffDate)) {
                $count++;
            }
        }

        return $count;
    }

    private function carriedLeavesAfterDatedConsumption(
        int|float|null $addedLeaves,
        int|float|null $usedLeaves,
        int|float|null $usedLeavesUntilCutoff,
        int|float|null $carriedLeaves,
        string $defaultOrder,
        ?int $maxCarry = null
    ): int {
        $remainingAddedLeaves = (int) ($addedLeaves ?? 0);
        $remainingCarriedLeaves = (int) ($carriedLeaves ?? 0);
        $usedLeaves = max(0, (int) ($usedLeaves ?? 0));
        $usedLeavesUntilCutoff = min($usedLeaves, max(0, (int) ($usedLeavesUntilCutoff ?? 0)));

        $usedFromAddedBeforeCutoff = min($remainingAddedLeaves, $usedLeavesUntilCutoff);
        $remainingAddedLeaves -= $usedFromAddedBeforeCutoff;
        $remainingCarriedLeaves = max(0, $remainingCarriedLeaves - ($usedLeavesUntilCutoff - $usedFromAddedBeforeCutoff));

        $usedLeavesAfterCutoff = $usedLeaves - $usedLeavesUntilCutoff;
        if ($defaultOrder === SystemSetting::ORDER_CARRIED_FIRST) {
            $usedFromCarriedAfterCutoff = min($remainingCarriedLeaves, $usedLeavesAfterCutoff);
            $remainingCarriedLeaves -= $usedFromCarriedAfterCutoff;
            $remainingAddedLeaves = max(0, $remainingAddedLeaves - ($usedLeavesAfterCutoff - $usedFromCarriedAfterCutoff));
        } else {
            $usedFromAddedAfterCutoff = min($remainingAddedLeaves, $usedLeavesAfterCutoff);
            $remainingAddedLeaves -= $usedFromAddedAfterCutoff;
            $remainingCarriedLeaves = max(0, $remainingCarriedLeaves - ($usedLeavesAfterCutoff - $usedFromAddedAfterCutoff));
        }

        return $maxCarry === null ? $remainingAddedLeaves : min($remainingAddedLeaves, $maxCarry);
    }

    private function resolveEmployeeBaseDateTemplate(Carbon $hireDate): Carbon
    {
        if ($hireDate->lt(Carbon::create(2019, 11, 4))) {
            return Carbon::create($hireDate->year, 8, 16, 0, 0, 0);
        }

        $sixMonthsAfter = $hireDate->copy()->addMonths(6);

        if ($sixMonthsAfter->day < 16) {
            return $sixMonthsAfter->copy()->subMonth()->day(16)->startOfDay();
        }

        return $sixMonthsAfter->copy()->day(16)->startOfDay();
    }

    private function workingHourInHoursForUser(User $user): float
    {
        if (!$user->working_hour) {
            return 8.0;
        }

        $workingHourSeconds = strtotime($user->working_hour) - strtotime('00:00:00');

        return max(1, $workingHourSeconds / 3600);
    }

    private function paidLeaveHoursUsed(
        int $userId,
        Carbon $startDate,
        Carbon $endDate,
        ?array $states = null
    ): int {
        $leaveRequests = LeaveRequest::where('user_id', $userId)
            ->where(function ($query) use ($startDate, $endDate) {
                $query->whereBetween('leave_start_at', [$startDate, $endDate])
                    ->orWhereBetween('leave_end_at', [$startDate, $endDate])
                    ->orWhere(function ($query) use ($startDate, $endDate) {
                        $query->where('leave_start_at', '<', $startDate)
                            ->where('leave_end_at', '>', $endDate);
                    });
            })
            ->whereHas('leave_type', function ($query) {
                $query->where('is_day', 0)->where('is_paid', 1);
            })
            ->whereNull('deleted_at')
            ->when($states !== null, function ($query) use ($states) {
                $query->whereIn('state', $states);
            })
            ->get();

        $usedHours = 0;

        foreach ($leaveRequests as $leave) {
            $leaveStart = Carbon::parse($leave->leave_start_at);
            $leaveEnd = Carbon::parse($leave->leave_end_at);
            $overlapStart = $leaveStart->greaterThan($startDate) ? $leaveStart->copy() : $startDate->copy();
            $overlapEnd = $leaveEnd->lessThan($endDate) ? $leaveEnd->copy() : $endDate->copy();

            if ($overlapStart->gt($overlapEnd)) {
                continue;
            }

            $hours = floor($overlapStart->diffInMinutes($overlapEnd) / 60);
            $noonStart = Carbon::parse($overlapStart->format('Y-m-d') . ' 12:00:00');
            $noonEnd = Carbon::parse($overlapStart->format('Y-m-d') . ' 13:00:00');

            if ($overlapStart->lessThan($noonEnd) && $overlapEnd->greaterThan($noonStart)) {
                $hours = max(0, $hours - 1);
            }

            $usedHours += $hours;
        }

        return $usedHours;
    }

}
