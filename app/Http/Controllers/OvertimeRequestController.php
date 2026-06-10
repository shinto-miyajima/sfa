<?php

namespace App\Http\Controllers;

use App\Models\OvertimeRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class OvertimeRequestController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        try {
            //dd($request->all());
            DB::beginTransaction();

            //入力チェック
            $request->validate([
                'overtime_date' => ['required', 'date_format:Y-m-d'],
                'overtime_start' => ['required', 'date_format:H:i'],
                'overtime_end' => ['required', 'date_format:H:i'],
                'note' => ['required'],
            ], [
                'overtime_date.required' => '残業申請日を入力してください。<br>',
                'overtime_start.required' => '残業開始時間を入力してください。<br>',
                'overtime_end.required' => '残業終了時間を入力してください。<br>',
                'note.required' => '残業理由を入力してください。<br>',
            ]);

            $overtime_start_at = Carbon::parse($request['overtime_date'] . ' ' . $request['overtime_start']);
            $overtime_end_at = Carbon::parse($request['overtime_date'] . ' ' . $request['overtime_end']);
            //dd($overtime_start_at, $overtime_end_at);

            if ($overtime_start_at->timestamp >= $overtime_end_at->timestamp) {
                DB::rollBack();
                return redirect()->back()->withInput()->with(['error' => '残業の開始時間は終了時間より前の時間を<br>選択してください。', 'open_modal_overtime' => true]);
            }

            if (mb_strlen($request->input('note')) > 100) {
                DB::rollBack();
                return redirect()->back()->withInput()->with(['error' => '残業理由は100文字以内で入力してください。', 'open_modal_overtime' => true]);
            }

            OvertimeRequest::create([
                'user_id' => $request['user_id'],
                'overtime_start_at' => $overtime_start_at,
                'overtime_end_at' => $overtime_end_at,
                'note' => $request['note'],
                'state' => $request['state'],
            ]);

            DB::commit();

            return redirect()->back()->with('success', '残業の申請が登録されました。');
        } catch (\Illuminate\Validation\ValidationException $e) {
            //バリデーションチェックでエラーがあった時の処理
            DB::rollBack();
            return redirect()->back()->withInput()->with(['error' => implode("\n", $e->validator->errors()->all()), 'open_modal_overtime' => true]);

        } catch (\Exception $e) {
            //バリデーションチェック以外でエラーがあった時の処理
            \Log::error($e->getMessage());
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', '残業の申請が失敗しました。<br>もう一度お試しください。');
        }
    }
}
