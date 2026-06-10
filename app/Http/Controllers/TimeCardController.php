<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\User;
use App\Models\Workplace;
use App\Models\Daily;
use App\Models\Timecard;
use App\Models\Timestamp;
use App\Models\Department;
use App\Models\Position;
use App\Models\OvertimeRequest;
use App\Models\LeaveInfo;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\SystemSetting;
use App\Services\LeaveBalanceCalculator;
use Yasumi\Yasumi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use NunoMaduro\Collision\Adapters\Phpunit\State;
use Illuminate\Http\RedirectResponse;

use function Illuminate\Log\log;

class TimeCardController extends Controller
{
    public function index(Request $request)
    {
        // ユーザー一覧を取得
        $users = User::all();
        $loginUserId = Auth::id();
        $login_user = Auth::user();
        $selectedUserId = $request->get('user_id', $loginUserId); // デフォルトはログイン中のユーザー
        $selectedUser = User::find($selectedUserId) ?? User::find($loginUserId);
        $workplaces = Workplace::all();
        $departments = Department::all();
        $now = now();
        $today = Carbon::today();
        $holidays = Yasumi::create('Japan', $now->year);

         // 管理者または auth_labor = 1 のユーザー
        $isAdmin = ($login_user->user_type == 0 || $login_user->auth_labor == 1);

        // 日報承認（総務）と日報承認（上長）の権限を持つか確認
        $reportApprovalRoles = [5, 6]; // auth_type_id 5: 総務, 6: 上長
        $hasReportApproval = DB::table('auth_type_user')
            ->where('user_id', $login_user->id)
            ->whereIn('auth_type_id', $reportApprovalRoles)
            ->exists();

        // 管理者権限を持つかどうかの最終判定
        $hasAdminAccess = $isAdmin || $hasReportApproval;

         // フィルタ条件取得
        $workplaceId = $request->input('workplace_id');
        $departmentId = $request->input('department_id');
        // ユーザーのフィルタリング
        $users = User::query()
            // resignation_date または deleted_at が NULL もしくは 今日より未来の日付（=まだ在職中）だけ取得
            ->where(function ($query) use ($today) {
                $query->whereNull('resignation_date')
                    ->orWhere('resignation_date', '>', $today);
            })
            ->where('is_active', 1)
            ->whereNull('deleted_at'); // LaravelのSoftDeletes対応
            // 役職検索用
            // if ($workplaceId) {
            //     $users->where('workplace_id', $workplaceId);
            // }
            if ($departmentId) {
                $users->where('department_id', $departmentId);
            }
            // department_id = 3 のユーザーを最後尾にする
            $users=$users
            ->orderByRaw('CASE WHEN department_id = 3 THEN 1 ELSE 0 END')
            ->orderBy('id') // お好みで更に並び順追加（例: ID順）
            ->get();
        
        if (!$selectedUser) {
            return redirect()->route('labor.timecard')->withErrors('選択したユーザーが存在しません。');
        }
        
        
        // 1日から15日の場合は前月の1日を、そうでない場合は当月の1日をデフォルトに設定
        $defaultMonth = $now->day <= 15 ? $now->subMonth()->format('Y-m-01') : $now->format('Y-m-01');

        $selectedMonthStr = $request->input('month'); // 例: "2025年03月"
        $selectedMonth = $defaultMonth; // 月指定がない場合は、初期表示用の年月をそのまま使う
        if ($selectedMonthStr) {
            if (preg_match('/^\d{4}年\d{1,2}月$/', $selectedMonthStr)) {
                // 日本語の年月だけを Carbon で変換し、形式違いの入力で不要なERRORを出さない
                $selectedMonthCarbon = Carbon::createFromFormat('!Y年m月', $selectedMonthStr);

                // 1ヶ月前にして表示（必要ならformatも指定）
                $selectedMonth = $selectedMonthCarbon->subMonth()->format('Y年m月');

                Log::info("1か月前の月: {$selectedMonthCarbon}");
                Log::info("1か月前の月: {$selectedMonth}");
            } else {
                $selectedMonth = $selectedMonthStr;
            }
        }
        
        // 日本語形式 "YYYY年MM月" を "YYYY-MM-01" に変換
        if (preg_match('/^(\d{4})年(\d{1,2})月$/', $selectedMonth, $matches)) {
            $selectedMonth = sprintf('%04d-%02d-01', $matches[1], $matches[2]);
        }

        // 日付フォーマットが正しいか検証し、正規化
        try {
            $selectedMonth = Carbon::createFromFormat('Y-m-d', $selectedMonth)->startOfMonth()->format('Y-m-d');
        } catch (\Exception $e) {
            return redirect()->route('labor.timecard')->withErrors('無効な日付形式が指定されました。');
        }

        $selectedYear = Carbon::parse($selectedMonth)->year;

        // 日付部分が不足している場合、補完する
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedMonth)) {
            $selectedMonth .= '-01';
        }

        // フォーマットを変更してフロントエンド用に値を準備
        $selectedMonthForInput = Carbon::createFromFormat('Y-m-d', $selectedMonth)->format('Y-m');
        $selectedMonthInput = Carbon::createFromFormat('Y-m', $selectedMonthForInput)
            ->addMonth() // ← ここで1ヶ月加算
            ->format('Y年m月');




        $leaveRequests = DB::table('leave_requests')
            ->join('leave_types', 'leave_requests.leave_type_id', '=', 'leave_types.id')
            ->select(
                'leave_requests.*', 
                'leave_types.is_day', 
                'leave_types.is_paid', // is_paid を明示的に選択
                'leave_types.type as leave_type'
            )
            ->where('leave_requests.user_id', $selectedUserId?? $loginUserId) // ユーザーIDを反映
            ->where('state',1)
            ->whereNull('deleted_at')
            ->get();
        
        $formattedRequests = $leaveRequests->flatMap(function ($request) {
            if (!$request->leave_start_at || !$request->leave_end_at) {
                return []; // 必要なデータがない場合は空配列を返す
            }

            $leaveDetails = [];
            $startDate = Carbon::parse($request->leave_start_at);
            $endDate = Carbon::parse($request->leave_end_at);

            // 事前に leave_type の type を取得
            $leaveType = LeaveType::find($request->leave_type_id);
            $typeName = $leaveType ? $leaveType->type : '不明な休暇種別';

            while ($startDate <= $endDate) {
                if ($request->leave_type_id == 5) {
                    $leaveDetail = $typeName;
                } else {
                    if ($request->is_day) {
                        // 1日有給または欠勤
                        $leaveDetail = $request->is_paid ? $typeName : $typeName;
                    } else {
                         // 時間有給または時間欠勤
                        $leaveDetail = $typeName . '（' .
                            date('H:i', strtotime($request->leave_start_at)) . ' - ' .
                            date('H:i', strtotime($request->leave_end_at)) . '）';
                    }
                }
                $leaveDetails[] = [
                    'work_date' => $startDate->toDateString(),
                    'leave_description' => $leaveDetail,
                ];

                $startDate->addDay(); // 次の日に進む
            }

            return $leaveDetails;
        });

        $overtimetimecards = DB::table('timecards')
            ->where('user_id', $selectedUserId?? $loginUserId)           // ← 必要ならログインユーザー
            ->get();


        $validOvertimes = collect();

        foreach ($overtimetimecards as $timecard) {

            if (empty($timecard->start_at) || empty($timecard->end_at)) {
                continue;
            }

            $workStart = Carbon::parse($timecard->start_at);
            $workEnd   = Carbon::parse($timecard->end_at);

            $overtimes = [
                [$timecard->overtime1_start_at, $timecard->overtime1_end_at],
                [$timecard->overtime2_start_at, $timecard->overtime2_end_at],
            ];

            foreach ($overtimes as [$start, $end]) {

                if (empty($start) || empty($end)) {
                    continue;
                }

                $otStart = Carbon::parse($start);
                $otEnd   = Carbon::parse($end);

                // ▼ 完全に勤務時間内なら除外
                $isCompletelyInside =
                    $otStart->gte($workStart) &&
                    $otEnd->lte($workEnd);

                if ($isCompletelyInside) {
                    continue;
                }

                // ▼ それ以外は「日報外残業」
                $validOvertimes->push([
                    'work_date' => $timecard->work_date,
                    'start' => $otStart,
                    'end'   => $otEnd,
                ]);
            }
        }

        $formattedOvertimes = collect();

        foreach ($validOvertimes as $ot) {
            $formattedOvertimes->push([
                'work_date' => $ot['work_date'],
                'overtime_description' =>
                    '日報外残業（' .
                    $ot['start']->format('H:i') .
                    ' - ' .
                    $ot['end']->format('H:i') .
                    '）',
            ]);
        }

        // dd($formattedOvertimes);


        // 勤務情報を取得
        $attendanceInfo = DB::table('monthly_work_infos')
            ->where('user_id', $selectedUserId ?? $loginUserId)
            ->where('work_month', $selectedMonth ?? null)
            ->first();


        
        // 勤務情報を時間と分に変換
        if ($attendanceInfo && $attendanceInfo->closing_date) {
             // `monthly_work_infos` テーブルから指定された月のデータを取得
            // `closing_date` が存在する場合はそのままデータを使用
            $attendanceInfo->core_time_hours = floor($attendanceInfo->core_time / 60);
            $attendanceInfo->core_time_minutes = $attendanceInfo->core_time % 60;
            
            $attendanceInfo->flex_time_hours = floor($attendanceInfo->flex_time / 60);
            $attendanceInfo->flex_time_minutes = $attendanceInfo->flex_time % 60;
    
            $attendanceInfo->overtime_hours = floor($attendanceInfo->overtime / 60);
            $attendanceInfo->overtime_minutes = $attendanceInfo->overtime % 60;
    
            $attendanceInfo->holiday_work_hours = floor($attendanceInfo->holiday_work / 60);
            $attendanceInfo->holiday_work_minutes = $attendanceInfo->holiday_work % 60;
    
            $attendanceInfo->night_overtime_hours = floor($attendanceInfo->night_overtime / 60);
            $attendanceInfo->night_overtime_minutes = $attendanceInfo->night_overtime % 60;
    
            $attendanceInfo->statutory_holiday_work_hours = floor($attendanceInfo->statutory_holidays_work / 60);
            $attendanceInfo->statutory_holiday_work_minutes = $attendanceInfo->statutory_holidays_work % 60;

            $timecardLeaveSummary = $this->calculateTimecardLeaveSummary($selectedUser, Carbon::parse($selectedMonth));
            if ($timecardLeaveSummary) {
                $this->applyTimecardLeaveSummary($attendanceInfo, $timecardLeaveSummary);
            }

            // // 合計時間と分の計算
            // $attendanceInfo->excessiveOvertimeHours = floor($attendanceInfo->night_overtime / 60) + floor($attendanceInfo->statutory_holidays_work / 60);
            // $attendanceInfo->excessiveOvertimeMinutes = ($attendanceInfo->night_overtime % 60) + ($attendanceInfo->statutory_holidays_work % 60);

        } else {
            // 計算で集計

            // 16日から翌月15日までの日付範囲を計算
            $startOfRange = Carbon::parse($selectedMonth)->startOfMonth()->addDays(15); // 16日
            $endOfRange = $startOfRange->copy()->addMonth()->subDay()->endOfDay(); // 翌月15日
            // Log::debug("対象期間：開始 {$startOfRange} ～ 終了 {$endOfRange}");
            // 前月のwork_monthを計算
            $lastMonthStart = $startOfRange->copy()->subMonth();
            $lastWorkMonth = $lastMonthStart->format('Y-m-01'); // "2024-01" の形式
            // dd($startOfRange, $endOfRange);

            // monthly_work_infosテーブルから前月データを取得,前月残日数,前月残時間
            $previousLeave = DB::table('monthly_work_infos')
                ->where('work_month', $lastWorkMonth)
                ->first();

            // 範囲内の`timecards` データを取得
            $timecardData = DB::table('timecards')
            ->join('dailies', 'timecards.id', '=', 'dailies.timecard_id')
            ->where('timecards.user_id', $selectedUserId ?? $loginUserId)
            ->whereBetween('timecards.work_date', [$startOfRange, $endOfRange])
            ->where('dailies.state', '!=', 0)
            ->select('timecards.*') // 必要ならカラムを指定
            ->get();

            foreach ($timecardData as $timecard) {
                Log::info('コアタイム:', [
                    'date' => $timecard->work_date,
                    'core' => $timecard->core_time/60,
                ]);
            }

            $currentLeaveData = DB::table('leave_requests')
                ->where('state', 1)
                ->whereNull('deleted_at')
                ->where('user_id', $selectedUserId?? $loginUserId)
                ->where(function ($query) use ($startOfRange, $endOfRange) {
                    $query->whereBetween('leave_start_at', [$startOfRange, $endOfRange])
                            ->orWhereBetween('leave_end_at', [$startOfRange, $endOfRange]);
                })
                ->get();

            $hourlyLeaveTypeIds = DB::table('leave_types')
                ->where('is_paid', 1)
                ->where('is_day', 0)
                ->pluck('id');

            $dailyLeaveTypeIds = DB::table('leave_types')
                ->where('is_paid', 1)
                ->where('is_day', 1)
                ->pluck('id');

            // 時間有給と一日有給の消化数を初期化
            $totalDailyLeaveDays = 0; // 消化日数
            $totalHourlyLeaveMinutes = 0; // 消化時間（分単位）

            // 現在の休暇データをループして集計
            foreach ($currentLeaveData as $leave) {
                $leaveStart = Carbon::parse($leave->leave_start_at);
                $leaveEnd = Carbon::parse($leave->leave_end_at);
            
                if (in_array($leave->leave_type_id, $hourlyLeaveTypeIds->toArray())) {
                    // 時間有給の分数を計算（複数日対応）
                    $currentDate = $leaveStart->copy()->startOfDay();
            
                    while ($currentDate->lte($leaveEnd)) {
                        // デフォルトの開始時刻と終了時刻を `leave_start_at` と `leave_end_at` から取得
                        $dailyStart = $currentDate->copy()->setTime(
                            $leaveStart->hour,
                            $leaveStart->minute,
                            $leaveStart->second
                        );
            
                        $dailyEnd = $currentDate->copy()->setTime(
                            $leaveEnd->hour,
                            $leaveEnd->minute,
                            $leaveEnd->second
                        );
            
                        // 計算対象の日が開始日や終了日の場合、時刻を調整
                        if ($currentDate->isSameDay($leaveStart)) {
                            $dailyStart = $leaveStart->copy();
                        }
                        if ($currentDate->isSameDay($leaveEnd)) {
                            $dailyEnd = $leaveEnd->copy();
                        }
            
                        // 勤務時間が正しい範囲の場合に分数を加算
                        if ($dailyStart->lt($dailyEnd)) {
                            // 12:00～13:00 を除外
                            $noonStart = $currentDate->copy()->setTime(12, 0);
                            $noonEnd = $currentDate->copy()->setTime(13, 0);

                            // 12:00～13:00と重なる場合の処理
                            if ($dailyStart->lt($noonEnd) && $dailyEnd->gt($noonStart)) {
                                // 12:00～13:00を考慮して分割計算
                                if ($dailyStart->lt($noonStart)) {
                                    $totalHourlyLeaveMinutes += $dailyStart->diffInMinutes($noonStart);
                                }
                                if ($dailyEnd->gt($noonEnd)) {
                                    $totalHourlyLeaveMinutes += $noonEnd->diffInMinutes($dailyEnd);
                                }
                            } else {
                                // 重ならない場合は通常計算
                                $totalHourlyLeaveMinutes += $dailyStart->diffInMinutes($dailyEnd);
                            }
                        }

                        $currentDate->addDay(); // 次の日に進む
                    }
                } elseif (in_array($leave->leave_type_id, $dailyLeaveTypeIds->toArray())) {
                    // 日単位の処理（変更なし）
                    $leaveStart = Carbon::parse($leave->leave_start_at)->startOfDay();
                    $leaveEnd = Carbon::parse($leave->leave_end_at)->endOfDay();
            
                    $currentDate = $leaveStart;
            
                    while ($currentDate->lte($leaveEnd)) {
                        $totalDailyLeaveDays++;
                        $currentDate->addDay();
                    }
                }
            }
            
            // 現在の日付
            $today = Carbon::today();
            $currentYear = $today->year;

            // 基準開始日を動的に設定
            $baseDate = Carbon::create($currentYear, 4, 16);

            // デフォルトの基準年を判定
            if ($today->between(
                Carbon::create($currentYear, 4, 16), 
                Carbon::create($currentYear + 1, 4, 15)
            )) {
                $defaultYear = $currentYear;
            } else {
                $defaultYear = $currentYear - 1;
            }


            

            // `year` が `null` で、`month` に "2026年08月" の形式で渡されている場合
            // if (!$requestedYear) {
            //     $monthString = $request->input('month'); // "2026年08月"
                
            //     if ($monthString && preg_match('/(\d{4})年/', $monthString, $matches)) {
            //         $requestedYear = (int) $matches[1];
            //     }
            // }

            // TODO:新
            $monthString = $request->input('month'); // "2026年8月" または "2026年08月"
            $today = Carbon::today();

            if ($today->day >= 16) {
                // 16日以降なら翌月
                $defaultMonthString = $today->copy()->addMonth()->format('Y年m月');
            } else {
                // 1日〜15日なら今月
                $defaultMonthString = $today->format('Y年m月');
            }
            $uniqueSelected = $monthString ?? $defaultMonthString;
            Log::info('選択した日:', ['monthString' => $monthString ?? 'null']);
            Log::info('uniqueSelected:', ['uniqueSelected' => $uniqueSelected]);
            // Log::info('最終的な uniqueSelectedYear:', ['uniqueSelectedYear' => $uniqueSelectedYear]);

            $hireDate = User::where('id', $selectedUserId ?? $loginUserId)->value('joining_date');
            $hireDate = Carbon::parse($hireDate);

            // **基準期間の初期値**

            $uniqueSelectedcarbon = Carbon::createFromFormat('!Y年m月', $uniqueSelected);
            $baseDate = Carbon::create($uniqueSelectedcarbon->year,  $uniqueSelectedcarbon->month, 16);
            $baseDate = $baseDate->copy()->subMonth(); // 調整
            $baseDateEnd = $baseDate->copy()->addYear()->subDay()->endOfDay();
            Log::info('基準日:', ['base_date' => $baseDate->toDateString()]);
            Log::info('基準日期間終了日:', ['base_date_end' => $baseDateEnd->toDateString()]);

            // 今年用基準日
            $thisBaseDate = $baseDate->copy();
            // ▼▼ ここから条件追加 ▼▼
            if ($hireDate->lt(Carbon::parse('2019-11-03'))) {
                // 入社日が2019-11-03より前の場合は 8/16 に固定
                $baseDate = Carbon::create($baseDate->year, 8, 16);
                $baseDateEnd = $baseDate->copy()->addYear()->subDay()->endOfDay();
                Log::info('2019-11-03より前に入社のため、基準日を8月16日に固定', ['base_date' => $baseDate->toDateString()]);
            }else {
                // 従来の基準日
                $sixMonthsAfter = $hireDate->copy()->addMonths(6);

                // その日より前の最も近い16日を算出
                if ($sixMonthsAfter->day < 16) {
                    $hireBaseDate = $sixMonthsAfter->copy()->subMonth()->day(16);
                } else {
                    $hireBaseDate = $sixMonthsAfter->copy()->day(16);
                }
        

                $baseDate = Carbon::create($baseDate->year, $hireBaseDate->month, 16);
                $baseDateEnd = $baseDate->copy()->addYear()->subDay()->endOfDay();
            }

            // --- ▼ 期間内に収まるまで繰り返し調整 ▼ ---
            while ($thisBaseDate->lt($baseDate) || $thisBaseDate->gt($baseDateEnd)) {
                if ($thisBaseDate->lt($baseDate)) {
                    // $thisBaseDate が基準開始より前 → 1年前にシフト
                    $baseDate = $baseDate->copy()->subYear();
                } elseif ($thisBaseDate->gt($baseDateEnd)) {
                    // $thisBaseDate が基準終了より後 → 1年後にシフト
                    $baseDate = $baseDate->copy()->addYear();
                }
                // 終了日は必ず開始日の +1年 -1日
                $baseDateEnd = $baseDate->copy()->addYear()->subDay()->endOfDay();
            }
            // ▲▲ 条件追加ここまで ▲▲

            // $thisBaseDate = $baseDateEnd->copy()->subYear()->addDay();
            // if ($thisBaseDate->gt($startOfRange)) {
            //     $thisBaseDate = $thisBaseDate->subYear();
            //     Log::info('startOfRange が thisBaseDate よりも後のため、thisBaseDate を1年前に変更しました。', ['new_thisBaseDate' => $thisBaseDate->toDateString()]);
            // }

            $baseDateLastEnd = $startOfRange ->copy()->subDay()->endOfDay();

            Log::info('調整後基準日:', ['base_date' => $baseDate]);
            Log::info('選択日調整用用基準日:', ['this base_date' => $thisBaseDate]);
            Log::info('基準日期間終了日:', ['base_date_end' => $baseDateEnd]);

            // 勤続年数を計算
            $yearsWorked = $hireDate->diffInYears($baseDate);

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
             Log::debug('年次休暇計算ログ', [
                '入社日' => $hireDate->toDateString(),
                '基準日' => $baseDate->toDateString(),
                '経過年数' => $yearsWorked,
                '付与日数' => $addedLeaves,
            ]);

            // dd($yearsWorked, $addedLeaves);

            Log::info('入社日:', ['hire_date' => $hireDate->toDateString()]);
            // *******前年の繰越数計算***************

            // 前年の基準日
            $previousBaseDate = $baseDate->copy()->subYear();
            $previousOneYearEnd = $previousBaseDate->copy()->addYear()->subDay()->endOfDay();

            // 前年の休暇情報を取得
            $previousLeaveInfo = LeaveInfo::where('base_date', $previousBaseDate->format('Y-m-d'))
                ->where('user_id', $selectedUserId ?? $loginUserId)
                ->first();

            if ($previousLeaveInfo) {
                // 今年のデータが無い場合、前年の繰越データを使用
                $previousTotalLeaves = max(0, $previousLeaveInfo->added_leaves - $previousLeaveInfo->total_token ?? 0);
            } else {
                // 前年の勤続年数を計算
                $previousYearsWorked = $hireDate->diffInYears($previousBaseDate);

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
            }

            // 前年の消化数計算
            $previousUsedLeaveDays = collect(); // すべての日付を格納するためのコレクション
            Log::info(  '前年基準日:', ['base_date' => $previousBaseDate->toDateString()]);
            Log::info('前年基準日期間終了日:', ['base_date_end' => $previousOneYearEnd->toDateString()]);
            $previousLeaveRequests = LeaveRequest::where('user_id', $selectedUserId ?? $loginUserId)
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

            // 各休暇申請について、全ての日を取得
            foreach ($previousLeaveRequests as $leave) {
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
                    $previousUsedLeaveDays->push($date->toDateString());
                }
            }

            // 重複を削除して実際の休暇日数をカウント
            $previousUsedLeaveCount = $previousUsedLeaveDays->unique()->count();
            
            // 時間単位での有給を1日分に換算する処理の追加
            $previousUsedLeaveRequests = LeaveRequest::where('user_id', $selectedUserId ?? $loginUserId)
            ->whereHas('leave_type', function ($query) {
                $query->where('is_day', 0)->where('is_paid', 1); // 時間単位の有給休暇
            })
            ->where(function ($query) use ($previousBaseDate, $previousOneYearEnd) {
                $query->whereBetween('leave_start_at', [$previousBaseDate, $previousOneYearEnd]) // 開始日が範囲内
                    ->orWhereBetween('leave_end_at', [$previousBaseDate, $previousOneYearEnd]); // 終了日が範囲内
            })
            ->where('state', 1)
            ->whereNull('deleted_at')
            ->get();

            $previousUsedLeaveTimes = 0;
            foreach ($previousUsedLeaveRequests as $leave) {
                $start = Carbon::parse($leave->leave_start_at);
                $end   = Carbon::parse($leave->leave_end_at);
    
                // 分単位で取得し、60で割って時間単位に変換
                $hours = floor($start->diffInMinutes($end) / 60);
    
                // 12:00〜13:00 の昼休憩を除外
                $noonStart = Carbon::parse($start->format('Y-m-d') . ' 12:00:00');
                $noonEnd   = Carbon::parse($start->format('Y-m-d') . ' 13:00:00');
    
                if ($start->lessThan($noonEnd) && $end->greaterThan($noonStart)) {
                    $hours = max(0, $hours - 1); 
                }
    
                $previousUsedLeaveTimes += $hours;
                }
    
                // 時間有給を8時間ごとに1日有給としてカウント
                $workingHourSeconds = strtotime($selectedUser->working_hour) - strtotime('00:00:00'); // 秒で取得
                $workingHourInHours = $workingHourSeconds / 3600; // 時間に変換（例：6時間）

                $previousConvertedFullDays = ceil($previousUsedLeaveTimes / $workingHourInHours);

                // Log::info("休暇時間一日:{$previousConvertedFullDays}");

                $previousUsedLeaves = $previousUsedLeaveCount + $previousConvertedFullDays;


            // 繰越可能な日数を計算
            $carriedOverLeaveDays = max(0, $previousTotalLeaves - $previousUsedLeaves);

            // *******今年(から前月まで)の消化計算***************

            $previousMonthStart = $baseDate->copy();
            $previousMonthEnd   = $baseDateLastEnd->copy();

            // 開始と終了が逆転している場合の調整
            // if ($previousMonthStart->gt($previousMonthEnd)) {
            //     $previousMonthStart = $previousMonthStart->copy()->subYear();
            //     Log::info("開始日が終了日より後のため、開始日を1年前に調整しました。", [
            //         'adjusted_start' => $previousMonthStart->toDateTimeString(),
            //         'end' => $previousMonthEnd->toDateTimeString(),
            //     ]);
            // }
            //基準日期間の有給消化数を取得
            $usedLeaveDays = collect();
            $usedLeavesInBaseYear = LeaveRequest::where('user_id', $selectedUserId ?? $loginUserId)
                ->whereHas('leave_type', function ($query) {
                    $query->where('is_day', 1)->where('is_paid', 1);
                })
                ->where('state', 1) // 承認済み
                ->whereNull('deleted_at')
                ->where(function ($query) use ($previousMonthStart , $previousMonthEnd) {
                    $query->whereBetween('leave_start_at', [$previousMonthStart,$previousMonthEnd ])
                        ->orWhereBetween('leave_end_at', [$previousMonthStart, $previousMonthEnd])
                        ->orWhere(function ($query) use ($previousMonthStart, $previousMonthEnd) {
                            $query->where('leave_start_at', '<', $previousMonthStart)
                                ->where('leave_end_at', '>', $previousMonthEnd);
                        });
                })
                ->get();
                Log::info("今年(から前月まで)の消化計算: 開始日={$previousMonthStart}, 終了日={$previousMonthEnd}");
            // 取得した休暇データをログに出力
            // Log::info('取得した休暇リスト:', $usedLeavesInBaseYear->toArray());

            foreach ($usedLeavesInBaseYear as $leave) {
                $start = Carbon::parse($leave->leave_start_at);
                $end   = Carbon::parse($leave->leave_end_at);

                // Log::info("処理中の休暇: ID={$leave->id}, 開始日={$start}, 終了日={$end}");

                // 期間外の休暇を調整
                if ($start->lt($previousMonthStart)) {
                    // Log::info("開始日が基準期間より前のため調整: {$start} → {$previousMonthStart}");
                    $start = $previousMonthStart->copy();
                }
                if ($end->gt($previousMonthEnd)) {
                    // Log::info("終了日が基準期間より後のため調整: {$end} → {$previousMonthEnd}");
                    $end = $previousMonthEnd->copy();
                }

                // 期間内の全日付を収集
                for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
                    $usedLeaveDays->push($date->toDateString());
                    // Log::info("追加した日: {$date->toDateString()}");
                }
            }

            // 使用した時間有給をカウント
            $usedLeaveCount = $usedLeaveDays->count();
            Log::info("最終的な有給消化日数: {$usedLeaveCount}");

            // 時間有給（hourly leave）の取得
            $hourlyLeaveRequests = LeaveRequest::where('user_id', $selectedUserId ?? $loginUserId)
            ->whereHas('leave_type', function ($query) {
                $query->where('is_day', 0)->where('is_paid', 1);
            })
            ->whereBetween('leave_start_at', [$previousMonthStart, $previousMonthEnd])
            ->where('state', 1)
            ->whereNull('deleted_at')
            ->get();

            $hourlyLeavesTotal = 0;
            foreach ($hourlyLeaveRequests as $leave) {
            $start = Carbon::parse($leave->leave_start_at);
            $end   = Carbon::parse($leave->leave_end_at);

            // 分単位で取得し、60で割って時間単位に変換
            $hours = floor($start->diffInMinutes($end) / 60);

            // 12:00〜13:00 の昼休憩を除外
            $noonStart = Carbon::parse($start->format('Y-m-d') . ' 12:00:00');
            $noonEnd   = Carbon::parse($start->format('Y-m-d') . ' 13:00:00');

            if ($start->lessThan($noonEnd) && $end->greaterThan($noonStart)) {
                $hours = max(0, $hours - 1); 
            }

            $hourlyLeavesTotal += $hours;
            }

            // 時間有給を8時間ごとに1日有給としてカウント
            $convertedFullDays = ceil($hourlyLeavesTotal / $workingHourInHours);

            // 今年度（前月まで）の消化日数合計
            $totalConsumedLeaves = $usedLeaveCount + $convertedFullDays;

            // 選択された年に基づいて、まず LeaveInfo を１件取得する
                $leaveInfo = LeaveInfo::with('user')
                ->where('user_id', $selectedUserId)
                ->whereYear('base_date', $baseDate)
                ->first();

                // LeaveInfo があればそちらの値を使い、なければ計算済みの値を使う
                if ($leaveInfo) {
                $carriedOverLeaveDays  = $leaveInfo->carried_leaves;
                $addedLeaves    = $leaveInfo->added_leaves;
                } 

            //今年度休暇付与日数合計（今月付与＋前年繰越）
            $totalLeaveGrant = $addedLeaves + $carriedOverLeaveDays;

            // dd($totalLeaveGrant , $addedLeaves , $carriedOverLeaveDays);

            // 前月残日数を計算
            $lastMonthRemainingLeaveDays = $totalLeaveGrant - $totalConsumedLeaves ; // 使用済み分を引いた前月残日数
            //**********今月までの休暇取得数 **********/
            // 今月の開始日と終了日を設定
            $currentMonthStart = $baseDate;
            $currentMonthEnd = $endOfRange;
            Log::info('今年の基準日の開始日:', ['currentMonthStart' => $baseDate->toDateString()]);
            Log::info('今月の終了日:', context: ['currentMonthEnd' => $endOfRange->toDateString()]);


            // ① 今月の終日休暇（is_day = 1）の集計
            $usedLeaveDaysCurrentMonth = collect();
                Log::info("今月までの消化計算: 開始日={$currentMonthStart}, 終了日={$currentMonthEnd}");

            $usedLeavesInCurrentMonth = LeaveRequest::where('user_id', $selectedUserId ?? $loginUserId)
                ->whereHas('leave_type', function ($query) {
                    $query->where('is_day', 1)->where('is_paid', 1);
                })
                ->where('state', 1) // 承認済み
                ->whereNull('deleted_at')
                ->where(function ($query) use ($currentMonthStart, $currentMonthEnd) {
                    $query->whereBetween('leave_start_at', [$currentMonthStart, $currentMonthEnd])
                        ->orWhereBetween('leave_end_at', [$currentMonthStart, $currentMonthEnd])
                        ->orWhere(function ($query) use ($currentMonthStart, $currentMonthEnd) {
                            $query->where('leave_start_at', '<', $currentMonthStart)
                                    ->where('leave_end_at', '>', $currentMonthEnd);
                        });
                })
                ->get();

            foreach ($usedLeavesInCurrentMonth as $leave) {
                $start = Carbon::parse($leave->leave_start_at);
                $end   = Carbon::parse($leave->leave_end_at);

                // 期間外の休暇を今月内に収める
                if ($start->lt($currentMonthStart)) {
                    $start = $currentMonthStart->copy();
                }
                if ($end->gt($currentMonthEnd)) {
                    $end = $currentMonthEnd->copy();
                }

                // 期間内の全日付を収集
                for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
                    $usedLeaveDaysCurrentMonth->push($date->toDateString());
                }
            }
            $usedLeaveCountCurrentMonth = $usedLeaveDaysCurrentMonth->unique()->count();

            // Log::info("今月の終日休暇消化日数: {$usedLeaveCountCurrentMonth}");

            // ② 今月の時間単位の有給休暇（is_day = 0）の集計
            $hourlyLeaveRequestsCurrent = LeaveRequest::where('user_id', $selectedUserId ?? $loginUserId)
                ->whereHas('leave_type', function ($query) {
                    $query->where('is_day', 0)->where('is_paid', 1);
                })
                ->whereBetween('leave_start_at', [$currentMonthStart, $currentMonthEnd])
                ->where('state', 1)
                ->whereNull('deleted_at')
                ->get();

            $hourlyLeavesTotalCurrent = 0;
            foreach ($hourlyLeaveRequestsCurrent as $leave) {
                $start = Carbon::parse($leave->leave_start_at);
                $end   = Carbon::parse($leave->leave_end_at);

                // 分単位で差分を計算し、60で割って時間単位に変換
                $hours = floor($start->diffInMinutes($end) / 60);

                // 昼休憩（12:00〜13:00）を除外
                $noonStart = Carbon::parse($start->format('Y-m-d') . ' 12:00:00');
                $noonEnd   = Carbon::parse($start->format('Y-m-d') . ' 13:00:00');

                if ($start->lessThan($noonEnd) && $end->greaterThan($noonStart)) {
                    $hours = max(0, $hours - 1);
                }

                $hourlyLeavesTotalCurrent += $hours;
            }

            // 時間単位の有給休暇を8時間換算で1日分に変換
            $convertedFullDaysCurrent = ceil($hourlyLeavesTotalCurrent / $workingHourInHours);

            // Log::info("今月の時間休暇換算後の消化日数: {$convertedFullDaysCurrent}");

            // ③ 今月までの総消化日数
            $totalConsumedCurrentMonth = $usedLeaveCountCurrentMonth + $convertedFullDaysCurrent;
            Log::info("今月までの有給消化日数合計: {$totalConsumedCurrentMonth}");


            // Log::info('基準日:', ['base_date' => $baseDate->toDateString()]);
            // Log::info('基準日期間終了日:', ['base_date_end' => $baseDateEnd->toDateString()]);
            // Log::info('前月末の日付:', ['base_date_end' => $previousMonthEnd]);
            // Log::info('勤続年数:', ['years_worked' => $yearsWorked]);
            // Log::info('前年の有給付与日数:', ['previous_total_leaves' => $previousTotalLeaves]);
            // Log::info('前年の有給消化日数:', ['previous_used_leaves' => $previousUsedLeaves]);
            // Log::info('有給付与日数:', ['addedLeaves' => $addedLeaves]);
            // Log::info('前月までの消化日数:', ['usedLeaveCount' => $usedLeaveCount]);
            // Log::info('前年の繰越可能日数:', ['carried_over_leave_days' => $carriedOverLeaveDays]);
            // Log::info('繰越後の今年度の有給消化数:', ['used_leaves_in_base_year' => $usedLeavesInBaseYear]);
            // Log::info('有給消化数取得:', ['used_leaves_in_base_year' => $usedLeavesInBaseYear]);
            // Log::info('前月残日数:', ['last_month_remaining_leave_days' => $lastMonthRemainingLeaveDays]);
            // Log::info(':', ['last_month_remaining_leave_days' => $lastMonthRemainingLeaveDays]);
            // 範囲内の休暇の集計
            $usedLeaveDays = $totalDailyLeaveDays; // 消化日数
            $usedLeaveHours = floor($totalHourlyLeaveMinutes / 60); // 消化時間（時間単位）

            // 残時間：初期は「5日分の上限時間 - 取得済み時間」
            $maxHourLimit = $workingHourInHours * 5;
            $lastMonthRemainingLeaveTimes = $maxHourLimit- $hourlyLeavesTotal ;
            // 残日数が5日以下かつ、現在の残時間が上限より多い場合に再制限
            if ($lastMonthRemainingLeaveDays <= 5) {
                $limitedMaxHour = $workingHourInHours * $lastMonthRemainingLeaveDays;
                if ($lastMonthRemainingLeaveTimes > $limitedMaxHour) {
                    $lastMonthRemainingLeaveTimes = $limitedMaxHour;

                        // 剰余を取得し、それを残時間に加算（必要なら条件を調整）
                    $mod = fmod($hourlyLeavesTotal, $workingHourInHours);
                    $remainder = $mod == 0 ? 0 : $workingHourInHours - $mod;
                    $lastMonthRemainingLeaveTimes += $remainder;
                }
            }
            // 前月残日数・残時間から消化分を引いた結果を計算
            $remainingLeaveDays = $totalLeaveGrant - $totalConsumedCurrentMonth;

            // dd($remainingLeaveDays , $totalLeaveGrant , $totalConsumedCurrentMonth);

            // 残時間：初期は「5日分の上限時間 - 取得済み時間」
            $maxHourLimit = $workingHourInHours * 5;
            $remainingLeaveHours = $maxHourLimit - $hourlyLeavesTotalCurrent;
            // 残日数が5日以下かつ、現在の残時間が上限より多い場合に再制限
            if ($remainingLeaveDays <= 5) {
                $limitedMaxHour = $workingHourInHours * $remainingLeaveDays;
                if ($remainingLeaveHours > $limitedMaxHour) {
                    $remainingLeaveHours = $limitedMaxHour;

                        // 剰余を取得し、それを残時間に加算（必要なら条件を調整）
                    $mod = fmod($hourlyLeavesTotalCurrent, $workingHourInHours);
                    $remainder = $mod == 0 ? 0 : $workingHourInHours - $mod;
                    $remainingLeaveHours += $remainder;
                }
            }
            //休暇を加味した時間
            $totalLeaveData = DB::table('leave_requests')
                ->join('leave_types', 'leave_requests.leave_type_id', '=', 'leave_types.id')
                ->where('leave_requests.state', 1)
                ->whereNull('leave_requests.deleted_at')
                ->where('leave_requests.user_id', $selectedUserId ?? $loginUserId)
                ->where(function ($query) use ($startOfRange, $endOfRange) {
                    $query->whereBetween('leave_requests.leave_start_at', [$startOfRange, $endOfRange])
                        ->orWhereBetween('leave_requests.leave_end_at',   [$startOfRange, $endOfRange]);
                })
                ->select('leave_requests.*', 'leave_types.is_day', 'leave_types.is_paid')
                ->get();


            // 日付を集めるコレクションを用意
            $leaveDates = collect();

            $additionalCoreMinutes = 0;
            $additionalFlexMinutes = 0;

            foreach ($totalLeaveData as $leave) {
                $start = Carbon::parse($leave->leave_start_at);
                $end   = Carbon::parse($leave->leave_end_at);

                // 一日有給（全日）の場合
                if (
                    ($leave->is_day == 1 && $leave->is_paid == 1) || ($leave->leave_type_id == 5) // 特別有給休暇（1日分とみなす）
                    )  {
                    // 休暇日数として、開始日～終了日までをすべて登録
                    for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
                        $leaveDates->push($date->toDateString());
                    // 所定勤務時間に基づき、コア5時間・残りをフレキシブルとして加算
                    $additionalCoreMinutes += min(5, $workingHourInHours) * 60;
                    $additionalFlexMinutes += max(0, $workingHourInHours - 5) * 60;
                    }
                }
                // 時間有給の場合
                elseif ($leave->is_day == 0 && $leave->is_paid == 1) {
                    $dateKey = $start->copy()->toDateString(); // 当日のキー
                    $coreTimeUsed = 0;

                    // 分単位集計ループ
                    while ($start < $end) {
                        $currentMinute = $start->copy()->addMinute();

                        if (!($start->format('H:i') >= '12:00' && $start->format('H:i') < '13:00')) {
                            if (
                                ($start->format('H:i') >= '10:00' && $start->format('H:i') < '12:00') ||
                                ($start->format('H:i') >= '13:00' && $start->format('H:i') < '16:00')
                            ) {
                                $additionalCoreMinutes++;
                                $coreTimeUsed++; // コアタイムに使用した分数
                            } else {
                                $additionalFlexMinutes++;
                            }
                        }

                        $start = $currentMinute;
                    }

                    // コアタイムで6時間（360分）使用していたら1日とみなして日付追加
                    if ($coreTimeUsed >= 300) {
                        $leaveDates->push($dateKey);
                    }
                }
            }
            
            // 一意な日付だけ数えて日数を得る
            $leaveDays = $leaveDates->unique();


