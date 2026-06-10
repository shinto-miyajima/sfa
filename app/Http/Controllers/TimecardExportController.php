<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use App\Models\User;
use Yasumi\Yasumi;
use Carbon\Carbon;
use DB;
use Log;

class TimecardExportController extends Controller
{
    public function exportToExcel(Request $request)
    {
        $userIds = $request->input('user_ids', []);
        $selectedMonth = $request->input('month');
        $now = now();

        if (empty($userIds)) {
            return redirect()->back()->withErrors('1人以上の社員を選択してください。');
        }

        // Carbonオブジェクトを使用して開始日と終了日を設定
        $startDate = Carbon::parse($selectedMonth . '-01')->day(16); // 選択月の16日
        $endDate = $startDate->copy()->addMonth()->day(15)->endOfDay(); // 翌月の15日

        $nextMonth = Carbon::parse($selectedMonth . '-01')->addMonth()->format('Y年m月');

 


        $templatePath = storage_path('app/templates/template.xlsx');
        $spreadsheet = IOFactory::load($templatePath);

        // テンプレートシート取得（仮に"Template"という名前だったとする）
        $templateSheet = $spreadsheet->getSheetByName('Sheet1');   

        // ユーザーごとのデータ出力
        foreach ($userIds as $userId) {
            $user = User::find($userId);
            if (!$user) continue;
        
             // シート複製
            $userSheet = clone $templateSheet;

            $userSheet->setTitle($user->full_name);

            // スプレッドシートに追加
            $spreadsheet->addSheet($userSheet);

            // アクティブに設定（以降のデータ書き込み対象）
            $spreadsheet->setActiveSheetIndexByName($user->full_name);
            $sheet = $spreadsheet->getActiveSheet();

            // データ書き込み開始位置
            $row = 6;
            if ($user) {
                
                // 所定勤務時間をもとに1日有給の時間を計算する
                $workingHourValue = $user->working_hour ?: '08:00:00';
                $workingHourSeconds = strtotime($workingHourValue) - strtotime('00:00:00'); // 秒で取得
                if ($workingHourSeconds <= 0) {
                    $workingHourSeconds = 8 * 3600;
                }
                $workingHourInHours = $workingHourSeconds / 3600; // 時間に変換（例：6時間）
                $workingHourMinutes = (int) round($workingHourSeconds / 60);

                // 先月
                $lastMonthStart = $startDate->copy()->subMonth();
                $lastMonthEnd   = $endDate->copy()->subMonth();

                // 先々月
                $twoMonthsAgoStart = $startDate->copy()->subMonths(2);
                $twoMonthsAgoEnd   = $endDate->copy()->subMonths(2);
                // 出勤予定日数の取得
                $workDaysCount = $this->getWorkDaysCount($startDate, $endDate);
                $lastMonthCount = $this->getWorkDaysCount($lastMonthStart, $lastMonthEnd);
                $twoMonthsAgoCount = $this->getWorkDaysCount($twoMonthsAgoStart, $twoMonthsAgoEnd);
                $workTimesCount = $workDaysCount* $workingHourInHours;  //合計
                $lastMonthTimeCount = $lastMonthCount* $workingHourInHours;  //先月合計
                $twoMonthsAgoTimeCount = $twoMonthsAgoCount* $workingHourInHours;  //先々月合計
                $workCoreTimesCount = $workDaysCount*5; //コアタイム
                $workFlexTimesCount = $workTimesCount - $workCoreTimesCount;
                Log::debug('コアタイム・フレックスタイム計算結果', [
                    'workDaysCount'       => $workDaysCount,
                    'workTimesCount'      => $workTimesCount,
                    'workCoreTimesCount'  => $workCoreTimesCount,
                    'workFlexTimesCount'  => $workFlexTimesCount,
                    'lastMonthTimeCount'  => $lastMonthTimeCount,
                    'twoMonthsAgoTimeCount'  => $twoMonthsAgoTimeCount,
                ]);

                // \Log::debug("祝日除外後の出勤日数: " . $workDaysCount);

                                // Yasumiから祝日データを取得
                $yasumiHolidayDates = collect();

                for ($year = $startDate->year; $year <= $endDate->year; $year++) {
                    $yasumiHolidayDates = $yasumiHolidayDates->merge(
                        Yasumi::create('Japan', $year)->getHolidayDates()
                    );
                }

                $yasumiHolidayDates = $yasumiHolidayDates
                    ->map(fn($date) => Carbon::parse($date)->toDateString())
                    ->toArray();


                // DBから祝日を取得
                $holidays = DB::table('holidays')
                ->where(function($query) use ($startDate, $endDate) {
                    $query->whereBetween('start_date', [$startDate, $endDate])
                        ->orWhereBetween('end_date', [$startDate, $endDate])
                        ->orWhere(function($query) use ($startDate, $endDate) {
                            $query->where('start_date', '<', $startDate)
                                    ->where('end_date', '>', $endDate);
                        });
                })
                ->get();

                $dbHolidayDates = [];
                foreach ($holidays as $holiday) {
                    $periodStart = Carbon::parse($holiday->start_date);
                    $periodEnd = Carbon::parse($holiday->end_date);
                    while ($periodStart->lte($periodEnd)) {
                        $dbHolidayDates[] = $periodStart->copy()->toDateString();
                        $periodStart->addDay();
                    }
                }


                // 月ごとのデータ取得
                $allDates = collect();
                $currentStartDate = $startDate->copy();

                while ($currentStartDate->lte($endDate)) {
                   
                    $dateString = $currentStartDate->toDateString();
                    $isDbHoliday = in_array($dateString, $dbHolidayDates);
                    $isYasumiHoliday = in_array($dateString, $yasumiHolidayDates);


                    $allDates->push([
                        'date' => $currentStartDate->copy(),
                        'weekday' => ($isDbHoliday || $isYasumiHoliday)
                            ? '祝'
                            : $currentStartDate->format('l'),
                    ]);

                    $currentStartDate->addDay();

                }

                $totalMinutes = 0; // 初期化 

                // 各日付に対してデータを埋める
                foreach ($allDates as $dateInfo) {

                    $sheet = $spreadsheet->getActiveSheet();

                    // ヘッダー情報
                    $sheet->setCellValue("A2", $nextMonth);
                    $sheet->setCellValue("E2", $workDaysCount . '日');
                    $sheet->setCellValue("I2", $workTimesCount . '時間');

                    // 勤怠データの取得
                    $existingData = DB::table('timecards')
                        ->join('dailies', 'timecards.id', '=', 'dailies.timecard_id')
                        ->whereDate('work_date', '=', $dateInfo['date']->toDateString())
                        ->where('timecards.user_id', '=', $userId)
                        ->where('dailies.state', '!=', 0)
                        ->first();


                    
                    $totalOvertimeMinutes = 
                    ($existingData->statutory_holidays_overtime?? 0) + 
                    ($existingData->night_overtime ?? 0);

                    // コアタイム定義
                    $coreStart = Carbon::parse($dateInfo['date']->format('Y-m-d') . ' 10:00');
                    $coreEnd = Carbon::parse($dateInfo['date']->format('Y-m-d') . ' 16:00');

                    // コア・フレキシブル時間（分）初期化
                    $leaveCoreMinutes = 0;
                    $leaveFlexibleMinutes = 0;

                    $hourlyLeaveRecords = DB::table('leave_requests')
                        ->join('leave_types', 'leave_requests.leave_type_id', '=', 'leave_types.id')
                        ->where('leave_requests.user_id', $userId)
                        ->whereDate('leave_requests.leave_start_at', '=', $dateInfo['date']->format('Y-m-d'))
                        ->where('leave_types.is_paid', 1)
                        ->where('leave_types.is_day', 0)
                        ->where('leave_requests.state', 1)
                        ->whereNull('leave_requests.deleted_at')
                        ->get();

                    foreach ($hourlyLeaveRecords as $leave) {
                        $start = Carbon::parse($leave->leave_start_at);
                        $end = Carbon::parse($leave->leave_end_at);

                        while ($start < $end) {
                            $nextMinute = $start->copy()->addMinute();

                            // 12:00〜13:00 はカウントしない
                            if ($start->format('H:i') >= '12:00' && $start->format('H:i') < '13:00') {
                                $start = $nextMinute;
                                continue;
                            }

                            // コアタイム内なら加算
                            if ($start >= $coreStart && $start < $coreEnd) {
                                $leaveCoreMinutes++;
                            } else {
                                $leaveFlexibleMinutes++;
                            }

                            $start = $nextMinute;
                        }
                    }

                    $totalUnpaidMinutes = 0;
                    // 無給休暇データ取得
                    $unpaidLeaves = DB::table('leave_requests')
                        ->join('leave_types', 'leave_requests.leave_type_id', '=', 'leave_types.id')
                        ->select('leave_requests.*', 'leave_types.is_day')
                        ->where('leave_requests.user_id', $userId)
                        ->whereDate('leave_requests.leave_start_at', '<=', $dateInfo['date']->format('Y-m-d'))
                        ->whereDate('leave_requests.leave_end_at', '>=', $dateInfo['date']->format('Y-m-d'))
                        ->where('leave_types.is_paid', 0)
                        ->where('leave_requests.state', 1)
                        ->whereNull('leave_requests.deleted_at')
                        ->get();

                    foreach ($unpaidLeaves as $leave) {
                        
                        if ($leave->is_day == 0) {
                            // 時間単位の無給休暇
                            $start = Carbon::parse($leave->leave_start_at)->setDateFrom($dateInfo['date']);
                            $end = Carbon::parse($leave->leave_end_at)->setDateFrom($dateInfo['date']);
                            
                            $minutes = $start->diffInMinutes($end);

                            // 休憩時間考慮
                            if ($existingData) {
                                $restStart = isset($existingData->rest_start_at) 
                                    ? Carbon::parse($existingData->rest_start_at)->setDateFrom($dateInfo['date']) 
                                    : null;
                            
                                $restEnd = isset($existingData->rest_end_at) 
                                    ? Carbon::parse($existingData->rest_end_at)->setDateFrom($dateInfo['date']) 
                                    : null;
                            
                                if ($restStart && $restEnd) {
                                    $overlapStart = max($start->timestamp, $restStart->timestamp);
                                    $overlapEnd = min($end->timestamp, $restEnd->timestamp);
                                    if ($overlapStart < $overlapEnd) {
                                        $restMinutes = ($overlapEnd - $overlapStart) / 60;
                                        $minutes -= $restMinutes;
                                    }
                                }
                            } else {
                                // データがない場合は12:00〜13:00を休憩とする
                                $defaultRestStart = $dateInfo['date']->copy()->setTime(12, 0);
                                $defaultRestEnd = $dateInfo['date']->copy()->setTime(13, 0);
                            
                                if ($start->lte($defaultRestEnd) && $end->gte($defaultRestStart)) {
                                    $overlapStart = max($start->timestamp, $defaultRestStart->timestamp);
                                    $overlapEnd = min($end->timestamp, $defaultRestEnd->timestamp);
                                    if ($overlapStart < $overlapEnd) {
                                        $defaultRestMinutes = ($overlapEnd - $overlapStart) / 60;
                                        $minutes -= $defaultRestMinutes;
                                    }
                                }
                            }                            
                            $totalUnpaidMinutes += max(0, $minutes);
                            // Log::debug('Date: ' . $dateInfo['date']->toDateString() . ', totalUnpaidMinutes:::' . $totalUnpaidMinutes);
                        } elseif ($leave->is_day == 1) {
                            if ($leave->leave_type_id != 5) {
                                // 日単位の無給休暇（1日5時間コアタイムのみとして計算）
                                $totalUnpaidMinutes += 5 * 60;
                                // Log::debug('Date: ' . $dateInfo['date']->toDateString() . ', Full day leave applied, totalUnpaidMinutes:::' . $totalUnpaidMinutes);
                            }
                        }
                    }


                    $convertMinutesToHours = function ($minutes) {
                        if ($minutes === null) {
                            return "";
                        }
                        if ($minutes === 0) {
                            return ""; // 0分のとき "0:00" を返す
                        }
                        $hours = floor($minutes / 60);
                        $remainingMinutes = $minutes % 60;
                        return sprintf('%02d:%02d', $hours, $remainingMinutes); // 実際の時間を表示
                    };



                        
                    // 休暇情報を取得（時間有給、日単位休暇、欠勤など）
                    $leaveDescription = null; // ここで休暇情報を取得するロジックを追加することができます

                    // 休暇情報の作成
                    $leaveRequests = DB::table('leave_requests')
                    ->join('leave_types', 'leave_requests.leave_type_id', '=', 'leave_types.id')
                    ->select(
                        'leave_requests.*', 
                        'leave_types.is_day', 
                        'leave_types.is_paid', // is_paid を明示的に選択
                        'leave_types.type as leave_type'
                    )
                    ->whereDate('leave_requests.leave_start_at', '<=', $dateInfo['date']->format('Y-m-d'))
                    ->whereDate('leave_requests.leave_end_at', '>=', $dateInfo['date']->format('Y-m-d'))
                    ->where('leave_requests.user_id', $userId)
                    ->where('state', 1)
                    ->whereNull('leave_requests.deleted_at')
                    ->get();

                    // 休暇情報が空なら '' を記録
                    if ($leaveRequests->isEmpty()) {
                    $leaveDescription = '';
                    } else {
                    // 休暇情報をカンマ区切りで一つの文字列にまとめる
                    $leaveDescription = $leaveRequests->map(function ($leaveRequest) {
                        // 1日有休
                        if ($leaveRequest->is_day == 1 && $leaveRequest->is_paid == 1) {
                            return $leaveRequest->leave_type;
                        }//特別有給休暇
                        elseif($leaveRequest->leave_type_id  == 5 ){
                            return '特別有給休暇';
                        }
                        // 1日欠勤
                        elseif ($leaveRequest->is_day == 1 && $leaveRequest->is_paid == 0) {
                            return $leaveRequest->leave_type;
                        }
                        // 時間有休
                        elseif ($leaveRequest->is_day == 0 && $leaveRequest->is_paid == 1) {
                            return $leaveRequest->leave_type . ' (' . date('H:i', strtotime($leaveRequest->leave_start_at)) . ' - ' . date('H:i', strtotime($leaveRequest->leave_end_at)) . ')';
                        }
                        // 時間欠勤
                        elseif ($leaveRequest->is_day == 0 && $leaveRequest->is_paid == 0) {
                            return $leaveRequest->leave_type . ' (' . date('H:i', strtotime($leaveRequest->leave_start_at)) . ' - ' . date('H:i', strtotime($leaveRequest->leave_end_at)) . ')';
                        }
                    })->implode(', ');
                    }
                    
                    // チェック
                    $managerCheck = isset($existingData->approval_manager_by) && $existingData->approval_manager_by ? '✔' : '-';
                    $adminCheck = isset($existingData->approval_labor_by) && $existingData->approval_labor_by ? '✔' : '-';


                    $note = $existingData?->note ?? '';
                    // データをシートに書き込み
                    $sheet->setCellValue("H3", $user->full_name); // 名前
                    $sheet->setCellValue("B3", $user->department-> department); // 部署
                    $sheet->setCellValue("A{$row}", $dateInfo['date']->format('m/d')); // 日付
                    $sheet->setCellValue("B{$row}", $this->translateWeekday($dateInfo['weekday'])); // 曜日
                    $sheet->setCellValue("E{$row}", isset($existingData->start_at) ? Carbon::parse($existingData->start_at)->format('H:i') : ''); // 出勤時間
                    $sheet->setCellValue("F{$row}", isset($existingData->end_at) ? Carbon::parse($existingData->end_at)->format('H:i') : ''); // 退勤時間
                    // G列（コアタイム）
                    $coreTime = $existingData?->core_time;
                    if ($coreTime !== null) {
                        $sheet->setCellValue("G{$row}", $coreTime / 1440);
                        $sheet->getStyle("G{$row}")->getNumberFormat()->setFormatCode('[h]:mm');
                    } else {
                        $sheet->setCellValue("G{$row}", null);
                    }

                    // H列（フレキシブルタイム）
                    $flexTime = $existingData?->flex_time;
                    if ($flexTime !== null) {
                        $sheet->setCellValue("H{$row}", $flexTime / 1440);
                        $sheet->getStyle("H{$row}")->getNumberFormat()->setFormatCode('[h]:mm');
                    } else {
                        $sheet->setCellValue("H{$row}", null);
                    }

                    // I列（勤務時間）
                    $workingTime = $existingData?->working_time;
                    if ($workingTime !== null) {
                        $sheet->setCellValue("I{$row}", $workingTime / 1440);
                        $sheet->getStyle("I{$row}")->getNumberFormat()->setFormatCode('[h]:mm');
                    } else {
                        $sheet->setCellValue("I{$row}", null);
                    }

                    // J列（時間有給（コア））
                    if (!empty($leaveCoreMinutes) && $leaveCoreMinutes > 0) {
                        $sheet->setCellValue("J{$row}", $leaveCoreMinutes / 1440);
                        $sheet->getStyle("J{$row}")->getNumberFormat()->setFormatCode('[h]:mm');
                    } else {
                        $sheet->setCellValue("J{$row}", null);
                    }

                    // K列（時間有給（フレキシブル））
                    if (!empty($leaveFlexibleMinutes) && $leaveFlexibleMinutes > 0) {
                        $sheet->setCellValue("K{$row}", $leaveFlexibleMinutes / 1440);
                        $sheet->getStyle("K{$row}")->getNumberFormat()->setFormatCode('[h]:mm');
                    } else {
                        $sheet->setCellValue("K{$row}", null);
                    }

                    // L列（無給時間）
                    if (!empty($totalUnpaidMinutes) && $totalUnpaidMinutes > 0) {
                        $sheet->setCellValue("L{$row}", $totalUnpaidMinutes / 1440);
                        $sheet->getStyle("L{$row}")->getNumberFormat()->setFormatCode('[h]:mm');
                    } else {
                        $sheet->setCellValue("L{$row}", null);
                    }

                    // M列（残業時間）
                    $usuallyOvertime = ($existingData->overtime_total ?? 0) - ($totalOvertimeMinutes ?? 0);
                    if ($usuallyOvertime !== null && $usuallyOvertime > 0) {
                        $sheet->setCellValue("M{$row}", $usuallyOvertime / 1440);
                        $sheet->getStyle("M{$row}")->getNumberFormat()->setFormatCode('[h]:mm');
                    } else {
                        $sheet->setCellValue("M{$row}", null);
                    }

                    // N列（深夜勤務時間）
                    if (!empty($totalOvertimeMinutes) && $totalOvertimeMinutes > 0) {
                        $sheet->setCellValue("N{$row}", $totalOvertimeMinutes / 1440);
                        $sheet->getStyle("N{$row}")->getNumberFormat()->setFormatCode('[h]:mm');
                    } else {
                        $sheet->setCellValue("N{$row}", null);
                    }

                    $sheet->setCellValue("O{$row}", trim("{$leaveDescription},{$note}", ',')); // 末尾や先頭のカンマを除去// 休暇情報
                    // セルの幅を調整
                    $sheet->getColumnDimension('O')->setWidth(30);
                    $sheet->setCellValue("P{$row}", $managerCheck); // 上長確認
                    $sheet->setCellValue("Q{$row}", $adminCheck); // 総務確認
                    $row++;
                }

                
                while ($currentStartDate->lte($endDate)) {
                    $allDates->push([
                        'date' => $currentStartDate->copy(),
                        'weekday' => $currentStartDate->format('l'), // 曜日を取得
                    ]);
                    $currentStartDate->addDay();
                }
            }

            
            Log::debug("集計対象期間: {$startDate} ～ {$endDate}");

            $existingDataCount = DB::table('timecards')
                ->join('dailies', 'timecards.id', '=', 'dailies.timecard_id')
                ->where('timecards.user_id', '=', $userId)
                ->whereNotNull('timecards.start_at') 
                ->whereNotNull('timecards.end_at') 
                ->whereNotNull('timecards.working_time') 
                ->whereBetween('work_date', [$startDate, $endDate]) // 期間内のデータ数をカウント
                ->whereExists(function ($query) {
                    $query->select(DB::raw(1))
                        ->from('dailies')
                        ->whereRaw('dailies.timecard_id = timecards.id')
                        ->where('dailies.state', '!=', 0);
                })
                ->distinct('timecards.work_date')  
                ->count();
            
                $monthlySummary = DB::table('timecards')
                    ->where('user_id', $userId)
                    ->whereNotNull('timecards.start_at') 
                    ->whereNotNull('timecards.end_at') 
                    ->whereNotNull('timecards.working_time') 
                    ->whereBetween('work_date', [$startDate, $endDate])
                    ->whereExists(function ($query) {
                        $query->select(DB::raw(1))
                            ->from('dailies')
                            ->whereRaw('dailies.timecard_id = timecards.id')
                            ->where('dailies.state', '!=', 0);
                    })
                    ->selectRaw('
                        SUM(working_time) as total_working_time,
                        SUM(overtime_total) as total_overtime,
                        SUM(flex_time) as total_flex_time,
                        SUM(core_time) as total_core_time,
                        SUM(statutory_holidays_overtime) as total_statutory_holidays_overtime,
                        SUM(holiday_overtime) as total_holiday_overtime,
                        SUM(night_overtime) as total_night_overtime
                    ')
                    ->first();

                $lastMonthlySummary = DB::table('timecards')
                    ->where('user_id', $userId)
                    ->whereNotNull('timecards.start_at') 
                    ->whereNotNull('timecards.end_at') 
                    ->whereNotNull('timecards.working_time') 
                    ->whereBetween('work_date', [$lastMonthStart, $lastMonthEnd])
                    ->whereExists(function ($query) {
                        $query->select(DB::raw(1))
                            ->from('dailies')
                            ->whereRaw('dailies.timecard_id = timecards.id')
                            ->where('dailies.state', '!=', 0);
                    })
                    ->selectRaw('
                        SUM(working_time) as total_working_time,
                        SUM(overtime_total) as total_overtime,
                        SUM(flex_time) as total_flex_time,
                        SUM(core_time) as total_core_time,
                        SUM(statutory_holidays_overtime) as total_statutory_holidays_overtime,
                        SUM(holiday_overtime) as total_holiday_overtime,
                        SUM(night_overtime) as total_night_overtime
                    ')
                    ->first();

                $lastMonthOutside = 0;

                $lastMonthTimecards = DB::table('timecards')
                    ->where('user_id', $userId)
                    ->whereBetween('work_date', [$lastMonthStart, $lastMonthEnd])
                    ->whereNotNull('start_at')
                    ->whereNotNull('end_at')
                    ->whereExists(function ($query) {
                        $query->select(DB::raw(1))
                            ->from('dailies')
                            ->whereRaw('dailies.timecard_id = timecards.id')
                            ->where('dailies.state', '!=', 0);
                    })
                    ->get();

                foreach ($lastMonthTimecards as $row) {

                    $workStart = Carbon::parse($row->start_at);
                    $workEnd   = Carbon::parse($row->end_at);

                    foreach ([1, 2] as $i) {

                        $startCol = "overtime{$i}_start_at";
                        $endCol   = "overtime{$i}_end_at";

                        if (empty($row->$startCol) || empty($row->$endCol)) continue;

                        $otStart = Carbon::parse($row->$startCol);
                        $otEnd   = Carbon::parse($row->$endCol);

                        $otMinutes = $otStart->diffInMinutes($otEnd);

                        if ($otStart < $workEnd && $otEnd > $workStart) {

                            $overlapStart = $otStart->max($workStart);
                            $overlapEnd   = $otEnd->min($workEnd);

                            if ($overlapEnd->gt($overlapStart)) {
                                $overlapMinutes = $overlapStart->diffInMinutes($overlapEnd);
                                $lastMonthOutside += max(0, $otMinutes - $overlapMinutes);
                            }

                        } else {
                            $lastMonthOutside += $otMinutes;
                        }
                    }
                }


                $twoMonthlySummary = DB::table('timecards')
                    ->where('user_id', $userId)
                    ->whereNotNull('timecards.start_at') 
                    ->whereNotNull('timecards.end_at') 
                    ->whereNotNull('timecards.working_time') 
                    ->whereBetween('work_date', [$twoMonthsAgoStart, $twoMonthsAgoEnd])
                    ->whereExists(function ($query) {
                        $query->select(DB::raw(1))
                            ->from('dailies')
                            ->whereRaw('dailies.timecard_id = timecards.id')
                            ->where('dailies.state', '!=', 0);
                    })
                    ->selectRaw('
                        SUM(working_time) as total_working_time,
                        SUM(overtime_total) as total_overtime,
                        SUM(flex_time) as total_flex_time,
                        SUM(core_time) as total_core_time,
                        SUM(statutory_holidays_overtime) as total_statutory_holidays_overtime,
                        SUM(holiday_overtime) as total_holiday_overtime,
                        SUM(night_overtime) as total_night_overtime
                    ')
                    ->first();

                    $twoMonthOutside = 0;

                    $twoMonthTimecards = DB::table('timecards')
                        ->where('user_id', $userId)
                        ->whereBetween('work_date', [$twoMonthsAgoStart, $twoMonthsAgoEnd])
                        ->whereNotNull('start_at')
                        ->whereNotNull('end_at')
                        ->whereExists(function ($query) {
                            $query->select(DB::raw(1))
                                ->from('dailies')
                                ->whereRaw('dailies.timecard_id = timecards.id')
                                ->where('dailies.state', '!=', 0);
                        })
                        ->get();

                    foreach ($twoMonthTimecards as $row) {

                        $workStart = Carbon::parse($row->start_at);
                        $workEnd   = Carbon::parse($row->end_at);

                        foreach ([1, 2] as $i) {

                            $startCol = "overtime{$i}_start_at";
                            $endCol   = "overtime{$i}_end_at";

                            if (empty($row->$startCol) || empty($row->$endCol)) continue;

                            $otStart = Carbon::parse($row->$startCol);
                            $otEnd   = Carbon::parse($row->$endCol);

                            $otMinutes = $otStart->diffInMinutes($otEnd);

                            if ($otStart < $workEnd && $otEnd > $workStart) {

                                $overlapStart = $otStart->max($workStart);
                                $overlapEnd   = $otEnd->min($workEnd);

                                if ($overlapEnd->gt($overlapStart)) {
                                    $overlapMinutes = $overlapStart->diffInMinutes($overlapEnd);
                                    $twoMonthOutside += max(0, $otMinutes - $overlapMinutes);
                                }

                            } else {
                                $twoMonthOutside += $otMinutes;
                            }
                        }
                    }


                    

                // 各合計値を取得
                $totalStatutoryHolidaysOvertime = $monthlySummary->total_statutory_holidays_overtime ?? 0;
                $totalHolidayOvertime = $monthlySummary->total_holiday_overtime ?? 0;
                $totalNightOvertime = $monthlySummary->total_night_overtime ?? 0;

                // 1ヶ月の合計残業時間（法定休日・祝日・深夜残業含む）
                $totalOvertime = 
                    $totalStatutoryHolidaysOvertime +
                    $totalHolidayOvertime +
                    $totalNightOvertime;

                    $timecards = DB::table('timecards')
                        ->where('user_id', $userId)
                        ->whereBetween('work_date', [$startDate, $endDate])
                        ->whereNotNull('start_at')
                        ->whereNotNull('end_at')
                        ->whereExists(function ($query) {
                            $query->select(DB::raw(1))
                                ->from('dailies')
                                ->whereRaw('dailies.timecard_id = timecards.id')
                                ->where('dailies.state', '!=', 0);
                        })
                        ->get();

                    $totalOutsideOvertime = 0;

                    foreach ($timecards as $row) {

                        $workStart = Carbon::parse($row->start_at);
                        $workEnd   = Carbon::parse($row->end_at);

                        foreach ([1, 2] as $i) {

                            $startCol = "overtime{$i}_start_at";
                            $endCol   = "overtime{$i}_end_at";

                            if (empty($row->$startCol) || empty($row->$endCol)) {
                                continue;
                            }

                            $otStart = Carbon::parse($row->$startCol);
                            $otEnd   = Carbon::parse($row->$endCol);

                            $otMinutes = $otStart->diffInMinutes($otEnd);

                            // 勤務時間と重なっている場合
                            if ($otStart < $workEnd && $otEnd > $workStart) {

                                $overlapStart = $otStart->greaterThan($workStart) ? $otStart : $workStart;
                                $overlapEnd   = $otEnd->lessThan($workEnd) ? $otEnd : $workEnd;

                                if ($overlapEnd->greaterThan($overlapStart)) {
                                    $overlapMinutes = $overlapStart->diffInMinutes($overlapEnd);
                                    $totalOutsideOvertime += max(0, $otMinutes - $overlapMinutes);
                                }

                            } else {
                                // 完全に時間外
                                $totalOutsideOvertime += $otMinutes;
                            }
                        }
                    }
                // 合計分 → [h]:mm 形式に変換
                $hours = intdiv($totalOutsideOvertime, 60);
                $minutes = $totalOutsideOvertime % 60;

                $sheet->setCellValue('M38', $minutes / 1440 + ($hours / 24));

                $sheet->getStyle('M38')
                    ->getNumberFormat()
                    ->setFormatCode('[h]:mm');



                
                // 一日有給の合計日数を集計
                $fullDayLeaveCount = DB::table('leave_requests')
                    ->join('leave_types', 'leave_requests.leave_type_id', '=', 'leave_types.id')
                    ->where('leave_requests.user_id', $userId)
                    ->where('leave_types.is_day', 1)   // 一日休暇
                    ->where('leave_requests.state', 1) // 承認済
                    ->where(function ($query) {
                        $query->where('leave_types.is_paid', 1)
                            ->orWhere('leave_types.id', 5); // 無給だが対象とするID
                    })
                    ->whereNull('leave_requests.deleted_at')
                    ->whereBetween('leave_requests.leave_start_at', [$startDate, $endDate])
                    ->get()
                    ->sum(function ($leave) {
                        $start = Carbon::parse($leave->leave_start_at)->startOfDay();
                        $end = Carbon::parse($leave->leave_end_at)->startOfDay();
                        return $start->diffInDays($end) + 1;
                    });


                // 1日有給は、所定勤務時間をコア5時間と残りのフレックスに分けて集計する
                $fullDayLeaveCoreMinutes = min(5 * 60, $workingHourMinutes);
                $fullDayLeaveFlexMinutes = max(0, $workingHourMinutes - $fullDayLeaveCoreMinutes);
                $fullLeaveCoreTimeTotal = $fullDayLeaveCount * $fullDayLeaveCoreMinutes;
                $fullLeaveFlexTimeTotal = $fullDayLeaveCount * $fullDayLeaveFlexMinutes;

                $convertHoursToTimeFormat = function ($hours) {
                    if ($hours === null || $hours == 0) {
                        return ''; 
                    }
                    return sprintf('%d:00', $hours); // 時間の形式で表示
                };
                $convertMinutesToHours = function ($minutes) {
                    if ($minutes === null) {
                        return '';
                    }

                    $isNegative = $minutes < 0;
                    $absMinutes = abs($minutes);
                    $hours = floor($absMinutes / 60);
                    $remainingMinutes = $absMinutes % 60;

                    $formatted = sprintf('%02d:%02d', $hours, $remainingMinutes);
                    return $isNegative ? '-' . $formatted : $formatted;
                };

                
                // 時間有給の合計計算
                $totalLeaveCoreMinutes = 0;
                $totalFlexibleMinutes = 0;

                $hourlyLeaves = DB::table('leave_requests')
                    ->join('leave_types', 'leave_requests.leave_type_id', '=', 'leave_types.id')
                    ->where('leave_requests.user_id', $userId)
                    ->whereBetween('leave_requests.leave_start_at', [$startDate, $endDate]) // 期間指定
                    ->where('leave_types.is_paid', 1)
                    ->where('leave_types.is_day', 0)
                    ->where('leave_requests.state', 1)
                    ->whereNull('leave_requests.deleted_at')
                    ->get();

                foreach ($hourlyLeaves as $leave) {
                    $start = Carbon::parse($leave->leave_start_at);
                    $end = Carbon::parse($leave->leave_end_at);

                    while ($start < $end) {
                        $nextMinute = $start->copy()->addMinute();

                          // その日の日付を使ってコアタイムを定義
                        $coreStart = $start->copy()->setTime(10, 0);
                        $coreEnd = $start->copy()->setTime(16, 0);

                        // 12:00～13:00 は休憩時間として除外
                        if ($start->format('H:i') >= '12:00' && $start->format('H:i') < '13:00') {
                            $start = $nextMinute;
                            continue;
                        }

                        if ($start >= $coreStart && $start < $coreEnd) {
                            $totalLeaveCoreMinutes++;
                        } else {
                            $totalFlexibleMinutes++;
                        }

                        $start = $nextMinute;
                    }
                }


            


            $monthlyUnpaidMinutes = DB::table('leave_requests')
                ->join('leave_types', 'leave_requests.leave_type_id', '=', 'leave_types.id')
                ->where('leave_requests.user_id', $userId)
                ->where(function ($query) use ($startDate, $endDate) {
                    $query->whereBetween('leave_requests.leave_start_at', [$startDate, $endDate])
                        ->orWhereBetween('leave_requests.leave_end_at', [$startDate, $endDate])
                        ->orWhere(function ($query) use ($startDate, $endDate) {
                            $query->where('leave_requests.leave_start_at', '<', $startDate)
                                    ->where('leave_requests.leave_end_at', '>', $endDate);
                        });
                })
                ->where('leave_requests.leave_type_id', '!=', 5)
                ->where('leave_types.is_paid', 0)
                ->where('leave_requests.state', 1)
                ->whereNull('leave_requests.deleted_at')
                ->selectRaw("
                    SUM(
                        CASE 
                            WHEN leave_types.is_day = 1 THEN 5 * 60
                            ELSE 
                                GREATEST(0, 
                                    TIMESTAMPDIFF(MINUTE, leave_requests.leave_start_at, leave_requests.leave_end_at) 
                                    - 
                                    CASE 
                                        WHEN TIME(leave_requests.leave_start_at) <= '12:00:00' 
                                            AND TIME(leave_requests.leave_end_at) > '13:00:00' 
                                        THEN 60 
                                        ELSE 0 
                                    END
                                )
                        END
                    ) AS total_unpaid_minutes
                ")
                ->value('total_unpaid_minutes');
            
            $monthlyUnpaidMinutes = $monthlyUnpaidMinutes ?? 0; // NULL の場合は 0 にする
            
            // Log::debug('User ID: ' . $userId . ', Monthly Unpaid Minutes: ' . $monthlyUnpaidMinutes);
            


            // 稼働（残業抜き）
            $flexActualWork = ($monthlySummary->total_flex_time ?? 0);
            $totalActualWork = ($monthlySummary->total_working_time ?? 0);

            // 時間有給計算（合計）
            $timeLeaveTotal = $totalLeaveCoreMinutes + $totalFlexibleMinutes;
            // 1日休暇計算（合計）
            $fullLeaveTotalTimeTotal = $fullLeaveCoreTimeTotal + $fullLeaveFlexTimeTotal;
            // 実働＋休暇
            $leaveCoreToActualWork = $monthlySummary->total_core_time + $totalLeaveCoreMinutes;
            $leaveFlexToActualWork = $flexActualWork + $totalFlexibleMinutes;
            $leaveToActualWork = $totalActualWork + $fullLeaveTotalTimeTotal;

            // 休暇計算（コアフレ）のこり
            $coreUndershooting = ($leaveCoreToActualWork) - ($workCoreTimesCount * 60);
            $flexUndershooting = ($leaveFlexToActualWork) - ($workFlexTimesCount *60);

            $totalUndershooting = $leaveToActualWork- ($workTimesCount * 60);

            // のこり
            $leaveCore = ($totalLeaveCoreMinutes  + $fullLeaveCoreTimeTotal);
            $leaveFlexible = ($totalFlexibleMinutes  + $fullLeaveFlexTimeTotal);
            // $leaveTotal = $leaveCore + $leaveFlexible;
            $totalCoreRest=($monthlySummary->total_core_time + $leaveCore) - ($workCoreTimesCount * 60);
            $totalFlexRest=($flexActualWork + $leaveFlexible) - ($workFlexTimesCount *60);
            $totalTotalRest=$totalCoreRest + $totalFlexRest;


            // --- 稼働（残業抜き）ログ ---
            // Log::debug('残業抜き稼働フレックス: ' . $convertMinutesToHours($flexActualWork));
            // Log::debug('残業抜き稼働合計: ' . $convertMinutesToHours($totalActualWork));

            // // --- 休暇ログ ---
            // Log::debug('時間有給コア合計: ' . $convertMinutesToHours($totalLeaveCoreMinutes));
            // Log::debug('1日有給コア合計: ' . $convertMinutesToHours($fullLeaveCoreTimeTotal));
            // Log::debug('→ 合算コア休暇: ' . $convertMinutesToHours($leaveCore));

            // Log::debug('時間有給フレックス合計: ' . $convertMinutesToHours($totalFlexibleMinutes));
            // Log::debug('1日有給フレックス合計: ' . $convertMinutesToHours($fullLeaveFlexTimeTotal));
            // Log::debug('→ 合算フレックス休暇: ' . $convertMinutesToHours($leaveFlexible));

            // Log::debug('→ 合計休暇: ' . $convertMinutesToHours($leaveTotal));

            // // --- 所定労働時間ログ ---
            // Log::debug('所定コア時間: ' . $convertMinutesToHours($workCoreTimesCount * 60));
            // Log::debug('所定フレックス時間: ' . $convertMinutesToHours($workFlexTimesCount * 60));

            // // --- 残時間ログ ---
            // Log::debug('残コア時間: ' . $convertMinutesToHours($totalCoreRest));
            // Log::debug('残フレックス時間: ' . $convertMinutesToHours($totalFlexRest));
            // Log::debug('残合計時間: ' . $convertMinutesToHours($totalTotalRest));

            // フッター
                
                $sheet -> setCellValue("C37", $existingDataCount.'日');  //稼働日数
                // $sheet -> setCellValue("G37", $convertMinutesToHours($monthlySummary->total_core_time ?? 0));  //稼働コア
                // $sheet -> setCellValue("H37", $convertMinutesToHours($flexActualWork));  //稼働フレックス
                // $sheet -> setCellValue("I37", $convertMinutesToHours($totalActualWork));  //稼働合計

                // $sheet -> setCellValue("J37", $convertMinutesToHours($totalLeaveCoreMinutes ?? 0));  //時間有給合計(コア)
                // $sheet -> setCellValue("K37", $convertMinutesToHours($totalFlexibleMinutes ?? 0));  //時間有給合計（フレキシブル）
                // $sheet -> setCellValue("L37", $convertMinutesToHours($monthlyUnpaidMinutes ?? 0) );  //不就労合計
                // $sheet -> setCellValue("M37", $convertMinutesToHours($monthlySummary->total_overtime ?? 0));  //通常残業
                // $sheet -> setCellValue("N37", $convertMinutesToHours($totalOvertime));  //時間外残業
                $sheet -> setCellValue("O37", $convertMinutesToHours($fullLeaveTotalTimeTotal ?? 0));  //残業を含む労働時間

                // $sheet -> setCellValue("G38", $convertMinutesToHours($totalLeaveCoreMinutes?? 0));//有給取得時間コアタイム
                // $sheet -> setCellValue("H38", $convertMinutesToHours($totalFlexibleMinutes?? 0));//有給取得時間フレックス
                // $sheet -> setCellValue("I38", $convertMinutesToHours($timeLeaveTotal?? 0));//有給取得時間合計

                $sheet -> setCellValue("C38", $fullDayLeaveCount.'日');  //有給取得日数
                // G39:I39 は「分」単位の値をシリアル値に変換
                foreach (['G38' => $leaveCore, 'H38' => $leaveFlexible] as $cell => $minutes) {
                    if ($minutes !== null) {
                        $sheet->setCellValue($cell, $minutes / 1440); // 分→Excel時間シリアル値
                        $sheet->getStyle($cell)->getNumberFormat()->setFormatCode('[h]:mm');
                    } else {
                        $sheet->setCellValue($cell, null);
                    }
                }
                // $sheet -> setCellValue("G40", $convertMinutesToHours($leaveCoreToActualWork?? 0));
                // $sheet -> setCellValue("H40", $convertMinutesToHours($leaveFlexToActualWork?? 0));
                // $sheet -> setCellValue("I40", $convertMinutesToHours($leaveToActualWork?? 0));

                $sheet -> setCellValue("C39", $workDaysCount.'日');  //標準日数
                foreach (['G39' => $workCoreTimesCount, 'H39' => $workFlexTimesCount] as $cell => $hours) {
                    if ($hours !== null) {
                        $minutes = $hours * 60;
                        $sheet->setCellValue($cell, $minutes / 1440);
                        $sheet->getStyle($cell)->getNumberFormat()->setFormatCode('[h]:mm');
                    } else {
                        $sheet->setCellValue($cell, null);
                    }
                }

                $onlyMonth = preg_replace('/^.*?(\d{1,2})月.*$/u', '$1月', $nextMonth);
                // 「月」文字を除いて数値化
                $monthNum = (int) str_replace('月', '', $onlyMonth);

                // 1月だったら前年の12月に戻す処理も考慮
                $lastMonth = $monthNum === 1 ? 12 : $monthNum - 1;
                $TwoMonthsAgo = $lastMonth === 1 ? 12 : $lastMonth - 1;
                $sheet->setCellValue("K40", $monthNum . '月');
                $sheet->setCellValue("K41", $lastMonth . '月');
                $sheet->setCellValue("K42", $TwoMonthsAgo . '月');

                // --- 所定時間（残業抜き） ---
                $lastWorkMinutes = ($lastMonthlySummary->total_working_time ?? 0) - ($lastMonthlySummary->total_overtime ?? 0) + $lastMonthOutside;
                $twoWorkMinutes  = ($twoMonthlySummary->total_working_time ?? 0) - ($twoMonthlySummary->total_overtime ?? 0) + $twoMonthOutside;

                $sheet -> setCellValue("L41", $convertMinutesToHours($lastWorkMinutes));  //稼働コア
                $sheet -> setCellValue("L42", $convertMinutesToHours($twoWorkMinutes));  //稼働コア

                // セルの表示形式を [h]:mm に設定
                $sheet->getStyle("L41")->getNumberFormat()->setFormatCode('[h]:mm');
                $sheet->getStyle("L42")->getNumberFormat()->setFormatCode('[h]:mm');
                $sheet->setCellValue("N41", $lastMonthTimeCount / 24); // Excel時間シリアル値
                $sheet->getStyle("N41")->getNumberFormat()->setFormatCode('[h]:mm');


                $sheet->setCellValue("N42", $twoMonthsAgoTimeCount / 24); // Excel時間シリアル値
                $sheet->getStyle("N42")->getNumberFormat()->setFormatCode('[h]:mm');

                // --- 分 → Excel時間形式 ---
                $convertMinutesToExcelTime = function ($minutes) {
                    return $minutes / 60 / 24;  // 分→日（Excelの1日は1.0）
                };

                // --- 標準時間（時間数 → 分換算）---
                $lastStandardMinutes = $lastMonthTimeCount * 60;
                $twoStandardMinutes  = $twoMonthsAgoTimeCount * 60;

                // --- 差分（分単位）---
                $diff41 = $lastWorkMinutes - $lastStandardMinutes;
                $diff42 = $twoWorkMinutes  - $twoStandardMinutes;

                // --- Excel時間形式に変換 ---
                $excelDiff41 = $convertMinutesToExcelTime($diff41);
                $excelDiff42 = $convertMinutesToExcelTime($diff42);

                // --- デバッグ出力 ---
                Log::debug('稼働時間差分計算', [
                    'lastWorkMinutes'       => $lastWorkMinutes,
                    'lastStandardMinutes'   => $lastStandardMinutes,
                    'diff41_minutes'        => $diff41,
                    'diff41_excel_time'     => $excelDiff41,
                    'twoWorkMinutes'        => $twoWorkMinutes,
                    'twoStandardMinutes'    => $twoStandardMinutes,
                    'diff42_minutes'        => $diff42,
                    'diff42_excel_time'     => $excelDiff42,
                ]);

                // --- Excelにセット ---
                // 差分を文字列で整形（分 → 時:分 表記）
                $formatDiffToString = function ($minutes) {
                    $sign = $minutes < 0 ? '-' : '';
                    $abs = abs($minutes);
                    $h = floor($abs / 60);
                    $m = $abs % 60;
                    return sprintf('%s%02d:%02d', $sign, $h, $m);
                };

                // Excelには文字列として表示
                $sheet->setCellValue("P41", $formatDiffToString($diff41)); // 例: "-37:45"
                $sheet->setCellValue("P42", $formatDiffToString($diff42));

                $sheet->getStyle(cellCoordinate: "P41:P42")->getNumberFormat()->setFormatCode('[h]:mm');



                // 「所定時間と稼働時間の差分」列の表示/非表示制御
                $showDeemedOvertime = $request->boolean('show_deemed_overtime');

                if (!$showDeemedOvertime) {
                    // K38 ～ Q41 を含む列を非表示
                    $sheet->getStyle('K39:Q42')->getFont()->getColor()->setARGB('00FFFFFF');
                }

                // $sheet -> setCellValue("G42", ($coreUndershooting > 0 ? '+' : '') . $convertMinutesToHours($coreUndershooting));  //こあのこり
                // $sheet -> setCellValue("H42", ($flexUndershooting > 0 ? '+' : '') . $convertMinutesToHours($flexUndershooting));  //ふれのこり
                // $sheet -> setCellValue("I42", ($totalUndershooting > 0 ? '+' : '') . $convertMinutesToHours($totalUndershooting ));  //けいのこり

                // $sheet -> setCellValue("G43", ($totalCoreRest > 0 ? '+' : '') . $convertMinutesToHours($totalCoreRest));  //こあのこり
                // $sheet -> setCellValue("H43", ($totalFlexRest > 0 ? '+' : '') . $convertMinutesToHours($totalFlexRest));  //ふれのこり
                // $sheet -> setCellValue("I43", ($totalTotalRest > 0 ? '+' : '') . $convertMinutesToHours($totalTotalRest));  //けいのこり

                // ファイル名生成
                // $username = str_replace(' ', '_', $user->full_name);
                // $fileDate = Carbon::parse($selectedMonth . '-01')->format('Y-m');
                // $filename = "timecard_{$username}_{$fileDate}.xlsx";
                // $outputPath = storage_path("app/exports/{$filename}");

                // // Excelファイルを保存
                // $writer = new Xlsx($spreadsheet);
                // $writer->save($outputPath);

            }
        
        
        
        // 最後にテンプレートシート削除（不要なら）
        $spreadsheet->removeSheetByIndex($spreadsheet->getIndex($templateSheet));

        // 保存とダウンロード処理
        $outputPath = storage_path("app/exports/timecards_combined.xlsx");
        $writer = new Xlsx($spreadsheet);
        $writer->save($outputPath);

        return response()->download($outputPath)->deleteFileAfterSend(true);
    }
    
    /**
     * 出勤予定日数を取得
     * @param Carbon $startDate
     * @param Carbon $endDate
     * @return int
     */
    
    private function getWorkDaysCount(Carbon $startDate, Carbon $endDate)
    {
        $workDays = 0;

        // Yasumiで日本の祝日取得（期間全体）
        $yasumiHolidayDates = collect();
        for ($year = $startDate->year; $year <= $endDate->year; $year++) {
            $holidays = Yasumi::create('Japan', $year);
            foreach ($holidays as $holiday) {
                $yasumiHolidayDates->push(Carbon::parse($holiday->format('Y-m-d'))->toDateString());
            }
        }
        $yasumiHolidayDates = $yasumiHolidayDates->unique()->toArray();
        // Log::debug("Yasumi休日: ", $yasumiHolidayDates);

        // DB登録された祝日
        $holidays = DB::table('holidays')
            ->whereBetween('start_date', [$startDate, $endDate])
            ->orWhereBetween('end_date', [$startDate, $endDate])
            ->get();

        $dbHolidayDates = [];
        foreach ($holidays as $holiday) {
            $periodStart = Carbon::parse($holiday->start_date);
            $periodEnd = Carbon::parse($holiday->end_date);
            while ($periodStart->lte($periodEnd)) {
                $dbHolidayDates[] = $periodStart->copy()->toDateString();
                $periodStart->addDay();
            }
        }

        $currentDate = $startDate->copy();
        while ($currentDate->lte($endDate)) {
            $dateString = $currentDate->toDateString();
            $isWeekend = $currentDate->isWeekend();
            $isDbHoliday = in_array($dateString, $dbHolidayDates);
            $isYasumiHoliday = in_array($dateString, $yasumiHolidayDates);

            if (!$isWeekend && !$isDbHoliday && !$isYasumiHoliday) {
                $workDays++;
            }

            $currentDate->addDay();
        }

        // Log::debug("祝日除外後の出勤日数: {$workDays}");
        return $workDays;
    }


    // 曜日を日本語に変換するヘルパーメソッド
    private function translateWeekday($weekday)
    {
        $translations = [
            'Sunday' => '日',
            'Monday' => '月',
            'Tuesday' => '火',
            'Wednesday' => '水',
            'Thursday' => '木',
            'Friday' => '金',
            'Saturday' => '土',
        ];

        return $translations[$weekday] ?? $weekday;
    }
}
