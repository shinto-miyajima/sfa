<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;


class LeaveApprovalController extends Controller
{
    public function store(Request $request): RedirectResponse
    {

        $id = $request->input('id');

        if (isset($request['state'])){
            try {
                LeaveRequest::where('id', $id)
                ->update([
                    'state' => $request['state'],
                    'deleted_at' => now(),
                ]);

                return redirect()->back()->with('success', '申請の承認を取り消しました。');
            } catch (\Illuminate\Validation\ValidationException) {
                return redirect()->back()->with('error', '申請の承認を取り消しできませんでした。');
            }
        } else {

            DB::beginTransaction();
            try {
                $id = $request->input('id');

                $data = [];
                if ($request['auth_type_id'] == "1") {
                    $data['confirmed1_by'] = $request['confirmed'];
                    $data['confirmed1_at'] = now();
                } elseif ($request['auth_type_id'] == "2") {
                    $data['confirmed2_by'] = $request['confirmed'];
                    $data['confirmed2_at'] = now();
                }

                LeaveRequest::where('id', $id)->update($data);

                $leaveRequest = LeaveRequest::find($id);

                if (!is_null($leaveRequest->confirmed1_by) && !is_null($leaveRequest->confirmed2_by)) {
                    //承認登録時にconfirmed1とconfirmed2が空でなければstate1にする
                    $leaveRequest->update(['state' => 1]);

                    //承認時にtimecardテーブルも同時に確認
                    $work_date = Carbon::parse($leaveRequest->leave_start_at)->format('Y-m-d');

                    $timecard = \DB::table('timecards')
                        ->join('dailies', 'timecards.id', '=', 'dailies.timecard_id')
                        ->where('timecards.user_id', $leaveRequest->user_id)
                        ->where('timecards.work_date', $work_date)
                        ->where('dailies.state', '!=', 0) // stateが0以外
                        ->select('timecards.*') // timecardsのカラムだけ取得
                        ->first();

                    //タイムカードテーブルに接続後、更新or新規登録
                    if ($timecard && $timecard->leave1_start_at && $timecard->leave2_start_at) {
                        DB::rollBack();
                        return redirect()->back()->with('error', '休暇の登録ができませんでした。既に同じ日に2件の休暇記録があります。') ->with('active_tab', $request->active_tab);

                    } elseif ($timecard && $timecard->leave1_start_at && $timecard->leave1_end_at) {
                        $start = Carbon::parse($leaveRequest->leave_start_at);
                        $end = Carbon::parse($leaveRequest->leave_end_at);
                        $minutes = $start->diffInMinutes($end);

                        // 出勤時刻（なければ10:00～18:00を仮定してもOK）
                        $work_start = !empty($timecard->start_at) ? Carbon::parse($timecard->start_at) : null;
                        $work_end   = !empty($timecard->end_at)   ? Carbon::parse($timecard->end_at)   : null;

                        if (is_null($work_start) || is_null($work_end)) {
                            Log::error("【休暇承認エラー】出退勤時刻が不正です。timecard ID: {$timecard->id}, start_at: {$timecard->start_at}, end_at: {$timecard->end_at}");
                            
                            $date = Carbon::parse($timecard->work_date)->format('Y-m-d');
                            return redirect()->back()->with('error', "出勤または退勤時刻が未登録のため、休暇の控除処理ができません（対象日: {$date}）。") ->with('active_tab', $request->active_tab);
                        }
                        $core_start = Carbon::parse($start->format('Y-m-d') . ' 10:00:00');
                        $core_end   = Carbon::parse($start->format('Y-m-d') . ' 16:00:00');

                        // === 1. 勤務と休暇の重なり（working_minutes）を求める ===
                        $working_overlap_minutes = 0;
                        $overlap_start = $start->greaterThan($work_start) ? $start : $work_start;
                        $overlap_end   = $end->lessThan($work_end) ? $end : $work_end;

                        if ($overlap_start < $overlap_end) {
                            $working_overlap_minutes = $overlap_start->diffInMinutes($overlap_end);
                        }

                        // === 2. コアタイム・勤務・休暇の三重重なり（core_minutes）を求める ===
                        $core_minutes = 0;
                        $overlap_start = collect([$start, $core_start, $work_start])->max();
                        $overlap_end   = collect([$end, $core_end, $work_end])->min();

                        if ($overlap_start < $overlap_end) {
                            $core_minutes = $overlap_start->diffInMinutes($overlap_end);
                        }

                        // === 3. フレックスは勤務と休暇の重なりからコアタイムを引いた分 ===
                        $flex_minutes = max(0, $working_overlap_minutes - $core_minutes);

                        // === 4. 再計算（重なり分だけ控除）===
                        $new_working_time = max(0, $timecard->working_time - $working_overlap_minutes);
                        $new_core_time    = max(0, $timecard->core_time - $core_minutes);
                        $new_flex_time    = max(0, $timecard->flex_time - $flex_minutes);

                        \DB::table('timecards')
                            ->where('id', $timecard->id)
                            ->update([
                                'leave2_start_at' => $leaveRequest->leave_start_at,
                                'leave2_end_at' => $leaveRequest->leave_end_at,
                                'leave2_time' => $minutes,
                                'leave2_paid' => $leaveRequest->leave_type->id,
                                'working_time' => $new_working_time,
                                'core_time' => $new_core_time,
                                'flex_time' => $new_flex_time,
                            ]);
                    } elseif ($timecard && !$timecard->leave2_start_at && !$timecard->leave2_end_at) {
                        $start = Carbon::parse($leaveRequest->leave_start_at);
                        $end = Carbon::parse($leaveRequest->leave_end_at);
                        $minutes = $start->diffInMinutes($end);

                        // 出勤時刻
                        $work_start = !empty($timecard->start_at) ? Carbon::parse($timecard->start_at) : null;
                        $work_end   = !empty($timecard->end_at)   ? Carbon::parse($timecard->end_at)   : null;

                        if (is_null($work_start) || is_null($work_end)) {
                            Log::error("【休暇承認エラー】出退勤時刻が不正です。timecard ID: {$timecard->id}, start_at: {$timecard->start_at}, end_at: {$timecard->end_at}");
                            
                            $date = Carbon::parse($timecard->work_date)->format('Y-m-d');
                            return redirect()->back()->with('error', "出勤または退勤時刻が未登録のため、休暇の控除処理ができません（対象日: {$date}）。") ->with('active_tab', $request->active_tab);
                        }

                        $core_start = Carbon::parse($start->format('Y-m-d') . ' 10:00:00');
                        $core_end   = Carbon::parse($start->format('Y-m-d') . ' 16:00:00');

                        // === 1. 勤務と休暇の重なり（working_minutes）を求める ===
                        $working_overlap_minutes = 0;
                        $overlap_start = $start->greaterThan($work_start) ? $start : $work_start;
                        $overlap_end   = $end->lessThan($work_end) ? $end : $work_end;

                        if ($overlap_start < $overlap_end) {
                            $working_overlap_minutes = $overlap_start->diffInMinutes($overlap_end);
                        }

                        // === 2. コアタイム・勤務・休暇の三重重なり（core_minutes）を求める ===
                        $core_minutes = 0;
                        $overlap_start = collect([$start, $core_start, $work_start])->max();
                        $overlap_end   = collect([$end, $core_end, $work_end])->min();

                        if ($overlap_start < $overlap_end) {
                            $core_minutes = $overlap_start->diffInMinutes($overlap_end);
                        }

                        // === 3. フレックスは勤務と休暇の重なりからコアタイムを引いた分 ===
                        $flex_minutes = max(0, $working_overlap_minutes - $core_minutes);

                        // === 4. 再計算（重なり分だけ控除）===
                        $new_working_time = max(0, $timecard->working_time - $working_overlap_minutes);
                        $new_core_time    = max(0, $timecard->core_time - $core_minutes);
                        $new_flex_time    = max(0, $timecard->flex_time - $flex_minutes);

                        // Log::debug("=== コアタイム控除チェック ===");
                        // Log::debug("start: $start, end: $end");
                        // Log::debug("work_start: $work_start, work_end: $work_end");
                        // Log::debug("core_start: $core_start, core_end: $core_end");
                        // Log::debug("core_minutes (実際控除): $core_minutes");

                        // Log::debug('working_overlap_minutes: ' . $working_overlap_minutes);
                        // Log::debug('core_minutes: ' . $core_minutes);
                        // Log::debug('対象 timecard ID: ' . $timecard->id);
                        // Log::debug('before working_time: ' . $timecard->working_time);
                        // Log::debug('new_working_time: ' . $new_working_time);
                        // Log::debug('before core_time: ' . $timecard->core_time);
                        // Log::debug('new_core_time: ' . $new_core_time);

                        \DB::table('timecards')
                            ->where('id', $timecard->id)
                            ->update([
                                'leave1_start_at' => $leaveRequest->leave_start_at,
                                'leave1_end_at' => $leaveRequest->leave_end_at,
                                'leave1_time' => $minutes,
                                'leave1_paid' => $leaveRequest->leave_type->id,
                                'working_time' => $new_working_time,
                                'core_time' => $new_core_time,
                                'flex_time' => $new_flex_time,
                            ]);
                    }

                    // elseif (!$timecard) {
                    //     //タイムカードが存在しないなら新規
                    //     $start = Carbon::parse($leaveRequest->leave_start_at);
                    //     $end = Carbon::parse($leaveRequest->leave_end_at);
                    //     $minutes = $start->diffInMinutes($end);

                    //     \DB::table('timecards')->insert([
                    //         'user_id' => $leaveRequest->user_id,
                    //         'work_date' => $start->format('Y-m-d'),
                    //         'leave1_start_at' => $leaveRequest->leave_start_at,
                    //         'leave1_end_at' => $leaveRequest->leave_end_at,
                    //         'leave1_time' => $minutes,
                    //         'leave1_paid' => ($leaveRequest->leave_type->is_paid == 1) ? 1 : 3,
                    //         'created_at' => now(),
                    //         'updated_at' => now(),
                    //     ]);
                    // }
                }
                DB::commit();
                return redirect()->back()->with('success', '申請の承認が登録されました。') ->with('active_tab', $request->active_tab);
            } catch (\Illuminate\Validation\ValidationException) {
                DB::rollBack();
                return redirect()->back()->with('error', '申請の承認が登録できませんでした。') ->with('active_tab', $request->active_tab);
            }
        }
    }

    public function delete(Request $request)
    {
        $scheduleId  = $request->schedule_id;
        $authTypeId  = $request->auth_type_id;
        $requestType = $request->request_type; // 1=休暇, 2=残業
        $activeTab   = $request->active_tab;
        $loginUserId = auth()->id();

        // 対象テーブルを切り替え
        $table = $requestType == 2 ? 'overtime_requests' : 'leave_requests';

        $record = DB::table($table)->where('id', $scheduleId)->first();

        if (!$record) {
            return back()->with('error', 'データが存在しません。');
        }

        if ($authTypeId == 1) {
            if ($record->confirmed1_by != $loginUserId) {
                return back()->with('error', '承認取消の権限がありません。');
            }
            DB::table($table)->where('id', $scheduleId)->update([
                'confirmed1_by' => null,
                'confirmed1_at' => null,
            ]);
        }

        if ($authTypeId == 2) {
            if ($record->confirmed2_by != $loginUserId) {
                return back()->with('error', '承認取消の権限がありません。');
            }
            DB::table($table)->where('id', $scheduleId)->update([
                'confirmed2_by' => null,
                'confirmed2_at' => null,
            ]);
        }

        return back()->with('success', '承認を取り消しました。')->with('active_tab', $activeTab);
    }


}