// 結果をログに出す（デバッグ用）
\Log::info("休暇取得日数: {$leaveDays} 日, 追加コア分: {$additionalCoreMinutes} 分, 追加フレックス分: {$additionalFlexMinutes} 分");





            // work_date ごとにユニークな1件だけに絞る
            $uniqueTimecardData = $timecardData  ->sortByDesc('created_at')->unique('work_date');

            log::info('ユニークな勤怠データ件数:', ['count' => $uniqueTimecardData->count()]);

            $outsideOvertimeMinutes = $uniqueTimecardData->sum(function ($overtimerow) {

                $workStart = Carbon::parse($overtimerow->start_at);
                $workEnd   = Carbon::parse($overtimerow->end_at);

                $outsideMinutes = 0;

                foreach ([1, 2] as $i) {

                    $startCol = "overtime{$i}_start_at";
                    $endCol   = "overtime{$i}_end_at";

                    if (empty($overtimerow->$startCol) || empty($overtimerow->$endCol)) {
                        continue;
                    }

                    $otStart = Carbon::parse($overtimerow->$startCol);
                    $otEnd   = Carbon::parse($overtimerow->$endCol);

                    $otMinutes = $otStart->diffInMinutes($otEnd);
                    \Log::debug('OT詳細', [
                        'date' => $overtimerow->work_date,
                        'work' => [$overtimerow->start_at, $overtimerow->end_at],
                        'ot_start' => $otStart->toDateTimeString(),
                        'ot_end' => $otEnd->toDateTimeString(),
                        'ot_minutes' => $otMinutes,
                        'ot1'  => [$overtimerow->overtime1_start_at, $overtimerow->overtime1_end_at],
                        'ot2'  => [$overtimerow->overtime2_start_at, $overtimerow->overtime2_end_at],
                    ]);


                    // 勤務時間と重なる場合
                    if ($otStart < $workEnd && $otEnd > $workStart) {

                        $outOverlapStart = max($otStart, $workStart);
                        $outOverlapEnd   = min($otEnd, $workEnd);
                        \Log::debug('重複時間計算ログ', [
                            'date' => $overtimerow->work_date,
                            'overlap_start' => $outOverlapStart->toDateTimeString(),
                            'overlap_end' => $outOverlapEnd->toDateTimeString(),
                        ]);

                        if ($outOverlapEnd > $outOverlapStart) {
                            $overlapMinutes = $outOverlapStart->diffInMinutes($outOverlapEnd);
                            $outsideMinutes += max(0, $otMinutes - $overlapMinutes);

                            \log::debug('重複分差引後時間外残業ログ', [
                                'date' => $overtimerow->work_date,
                                'ot_minutes' => $otMinutes,
                                'overlap_minutes' => $overlapMinutes,
                                'outside_minutes' => max(0, $otMinutes - $overlapMinutes),
                            ]);
                        }

                    } else {
                        // 完全に時間外
                        $outsideMinutes += $otMinutes;
                    }

                }

                \Log::debug('時間外残業確定ログ', [
                    'date' => $overtimerow->work_date,
                    'outside_minutes' => $outsideMinutes,
                ]);

                return $outsideMinutes;
            });


            log::info('時間外残業合計分:', ['minutes' => $outsideOvertimeMinutes]);

           

            // 分単位で集計
            $workingCoreTime = $uniqueTimecardData->sum('core_time'); // 勤務時間
            $workingFlexTime = $uniqueTimecardData->sum('flex_time'); // 勤務時間
            $overtime = $uniqueTimecardData->sum('overtime_total'); // 残業合計
            $holidayWork = $uniqueTimecardData->sum('holiday_work'); // 休日勤務
            $nightOvertime = $uniqueTimecardData->sum('night_overtime'); // 深夜残業
            $statutoryHolidayWork = $uniqueTimecardData->sum('statutory_holidays_work'); // 法定休日勤務
            $statutoryHolidayWorkNight = $uniqueTimecardData->sum('statutory_holidays_overtime'); // 法定休日深夜勤務

            // 通常残業（残業合計－深夜ー法定休日）
            $usuallyOvertime = $overtime - $nightOvertime - $statutoryHolidayWorkNight;

             //休暇を加味したコアフレ
            $workingCoreTimeWithLeave = $workingCoreTime + $additionalCoreMinutes; //コア＋休暇
            $workingFlexTimeWithLeave = $workingFlexTime + $additionalFlexMinutes; //休暇(残業時間を含む)フレックス
             //休暇時間wo加味しないコアフレ
            $noWorkCoreLeave = $workingCoreTime ;
            $noWorkFlexLeave = $workingFlexTime ;//残業加味
            // 出勤日数の計算（データ件数）
            $workDay = DB::table('timecards')
                ->join('dailies', 'timecards.id', '=', 'dailies.timecard_id')
                ->where('timecards.user_id', $selectedUserId ?? $loginUserId)
                ->whereBetween('timecards.work_date', [$startOfRange, $endOfRange])
                ->where('dailies.state', '!=', 0)
                ->whereNotNull('timecards.work_date')
                ->whereNotNull('timecards.start_at')
                ->whereNotNull('timecards.end_at')
                // ─── ここで work_date の重複を除く ───
                ->distinct()
                ->count('timecards.work_date');
        
            // ２）出勤日を Collection で取得
            $workDates = DB::table('timecards')
            ->join('dailies', 'timecards.id', '=', 'dailies.timecard_id')
            ->where('timecards.user_id', $selectedUserId ?? $loginUserId)
            ->whereBetween('timecards.work_date', [$startOfRange, $endOfRange])
            ->where('dailies.state', '!=', 0)
            ->whereNotNull('timecards.work_date')
            ->whereNotNull('timecards.start_at')
            ->whereNotNull('timecards.end_at')
            ->distinct()
            ->pluck('timecards.work_date');   // Collection of dates
            $workDates = $workDates->map(fn($d)=>Carbon::parse($d)->toDateString()); // フォーマット統一

            // ３）休暇日と出勤日をマージしてユニーク化 → 合計日数を得る
            $allDates = $leaveDates->merge($workDates)->unique();

            $totalDays = $allDates->count();
            $leaveDay = $totalDays - $workDay;

            // デバッグログ
            // \Log::info("出勤日 (unique): ".$workDates->count());
            // \Log::info("休暇日 (unique): ".$leaveDates->count());
            // \Log::info("合計日数 (出勤＋休暇 の重複排除): ".$totalDays);

            $formatMinutes = function ($minutes) {
                $hours = floor($minutes / 60);
                $mins = $minutes % 60;
                return "{$hours}時間{$mins}分";
            };
            
            // Log::debug("休暇加味前コアタイム: " . $formatMinutes($workingCoreTime) . ", フレックス: " . $formatMinutes($workingFlexTime));
            // Log::debug("休暇による追加コアタイム: " . $formatMinutes($additionalCoreMinutes) . ", フレックス: " . $formatMinutes($additionalFlexMinutes));
            // Log::debug("休暇加味後コアタイム: " . $formatMinutes($workingCoreTimeWithLeave) . ", フレックス: " . $formatMinutes($workingFlexTimeWithLeave));

            // 集計結果を時間と分に変換
            $attendanceInfo = (object) [
                'work_day' => $workDay, 
                'total_days' => $totalDays, 
                'leave_day' => $leaveDay, 
                'core_time_total' => $workingCoreTimeWithLeave / 60,//未達成時間用コア
                'core_time_hours' => floor($noWorkCoreLeave / 60),//休暇を加味しない
                'core_time_minutes' => $noWorkCoreLeave % 60,
                'core_time_total_hours' => floor($workingCoreTimeWithLeave / 60),//休暇を加味する
                'core_time_total_minutes' => $workingCoreTimeWithLeave % 60,
                'additional_core_hours' => floor( $additionalCoreMinutes/ 60),//コアタイムの休暇使用分
                'additional_core_minutes' =>  $additionalCoreMinutes% 60,//コアタイムの休暇使用分
                'additional_flex_hours' => floor( $additionalFlexMinutes/ 60),//コアタイムの休暇使用分
                'additional_flex_minutes' =>  $additionalFlexMinutes% 60,//コアタイムの休暇使用分
                'flex_time_total' => $workingFlexTimeWithLeave / 60,//未達成時間用フレ
                'flex_time_hours' => floor($noWorkFlexLeave / 60),
                'flex_time_minutes' => $noWorkFlexLeave % 60,
                'flex_time_total_hours' => floor($workingFlexTimeWithLeave / 60),
                'flex_time_total_minutes' => $workingFlexTimeWithLeave % 60,
                'overtime_hours' => floor($overtime / 60),
                'overtime_minutes' => $overtime % 60,
                'usually_overtime_hours' => floor($usuallyOvertime / 60),
                'usually_overtime_minutes' => $usuallyOvertime % 60,
                'holiday_work_hours' => floor($holidayWork / 60),
                'holiday_work_minutes' => $holidayWork % 60,
                'night_overtime_hours' => floor($nightOvertime / 60),
                'night_overtime_minutes' => $nightOvertime % 60,
                'statutory_holiday_work_hours' => floor($statutoryHolidayWork / 60),
                'statutory_holiday_work_minutes' => $statutoryHolidayWork % 60,
                'statutory_holiday_work_night_hours' => floor($statutoryHolidayWorkNight / 60),
                'statutory_holiday_work_night_minutes' => $statutoryHolidayWorkNight % 60,
                'overtime_outside_hours'   => floor($outsideOvertimeMinutes / 60),
                'overtime_outside_minutes' => $outsideOvertimeMinutes % 60,
                'last_month_remaining_leave_days' =>  $lastMonthRemainingLeaveDays,
                'last_month_remaining_leave_hours' => $lastMonthRemainingLeaveTimes,
                'daily_leaves_taken' => $usedLeaveDays, // 消化日数
                'hourly_leaves_taken' => $usedLeaveHours, // 消化時間（時間単位）
                'remaining_leave_days' => $remainingLeaveDays,
                'remaining_leave_hours' => $remainingLeaveHours
            ];

            $timecardLeaveSummary = $this->calculateTimecardLeaveSummary($selectedUser, Carbon::parse($selectedMonth));
            if ($timecardLeaveSummary) {
                $this->applyTimecardLeaveSummary($attendanceInfo, $timecardLeaveSummary);
            }

        }

        // 現在の曜日情報
        $week = ["日", "月", "火", "水", "木", "金", "土"];

        try {


            // 開始日と終了日を設定
            $startDate = Carbon::createFromFormat('Y-m', $selectedMonthForInput)->startOfMonth()->day(16);
            $endDate = (clone $startDate)->addMonth()->day(15);
        } catch (\Exception $e) {
            // エラーが発生した場合はリダイレクトし、エラーメッセージを表示
            return redirect()->route('labor.timecard')->withErrors('日付形式が正しくありません: ' . $e->getMessage());
        }
        $timecards = Timecard::with(['laborApprover', 'managerApprover'])
            ->where('user_id', $selectedUserId ?? $loginUserId)
            ->whereBetween('work_date', [$startDate, $endDate])
            ->whereHas('daily', function ($query) {
                $query->where('state', '!=', 0); // stateが0（下書き）でないデータのみ取得
            })
            ->get();

        

           // 土日と祝日を除いた労働日数をカウント
        $add_holidays = []; // 祝日の日付追加用

        $workingDays = 0;
        $currentDate = $startDate->copy();

        while ($currentDate <= $endDate) {

            if ($currentDate->isWeekday() && !in_array($currentDate->toDateString(), $add_holidays)) {
                $workingDays++;
            }
            $currentDate->addDay();
        }

         // Yasumiで日本の祝日を取得
        $currentYearHolidays = Yasumi::create('Japan', $selectedYear , 'ja')->getHolidays();
        $previousYearHolidays = Yasumi::create('Japan', $selectedYear - 1 , 'ja') ->getHolidays();
        $nextYearHolidays = Yasumi::create('Japan', $selectedYear + 1 , 'ja')->getHolidays();

        // 祝日を配列にまとめる
       // データベースから祝日を取得
        $databaseHolidays = DB::table('holidays')->get();

        // 祝日を配列にまとめる
        $allHolidays = [];

        // 既存の祝日を配列に追加
        foreach ([$previousYearHolidays, $currentYearHolidays, $nextYearHolidays] as $holidays) {
            foreach ($holidays as $holiday) {
                $allHolidays[$holiday->format('Y-m-d')] = $holiday->getName();
            }
        }

        // データベースから取得した祝日を追加
        foreach ($databaseHolidays as $holiday) {
            $start = new \DateTime($holiday->start_date);
            $end = new \DateTime($holiday->end_date);

            while ($start <= $end) {
                $allHolidays[$start->format('Y-m-d')] = $holiday->holiday;
                $start->modify('+1 day');
            }
        }


        // Log::info('All Yasumi Holidays:', ['holidays' => $allHolidays]);

        // 土日と祝日を除いた労働日数をカウント
        $workingDays = 0;
        $currentDate = $startDate->copy();

        while ($currentDate <= $endDate) {
            if ($currentDate->isWeekday() && !isset($allHolidays[$currentDate->toDateString()])) {
                $workingDays++;
            }
            $currentDate->addDay();
        }

        // 期間内の日付リストを作成
        $dates = [];
        $currentDate = $startDate->copy();

        while ($currentDate <= $endDate) {
            $weekday = $week[$currentDate->dayOfWeek]; // 本来の曜日を設定
            $backgroundClass = 'none';
            $holidayName = null;
        
            // 祝日の判定
            $isHoliday = isset($allHolidays[$currentDate->toDateString()]);
            
            // **データベースの祝日かどうかを厳密に判定**
            $isDatabaseHoliday = false;
            foreach ($databaseHolidays as $holiday) {
                if ($holiday->start_date <= $currentDate->toDateString() && $holiday->end_date >= $currentDate->toDateString()) {
                    $isDatabaseHoliday = true;
                    break;
                }
            }
        
            // 土曜日、日曜日、祝日の処理（優先順位：日曜 → 祝日 → 土曜）
            if ($currentDate->isoWeekday() === 7) { // 日曜日（最優先）
                $backgroundClass = 'table-danger';

            } elseif ($isHoliday) { // 祝日（次）
                $backgroundClass = 'table-info';

            } elseif ($currentDate->isoWeekday() === 6) { // 土曜日（最後）
                $backgroundClass = 'table-info';

            } else {
                $backgroundClass = '';
            }
            
            // 指定された日付のタイムカードデータを取得
            $timecard = $timecards->firstWhere('work_date', $currentDate->toDateString());
            
            // 指定された日付の daily データを取得
            $daily = $timecard ? Daily::where('timecard_id', $timecard->id)->where('state', '!=', 0)->first() : null;

            $totalOvertime = ($timecard->night_overtime ?? 0)
                        + ($timecard->statutory_holidays_overtime ?? 0);

            $usuallyOvertime = (($timecard->overtime_total ?? 0) - $totalOvertime) ?: null;

            // 日付でグループ化
            $groupedLeaveRequests = $formattedRequests->groupBy('work_date');
            $groupedOvertimes = $formattedOvertimes->groupBy('work_date');


            $leaveDescriptions = $groupedLeaveRequests[$currentDate->toDateString()] ?? collect();
            $overtimeDescriptions = $groupedOvertimes[$currentDate->toDateString()] ?? collect();

            $dailyData = collect();

            // dd($dailyData);

            // 指定された日付の caocam打刻データを取得
            $caocam_timestamp = null;
            if(!empty($selectedUser->caocam_name)){
                $caocam_timestamp = Timestamp::where('caocam_name', $selectedUser->caocam_name)
                ->whereDate('date', $currentDate)
                ->first();
            }

            $dates[] = [
                'year'=> $currentDate->year,
                'month' => $currentDate->month,
                'day' => $currentDate->day,
                'weekday' => $weekday,
                'backgroundClass' => $backgroundClass,
                'holidayName' => $holidayName,
                'core_time' => $this->convertMinutesToTime($timecard->core_time ?? null),
                'flex_time' => $this->convertMinutesToTime($timecard->flex_time ?? null),
                'working_hours' => $this->convertMinutesToTime($timecard->working_time ?? null),
                // 'overtime_total' => $this->convertMinutesToTime($timecard->overtime_total ?? null),
                'usually_overtime' => $this->convertMinutesToTime($usuallyOvertime ?? null),
                'total_overtime' => $totalOvertime > 0 ? $this->convertMinutesToTime($totalOvertime) : '-',
                'timecard' => $timecard,
                'daily' => $daily,
                'leave_descriptions' => $leaveDescriptions->pluck('leave_description')->all() ?? null, // 休暇情報を追加
                'overtime_descriptions' => $timecard ? $overtimeDescriptions->pluck('overtime_description')->all() : null,// 残業情報を追加
                'caocam_timestamp' => $caocam_timestamp ?? null, // caocam打刻データを追加
                'note' => $timecard->note ?? null,
            ];


            $currentDate->addDay();
        }

        // ビューにデータを渡す
        return view('pages.labor.time_card', compact(
            'week',
            'dates',
            'hasAdminAccess',
            'departmentId',
            'workplaceId',
            'selectedUserId',
            'selectedUser',
            'users',
            'workplaces',
            'departments',
            'selectedMonthForInput',
            'attendanceInfo',
            'selectedMonthInput',
            'workingDays',
            'formattedRequests',
            'formattedOvertimes',
            'timecard'
        ));
    }

    // 詳細モーダル
    private function applyTimecardLeaveSummary(&$attendanceInfo, object $summary): void
    {
        if (is_array($attendanceInfo)) {
            $attendanceInfo = (object) $attendanceInfo;
        }

        $attendanceInfo->last_month_remaining_leave_days = $summary->last_month_remaining_leave_days;
        $attendanceInfo->last_month_remaining_leave_hours = $summary->last_month_remaining_leave_hours;
        $attendanceInfo->daily_leaves_taken = $summary->daily_leaves_taken;
        $attendanceInfo->hourly_leaves_taken = $summary->hourly_leaves_taken;
        $attendanceInfo->remaining_leave_days = $summary->remaining_leave_days;
        $attendanceInfo->remaining_leave_hours = $summary->remaining_leave_hours;
    }

    private function calculateTimecardLeaveSummary(?User $user, Carbon $selectedMonth): ?object
    {
        if (!$user || !$user->joining_date) {
            return null;
        }

        $workingHourInHours = $this->workingHourInHoursForTimecard($user);
        $hireDate = Carbon::parse($user->joining_date)->startOfDay();
        $periodStart = $selectedMonth->copy()->startOfMonth()->addDays(15)->startOfDay();
        $periodEnd = $periodStart->copy()->addMonth()->subDay()->endOfDay();
        $baseDate = $this->resolveTimecardLeaveBaseDate($hireDate, $periodStart);
        $baseEndDate = $baseDate->copy()->addYear()->subDay()->endOfDay();
        $previousPeriodEnd = $periodStart->copy()->subDay()->endOfDay();
        $usageBeforeEnd = $previousPeriodEnd->lt($baseDate)
            ? $baseDate->copy()->subDay()->endOfDay()
            : ($previousPeriodEnd->lt($baseEndDate) ? $previousPeriodEnd : $baseEndDate->copy());
        $currentUsageEnd = $periodEnd->lt($baseEndDate) ? $periodEnd : $baseEndDate->copy();

        $leaveInfo = LeaveInfo::where('user_id', $user->id)
            ->whereDate('base_date', $baseDate->format('Y-m-d'))
            ->first()
            ?? LeaveInfo::where('user_id', $user->id)
                ->whereYear('base_date', $baseDate->year)
                ->first();
        $addedLeaves = (int) ($leaveInfo->added_leaves ?? LeaveBalanceCalculator::addedLeavesForBaseDate($hireDate, $baseDate));
        $carriedLeaves = $leaveInfo && $leaveInfo->carried_leaves !== null
            ? (int) $leaveInfo->carried_leaves
            : $this->calculateTimecardCarryInLeaves($user, $baseDate, $workingHourInHours);
        $totalLeaveGrant = $leaveInfo && $leaveInfo->total_leaves !== null
            ? (int) $leaveInfo->total_leaves
            : $addedLeaves + $carriedLeaves;
        $usageBefore = $this->paidLeaveUsageForTimecardPeriod($user->id, $baseDate, $usageBeforeEnd, $workingHourInHours);
        $currentUsage = $this->paidLeaveUsageForTimecardPeriod($user->id, $periodStart, $currentUsageEnd, $workingHourInHours);
        $lastMonthRemainingLeaveDays = max(0, $totalLeaveGrant - $usageBefore->total_days);
        $remainingLeaveDays = max(0, $lastMonthRemainingLeaveDays - $currentUsage->total_days);

        Log::info('timecard_leave_summary', [
            'user_id' => $user->id,
            'user_name' => $user->full_name ?? null,
            'leave_consumption_order' => SystemSetting::leaveConsumptionOrder(),
            'period_start' => $periodStart->toDateString(),
            'period_end' => $periodEnd->toDateString(),
            'base_date' => $baseDate->toDateString(),
            'base_end_date' => $baseEndDate->toDateString(),
            'carried_leaves' => $carriedLeaves,
            'added_leaves' => $addedLeaves,
            'total_leave_grant' => $totalLeaveGrant,
            'used_before_current_month' => $usageBefore->total_days,
            'current_month_used' => $currentUsage->total_days,
            'last_month_remaining_leave_days' => $lastMonthRemainingLeaveDays,
            'remaining_leave_days' => $remainingLeaveDays,
        ]);

        return (object) [
            'last_month_remaining_leave_days' => $lastMonthRemainingLeaveDays,
            'last_month_remaining_leave_hours' => $this->remainingHourlyLeaveHours($lastMonthRemainingLeaveDays, $usageBefore->hourly_hours, $workingHourInHours),
            'daily_leaves_taken' => $currentUsage->full_day_count,
            'hourly_leaves_taken' => $currentUsage->hourly_hours,
            'remaining_leave_days' => $remainingLeaveDays,
            'remaining_leave_hours' => $this->remainingHourlyLeaveHours($remainingLeaveDays, $currentUsage->hourly_hours, $workingHourInHours),
        ];
    }

    private function calculateTimecardCarryInLeaves(User $user, Carbon $targetBaseDate, float $workingHourInHours): int
    {
        $hireDate = Carbon::parse($user->joining_date)->startOfDay();
        $baseDateTemplate = $this->resolveEmployeeBaseDateTemplate($hireDate);
        $startYear = min(Carbon::now()->year - 3, $targetBaseDate->year);
        $endYear = $targetBaseDate->year;
        $leaveConsumptionOrder = SystemSetting::leaveConsumptionOrder();
        $leavePersonInfos = LeaveInfo::whereBetween('base_date', [
            Carbon::create($startYear, 1, 1)->startOfDay(),
            Carbon::create($endYear, 12, 31)->endOfDay(),
        ])
            ->where('user_id', $user->id)
            ->get();
        $previousYearCarryOut = null;

        for ($year = $startYear; $year <= $endYear; $year++) {
            $baseDate = Carbon::create($year, $baseDateTemplate->month, $baseDateTemplate->day, 0, 0, 0);
            $leaveInfo = $leavePersonInfos->first(function ($info) use ($baseDate) {
                return Carbon::parse($info->base_date)->isSameDay($baseDate);
            }) ?? $leavePersonInfos->first(function ($info) use ($year) {
                return $info->base_date && Carbon::parse($info->base_date)->year === (int) $year;
            });
            $addedLeaves = (int) ($leaveInfo->added_leaves ?? LeaveBalanceCalculator::addedLeavesForBaseDate($hireDate, $baseDate));

            if ($leaveInfo && $leaveInfo->carried_leaves !== null) {
                $carriedLeaves = (int) $leaveInfo->carried_leaves;
            } else {
                $carriedLeaves = (int) ($previousYearCarryOut ?? 0);
            }

            if ($baseDate->isSameDay($targetBaseDate)) {
                return $carriedLeaves;
            }

            $usedLeaves = $this->paidLeaveUsageForTimecardPeriod(
                $user->id,
                $baseDate,
                $baseDate->copy()->addYear()->subDay()->endOfDay(),
                $workingHourInHours
            )->total_days;
            $previousYearCarryOut = SystemSetting::carriedLeavesAfterConsumption(
                $addedLeaves,
                $usedLeaves,
                $carriedLeaves,
                $leaveConsumptionOrder,
                20
            );

            Log::debug('timecard_leave_carry_year', [
                'user_id' => $user->id,
                'year' => $year,
                'base_date' => $baseDate->toDateString(),
                'carried_in' => $carriedLeaves,
                'added_leaves' => $addedLeaves,
                'used_leaves' => $usedLeaves,
                'carried_out' => $previousYearCarryOut,
                'leave_consumption_order' => $leaveConsumptionOrder,
            ]);
        }

        return 0;
    }

    private function paidLeaveUsageForTimecardPeriod(
        int $userId,
        Carbon $startDate,
        Carbon $endDate,
        float $workingHourInHours
    ): object {
        if ($startDate->gt($endDate)) {
            return (object) [
                'full_day_count' => 0,
                'hourly_hours' => 0,
                'hourly_equivalent_days' => 0,
                'total_days' => 0,
            ];
        }

        $workingHourInHours = max(1, $workingHourInHours);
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
                $query->where('is_paid', 1);
            })
            ->where('state', 1)
            ->whereNull('deleted_at')
            ->with('leave_type')
            ->get();
        $usedDayDates = collect();
        $usedHours = 0;

        foreach ($leaveRequests as $leave) {
            $leaveStart = Carbon::parse($leave->leave_start_at);
            $leaveEnd = Carbon::parse($leave->leave_end_at);
            $overlapStart = $leaveStart->greaterThan($startDate) ? $leaveStart->copy() : $startDate->copy();
            $overlapEnd = $leaveEnd->lessThan($endDate) ? $leaveEnd->copy() : $endDate->copy();

            if ($overlapStart->gt($overlapEnd)) {
                continue;
            }

            if ($leave->leave_type->is_day) {
                for ($date = $overlapStart->copy()->startOfDay(); $date->lte($overlapEnd); $date->addDay()) {
                    $usedDayDates->push($date->toDateString());
                }

                continue;
            }

            for ($date = $overlapStart->copy()->startOfDay(); $date->lte($overlapEnd); $date->addDay()) {
                $dailyStart = $date->isSameDay($overlapStart) ? $overlapStart->copy() : $date->copy()->startOfDay();
                $dailyEnd = $date->isSameDay($overlapEnd) ? $overlapEnd->copy() : $date->copy()->endOfDay();
                $usedHours += floor($this->paidLeaveMinutesExcludingLunch($dailyStart, $dailyEnd) / 60);
            }
        }

        $fullDayCount = $usedDayDates->unique()->count();
        $hourlyEquivalentDays = (int) ceil($usedHours / $workingHourInHours);

        return (object) [
            'full_day_count' => $fullDayCount,
            'hourly_hours' => $usedHours,
            'hourly_equivalent_days' => $hourlyEquivalentDays,
            'total_days' => $fullDayCount + $hourlyEquivalentDays,
        ];
    }

    private function paidLeaveMinutesExcludingLunch(Carbon $start, Carbon $end): int
    {
        if ($start->gte($end)) {
            return 0;
        }

        $minutes = $start->diffInMinutes($end);
        $noonStart = $start->copy()->setTime(12, 0);
        $noonEnd = $start->copy()->setTime(13, 0);

        if ($start->lt($noonEnd) && $end->gt($noonStart)) {
            $lunchOverlapStart = $start->gt($noonStart) ? $start : $noonStart;
            $lunchOverlapEnd = $end->lt($noonEnd) ? $end : $noonEnd;
            $minutes -= max(0, $lunchOverlapStart->diffInMinutes($lunchOverlapEnd));
        }

        return max(0, $minutes);
    }

    private function resolveTimecardLeaveBaseDate(Carbon $hireDate, Carbon $periodStart): Carbon
    {
        $baseDateTemplate = $this->resolveEmployeeBaseDateTemplate($hireDate);
        $baseDate = Carbon::create($periodStart->year, $baseDateTemplate->month, $baseDateTemplate->day, 0, 0, 0);

        if ($periodStart->lt($baseDate)) {
            $baseDate->subYear();
        }

        return $baseDate;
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

    private function workingHourInHoursForTimecard(User $user): float
    {
        if (!$user->working_hour) {
            return 8.0;
        }

        $workingHourSeconds = strtotime($user->working_hour) - strtotime('00:00:00');

        return max(1.0, $workingHourSeconds / 3600);
    }

    private function remainingHourlyLeaveHours(int $remainingLeaveDays, int $usedHourlyHours, float $workingHourInHours): int
    {
        $hourLimit = (int) ($workingHourInHours * min(5, max(0, $remainingLeaveDays)));

        if ($hourLimit <= 0) {
            return 0;
        }

        $usedRemainder = $usedHourlyHours % (int) max(1, $workingHourInHours);

        return $usedRemainder === 0 ? $hourLimit : max(0, $hourLimit - $usedRemainder);
    }

    public function show(Request $request, $selectedDate)
    {
        $loginUserId = Auth::id();
        $selectedUserId = $request->query('user_id', $loginUserId);
        // Log::debug('リクエスト内容: ', $request->all());

        $timeCard = TimeCard::with(['laborApprover', 'managerApprover'])
        -> where('work_date', $selectedDate)
        ->where('user_id', $selectedUserId)
        ->whereHas('daily', function ($query) {
            $query->where('state', '!=', 0); // stateが0（下書き）でないデータのみ取得
        })
        ->first();

        if ($timeCard) {
            // 承認者データの取得（リレーションを利用）
            $laborApprover = $timeCard->laborApprover;
            $managerApprover = $timeCard->managerApprover;

            $laborPositionName = $laborApprover->position->position ?? '-';
            $managerPositionName = $managerApprover->position->position ?? '-';
            $timeCardData =  [
                'id' => $timeCard->id,
                'start_at' => $timeCard->start_at,
                'rest_start_at' => $timeCard->rest_start_at,
                'rest_end_at' => $timeCard->rest_end_at,
                'end_at' => $timeCard->end_at,
                'working_time' => $this->convertMinutesToTime($timeCard->working_time ?? null),
                'overtime_total' => $this->convertMinutesToTime($timeCard->overtime_total ?? null),
                'night_work' => $this->convertMinutesToTime($timeCard->night_work ?? null),
                'night_overtime' => $this->convertMinutesToTime($timeCard->night_overtime ?? null),
                'approval_labor_user' => $laborApprover->full_name ?? '-',
                'approval_manager_user' => $managerApprover->full_name ?? '-',
                'approval_labor_position' => $laborPositionName ?? '-',
                'approval_manager_position' => $managerPositionName ?? '-',
                'approval_labor_at' => $timeCard->approval_labor_at ,
                'approval_manager_at' => $timeCard->approval_manager_at,
                'note' => $timeCard->note ?? '',
        ];
        // Log::debug('timeCardData: ', $timeCardData);
        // 残業データの取得
        $overtimeRequests = OvertimeRequest::where('user_id', $selectedUserId)
            ->with(['confirmed1User', 'confirmed2User'])
            ->where(function ($query) use ($selectedDate) {
                $query  ->whereDate('overtime_start_at', '<=', $selectedDate)
                        ->whereDate('overtime_end_at', '>=', $selectedDate);
            })
            ->where('state', 1)
            ->get();
        $overtimeData = $overtimeRequests->map(function ($overtime) {
            return [
                'id' => $overtime->id,
                'start_at' =>  Carbon::parse($overtime->overtime_start_at)->format('Y/m/d H:i'),
                'end_at' =>  Carbon::parse($overtime->overtime_end_at)->format('Y/m/d H:i'),
                'note' => $overtime->note,
                'confirmed1_by'=>$overtime->confirmed1User->full_name ?? '-',
                'confirmed1_at'=> Carbon::parse($overtime->confirmed1_at)->format('Y/m/d'),
                'confirmed2_by'=>$overtime->confirmed2User->full_name?? '-',
                'confirmed2_at'=> Carbon::parse($overtime->confirmed2_at)->format('Y/m/d'),
            ];
        });
        // 必要なデータを整形
        $vacationRequests = LeaveRequest::where('user_id', $selectedUserId)
            ->with(['confirmed1User', 'confirmed2User'])
            ->where(function ($query) use ($selectedDate) {
                $query  ->whereDate('leave_start_at', '<=', $selectedDate)
                        ->whereDate('leave_end_at', '>=', $selectedDate);
            })
            ->where('state', 1)
            ->get();
            
        $vacationData = $vacationRequests->map(function ($vacation) {
            return [
                'id' => $vacation->id,
                'start_at' => Carbon::parse($vacation->leave_start_at)->format('Y/m/d H:i'),
                'end_at' => Carbon::parse($vacation->leave_end_at)->format('Y/m/d H:i'),
                'note' => $vacation->note,
                'confirmed1_by' => $vacation->confirmed1User->full_name?? '-',
                'confirmed1_at' => Carbon::parse($vacation->confirmed1_at)->format('Y/m/d'),
                'confirmed2_by' => $vacation->confirmed2User->full_name?? '-',
                'confirmed2_at' => Carbon::parse($vacation->confirmed2_at)->format('Y/m/d'),
                'is_day' => $vacation->leave_type->is_day,
                'is_paid' => $vacation->leave_type->is_paid,
                'type' => $vacation->leave_type->type,
            ];
        });

        // 「日報を承認する」ボタンを表示するかどうか
        $user_auth = Auth::user()->daily_auth;
        $daily_approval = [
            'approval' => 0,
            'daily_id' => null,
        ];
        if($timeCard->daily->state != 0) { // 労務管理者には自分の日報の承認ができるようにする
            if($user_auth == 'labor' && $timeCard->approval_labor_at == null) {
                $daily_approval = [
                    'approval' => 1,
                    'daily_id' => $timeCard->daily->id,
                ];
            } else if($user_auth == 'manager' && $timeCard->approval_manager_at == null && $timeCard->user->department == Auth::user()->department && $loginUserId != $selectedUserId) {
                $daily_approval = [
                    'approval' => 1,
                    'daily_id' => $timeCard->daily->id,
                ];
            }
        }

        return response()->json([
            'timeCard' => $timeCardData,
            'overtime' => $overtimeData,
            'vacation' => $vacationData,
            'daily_approval' => $daily_approval,
        ]);

        }else{
            // 残業データの取得
            $overtimeRequests = OvertimeRequest::where('user_id', $selectedUserId)
                ->with(['confirmed1User', 'confirmed2User'])
                ->where(function ($query) use ($selectedDate) {
                    $query  ->whereDate('overtime_start_at', '<=', $selectedDate)
                            ->whereDate('overtime_end_at', '>=', $selectedDate);
                })
                ->where('state', 1)
                ->get();
            $overtimeData = $overtimeRequests->map(function ($overtime) {
                return [
                    'id' => $overtime->id,
                    'start_at' =>  Carbon::parse($overtime->overtime_start_at)->format('Y/m/d H:i'),
                    'end_at' =>  Carbon::parse($overtime->overtime_end_at)->format('Y/m/d H:i'),
                    'note' => $overtime->note,
                    'confirmed1_by'=>$overtime->confirmed1User->full_name ?? '-',
                    'confirmed1_at'=> Carbon::parse($overtime->confirmed1_at)->format('Y/m/d H:i'),
                    'confirmed2_by'=>$overtime->confirmed2User->full_name ?? '-',
                    'confirmed2_at'=> Carbon::parse($overtime->confirmed2_at)->format('Y/m/d H:i'),
                ];
            });
            // 必要なデータを整形
            $vacationRequests = LeaveRequest::where('user_id', $selectedUserId)
                ->with(['confirmed1User', 'confirmed2User'])
                ->where(function ($query) use ($selectedDate) {
                    $query  ->whereDate('leave_start_at', '<=', $selectedDate)
                            ->whereDate('leave_end_at', '>=', $selectedDate);
                })
                ->where('state', 1)
                ->get();

            $vacationData = $vacationRequests->map(function ($vacation) {
                return [
                    'id' => $vacation->id,
                    'start_at' => Carbon::parse($vacation->leave_start_at)->format('Y/m/d H:i'),
                    'end_at' => Carbon::parse($vacation->leave_end_at)->format('Y/m/d H:i'),
                    'note' => $vacation->note,
                    'confirmed1_by' => $vacation->confirmed1User->full_name?? '-',
                    'confirmed1_at' => Carbon::parse($vacation->confirmed1_at)->format('Y/m/d'),
                    'confirmed2_by' => $vacation->confirmed2User->full_name?? '-',
                    'confirmed2_at' => Carbon::parse($vacation->confirmed2_at)->format('Y/m/d'),
                    'state' => $vacation->state,
                    'is_day' => $vacation->leave_type->is_day,
                    'is_paid' => $vacation->leave_type->is_paid,
                    'type' => $vacation->leave_type->type,
                ];
            });
            return response()->json([
                'overtime' => $overtimeData,
                'vacation' => $vacationData
            ]);
        }
    }



public function confirm(Request $request)
{
    // 選択されたユーザーID
    $userIds = $request->input('user_ids');
    if (empty($userIds)) {
        return back()->with('error', '少なくとも1人のユーザーを選択してください。');
    }

    // 勤怠を確定する月
    // GETリクエストからデータを取得
    $month = $request->input('month'); // 例: "2025-01"
    
    // 月の形式を変換（例: '2025年01月' → '2025-01-01'）
    try {
        $formattedMonth = Carbon::createFromFormat('Y-m', $month)->startOfMonth()->format('Y-m-16');
    } catch (\Exception $e) {
        return redirect()->back()->with('error', '日付形式が正しくありません。');
    }


    $startOfRange = Carbon::parse($formattedMonth)->startOfMonth()->addDays(15);
    $endOfRange = $startOfRange->copy()->addMonth()->subDay()->endOfDay();
    

    foreach ($userIds as $userId) {
        // 勤怠データの取得・計算
        $timecardData = DB::table('timecards')
            ->join('dailies', 'timecards.id', '=', 'dailies.timecard_id')
            ->where('timecards.user_id',$userId) // テーブル名を追加
            ->whereBetween('timecards.work_date', [$startOfRange, $endOfRange])
            ->where('dailies.state', '!=', 0)
            ->get();
        // ここで勤怠情報を集計（例: 勤務時間、残業時間など）
        $workingTime = $timecardData->sum('working_time');
        $coreTime = $timecardData->sum('core_time');
        $flexTime = $timecardData->sum('flex_time');
        $overtime = $timecardData->sum('overtime_total');
        $holidayWork = $timecardData->sum('holiday_work');
        $nightOvertime = $timecardData->sum('night_overtime');
        $nightWork = $timecardData->sum('night_work') ;
        $holidayOvertime = $timecardData->sum('holiday_overtime') ;
        $statutoryHolidayWork = $timecardData->sum('statutory_holidays_work') ;
        $statutoryHolidayOvertime = $timecardData->sum('statutory_holidays_overtime') ;


        // 前月のwork_monthを計算
        $lastMonthStart = Carbon::parse($formattedMonth)->subMonth()->startOfMonth();
        $lastWorkMonth = $lastMonthStart->format('Y-m-16'); // "2024-01-16" の形式

        // 前月データを取得 (例: monthly_work_infos テーブル)
        $previousLeave = DB::table('monthly_work_infos')
            ->where('user_id', $userId)
            ->where('work_month', $lastWorkMonth)
            ->first();

        // 前月残日数と残時間を設定
        $lastMonthRemainingLeaveDays = $previousLeave->remaining_leave_days ?? 0;
        $lastMonthRemainingLeaveHours = $previousLeave->remaining_leave_hours ?? 0;

        // 現在の休暇データを取得
        $currentLeaveData = DB::table('leave_requests')
            ->where('state', 1)
            ->whereNull('deleted_at')
            ->where('user_id', $userId)
            ->where(function ($query) use ($startOfRange, $endOfRange) {
                $query->whereBetween('leave_start_at', [$startOfRange, $endOfRange])
                    ->orWhereBetween('leave_end_at', [$startOfRange, $endOfRange]);
            })
            ->get();

        // 所定勤務時間の取得
        $user_obj = User::find($userId);
        $workingHourSeconds = strtotime($user_obj->working_hour ?? '08:00:00') - strtotime('00:00:00');
        $workingHourInHours = $workingHourSeconds / 3600;

        // 有給種別（時間有給と一日有給）の取得
        $hourlyLeaveTypeIds = DB::table('leave_types')
            ->where('is_paid', 1)
            ->where('is_day', 0)
            ->pluck('id');
        $dailyLeaveTypeIds = DB::table('leave_types')
            ->where('is_paid', 1)
            ->where('is_day', 1)
            ->pluck('id');

        // 時間有給と一日有給の消化数を初期化
        $totalDailyLeaveDays = 0; // 消化日数
        $totalHourlyLeaveMinutes = 0; // 消化時間（分単位）
        $additionalCoreMinutes = 0;
        $additionalFlexMinutes = 0;

        // 現在の休暇データをループして集計
        foreach ($currentLeaveData as $leave) {
            $leaveStart = Carbon::parse($leave->leave_start_at);
            $leaveEnd = Carbon::parse($leave->leave_end_at);

            if (in_array($leave->leave_type_id, $hourlyLeaveTypeIds->toArray())) {
                // 時間有給の分数を計算（複数日対応）
                $currentDate = $leaveStart->copy()->startOfDay();

                while ($currentDate->lte($leaveEnd)) {
                    $dailyStart = $currentDate->isSameDay($leaveStart) ? $leaveStart->copy() : $currentDate->copy()->startOfDay();
                    $dailyEnd = $currentDate->isSameDay($leaveEnd) ? $leaveEnd->copy() : $currentDate->copy()->endOfDay();

                    $noonStart = $currentDate->copy()->setTime(12, 0);
                    $noonEnd = $currentDate->copy()->setTime(13, 0);
                    $coreStart = $currentDate->copy()->setTime(10, 0);
                    $coreEnd = $currentDate->copy()->setTime(16, 0);

                    $loopStart = $dailyStart->copy();
                    while ($loopStart < $dailyEnd) {
                        $currentMinute = $loopStart->copy()->addMinute();
                        if (!($loopStart->format('H:i') >= '12:00' && $loopStart->format('H:i') < '13:00')) {
                            $totalHourlyLeaveMinutes++;
                            if ($loopStart >= $coreStart && $loopStart < $coreEnd) {
                                $additionalCoreMinutes++;
                            } else {
                                $additionalFlexMinutes++;
                            }
                        }
                        $loopStart = $currentMinute;
                    }

                    $currentDate->addDay();
                }
            } elseif (in_array($leave->leave_type_id, $dailyLeaveTypeIds->toArray())) {
                // 日単位の消化計算
                $currentDate = $leaveStart->copy()->startOfDay();

                while ($currentDate->lte($leaveEnd)) {
                    $totalDailyLeaveDays++;
                    $additionalCoreMinutes += min(5, $workingHourInHours) * 60;
                    $additionalFlexMinutes += max(0, $workingHourInHours - 5) * 60;
                    $currentDate->addDay();
                }
            }
        }

        // 集計値に休暇分を加算
        $workingTime += ($additionalCoreMinutes + $additionalFlexMinutes);
        $coreTime += $additionalCoreMinutes;
        $flexTime += $additionalFlexMinutes;

        // 消化済みの日数と時間を計算
        $usedLeaveDays = $totalDailyLeaveDays; // 消化日数
        $usedLeaveHours = floor($totalHourlyLeaveMinutes / 60); // 消化時間（時間単位）

        // 前月残日数・残時間から消化分を引いた結果を計算
        $remainingLeaveDays = $lastMonthRemainingLeaveDays - $usedLeaveDays;
        $remainingLeaveHours = $lastMonthRemainingLeaveHours - $usedLeaveHours;

        // 上記計算済みデータを以下に代入
        $dailyLeavesTaken = $usedLeaveDays;
        $hourlyLeavesTaken = $usedLeaveHours;

        $timecardLeaveSummary = $this->calculateTimecardLeaveSummary($user_obj, Carbon::parse($formattedMonth)->startOfMonth());
        if ($timecardLeaveSummary) {
            $lastMonthRemainingLeaveDays = $timecardLeaveSummary->last_month_remaining_leave_days;
            $lastMonthRemainingLeaveHours = $timecardLeaveSummary->last_month_remaining_leave_hours;
            $dailyLeavesTaken = $timecardLeaveSummary->daily_leaves_taken;
            $hourlyLeavesTaken = $timecardLeaveSummary->hourly_leaves_taken;
            $remainingLeaveDays = $timecardLeaveSummary->remaining_leave_days;
            $remainingLeaveHours = $timecardLeaveSummary->remaining_leave_hours;
        }


        // `monthly_work_infos` テーブルにデータを保存
        DB::table('monthly_work_infos')->updateOrInsert(
            ['user_id' => $userId, 'work_month' => $formattedMonth],
            [
                'work_days' => $timecardData->count(),
                'working_time' => $workingTime,
                'core_time' => $coreTime,
                'flex_time' => $flexTime,
                'overtime' => $overtime,
                'night_work' => $nightWork,
                'night_overtime' => $nightOvertime,
                'holiday_work' => $holidayWork,
                'holiday_overtime' => $holidayOvertime,
                'statutory_holidays_work' => $statutoryHolidayWork,
                'statutory_holidays_overtime' => $statutoryHolidayOvertime,
                'last_month_remaining_leave_days' => $lastMonthRemainingLeaveDays,
                'last_month_remaining_leave_hours' => $lastMonthRemainingLeaveHours,
                'daily_leaves_taken' => $dailyLeavesTaken,
                'hourly_leaves_taken' => $hourlyLeavesTaken,
                'remaining_leave_days' => $remainingLeaveDays,
                'remaining_leave_hours' => $remainingLeaveHours,
                'closing_date' => now(),
                'updated_at' => now(),
            ] + (DB::table('monthly_work_infos')->where('user_id', $userId)->where('work_month', $formattedMonth)->exists()
            ? [] // 既存の場合は何も追加しない
            : ['created_at' => now()] // 新規の場合のみ `created_at` を追加
        )
        );
    }

    return back()->with('success', '勤怠を確定しました。');
}




    // 分を時間と分に変換するヘルパーメソッド
private function convertMinutesToTime($minutes)
{
    if (is_null($minutes) || $minutes < 0) {
        return '-';
    }
    $hours = floor($minutes / 60);
    $remainingMinutes = $minutes % 60;
    return sprintf('%d:%02d', $hours, $remainingMinutes);
}

    //備考
    public function store(Request $request): RedirectResponse
    {
        try {
            // dd($request->all()); // 必要に応じて有効化して確認
            DB::beginTransaction();

            $request->validate([
                'note' => ['nullable', 'string', 'max:255'],
            ], [
                'note.nullable' => '登録できる文字数制限を超えています。',
            ]);

            $timecard_id = $request->input('timecard_id');
            $note = $request->input('note');
            $user_id = $request->input('user_id');
            $work_date = $request->input('work_date');

            // --- 残業データ取り込み処理（DBから先に取得） ---
            $overtimes = DB::table('overtime_requests')
                ->where('user_id', $user_id)
                ->whereDate('overtime_start_at', $work_date)
                ->where('state', 1)
                ->whereNull('deleted_at')
                ->orderBy('overtime_start_at')
                ->get();
                
            // dd($overtimes);
            $overtime1_start = null;
            $overtime1_end = null;
            $overtime2_start = null;
            $overtime2_end = null;

            foreach ($overtimes as $index => $ot) {
                if ($index === 0) {
                    $overtime1_start = $ot->overtime_start_at;
                    $overtime1_end   = $ot->overtime_end_at;
                } elseif ($index === 1) {
                    $overtime2_start = $ot->overtime_start_at;
                    $overtime2_end   = $ot->overtime_end_at;
                } else {
                    // 2件以上は無視（必要ならマージ処理を実装）
                }
            }
            // Log::debug('リクエスト overtime debug', [
            //     'overtime1_start_at' => $overtime1_start,
            //     'overtime1_end_at'   => $overtime1_end,
            //     'overtime2_start_at' => $overtime2_start,
            //     'overtime2_end_at'   => $overtime2_end,
            // ]);

            $note_total_minutes = 0;

            if ($overtime1_start && $overtime1_end) {
                $start = strtotime($overtime1_start);
                $end   = strtotime($overtime1_end);
                $diff  = abs($end - $start) / 60; // 絶対値で安全
                $note_total_minutes += $diff;
            }

            if ($overtime2_start && $overtime2_end) {
                $start = strtotime($overtime2_start);
                $end   = strtotime($overtime2_end);
                $diff  = abs($end - $start) / 60;
                $note_total_minutes += $diff;
            }

            if ($note_total_minutes === 0) {
                $note_total_minutes = null;
            }


            // デバッグログ（開発時のみ）
            \Log::debug('備考登録: payload', [
                'timecard_id' => $timecard_id,
                'user_id' => $user_id,
                'work_date' => $work_date,
                'overtime1_start' => $overtime1_start,
                'overtime1_end' => $overtime1_end,
                'overtime2_start' => $overtime2_start,
                'overtime2_end' => $overtime2_end,
                'overtime_total' => $note_total_minutes,
            ]);

            if ($timecard_id !== null) {
                // 既存データの更新（備考 + 残業欄も更新するならここに追加）
                Timecard::where('id', $timecard_id)->update([
                    'note' => $note,
                    // 必要なら既存timecardの残業欄も更新する:
                    'overtime1_start_at' => $overtime1_start,
                    'overtime1_end_at'   => $overtime1_end,
                    'overtime2_start_at' => $overtime2_start,
                    'overtime2_end_at'   => $overtime2_end,
                    'overtime_total'     => $note_total_minutes,
                ]);
            } else {
                $timecard = Timecard::create([
                    'user_id' => $user_id,
                    'work_date' => $work_date,
                    'note' => $note,
                    'overtime1_start_at' => $overtime1_start,
                    'overtime1_end_at'   => $overtime1_end,
                    'overtime2_start_at' => $overtime2_start,
                    'overtime2_end_at'   => $overtime2_end,
                    'overtime_total' => $note_total_minutes,
                ]);

                Daily::create([
                    'user_id' => $user_id,
                    'timecard_id' => $timecard->id,
                    'state' => 99,
                ]);
            }

            DB::commit();

            return redirect()->back()->with('success', '備考が登録されました。');

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            \Log::error($e); // スタックトレースも出す
            return redirect()->back()->withInput()->with('error', implode("\n", $e->validator->errors()->all()));
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error($e); // スタックトレースをログに
            // 開発時は詳細メッセージを返す（本番では消す）
            return redirect()->back()->withInput()->with('error', 'エラーが発生しました: ' . $e->getMessage());
        }
    }

}
