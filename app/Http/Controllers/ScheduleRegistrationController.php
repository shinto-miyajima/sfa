<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use App\Models\ScheduleUsers;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class ScheduleRegistrationController extends Controller
{
    public function store(Request $request)
    {
        //* 登録はPC/モバイル共通
        $submit = $request->input('submit');
        // dd($submit);
        try{
            switch($submit){
                case 'new':
                    //dd("new");
                    DB::beginTransaction();

                    //リクエスト用変数
                    $schedule_start_date = $request->input('schedule_start_date');
                    $schedule_end_date = $request->input('schedule_end_date');
                    $schedule_start_time = $request->input('schedule_start_time');
                    $schedule_end_time = $request->input('schedule_end_time');

                    $week_check = $request->input('week_check');
                    $repeat_start_date = $request->input('repeat_start_date');
                    $repeat_end_date = $request->input('repeat_end_date');
                    $repeat_start_time = $request->input('repeat_start_time');
                    $repeat_end_time = $request->input('repeat_end_time');
                    $select_user = $request->input('select_user');
                    //dd(request()->all());

                    //バリデーション: 共通
                    $request->validate([
                        'schedule_title' => ['required', 'string', 'max:255'],
                    ], [
                        'schedule_title.required' => '題名を入力してください<br>'
                    ]);
                    //バリデーション: 繰り返しなし
                    if(!$request->has('repeat_switch')){
                        $request->validate([
                            'schedule_start_date' => ['required'],
                            'schedule_end_date' => ['required']
                        ], [
                            'schedule_start_date.required' => '開始日を入力してください<br>',
                            'schedule_end_date.required' => '終了日を入力してください<br>'
                        ]);

                        if($schedule_start_date > $schedule_end_date) {
                            DB::rollBack();
                            return redirect()->back()->withInput()->with(['error' => "有効な日付を入力してください<br>",'modal_reopen' => true]);
                        }
                        if($request->filled('schedule_start_time') xor $request->filled('schedule_end_time')) {
                            DB::rollBack();
                            return redirect()->back()->withInput()->with(['error' => "有効な時間を入力してください<br>",'modal_reopen' => true]);
                        }
                        if (!is_null($schedule_start_time) && !is_null($schedule_end_time)) {
                            if($schedule_start_time >= $schedule_end_time) {
                                DB::rollBack();
                                return redirect()->back()->withInput()->with(['error' => "有効な時間を入力してください<br>",'modal_reopen' => true]);
                            }
                        }
                    }
                    //バリデーション: 繰り返しあり
                    else {
                        $request->validate([
                            'repeat_start_date' => ['required']
                        ], [
                            'repeat_start_date.required' => '繰り返し開始日を入力してください<br>'
                        ]);

                        if ($request->input('repeat_type') == 2 && (empty($week_check) || !is_array($week_check))) {
                            DB::rollBack();
                            return redirect()->back()->withInput()->with(['error' => "曜日を選択して下さい<br>",'modal_reopen' => true]);
                        }
                        if ($request->input('repeat_radio') == 1 && ($repeat_start_date >= $repeat_end_date)) {
                            DB::rollBack();
                            return redirect()->back()->withInput()->with(['error' => "有効な終了日を入力してください<br>",'modal_reopen' => true]);
                        }
                        if($request->filled('repeat_start_time') xor $request->filled('repeat_end_time')) {
                            DB::rollBack();
                            return redirect()->back()->withInput()->with(['error' => "有効な時間を入力してください<br>",'modal_reopen' => true]);
                        }
                        if (!is_null($repeat_start_time) && !is_null($repeat_end_time)) {
                            if($repeat_start_time >= $repeat_end_time) {
                                DB::rollBack();
                                return redirect()->back()->withInput()->with(['error' => "有効な時間を入力してください<br>",'modal_reopen' => true]);
                            }
                        }
                    }
                    //選択されたユーザー
                    if (empty($select_user) || !is_array($select_user)) {
                        DB::rollBack();
                        return redirect()->back()->withInput()->with(['error' => "ユーザーが選択されていません<br>",'modal_reopen' => true]);
                    }

                    //DBへ予定を登録
                    $schedule_group = count($select_user) >= 2 ? 0 : NULL; //単独ユーザーの予定ならNULL、複数ユーザーの予定なら0

                    if(!$request->has('repeat_switch')){
                        //繰り返しなし
                        $repeat_type = 0;
                        $repeat_start_date = NULL;
                        $repeat_start_time = NULL;
                        $repeat_end_date = NULL;
                        $repeat_end_time = NULL;
                    }else {
                        //繰り返しあり
                        $schedule_start_date = NULL;
                        $schedule_start_time = NULL;
                        $schedule_end_date = NULL;
                        $schedule_end_time = NULL;
                        $repeat_type = $request->input('repeat_type');
                        $repeat_start_date = $request->input('repeat_start_date');
                        $repeat_start_time = $request->input('repeat_start_time');
                        $repeat_end_date = $request->input('repeat_end_date');
                        $repeat_end_time = $request->input('repeat_end_time');
                    }

                    $week_check = $request->input('week_check', []);
                    $repeat_weeks = null;
                    if ($request->input('repeat_type') == 2 && is_array($week_check) && !empty($week_check)) {
                        $repeat_weeks = implode(',', $week_check);
                    }

                    $create_schedule = Schedule::create([
                        'schedule_group' => $schedule_group,
                        'registrant' => auth()->id(),
                        'updater' => auth()->id(),
                        'schedule_title' => $request->input('schedule_title'),
                        'schedule_content' => $request->input('schedule_content'),
                        'schedule_start_date' => $schedule_start_date,
                        'schedule_start_time' => $schedule_start_time,
                        'schedule_end_date' => $schedule_end_date,
                        'schedule_end_time' => $schedule_end_time,
                        'repeat_type' => $repeat_type,
                        'repeat_weeks' => $repeat_weeks,
                        'repeat_start_date' => $repeat_start_date,
                        'repeat_start_time' => $repeat_start_time,
                        'repeat_end_date' => $repeat_end_date,
                        'repeat_end_time' => $repeat_end_time,
                        'place' => $request->input('place'),
                        'view_restriction' => $request->input('view_restriction'),
                        'color_type' => $request->input('color_type'),
                    ]);

                    foreach($select_user as $user_id) {
                        ScheduleUsers::create([
                            'schedule_id' => $create_schedule->id,
                            'user_id' => $user_id,
                        ]);
                    }
                    DB::commit();
                    return redirect()->back()->with('success', '予定を登録しました');
                break;
                case 'edit':
                    //dd("edit");
                    DB::beginTransaction();

                    //リクエスト用変数
                    $schedule_start_date = $request->input('schedule_start_date');
                    $schedule_end_date = $request->input('schedule_end_date');
                    $schedule_start_time = $request->input('schedule_start_time');
                    $schedule_end_time = $request->input('schedule_end_time');

                    $week_check = $request->input('week_check');
                    $repeat_start_date = $request->input('repeat_start_date');
                    $repeat_end_date = $request->input('repeat_end_date');
                    $repeat_start_time = $request->input('repeat_start_time');
                    $repeat_end_time = $request->input('repeat_end_time');
                    $select_user = $request->input('select_user');
                    //dd(request()->all());

                    //バリデーション: 共通
                    $request->validate([
                        'schedule_title' => ['required', 'string', 'max:255'],
                    ], [
                        'schedule_title.required' => '題名を入力してください<br>'
                    ]);
                    //バリデーション: 繰り返しなし
                    if(!$request->has('repeat_switch')){
                        //dd(request()->all());
                        $request->validate([
                            'schedule_start_date' => ['required'],
                            'schedule_end_date' => ['required']
                        ], [
                            'schedule_start_date.required' => '開始日を入力してください<br>',
                            'schedule_end_date.required' => '終了日を入力してください<br>'
                        ]);

                        if($schedule_start_date > $schedule_end_date) {
                            DB::rollBack();
                            return redirect()->back()->withInput()->with(['error' => "有効な日付を入力してください<br>",'modal_reopen_edit' => true]);
                        }
                        if($request->filled('schedule_start_time') xor $request->filled('schedule_end_time')) {
                            DB::rollBack();
                            return redirect()->back()->withInput()->with(['error' => "有効な時間を入力してください<br>",'modal_reopen_edit' => true]);
                        }
                        if (!is_null($schedule_start_time) && !is_null($schedule_end_time)) {
                            if($schedule_start_time >= $schedule_end_time) {
                                DB::rollBack();
                                return redirect()->back()->withInput()->with(['error' => "有効な時間を入力してください<br>",'modal_reopen_edit' => true]);
                            }
                        }
                    }
                    //バリデーション: 繰り返しあり
                    else {
                        $request->validate([
                            'repeat_start_date' => ['required']
                        ], [
                            'repeat_start_date.required' => '繰り返し開始日を入力してください<br>'
                        ]);

                        if ($request->input('repeat_type') == 2 && (empty($week_check) || !is_array($week_check))) {
                            DB::rollBack();
                            return redirect()->back()->withInput()->with(['error' => "曜日を選択して下さい<br>",'modal_reopen_edit' => true]);
                        }
                        if ($request->input('repeat_radio') == 1 && ($repeat_start_date >= $repeat_end_date)) {
                            DB::rollBack();
                            return redirect()->back()->withInput()->with(['error' => "有効な終了日を入力してください<br>",'modal_reopen_edit' => true]);
                        }
                        if($request->filled('repeat_start_time') xor $request->filled('repeat_end_time')) {
                            DB::rollBack();
                            return redirect()->back()->withInput()->with(['error' => "有効な時間を入力してください<br>",'modal_reopen_edit' => true]);
                        }
                        if (!is_null($repeat_start_time) && !is_null($repeat_end_time)) {
                            if($repeat_start_time >= $repeat_end_time) {
                                DB::rollBack();
                                return redirect()->back()->withInput()->with(['error' => "有効な時間を入力してください<br>",'modal_reopen_edit' => true]);
                            }
                        }
                    }
                    //選択されたユーザー
                    if (empty($select_user) || !is_array($select_user)) {
                        DB::rollBack();
                        return redirect()->back()->withInput()->with(['error' => "ユーザーが選択されていません<br>",'modal_reopen_edit' => true]);
                    }

                    //DBへ予定を登録
                    $schedule_group = count($select_user) >= 2 ? 0 : NULL; //単独ユーザーの予定ならNULL、複数ユーザーの予定なら0
                    $id = $request->input('id');
                    $schedule_id = $request->input('schedule_id');

                    if(!$request->has('repeat_switch')){
                        //繰り返しなし
                        $repeat_type = 0;
                        $repeat_start_date = NULL;
                        $repeat_start_time = NULL;
                        $repeat_end_date = NULL;
                        $repeat_end_time = NULL;
                    }else {
                        //繰り返しあり
                        $schedule_start_date = NULL;
                        $schedule_start_time = NULL;
                        $schedule_end_date = NULL;
                        $schedule_end_time = NULL;
                        $repeat_type = $request->input('repeat_type');
                        $repeat_start_date = $request->input('repeat_start_date');
                        $repeat_start_time = $request->input('repeat_start_time');
                        $repeat_end_date = $request->input('repeat_end_date');
                        $repeat_end_time = $request->input('repeat_end_time');
                    }

                    $week_check = $request->input('week_check', []);
                    $repeat_weeks = null;
                    if ($request->input('repeat_type') == 2 && is_array($week_check) && !empty($week_check)) {
                        $repeat_weeks = implode(',', $week_check);
                    }

                    Schedule::where('id', $id)->update([
                        'schedule_group' => $schedule_group,
                        'updater' => auth()->id(),
                        'schedule_title' => $request->input('schedule_title'),
                        'schedule_content' => $request->input('schedule_content'),
                        'schedule_start_date' => $schedule_start_date,
                        'schedule_start_time' => $schedule_start_time,
                        'schedule_end_date' => $schedule_end_date,
                        'schedule_end_time' => $schedule_end_time,
                        'repeat_type' => $repeat_type,
                        'repeat_weeks' => $repeat_weeks,
                        'repeat_start_date' => $repeat_start_date,
                        'repeat_start_time' => $repeat_start_time,
                        'repeat_end_date' => $repeat_end_date,
                        'repeat_end_time' => $repeat_end_time,
                        'place' => $request->input('place'),
                        'view_restriction' => $request->input('view_restriction'),
                        'color_type' => $request->input('color_type'),
                    ]);

                    DB::table('schedule_users')->where('schedule_id', $id)->delete();
                    foreach($select_user as $user_id) {
                        ScheduleUsers::create([
                            'schedule_id' => $id,
                            'user_id' => $user_id,
                        ]);
                    }
                    DB::commit();
                    return redirect()->back()->with('success', '予定を更新しました');
                break;
                case 'delete':
                    DB::beginTransaction();

                    $id = $request->input('id');
                    $schedule_id = $request->input('schedule_id');

                    DB::table('schedules')
                        ->where('id', $id)
                        ->update(['deleted_at' => now()]);

                    DB::table('schedule_users')
                        ->where('schedule_id', $schedule_id)
                        ->update(['deleted_at' => now()]);


                    DB::commit();
                    return redirect()->back()->with('success', '予定を削除しました');
                break;
                default: 
                DB::rollBack();
                return redirect()->back()->with([
                    'error' => "不正な操作です。",
                    'modal_reopen' => true
                ]);
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            //バリデーションチェックでエラーがあった時の処理
            DB::rollBack();
            switch ($submit) {
                case 'new':
                    return redirect()->back()->withInput()->with(['error' => implode("\n", $e->validator->errors()->all()), 'modal_reopen' => true]);
                break;
                case 'edit':
                    return redirect()->back()->withInput()->with(['error' => implode("\n", $e->validator->errors()->all()), 'modal_reopen_edit' => true]);
                break;
                case 'delete':
                    return redirect()->back()->withInput()->with(['error' => implode("\n", $e->validator->errors()->all()), 'modal_reopen_edit' => true]);
                break;
            }
        } catch (\Exception $e) {
            //バリデーションチェック以外でエラーがあった時の処理
            \Log::error($e->getMessage());
            DB::rollBack();
            switch ($submit) {
                case 'new':
                    return redirect()->back()->withInput()->with(['error' => "入力内容を確認してください<br>",'modal_reopen' => true]);
                break;
                case 'edit':
                    return redirect()->back()->withInput()->with(['error' => "入力内容を確認してください<br>",'modal_reopen_edit' => true]);
                break;
                case 'delete':
                    return redirect()->back()->withInput()->with(['error' => "入力内容を確認してください<br>",'modal_reopen_edit' => true]);
                break;
            }
        }
    }
}
