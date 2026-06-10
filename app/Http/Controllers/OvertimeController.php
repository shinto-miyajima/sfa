<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User; 
use App\Models\Workplace;
use App\Models\Department;
use App\Models\OvertimeRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Yasumi\Yasumi;
use Carbon\Carbon;

class OvertimeController extends Controller
{
    public function index(Request $request)
    {
        Carbon::setLocale('ja');
        $viewType = $request->get('active_tab', 'monthly_view');

        // 現在の年月
        $month = $request->get('month', date('Y-m'));
        if (preg_match('/^\d{4}年\d{1,2}月$/u', $month)) {
            $month = Carbon::createFromFormat('Y年n月', $month)->format('Y-m');
        }
        $year = $request->get('year', Carbon::now()->year);

        // 月次データの準備
        $daysInMonth = Carbon::parse($month)->daysInMonth;

        // 残業データ取得 (月次)
        $monthlyOvertimeData = DB::table('overtime_requests')
            ->select([
                'user_id',
                DB::raw('DATE(overtime_start_at) as overtime_date'),
                'overtime_start_at',
                'overtime_end_at',
                DB::raw('SUM(TIMESTAMPDIFF(SECOND, overtime_start_at, overtime_end_at)) as total_seconds'),
            ])
            ->whereRaw('DATE_FORMAT(overtime_start_at, "%Y-%m") = ?', [$month])
            ->whereNull('deleted_at')
            ->where('state', 1)
            ->groupBy('user_id', 'overtime_date', 'overtime_start_at', 'overtime_end_at')
            ->get()
            ->map(function ($item) {
                // 同日のタイムカードを取得
                $timecard = DB::table('timecards')
                    ->where('user_id', $item->user_id)
                    ->whereDate('work_date', $item->overtime_date)
                    ->first();

                $restSeconds = 0;
                if ($timecard) {
                    // 複数休憩に対応
                    $restTimes = [
                        ['start' => $timecard->rest_start_at, 'end' => $timecard->rest_end_at],
                        ['start' => $timecard->rest2_start_at ?? null, 'end' => $timecard->rest2_end_at ?? null],
                        // 必要に応じて追加
                    ];

                    $otStart = strtotime($item->overtime_start_at);
                    $otEnd   = strtotime($item->overtime_end_at);

                    foreach ($restTimes as $rest) {
                        if ($rest['start'] && $rest['end']) {
                            $restStart = strtotime($rest['start']);
                            $restEnd   = strtotime($rest['end']);

                            // 残業と休憩の重なりを計算
                            $overlapStart = max($otStart, $restStart);
                            $overlapEnd   = min($otEnd, $restEnd);

                            if ($overlapEnd > $overlapStart) {
                                $restSeconds += $overlapEnd - $overlapStart;
                            }
                        }
                    }
                }

                // 残業秒数から重なり休憩秒数を引く
                $totalSeconds = max($item->total_seconds - $restSeconds, 0);

                // 秒を時間:分に変換
                $hours = floor($totalSeconds / 3600);
                $minutes = floor(($totalSeconds % 3600) / 60);
                $item->formatted_time = sprintf('%02d:%02d', $hours, $minutes);

                return $item;
            })
            ->groupBy('overtime_date');

        // 残業データ取得 (年次)
        
        // 年次残業データ取得
        $availableYears =  DB::table('overtime_requests')
            ->selectRaw('YEAR(overtime_start_at) as year')
            ->groupBy('year')
            ->orderBy('year', 'desc')
            ->pluck('year');
    
        // 残業データ取得 (年次)
            
        $dailyOvertime = DB::table('overtime_requests')
            ->select([
                'user_id',
                'overtime_start_at',
                'overtime_end_at',
                DB::raw('SUM(TIMESTAMPDIFF(SECOND, overtime_start_at, overtime_end_at)) as total_seconds'),
            ])
            ->whereYear('overtime_start_at', $year)
            ->where('state', 1)
            ->whereNull('deleted_at')
            ->groupBy('user_id', 'overtime_start_at', 'overtime_end_at')
            ->get()
            ->map(function ($item)  {
                // 日次休憩
                $otDate = date('Y-m-d', strtotime($item->overtime_start_at));
                $timecard = DB::table('timecards')
                    ->where('user_id', $item->user_id)
                    ->whereDate('work_date', $otDate)
                    ->first();

                $restSeconds = 0;
                if ($timecard && $timecard->rest_start_at && $timecard->rest_end_at) {
                    $restStart = strtotime($timecard->rest_start_at);
                    $restEnd   = strtotime($timecard->rest_end_at);

                    $otStart = strtotime($item->overtime_start_at);
                    $otEnd   = strtotime($item->overtime_end_at);

                    $overlapStart = max($otStart, $restStart);
                    $overlapEnd   = min($otEnd, $restEnd);

                    if ($overlapEnd > $overlapStart) {
                        $restSeconds = $overlapEnd - $overlapStart;
                    }

                }

                // 休憩差し引き
                $totalSeconds = max($item->total_seconds - $restSeconds, 0);

                $item->net_seconds   = $totalSeconds;
                $item->overtime_year = date('Y', strtotime($item->overtime_start_at));
                $item->overtime_month = date('n', strtotime($item->overtime_start_at));

                return $item;
            });


        // 月ごとに集計してユーザーごとにグループ化
        $annualOvertimeData = $dailyOvertime
            ->groupBy('user_id')
            ->map(function ($items) {
                $monthly = [];
                foreach ($items as $item) {
                    $month = $item->overtime_month;

                    if (!isset($monthly[$month])) {
                        // 初回は新しいオブジェクトとして作成
                        $monthly[$month] = (object)[
                            'net_seconds' => $item->net_seconds,
                            'user_id' => $item->user_id,
                            'overtime_year' => $item->overtime_year,
                            'overtime_month' => $month,
                        ];

                        \Log::debug("初回セット: user {$item->user_id}, month {$month}, net_seconds {$item->net_seconds}");
                    } else {
                        // 2回目以降は加算
                        $monthly[$month]->net_seconds += $item->net_seconds;

                        \Log::debug("加算: user {$item->user_id}, month {$month}, 加算値 {$item->net_seconds}, 合計 {$monthly[$month]->net_seconds}");
                    }
                }
                return collect($monthly);
            });



        // 'viewType' を取得し、デフォルトは 'monthly' に設定
        $viewType = $request->get('view_type', 'monthly');
        
        $displayMonth = Carbon::createFromFormat('Y-m', $month)->format('Y年n月');
        // dd($displayMonth);

        // 残業情報
        $users = User::all();
        $today = now();
        $allUsers = User::whereNull('deleted_at')
            ->where('is_active', 1)
            ->where(function ($query) use ($today) {
                $query->whereNull('resignation_date')
                    ->orWhere('resignation_date', '>', $today);
            })
            ->orderByRaw('CASE WHEN department_id = 3 THEN 1 ELSE 0 END')->get();
        $workplaces = Workplace::all();
        $departments = Department::all();
        $loginUserId = Auth::id();
        $selectedWorkplaceId = $request->get('workplace_id') ;
        $selectedDepartmentId = $request->get('department_id') ;
        $selectedUserId = $request->get('user_id') ?? $loginUserId;
        $selectedUser = User::find($selectedUserId) ?? User::find($loginUserId);
        $now = now()->format('Y-m-01');


        // ユーザーのフィルタリング
        $query = User::query();
        $query->whereNull('deleted_at')
            ->where('is_active', 1)
            ->where(function ($query) use ($today) {
                $query->whereNull('resignation_date')
                    ->orWhere('resignation_date', '>', $today);
            })
            ->orderByRaw('CASE WHEN department_id = 3 THEN 1 ELSE 0 END');

        if ($selectedWorkplaceId) {
            $query->where('workplace_id', $selectedWorkplaceId);
        }

        if ($selectedDepartmentId) {
            $query->where('department_id', $selectedDepartmentId);
        }

        $users = $query->get();

        // 選択から月変換
        $selectedMonth = $this->resolveOvertimeSummaryMonth($request->input('month'));
        [$selectedMonthStart, $selectedMonthEnd] = $this->resolveOvertimeSummaryPeriod($selectedMonth);
        $selectedWorkMonth = Carbon::createFromFormat('Y-m', $selectedMonth)->day(16)->toDateString();

        $monthlyInfo = DB::table('monthly_work_infos')
            ->where('user_id', $selectedUserId)
            ->where('work_month', $selectedWorkMonth)
            ->first();

        // データがない場合は overtime_requests から集計
        if (!$monthlyInfo) {
            $overtimeRequests = DB::table('overtime_requests')
                ->where('user_id', $selectedUserId)
                ->whereNull('deleted_at')
                ->whereBetween('overtime_start_at', [$selectedMonthStart, $selectedMonthEnd])
                ->get();
                $monthlyOvertimeMinutes = 0;

            foreach ($overtimeRequests as $overtime) {
                // 基本の残業時間
                $overtimeMinutes = Carbon::parse($overtime->overtime_start_at)
                    ->diffInMinutes(Carbon::parse($overtime->overtime_end_at));

                // 該当日の timecard を取得
                $timecard = DB::table('timecards')
                    ->where('user_id', $selectedUserId)
                    ->whereDate('work_date', Carbon::parse($overtime->overtime_start_at)->toDateString())
                    ->first();

                if ($timecard && $timecard->rest_start_at && $timecard->rest_end_at) {
                    $restStart = Carbon::parse($timecard->rest_start_at);
                    $restEnd   = Carbon::parse($timecard->rest_end_at);

                    $otStart = Carbon::parse($overtime->overtime_start_at);
                    $otEnd   = Carbon::parse($overtime->overtime_end_at);

                    // 休憩と残業の重なり時間を計算
                    $overlapStart = $otStart->greaterThan($restStart) ? $otStart : $restStart;
                    $overlapEnd   = $otEnd->lessThan($restEnd) ? $otEnd : $restEnd;

                    $overlapMinutes = 0;
                    if ($overlapStart < $overlapEnd) {
                        $overlapMinutes = $overlapStart->diffInMinutes($overlapEnd);
                    }

                    // 休憩が重なっていたら引く
                    $overtimeMinutes -= $overlapMinutes;
                }

                $monthlyOvertimeMinutes += max($overtimeMinutes, 0);
            }

            $totalWorkingMinutes = DB::table('timecards')
                ->where('user_id', $selectedUserId)
                ->whereBetween('work_date', [$selectedMonthStart, $selectedMonthEnd])
                ->sum('working_time');
        } else {
            $monthlyOvertimeMinutes = $monthlyInfo->overtime ?? 0;
            $totalWorkingMinutes = $monthlyInfo->working_time?? 0;
        }

        // dd($monthlyInfo);

        // 選択から年変換
        $selectedYear = Carbon::createFromFormat('Y-m', $selectedMonth)->format('Y');
        
        // 年度の開始と終了日を設定（10月1日〜翌年9月30日）この期間の集計を表示
        if (Carbon::parse($selectedMonth)->month >= 10) {
            // 年度開始が同じ年の場合
            $yearStart = Carbon::create($selectedYear, 10, 1);
            $yearEnd = Carbon::create($selectedYear + 1, 9, 30)->endOfDay();
        } else {
            // 年度開始が前年の場合
            $yearStart = Carbon::create($selectedYear - 1, 10, 1);
            $yearEnd = Carbon::create($selectedYear, 9, 30)->endOfDay();
        }
            $totalOvertimeForYear = 0;

            $overtimeRequests = DB::table('overtime_requests')
                ->where('user_id', $selectedUserId)
                ->whereBetween('overtime_start_at', [$yearStart, $yearEnd])
                ->where('state', 1)
                ->whereNull('deleted_at')
                ->get();

            foreach ($overtimeRequests as $overtime) {
                // 残業時間
                $overtimeMinutes = Carbon::parse($overtime->overtime_start_at)
                    ->diffInMinutes(Carbon::parse($overtime->overtime_end_at));

                // 該当日の timecard
                $timecard = DB::table('timecards')
                    ->where('user_id', $selectedUserId)
                    ->whereDate('work_date', Carbon::parse($overtime->overtime_start_at)->toDateString())
                    ->first();

                if ($timecard && $timecard->rest_start_at && $timecard->rest_end_at) {
                    $restStart = Carbon::parse($timecard->rest_start_at);
                    $restEnd   = Carbon::parse($timecard->rest_end_at);

                    $otStart = Carbon::parse($overtime->overtime_start_at);
                    $otEnd   = Carbon::parse($overtime->overtime_end_at);

                    // 残業と休憩の重なりを計算
                    $overlapStart = $otStart->greaterThan($restStart) ? $otStart : $restStart;
                    $overlapEnd   = $otEnd->lessThan($restEnd) ? $otEnd : $restEnd;

                    $overlapMinutes = 0;
                    if ($overlapStart < $overlapEnd) {
                        $overlapMinutes = $overlapStart->diffInMinutes($overlapEnd);
                    }

                    $overtimeMinutes -= $overlapMinutes;
                }

                $totalOvertimeForYear += max($overtimeMinutes, 0);
            }

        
        $selectedMonthRaw = Carbon::createFromFormat('Y-m', $selectedMonth)->format('Y年n月');

        $pendingOvertimeRequests = OvertimeRequest::where('state', 0)
        ->with(['confirmed1User', 'confirmed2User']) 
        ->where('user_id', $selectedUserId) 
        ->whereNull(columns: 'deleted_at')
        ->whereBetween('overtime_start_at', [$yearStart, $yearEnd])
        ->orderBy('overtime_start_at', 'desc') 
        ->get();
        $approvedOvertimeRequests = OvertimeRequest::where('state', 1 )
        ->with(['confirmed1User', 'confirmed2User']) 
        ->where('user_id', $selectedUserId) 
        ->whereNull('deleted_at')
        ->whereBetween('overtime_start_at', [$yearStart, $yearEnd])
        ->orderBy('overtime_start_at', 'desc') 
        ->get();

        // ビューにデータを渡す
        return view('pages.labor.overtime', compact(
            'month',
            'year',
            'allUsers',
            'viewType',
            'daysInMonth',
            'availableYears',
            'displayMonth',
            'workplaces', 
            'departments', 
            'users',
            'monthlyOvertimeData',
            'annualOvertimeData',
            'viewType',
            'monthlyInfo',
            'monthlyOvertimeMinutes',
            'totalWorkingMinutes',
            'selectedYear',
            'totalOvertimeForYear',
            'selectedMonthRaw',
            'selectedWorkplaceId', 
            'selectedDepartmentId', 
            'selectedUserId',
            'selectedUser',
            'pendingOvertimeRequests',
            'approvedOvertimeRequests',
        ));
    }

