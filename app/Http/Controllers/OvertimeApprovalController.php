<?php

namespace App\Http\Controllers;

use App\Models\OvertimeRequest;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Yasumi\Yasumi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class OvertimeApprovalController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $id = $request->input('id');

        // 承認取り消し
        if (isset($request['state'])) {
            try {
                OvertimeRequest::where('id', $id)
                    ->update([
                        'state' => $request['state'],
                        'deleted_at' => now(),
                    ]);

                return redirect()->back()->with('success', '申請の承認を取り消しました。');
            } catch (\Illuminate\Validation\ValidationException) {
                return redirect()->back()->with('error', '申請の承認を取り消しできませんでした。');
            }
        }

        DB::beginTransaction();

        try {
            $data = [];

            if ($request['auth_type_id'] == "1") {
                $data['confirmed1_by'] = $request['confirmed'];
                $data['confirmed1_at'] = now();
            } elseif ($request['auth_type_id'] == "2") {
                $data['confirmed2_by'] = $request['confirmed'];
                $data['confirmed2_at'] = now();
            }

            OvertimeRequest::where('id', $id)->update($data);

            $overtimeRequest = OvertimeRequest::find($id);

            if (!is_null($overtimeRequest->confirmed1_by) && !is_null($overtimeRequest->confirmed2_by)) {

                // 承認完了
                $overtimeRequest->update(['state' => 1]);

                // ★ここ重要（統一）
                $work_date = Carbon::parse($overtimeRequest->overtime_start_at);

                $timecard = DB::table('timecards')
                    ->where('user_id', $overtimeRequest->user_id)
                    ->whereDate('work_date', $work_date->format('Y-m-d'))
                    ->first();

                $overtimeStartAt = $overtimeRequest->overtime_start_at;
                $overtimeEndAt   = $overtimeRequest->overtime_end_at;

                $overtimeMinutes = (strtotime($overtimeEndAt) - strtotime($overtimeStartAt)) / 60;

                // 30分未満NG
                if ($overtimeMinutes < 30) {
                    DB::rollBack();
                    return redirect()->back()
                        ->withInput()
                        ->with('error', '残業は30分以上で登録してください。')
                        ->with('active_tab', $request->active_tab);
                }

                // -------------------------
                // 休日判定（ここも修正済）
                // -------------------------
                $isSunday = $work_date->isSunday();

                $holidays = Yasumi::create('Japan', $work_date->year, 'ja_JP');
                $isHoliday = $holidays->isHoliday($work_date);

                $companyHolidays = DB::table('holidays')
                    ->whereDate('start_date', '<=', $work_date)
                    ->whereDate('end_date', '>=', $work_date)
                    ->exists();

                $isSaturday = $work_date->isSaturday();

                // -------------------------
                // 休憩差し引き
                // -------------------------
                $restDeduction = 0;

                if ($timecard && $timecard->rest_start_at && $timecard->rest_end_at) {
                    $restStart = strtotime($timecard->rest_start_at);
                    $restEnd   = strtotime($timecard->rest_end_at);

                    $overlapStart = max(strtotime($overtimeStartAt), $restStart);
                    $overlapEnd   = min(strtotime($overtimeEndAt), $restEnd);

                    if ($overlapStart < $overlapEnd) {
                        $restDeduction = ($overlapEnd - $overlapStart) / 60;
                    }
                }

                $overtimeMinutes -= $restDeduction;

                // -------------------------
                // 深夜・通常残業
                // -------------------------
                $nightOvertimeMinutes = 0;
                $regularOvertimeMinutes = 0;

                $startTime = strtotime($overtimeStartAt);
                $endTime   = strtotime($overtimeEndAt);

                while ($startTime < $endTime) {
                    $hour   = date('H', $startTime);
                    $minute = date('i', $startTime);

                    if (($hour < 8 || ($hour == 8 && $minute < 30)) || $hour >= 22) {
                        $nightOvertimeMinutes++;
                    } else {
                        $regularOvertimeMinutes++;
                    }

                    $startTime += 60;
                }

                // -------------------------
                // 法定休日・休日残業
                // -------------------------
                $statutoryHolidaysOvertime = 0;
                $holidayOvertime = 0;

                if ($isSunday) {
                    $statutoryHolidaysOvertime = $overtimeMinutes;
                } elseif ($isHoliday || $isSaturday || $companyHolidays) {
                    $holidayOvertime = $overtimeMinutes;
                }

                // -------------------------
                // タイムカード更新
                // -------------------------
                if ($timecard) {

                    $currentOvertimeTotal = $timecard->overtime_total ?? 0;
                    $currentNightOvertime = $timecard->night_overtime ?? 0;
                    $currentStatutory = $timecard->statutory_holidays_overtime ?? 0;
                    $currentHoliday   = $timecard->holiday_overtime ?? 0;

                    if (!$timecard->overtime1_start_at && !$timecard->overtime1_end_at) {

                        DB::table('timecards')
                            ->where('id', $timecard->id)
                            ->update([
                                'overtime1_start_at' => $overtimeStartAt,
                                'overtime1_end_at'   => $overtimeEndAt,
                                'overtime_total'     => $currentOvertimeTotal + $overtimeMinutes,
                                'night_overtime'     => $currentNightOvertime + $nightOvertimeMinutes,
                                'statutory_holidays_overtime' => $currentStatutory + $statutoryHolidaysOvertime,
                                'holiday_overtime'   => $currentHoliday + $holidayOvertime,
                                'updated_at' => now(),
                            ]);

                    } elseif (!$timecard->overtime2_start_at && !$timecard->overtime2_end_at) {

                        DB::table('timecards')
                            ->where('id', $timecard->id)
                            ->update([
                                'overtime2_start_at' => $overtimeStartAt,
                                'overtime2_end_at'   => $overtimeEndAt,
                                'overtime_total'     => $currentOvertimeTotal + $overtimeMinutes,
                                'night_overtime'     => $currentNightOvertime + $nightOvertimeMinutes,
                                'statutory_holidays_overtime' => $currentStatutory + $statutoryHolidaysOvertime,
                                'holiday_overtime'   => $currentHoliday + $holidayOvertime,
                                'updated_at' => now(),
                            ]);

                    } else {
                        DB::rollBack();
                        return redirect()->back()
                            ->with('error', '残業の登録ができませんでした。既に2件の残業記録があります。')
                            ->with('active_tab', $request->active_tab);
                    }
                }
            }

            DB::commit();

            return redirect()->back()
                ->with('success', '申請の承認が登録されました。')
                ->with('active_tab', $request->active_tab);

        } catch (\Illuminate\Validation\ValidationException) {
            DB::rollBack();

            return redirect()->back()
                ->with('error', '申請の承認が登録できませんでした。')
                ->with('active_tab', $request->active_tab);
        }
    }
}