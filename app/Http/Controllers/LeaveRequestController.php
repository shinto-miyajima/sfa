<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Workplace;
use App\Models\Department;
use App\Models\LeaveType;
use App\Models\LeaveInfo;
use App\Models\LeaveRequest;
use App\Models\Holiday;
use App\Models\SystemSetting;
use App\Services\LeaveBalanceCalculator;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Carbon\CarbonInterval;
use Carbon\CarbonPeriod;
use Illuminate\Container\Attributes\Log as AttributesLog;
use Yasumi\Yasumi;

class LeaveRequestController extends Controller
{
    public function store(Request $request)
    {
        $paid_checkbox = $request->input('paid_checkbox');
        $leaveTypeId = $request->input('leave_type_id');
        $leave_types = $request->input('leave_types');
        $radio = $request->input('day');
        $isDayLeave = in_array($leaveTypeId, [1, 2, 3, 5, 6, 7]); // 例：一日休暇
        $isHourLeave = in_array($leaveTypeId, [4, 8, 9, 10]);     // 例：時間休暇
        //dd($leave_types);

        if ($leave_types == 1) {
            // 一日休暇のバリデーションチェック
            $rules['leave_type_id'][] = 'required';
            $messages['leave_type_id.required'] = "休暇タイプを選択して下さい";

            if (in_array($radio, ['day', 'range'])) {
                $field = $radio === 'day' ? 'leave_date_day' : 'leave_range_day';
                $label = $radio === 'day' ? '一日休暇を取得する日付' : '一日休暇を取得する範囲の日付';

                $rules[$field][] = 'required';
                $messages["{$field}.required"] = "{$label}を選択して下さい";
            }

            $rules['day_note'][] = 'required';
            $messages['day_note.required'] = "一日休暇の備考を入力して下さい";
        } elseif ($leave_types == 0) {
            // 時間休暇のバリデーションチェック
            $rules = [
                'leave_type_id' => ['required'],
                'leave_date_hour' => ['required'],
                'leave_start' => ['required'],
                'leave_end' => ['required'],
                'time_note' => ['required'],
            ];
            $messages = [
                'leave_type_id.required' => '休暇タイプを選択して下さい',
                'leave_date_hour.required' => '取得日を選択して下さい',
                'leave_start.required' => '時間休暇の開始時間を選択して下さい',
                'leave_end.required' => '時間休暇の終了時間を選択して下さい',
                'time_note.required' => '時間休暇の備考を入力して下さい',
            ];
        }

        $validator = Validator::make($request->all(), $rules, $messages);

        $validator->after(function ($validator) use ($request, $leave_types) {
            if ($leave_types == 0) {
                $leave_start = Carbon::parse($request['leave_start']);
                $leave_end = Carbon::parse($request['leave_end']);

                if ($leave_start->timestamp >= $leave_end->timestamp) {
                    $validator->errors()->add('leave_start', '開始時間は終了時間より前の時間を選択してください');
                }
            }
        });

        if ($validator->fails()) {
            $errorMessage = implode('<br>', $validator->errors()->all());
            return redirect()->route('dashboard')->withInput()->with([
                'error' => $errorMessage,
                'open_modal' => true,
                'leave_mode' => $isDayLeave ? 'day' : ($isHourLeave ? 'hour' : null),
            ]);
        }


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
        Log::info('baseDate'. $baseDate);
        Log::debug('リクエスト内容', $request->all());

        // 日付処理
        if ($request->day === 'day') {
            // \Log::debug('leave_date_dayのチェック', [
            //     '値' => $request->leave_date_day,
            //     'empty' => empty($request->leave_date_day),
            //     'isset' => isset($request->leave_date_day),
            // ]);

            // if (empty($request->leave_date_day)) {
            //     throw new \Exception('leave_date_day が空です');
            // }
            $startDate = Carbon::parse($request->leave_date_day)->startOfDay();
            $endDate = $startDate->copy()->endOfDay();
        } elseif ($request->day === 'range') {
            $dateRange = explode(' から ', $request->leave_range_day);

            if (count($dateRange) !== 2) {
                return redirect()->route('dashboard')->withInput()->with([
                    'error' => '休暇申請の日付範囲が正しくありません（範囲選択の場合は2日以上申請してください）',
                    'open_modal' => true,
                    'leave_mode' => 'range',
                ]);
            }

            try {
                $startDate = Carbon::parse(trim($dateRange[0]))->startOfDay();
                $endDate = Carbon::parse(trim($dateRange[1]))->endOfDay();
            } catch (\Exception $e) {
                return redirect()->route('dashboard')->withInput()->with([
                    'error' => '休暇申請の日付が不正です。',
                    'open_modal' => true,
                    'leave_mode' => 'range',
                ]);
            }
        }
        if ($request->leave_date_hour) {
            $leaveDateHour = Carbon::createFromFormat('Y-m-d', $request->leave_date_hour);
            $startDate = Carbon::parse($leaveDateHour->format('Y-m-d') . ' ' . $request->leave_start);
            $endDate = Carbon::parse($leaveDateHour->format('Y-m-d') . ' ' . $request->leave_end);
        }

        if (!$startDate || !$endDate) {
            return redirect()->route('dashboard')->withInput()->with([
                'error' => "休暇申請に必要な日付情報が不足しています。",
                'open_modal' => true,
                'leave_mode' => $isDayLeave ? 'day' : ($isHourLeave ? 'hour' : null),
            ]);
        }

        $base = $baseDate->copy(); // ← ループ用の基準日

        while (!($startDate->between($base, $base->copy()->addYear()->subDay()) ||
                $endDate->between($base, $base->copy()->addYear()->subDay()->endOfDay()))) {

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
            return redirect()->route('dashboard')->withInput()->with([
                'error' => 'ユーザーが見つかりません。',
                'open_modal' => true,
                'leave_mode' => $isDayLeave ? 'day' : ($isHourLeave ? 'hour' : null),
            ]);
        }

        $workingHourInHours = $this->workingHourInHoursForUser($user);
        $requestLeaveSummary = $this->buildLeaveUsageSummary($user, (int) $baseDate->year);

        Log::info('[LeaveRequestLimit] yearly summary', [
            'user_id' => $request->user_id,
            'leave_type_id' => $request->leave_type_id,
            'start' => $startDate?->format('Y-m-d H:i:s'),
            'end' => $endDate?->format('Y-m-d H:i:s'),
            'base_date' => $baseDate->format('Y-m-d'),
            'base_end_date' => $baseEndDate->format('Y-m-d'),
            'summary_found' => (bool) $requestLeaveSummary,
            'carried_leaves' => $requestLeaveSummary->carried_leaves ?? null,
            'added_leaves' => $requestLeaveSummary->added_leaves ?? null,
            'total_leaves' => $requestLeaveSummary->total_leaves ?? null,
            'full_day_leaves_taken' => $requestLeaveSummary->full_day_leaves_taken ?? null,
            'hourly_leaves_taken' => $requestLeaveSummary->hourly_leaves_taken ?? null,
            'total_consumed_leaves' => $requestLeaveSummary->total_consumed_leaves ?? null,
            'remaining_leave_days' => $requestLeaveSummary->remaining_leave_days ?? null,
        ]);

        Log::debug("最終決定された期間: {$baseDate->toDateString()} ～ {$baseEndDate->toDateString()}");

        // **申請する日が属する年度の基準日を決定**
        $year = ($startDate->month >= 9 && $startDate->day >= 16) ? $startDate->year : $startDate->year - 1;

        // **年間のtotal_leavesを取得**
        $leaveInfo = LeaveInfo::where('user_id', $request->user_id)
            ->whereDate('base_date', $baseDate->format('Y-m-d'))
            ->first()
            ?? LeaveInfo::where('user_id', $request->user_id)
                ->whereYear('base_date', $baseDate->year)
                ->first();

        if ($leaveInfo) {
            $totalLeaves = $leaveInfo->total_leaves ?? 0;
            \Log::info("LeaveInfo から total_leaves を取得: " . $leaveInfo->total_leaves);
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

            $carriedLeaves = 0;
            $totalLeaves = $carriedLeaves + $addedLeaves;

            $carriedLeaves = 0; // 繰越なしの場合
            $totalLeaves = $carriedLeaves + $addedLeaves;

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

            // 前年度の残り = 前年度付与 - 前年度使用
            $rawCarriedLeaves = $prevAddedLeaves - $totalPrevUsed;

            // 法定上限20日まで
            $prevCarriedLeaves = max(0, min($rawCarriedLeaves, 20));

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
        if ($requestLeaveSummary) {
            $addedLeaves = $requestLeaveSummary->added_leaves;
            $prevCarriedLeaves = $requestLeaveSummary->carried_leaves;
            $totalLeaves = $requestLeaveSummary->total_leaves;
            $totalDayLeavesUsed = $requestLeaveSummary->full_day_leaves_taken;
            $totalHoursUsed = $requestLeaveSummary->hourly_leaves_taken;
        }

        $isPaidLeave = LeaveType::where('id', $request->leave_type_id)
        ->where('is_paid', 1)
        ->exists();

        \Log::info('LeaveTypeのチェック' . $isPaidLeave);


        if (!$requestLeaveSummary) {
            if ($leaveInfo) {
            $totalLeaves = $leaveInfo->total_leaves ?? 0;
            \Log::info("LeaveInfo から total_leaves を取得: " . $leaveInfo->total_leaves);
        } else {
            $totalLeaves =  $totalLeaves + $prevCarriedLeaves;
        }
        }

        Log::info('[LeaveRequestLimit] effective balance', [
            'user_id' => $request->user_id,
            'total_leaves' => $totalLeaves,
            'full_day_leaves_taken' => $totalDayLeavesUsed,
            'hourly_leaves_taken' => $totalHoursUsed,
        ]);

        $totalLeaveDaysUsed = 0;

        // **有給申請のチェックが通る場合のみ処理を実行**
        if ($isPaidLeave) {
            // **最大取得可能な時間（時間単位）を計算**
            $remainingLeaveDays = $totalLeaves - $totalDayLeavesUsed;  // 残りの有給日数
            $remainingLeaveHours = $remainingLeaveDays * $workingHourInHours;  // 1日＝$workingHourInHours(8)時間換算

            $totalAdditionalDays = ceil($totalHoursUsed/ $workingHourInHours);
            $temporaryRemainingHours = $totalHoursUsed % $workingHourInHours;
            $remainingHours = $temporaryRemainingHours > 0
                ? $workingHourInHours - $temporaryRemainingHours
                : 0;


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

            Log::info('[LeaveRequestLimit] paid leave hours snapshot', [
                'user_id' => $request->user_id,
                'total_leaves' => $totalLeaves,
                'full_day_leaves_taken' => $totalDayLeavesUsed,
                'hourly_leaves_taken' => $totalHoursUsed,
                'remaining_leave_days' => $remainingLeaveDays,
                'remaining_leave_hours' => $remainingLeaveHours,
                'remaining_hours' => $remainingHours,
                'requested_start' => $startDate->format('Y-m-d H:i:s'),
                'requested_end' => $endDate->format('Y-m-d H:i:s'),
            ]);

            if ($remainingLeaveHours <= 0) {
                Log::warning('[LeaveRequestLimit] blocked by remaining leave hours', [
                    'user_id' => $request->user_id,
                    'total_leaves' => $totalLeaves,
                    'full_day_leaves_taken' => $totalDayLeavesUsed,
                    'hourly_leaves_taken' => $totalHoursUsed,
                    'remaining_leave_days' => $remainingLeaveDays,
                    'remaining_leave_hours' => $remainingLeaveHours,
                    'requested_start' => $startDate->format('Y-m-d H:i:s'),
                    'requested_end' => $endDate->format('Y-m-d H:i:s'),
                ]);
                return redirect()->route('dashboard')->withInput()->with([
                    'error' => "年間の日数を超えているため、申請できません。無給休暇を申請してください",
                    'open_modal' => true,
                    'leave_mode' => $isDayLeave ? 'day' : ($isHourLeave ? 'hour' : null),
                ]);
            }

            // **年間の日数は超えているが、時間有給の余りがある場合は利用する**
            if ($totalLeaveDaysUsed >= $totalLeaves && $remainingHours <= 0) {
                Log::warning('[LeaveRequestLimit] blocked by exhausted paid balance', [
                    'user_id' => $request->user_id,
                    'total_leaves' => $totalLeaves,
                    'total_leave_days_used' => $totalLeaveDaysUsed,
                    'remaining_hours' => $remainingHours,
                    'requested_start' => $startDate->format('Y-m-d H:i:s'),
                    'requested_end' => $endDate->format('Y-m-d H:i:s'),
                ]);
                return redirect()->route('dashboard')->withInput()->with([
                    'error' => "残りの有給時間がなくなったため、申請できません。",
                    'open_modal' => true,
                    'leave_mode' => $isDayLeave ? 'day' : ($isHourLeave ? 'hour' : null),
                ]);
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
                return redirect()->route('dashboard')->withInput()->with([
                    'error' => "既に同じ日に休暇の申請があります。",
                    'open_modal' => true,
                    'leave_mode' => $isDayLeave ? 'day' : ($isHourLeave ? 'hour' : null),
                ]);
                // \Log::info("既に同じ日に一日有給の申請があります: " . $existingLeave->leave_start_at);
            } else {
                // \Log::info("同じ日に一日有給の申請はありません");
            }
            Log::info('[LeaveRequestLimit] evaluating full-day request', [
                'user_id' => $request->user_id,
                'total_leaves' => $totalLeaves,
                'total_leave_days_used' => $totalLeaveDaysUsed,
                'requested_start' => $startDate->format('Y-m-d'),
                'requested_end' => $endDate->format('Y-m-d'),
            ]);

            if ($totalLeaveDaysUsed >= $totalLeaves) {
                Log::warning('[LeaveRequestLimit] blocked before full-day request', [
                    'user_id' => $request->user_id,
                    'total_leaves' => $totalLeaves,
                    'total_leave_days_used' => $totalLeaveDaysUsed,
                    'requested_start' => $startDate->format('Y-m-d'),
                    'requested_end' => $endDate->format('Y-m-d'),
                ]);
                return redirect()->route('dashboard')->withInput()->with([
                    'error' => "年間の日数を超えているため、一日有給は申請できません。",
                    'open_modal' => true,
                    'leave_mode' => $isDayLeave ? 'day' : ($isHourLeave ? 'hour' : null),
                ]);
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
                    Log::warning('[LeaveRequestLimit] blocked by requested full-day total', [
                        'user_id' => $request->user_id,
                        'total_leaves' => $totalLeaves,
                        'total_leave_days_used' => $totalLeaveDaysUsed,
                        'requested_leave_days' => $requestedLeaveDays,
                        'after_request_total_leave_days' => $afterRequestTotalLeaveDays,
                    ]);
                    return redirect()->route('dashboard')->withInput()->with([
                        'error' => "年間の有給付与日数を超えるため、一日有給は申請できません。",
                        'open_modal' => true,
                        'leave_mode' => $isDayLeave ? 'day' : ($isHourLeave ? 'hour' : null),
                    ]);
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
        $baseEndDate = $baseDate->copy()->addYear()->subDay();

        // **期間内の時間有給の合計を取得**
        $totalHoursUsed = LeaveRequest::where('user_id', $request->user_id)
            ->whereBetween('leave_start_at', [$baseDate, $baseEndDate]) 
            ->whereHas('leave_Type', function ($query) {
                $query->where('is_day', 0)->where('is_paid', 1);
            })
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

            \Log::info("ユーザーID: " . $request->user_id);
            \Log::info("基準日: " . $baseDate->format('Y-m-d'));
            \Log::info("基準日から1年後: " . $baseEndDate->format('Y-m-d'));

        // **今回の申請が時間有給かどうかを判定**
        $totalHoursUsed = $requestLeaveSummary
            ? $requestLeaveSummary->hourly_leaves_taken
            : $totalHoursUsed;

        $isHourlyLeave = LeaveType::where('id', $request->leave_type_id)
            ->where('is_day', 0)
            ->where('is_paid', 1)
            ->exists();

        if ($isHourlyLeave) {
            $newLeaveMinutes = $startDate->diffInMinutes($endDate);

            // **12:00～13:00が範囲内なら1時間引く**
            if ($startDate->lt(Carbon::parse($startDate->format('Y-m-d') . ' 13:00')) && $endDate->gt(Carbon::parse($endDate->format('Y-m-d') . ' 12:00'))) {
                $newLeaveMinutes -= 60;
            }

            // ログ確認
            \Log::info("newLeaveMinutes（休憩時間を引いた後）: " . $newLeaveMinutes);

            \Log::info("時間有給申請の開始時刻: " . $startDate->format('Y-m-d H:i'));
            \Log::info("時間有給申請の終了時刻: " . $endDate->format('Y-m-d H:i'));

            $newLeaveHours = intdiv($newLeaveMinutes, 60);

            // **年間の日数を超えている場合の時間有給制限**
            if ($totalLeaveDaysUsed >= $totalLeaves) {
                // 残り時間（$workingHourInHours時間未満）のみ申請可能
                if ($newLeaveHours > $remainingHours) {
                    return redirect()->route('dashboard')->withInput()->with([
                        'error' => "申請できるのは {$remainingHours} 時間までです。",
                        'open_modal' => true,
                        'leave_mode' => $isDayLeave ? 'day' : ($isHourLeave ? 'hour' : null),
                    ]);
                }
            }
            $validMinutes = [0, 15, 30, 45];

            if (!in_array((int)$startDate->format('i'), $validMinutes) || !in_array((int)$endDate->format('i'), $validMinutes)) {
                return redirect()->route('dashboard')->withInput()->with([
                    'error' => '時間有給の開始・終了時刻は15分単位で入力してください。無給休暇は1分から登録できます。',
                    'open_modal' => true,
                    'leave_mode' => $isDayLeave ? 'day' : ($isHourLeave ? 'hour' : null),
                ]);
            }
            if ($newLeaveMinutes % 60 !== 0) {
                return redirect()->route('dashboard')->withInput()->with([
                    'error' => "時間有給の申請時間は1時間単位で入力してください。",
                    'open_modal' => true,
                    'leave_mode' => $isDayLeave ? 'day' : ($isHourLeave ? 'hour' : null),
                ]);
            }
            if ($newLeaveMinutes > 480) {
                return redirect()->route('dashboard')->withInput()->with([
                    'error' => "時間有給の申請は最大8時間までです。",
                    'open_modal' => true,
                    'leave_mode' => $isDayLeave ? 'day' : ($isHourLeave ? 'hour' : null),
                ]);
            }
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


            // **同じ時間帯に既に時間有給の申請があるか確認**
            $existingLeave = LeaveRequest::where('user_id', $request->user_id)
                ->where(function ($query) use ($startDate, $endDate) {
                    $query->where('leave_end_at', '>', $startDate)
                        ->where('leave_start_at', '<', $endDate);
                })
                ->whereNull('deleted_at')
                ->first();
            
            if ($existingLeave) {
                // \Log::info("既に同じ時間帯に時間有給の申請があります: " . $existingLeave->leave_start_at . " - " . $existingLeave->leave_end_at);
                return redirect()->route('dashboard')->withInput()->with([
                    'error' => '同じ時間帯に既に休暇の申請があります。',
                    'open_modal' => true,
                    'leave_mode' => $isDayLeave ? 'day' : ($isHourLeave ? 'hour' : null),
                ]);
            } else {
                // \Log::info("同じ時間帯に時間有給の申請はありません");
            }


            // dd($request);
            // **1時間未満の時間有給は申請不可**
            if ($newLeaveHours < 1) {
                return redirect()->route('dashboard')->withInput()->with([
                    'error' => '時間有給は1時間以上で申請してください。',
                    'open_modal' => true,
                    'leave_mode' => $isDayLeave ? 'day' : ($isHourLeave ? 'hour' : null),
                ]);
            }
            // ユーザー情報を取得
            $user = User::find($request->user_id);

            if (!$user) {
                return redirect()->route('dashboard')->withInput()->with([
                'error' => "ユーザーが見つかりません。",
                'open_modal' => true,
                'leave_mode' => $isDayLeave ? 'day' : ($isHourLeave ? 'hour' : null),
                ]);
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
                    return redirect()->route('dashboard')->withInput()->with([
                        'error' => "年間の日数を超えているため、申請できるのは {$remainingHours} 時間までです。",
                        'open_modal' => true,
                        'leave_mode' => $isDayLeave ? 'day' : ($isHourLeave ? 'hour' : null),
                    ]);
            }

            \Log::info("残り時間（remainingHours）: {$remainingHours}");
\Log::info("今回申請時間（newLeaveHours）: {$newLeaveHours}");
\Log::info("今まで使用済時間（totalHoursUsed）: {$totalHoursUsed}");
\Log::info("年間上限（annualLimitDays）: {$annualLimitDays}");

        }

        // 開始日・終了日（Carbonに変換）
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        // Yasumiで祝日取得（前年・当年・翌年）
        $years = [$start->year - 1, $start->year, $start->year + 1];
        $holidayDates = [];

        foreach ($years as $year) {
            $holidays = Yasumi::create('Japan', $year);
            foreach ($holidays as $holiday) {
                $holidayDates[] = $holiday->format('Y-m-d');
            }
        }

        // データベースから休暇取得（start_date ～ end_date の全日）
        $dbHolidayDates = [];
        $holidaysFromDb = Holiday::whereNull('deleted_at')->get();

        foreach ($holidaysFromDb as $holiday) {
            $holidayStart = Carbon::parse($holiday->start_date);
            $holidayEnd = Carbon::parse($holiday->end_date);
            $holidayPeriod = CarbonPeriod::create($holidayStart, $holidayEnd);
            foreach ($holidayPeriod as $date) {
                $dbHolidayDates[] = $date->format('Y-m-d');
            }
        }

        // 申請範囲のチェック（祝日 or 土日 or DB休暇）
        $period = CarbonPeriod::create($start, $end);

        foreach ($period as $date) {
            $formatted = $date->format('Y-m-d');
            $dow = $date->dayOfWeek;

            if (
                $dow === 0 || $dow === 6 ||                  // 土日
                in_array($formatted, $holidayDates) ||       // Yasumi祝日
                in_array($formatted, $dbHolidayDates)        // DB登録休暇
            ) {
            return redirect()->route('dashboard')->withInput()->with([
                'error' => "申請期間に休日（祝日・土日・会社休暇）が含まれています。該当日：". $formatted,
                'open_modal' => true,
                'leave_mode' => $isDayLeave ? 'day' : ($isHourLeave ? 'hour' : null),
            ]);
            }
        }
        // === 無給時間休暇の上限チェック ===
        $isUnpaidHourlyLeave = LeaveType::where('id', $request->leave_type_id)
            ->where('is_paid', 0)
            ->where('is_day', 0)
            ->exists();

        if ($isUnpaidHourlyLeave) {
            $newLeaveMinutes = $startDate->diffInMinutes($endDate);

            // 12:00〜13:00 を含んでいる場合は1時間引く
            $lunchStart = Carbon::parse($startDate->format('Y-m-d') . ' 12:00');
            $lunchEnd   = Carbon::parse($startDate->format('Y-m-d') . ' 13:00');

            if ($startDate->lt($lunchEnd) && $endDate->gt($lunchStart)) {
                $newLeaveMinutes -= 60;
            }

            if ($newLeaveMinutes > 300) { // 5時間 = 300分
                return redirect()->route('dashboard')->withInput()->with([
                    'error' => "無給休暇は最大5時間までです。",
                    'open_modal' => true,
                    'leave_mode' => $isDayLeave ? 'day' : ($isHourLeave ? 'hour' : null),
                ]);
            }
              // 開始と終了が同じ、または1分未満のとき
            if ($startDate->diffInMinutes($endDate) < 1) {
                return redirect()->route('dashboard')->withInput()->with([
                    'error' => '申請時間は1分以上である必要があります。',
                    'open_modal' => true,
                    'leave_mode' => $isDayLeave ? 'day' : ($isHourLeave ? 'hour' : null),
                ]);
            }

        }

        // 終了日が開始日よりも前ならエラー
        if ($endDate->lt($startDate)) {
            return redirect()->route('dashboard')->withInput()->with([
                'error' => '終了日は開始日以降の日付を入力してください。',
                'open_modal' => true,
                'leave_mode' => $isDayLeave ? 'day' : ($isHourLeave ? 'hour' : null),
            ]);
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
        $leaveRequest->leave_end_at =  $endDate;
        $leaveRequest->note = $request->input('day_note') ?: $request->input('time_note');
        $leaveRequest->state = 0;
        $leaveRequest->confirmed1_by = null;
        $leaveRequest->confirmed1_at = null;
        $leaveRequest->confirmed2_by = null;
        $leaveRequest->confirmed2_at = null;
        $leaveRequest->save();

        Log::info('[LeaveRequestLimit] request saved', [
            'leave_request_id' => $leaveRequest->id,
            'user_id' => $request->user_id,
            'leave_type_id' => $request->leave_type_id,
            'start' => $leaveRequest->leave_start_at,
            'end' => $leaveRequest->leave_end_at,
            'total_leaves' => $totalLeaves ?? null,
            'total_leave_days_used' => $totalLeaveDaysUsed ?? null,
            'total_hours_used' => $totalHoursUsed ?? null,
        ]);

        return redirect()->route('dashboard')->with('success', '休暇登録が完了しました');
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
        $workingHour = max(1, (int) floor($this->workingHourInHoursForUser($user)));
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

            foreach ($leaveRequests as $leaveRequest) {
                $start = Carbon::parse($leaveRequest->leave_start_at);
                $end = Carbon::parse($leaveRequest->leave_end_at);

                if ($start->lessThan($baseDate) && $end->greaterThan($baseEndDate)) {
                    $start = $baseDate;
                    $end = $baseEndDate;
                } elseif ($start->lessThan($baseDate)) {
                    $start = $baseDate;
                } elseif ($end->greaterThan($baseEndDate)) {
                    $end = $baseEndDate;
                }

                if (($leaveTypeData[$leaveRequest->leave_type_id] ?? null) == 1) {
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

            $fullDayLeavesTaken = $yearlyLeaves->unique()->count();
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

            $previousYearCarryOut = SystemSetting::carriedLeavesAfterConsumption(
                $addedLeaves,
                $totalConsumedLeaves,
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
}