    private function resolveOvertimeSummaryMonth(?string $month): string
    {
        if (filled($month)) {
            if (preg_match('/^\d{4}年\d{1,2}月$/u', $month)) {
                return Carbon::createFromFormat('Y年n月', $month)->format('Y-m');
            }

            return Carbon::createFromFormat('Y-m', $month)->format('Y-m');
        }

        $today = now();

        // 16日以降は翌月を既定の表示月にする。
        return $today->day >= 16
            ? $today->copy()->addMonthNoOverflow()->format('Y-m')
            : $today->format('Y-m');
    }

    private function resolveOvertimeSummaryPeriod(string $month): array
    {
        $selectedMonth = Carbon::createFromFormat('Y-m', $month);

        // 表示月を期間の終わりとして、前月16日から当月15日までを対象にする。
        $periodStart = $selectedMonth->copy()->subMonthNoOverflow()->day(16)->startOfDay();
        $periodEnd = $selectedMonth->copy()->day(15)->endOfDay();

        return [$periodStart, $periodEnd];
    }

    public function destroy($id)
    {
        $leaveRequest = OvertimeRequest::findOrFail($id);
        $formattedDate = Carbon::parse($leaveRequest->overtime_start_at)->format('Y-m-d');

        if (!$leaveRequest) {
            return response()->json(['message' => '申請が見つかりませんでした。'], 404);
        }
        \Log::info("test " . $leaveRequest);
        \Log::info("Type of overtime_start_at: " . gettype($leaveRequest->overtime_start_at));
        \Log::info("Value of overtime_start_at: ", (array) $leaveRequest->overtime_start_at);
        \Log::info("Formatted Date: " . $formattedDate);
        \Log::info("Searching for user_id: " . $leaveRequest->user_id);



        // タイムカードの情報を取得
        $timecard = \DB::table('timecards')
            ->where('user_id', $leaveRequest->user_id)
            ->whereDate('work_date', $formattedDate)
            ->first();

            \Log::info("タイムカード: " . json_encode($timecard));


        if ($timecard) {
            $overtimeStartAt = $leaveRequest->overtime_start_at;
            $overtimeEndAt = $leaveRequest->overtime_end_at;
            $overtimeMinutes = (strtotime($overtimeEndAt) - strtotime($overtimeStartAt)) / 60;

            \Log::info("Comparing overtime1: " . $timecard->overtime1_start_at . " == " . $overtimeStartAt);
            \Log::info("Comparing overtime2: " . $timecard->overtime2_start_at . " == " . $overtimeStartAt);
            \Log::info("Comparing overtimeTotalTotal: " . $timecard->overtime_total );

            // overtime1 に一致する場合
            if ($timecard->overtime1_start_at == $overtimeStartAt && $timecard->overtime1_end_at == $overtimeEndAt) {
                \Log::info("Updating overtime1 to NULL for timecard ID: " . $timecard->id);
                \DB::table('timecards')
                    ->where('id', $timecard->id)
                    ->update([
                        'overtime1_start_at' => null,
                        'overtime1_end_at' => null,
                        'overtime_total' => max(0, $timecard->overtime_total - $overtimeMinutes),
                        'updated_at' => now(),
                    ]);
            }
            // overtime2 に一致する場合
            elseif ($timecard->overtime2_start_at == $overtimeStartAt && $timecard->overtime2_end_at == $overtimeEndAt) {
                \DB::table('timecards')
                    ->where('id', $timecard->id)
                    ->update([
                        'overtime2_start_at' => null,
                        'overtime2_end_at' => null,
                        'overtime_total' => max(0, $timecard->overtime_total - $overtimeMinutes),
                        'updated_at' => now(),
                    ]);
            }
            
            // この後に再取得
            $timecard = \DB::table('timecards')->where('id', $timecard->id)->first();

            // 休日チェックのために Carbon インスタンスを作成
            $workDate = Carbon::parse($formattedDate);
    
            // Yasumi で祝日チェック
            $holidays = Yasumi::create('Japan', $workDate->year, 'ja_JP');
            $isHoliday = $holidays->isHoliday($workDate);
    
            // 会社指定の休日チェック
            $companyHolidays = \DB::table('holidays')
                ->whereDate('start_date', '<=', $workDate)
                ->whereDate('end_date', '>=', $workDate)
                ->exists();
    
            // 土曜日 or 日曜日チェック
            $isSaturday = $workDate->isSaturday();
            $isSunday = $workDate->isSunday();
    
            // 残業時間の再計算
            $overtimeMinutes = 0;
            $nightOvertimeMinutes = 0;
            $regularOvertimeMinutes = 0;
            $statutoryHolidaysOvertime = 0;
            $holidayOvertime = 0;
    
            if ($timecard->overtime1_start_at) {
                $startTime = strtotime($timecard->overtime1_start_at);
                $endTime = strtotime($timecard->overtime1_end_at);
    
                while ($startTime < $endTime) {
                    $hour = date('H', $startTime);
                    $minute = date('i', $startTime);
    
                    if (($hour < 8 || ($hour == 8 && $minute < 30)) || $hour >= 22) {
                        $nightOvertimeMinutes++;
                    } else {
                        $regularOvertimeMinutes++;
                    }
                    $startTime += 60;
                }
                $overtimeMinutes += (strtotime($timecard->overtime1_end_at) - strtotime($timecard->overtime1_start_at)) / 60;
            }
    
            if ($timecard->overtime2_start_at) {
                $startTime = strtotime($timecard->overtime2_start_at);
                $endTime = strtotime($timecard->overtime2_end_at);
    
                while ($startTime < $endTime) {
                    $hour = date('H', $startTime);
                    $minute = date('i', $startTime);
    
                    if (($hour < 8 || ($hour == 8 && $minute < 30)) || $hour >= 22) {
                        $nightOvertimeMinutes++;
                    } else {
                        $regularOvertimeMinutes++;
                    }
                    $startTime += 60;
                }
                $overtimeMinutes += (strtotime($timecard->overtime2_end_at) - strtotime($timecard->overtime2_start_at)) / 60;
            }
    
            // 法定休日 or 休日残業の再分類
            if ($isSunday) {
                $statutoryHolidaysOvertime = $overtimeMinutes;
            } elseif ($isHoliday || $isSaturday || $companyHolidays) {
                $holidayOvertime = $overtimeMinutes;
            }
    
            // 計算後のデータを更新
            \DB::table('timecards')
                ->where('id', $timecard->id)
                ->update([
                    'overtime_total' => $overtimeMinutes,
                    'night_overtime' => $nightOvertimeMinutes,
                    'statutory_holidays_overtime' => $statutoryHolidaysOvertime,
                    'holiday_overtime' => $holidayOvertime,
                    'updated_at' => now(),
                ]);
    
            \Log::info("Timecard updated after overtime deletion and recalculation.");
        }
    
        // ソフトデリート処理
        $leaveRequest->deleted_at = now();
        $leaveRequest->save();


        return response()->json(['message' => '申請が削除されました。'], 200);
    }

    public function update(Request $request)
    {
        try {

            // Log::info('Update request received', ['request_data' => $request->all()]);

            // バリデーション
            $validated = $request->validate([
                'id' => 'required|exists:overtime_requests,id',
                'overtime_edit_start_at' => 'required|date',
                'overtime_edit_start_time' => 'required|date_format:H:i',
                'overtime_edit_end_time' => 'required|date_format:H:i|after:overtime_edit_start_time',
                'note' => 'nullable|string|max:100',
            ]);
            // Log::info('Validation successful', ['validated_data' => $validated]);

    
            // 日付と時間の結合
            $overtimeStart = Carbon::createFromFormat('Y-m-d H:i', $validated['overtime_edit_start_at'] . ' ' . $validated['overtime_edit_start_time']);
            $overtimeEnd = Carbon::createFromFormat('Y-m-d H:i', $validated['overtime_edit_start_at'] . ' ' . $validated['overtime_edit_end_time']);
    
            // Log::info('Datetime conversion successful', [
            //     'overtime_start' => $overtimeStart,
            //     'overtime_end' => $overtimeEnd,
            // ]);
            // レコードの取得
            $requestRecord = OvertimeRequest::find($validated['id']);
    
            if (!$requestRecord) {
                // Log::warning('Overtime request not found', ['id' => $validated['id']]);

                return response()->json(['error' => 'Overtime request not found'], 404);
            }
            // Log::info('Update successful', ['record_id' => $requestRecord->id]);

            // 更新処理
            $requestRecord->overtime_start_at = $overtimeStart;
            $requestRecord->overtime_end_at = $overtimeEnd;
            $requestRecord->note = $validated['note'];
            $requestRecord->save();
    
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }


    // 残業登録
    public function registration(Request $request)
    {
        $loginUserId = Auth::id();

        $validator = \Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'overtime_start_at' => 'required|date',
            'overtime_start_time' => 'required|date_format:H:i',
            'overtime_end_time' => 'required|date_format:H:i|after:overtime_start_time',
            'note' => 'nullable|string',
        ]);
        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', '残業の申請ができませんでした。');
        }

        $overtimeStartAt = $request->overtime_start_at . ' ' . $request->overtime_start_time;
        $overtimeEndAt = $request->overtime_start_at . ' ' . $request->overtime_end_time;

        $timecard = \DB::table('timecards')
            ->where('user_id', $request->user_id)
            ->whereDate('work_date', $request->overtime_start_at)
            ->first();

        $overtimeMinutes = (strtotime($overtimeEndAt) - strtotime($overtimeStartAt)) / 60;

        // 30分未満なら登録しない
        if ($overtimeMinutes < 30) {
            return redirect()->back()
                ->withInput()
                ->with('error', '残業は30分以上で登録してください。');
        }

        $nightOvertimeMinutes = 0;
        $regularOvertimeMinutes = 0;
        
        $startTime = strtotime($overtimeStartAt);
        $endTime = strtotime($overtimeEndAt);

        while ($startTime < $endTime) {
            $hour = date('H', $startTime);
            $minute = date('i', $startTime);
            
            if (($hour < 8 || ($hour == 8 && $minute < 30)) || $hour >= 22) {
                $nightOvertimeMinutes++;
            } else {
                $regularOvertimeMinutes++;
            }
            $startTime += 60;
        }

        $workDate = Carbon::parse($request->overtime_start_at);
        $isSunday = $workDate->isSunday();

        // 祝日チェック（Yasumiライブラリを利用）
        $holidays = Yasumi::create('Japan', $workDate->year, 'ja_JP');
        $isHoliday = $holidays->isHoliday($workDate);

        // 会社指定の休日チェック（DBから取得）
        $companyHolidays = \DB::table('holidays')
            ->whereDate('start_date', '<=', $workDate)
            ->whereDate('end_date', '>=', $workDate)
            ->exists();

        // 土曜日かどうか
        $isSaturday = $workDate->isSaturday();

        // 残業時間計算
        $overtimeMinutes = (strtotime($overtimeEndAt) - strtotime($overtimeStartAt)) / 60;
        $nightOvertimeMinutes = 0;
        $regularOvertimeMinutes = 0;
        $statutoryHolidaysOvertime = 0;
        $holidayOvertime = 0;

        $startTime = strtotime($overtimeStartAt);
        $endTime = strtotime($overtimeEndAt);

        while ($startTime < $endTime) {
            $hour = date('H', $startTime);
            $minute = date('i', $startTime);

            if (($hour < 8 || ($hour == 8 && $minute < 30)) || $hour >= 22) {
                $nightOvertimeMinutes++;
            } else {
                $regularOvertimeMinutes++;
            }

            $startTime += 60;
        }

        // 法定休日 or 休日残業を分類
        if ($isSunday) {
            $statutoryHolidaysOvertime = $overtimeMinutes;
        } elseif ($isHoliday || $isSaturday || $companyHolidays) {
            $holidayOvertime = $overtimeMinutes;
        }

        if ($timecard) {
            $overtime1Start = $timecard->overtime1_start_at;
            $overtime1End = $timecard->overtime1_end_at;
            $overtime2Start = $timecard->overtime2_start_at;
            $overtime2End = $timecard->overtime2_end_at;

            $currentOvertimeTotal = $timecard->overtime_total ?? 0;
            $currentNightOvertime = $timecard->night_overtime ?? 0;
            $currentStatutoryHolidaysOvertime = $timecard->statutory_holidays_overtime ?? 0;
            $currentHolidayOvertime = $timecard->holiday_overtime ?? 0;
    
            if (!$overtime1Start && !$overtime1End) {
                \DB::table('timecards')
                    ->where('id', $timecard->id)
                    ->update([
                        'overtime1_start_at' => $overtimeStartAt,
                        'overtime1_end_at' => $overtimeEndAt,
                        'overtime_total' => $currentOvertimeTotal + $overtimeMinutes,
                        'night_overtime' => $currentNightOvertime + $nightOvertimeMinutes,
                        'statutory_holidays_overtime' => $currentStatutoryHolidaysOvertime + $statutoryHolidaysOvertime,
                        'holiday_overtime' => $currentHolidayOvertime + $holidayOvertime,
                        'updated_at' => now(),
                    ]);
            } elseif (!$overtime2Start && !$overtime2End) {
                \DB::table('timecards')
                    ->where('id', $timecard->id)
                    ->update([
                        'overtime2_start_at' => $overtimeStartAt,
                        'overtime2_end_at' => $overtimeEndAt,
                        'overtime_total' => $currentOvertimeTotal + $overtimeMinutes,
                        'night_overtime' => $currentNightOvertime + $nightOvertimeMinutes,
                        'statutory_holidays_overtime' => $currentStatutoryHolidaysOvertime + $statutoryHolidaysOvertime,
                        'holiday_overtime' => $currentHolidayOvertime + $holidayOvertime,
                        'updated_at' => now(),
                    ]);
            } else {
                return redirect()->back()
                    ->with('error', '残業の登録ができませんでした。既に2件の残業記録があります。');
            }
        }

        $overtimeRequest = new OvertimeRequest();
        $overtimeRequest->user_id = $request->user_id;
        $overtimeRequest->overtime_start_at = $overtimeStartAt;
        $overtimeRequest->overtime_end_at = $overtimeEndAt;
        $overtimeRequest->note = '【管理者直接登録】' . $request->note;
        $overtimeRequest->state = 1;
        $overtimeRequest->confirmed1_by = $loginUserId;
        $overtimeRequest->confirmed1_at = now();
        $overtimeRequest->confirmed2_by = $loginUserId;
        $overtimeRequest->confirmed2_at = now();
        $overtimeRequest->save();

        return redirect()->route('labor.overtime')->with('success', '残業申請が完了しました');
    }


}
