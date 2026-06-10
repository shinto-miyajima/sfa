<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class SettingEditController extends Controller
{
    public function edit($master, $id,)
    {
        // 管理者以外は設定編集画面に入れないようにする。
        abort_unless(auth()->check() && (int) auth()->user()->user_type === 0, 403);

        //勤務先
        $workplaces = DB::table('workplaces')->get();

        //ユーザー
        $users = DB::table('users')
            ->where('is_active', 1)
            ->get();

        //取得したidで情報を取得
        $workplace = DB::table('workplaces')
            ->where('workplaces.id', $id)
            ->first();

        $workplace_department = DB::table('workplaces')
            ->join('departments', 'workplaces.id', '=', 'departments.workplace_id')
            ->where('workplaces.id', $id)
            ->select(
                'workplaces.id',
                'workplaces.workplace',
                'departments.department',
                'departments.workplace_id',
                'departments.id AS department_id',
            )
            ->get();

        $holiday = DB::table('holidays')
            ->where('holidays.id', $id)
            ->first();

        $daily_work_content = DB::table('daily_work_contents')
            ->where('daily_work_contents.id', $id)
            ->first();

        $regular_daily_work = DB::table('regular_daily_works')
            ->where('regular_daily_works.id', $id)
            ->first();

        $regular_daily_work_user = DB::table('regular_daily_works')
            ->join('regular_daily_work_user', 'regular_daily_works.daily_work_content_id', '=', 'regular_daily_work_user.regular_daily_work_id')
            ->join('users', 'regular_daily_work_user.user_id', '=', 'users.id')
            ->join('workplaces', 'users.workplace_id', '=', 'workplaces.id')
            ->select(
                'regular_daily_works.id',
                'regular_daily_work_user.regular_daily_work_id',
                'regular_daily_work_user.user_id',
                'users.last_name',
                'users.first_name',
                'users.workplace_id',
                'workplaces.workplace',
            )
            ->orderBy('users.workplace_id', 'asc')
            ->orderBy('users.id', 'asc')
            ->get();

        //絞り込み定期業務
        $narrowdown = DB::table('users')
            ->join('regular_daily_work_user', 'users.id', '=', 'regular_daily_work_user.user_id')
            ->join('regular_daily_works', 'regular_daily_work_user.regular_daily_work_id', '=', 'regular_daily_works.daily_work_content_id')
            ->where('regular_daily_work_user.regular_daily_work_id', $id)
            ->select('users.id', 'users.last_name', 'users.first_name', 'regular_daily_work_user.regular_daily_work_id', 'regular_daily_works.work_detail')
            ->get();

        return view('pages.admin.setting_edit', compact('workplaces', 'users', 'master', 'id', 'workplace', 'workplace_department', 'holiday', 'daily_work_content', 'regular_daily_work', 'regular_daily_work_user', 'narrowdown'));
    }

    public function store(Request $request): RedirectResponse
    {
        // 管理者以外は設定の更新・削除を実行できないようにする。
        abort_unless(auth()->check() && (int) auth()->user()->user_type === 0, 403);

        //勤務先の削除と編集
        if (isset($request['workplace_delete'])){
            //back後にactiveにするタブのidを決定
            $activeTab = null;
            $activeTab = $request->input('master_type_id');

            try {
                DB::table('workplaces')
                    ->where('id', $request['id'])
                    ->update([
                        'deleted_at' => Carbon::now(),
                    ]);

                return redirect()->route('admin.setting')->with('success', '勤務先が削除されました。')->with('active_tab', $activeTab);
            } catch (\Illuminate\Validation\ValidationException) {
                return redirect()->back()->withInput()->with('error', '勤務先の削除ができませんでした。<br>再度お試しください。')->with('active_tab', $activeTab);
            }
        }
        elseif (isset($request['workplace_edit'])) {
            //back後にactiveにするタブのidを決定
            $activeTab = null;
            $activeTab = $request->input('master_type_id');

            try {
                $request->validate([
                    'id' => ['required'],
                    'workplace' => ['required'],
                    'workplaces_alias' => ['required'],
                    'workplace_department' => ['nullable', 'array'],
                    'department_id' => ['nullable', 'array'],
                ]);

                $id = $request->input('id');
                $workplace = $request->input('workplace');
                $workplaces_alias = $request->input('workplaces_alias');
                $workplace_department = $request->input('workplace_department', []);
                $department_id = $request->input('department_id', []);

                //部署が空でないことを確認
                if (empty($workplace_department)) {
                    return redirect()->back()->withInput()->with('error', '勤務先情報を更新できませんでした。<br>入力内容を確認してください。')->with('active_tab', $activeTab);
                }
                //workspacesテーブルの更新
                DB::table('workplaces')
                    ->where('id', $id)
                    ->update([
                        'workplace' => $workplace,
                        'alias' => $workplaces_alias,
                        'updated_at' => Carbon::now(),
                    ]);

                //既存の部署情報の取得
                $existingDepartmentIds = DB::table('departments')
                    ->where('workplace_id', $id)
                    ->pluck('id')
                    ->toArray();

                //追加・更新
                foreach ($workplace_department as $key => $department) {
                    //部署名が空でないことを確認
                    if (empty($department)) {
                        return redirect()->back()->withInput()->with('error', '勤務先情報を更新できませんでした。<br>入力内容を確認してください。')->with('active_tab', $activeTab);
                    }

                    $deptId = $department_id[$key] ?? null;

                    if (!$deptId || $deptId === "new") {
                        //新規追加
                        DB::table('departments')->insert([
                            'workplace_id' => $id,
                            'department' => $department,
                            'alias' => $department,
                            'created_at' => Carbon::now(),
                            'updated_at' => Carbon::now(),
                        ]);
                    } else {
                        //既存データの更新
                        DB::table('departments')
                            ->where('id', $deptId)
                            ->update([
                                'department' => $department,
                                'alias' => $department,
                                'updated_at' => Carbon::now(),
                            ]);
                    }
                }

                //削除
                $remainingIds = array_filter($department_id, function ($dept_id) {
                    return $dept_id !== "new";
                });

                $idsToDelete = array_diff($existingDepartmentIds, $remainingIds);
                if (!empty($idsToDelete)) {
                    //削除される部署のusersテーブルの更新
                    DB::table('users')
                        ->whereIn('department_id', $idsToDelete)
                        ->update(['department_id' => null]);

                    //削除
                    DB::table('departments')
                        ->whereIn('id', $idsToDelete)
                        ->delete();
                }
                return redirect()->route('admin.setting')->with('success', '勤務先情報が更新されました。')->with('active_tab', $activeTab);
            } catch (\Illuminate\Validation\ValidationException) {
                return redirect()->back()->withInput()->with('error', '勤務先情報を更新できませんでした。<br>入力内容を確認してください。')->with('active_tab', $activeTab);
            }
        }
        //休日の削除と編集
        elseif (isset($request['holiday_delete'])) {
            //back後にactiveにするタブのidを決定
            $activeTab = null;
            $activeTab = $request->input('master_type_id');

            try {
                DB::table('holidays')
                    ->where('id', $request['id'])
                    ->delete();

                return redirect()->route('admin.setting')->with('success', '休日が削除されました。')->with('active_tab', $activeTab);
            } catch (\Illuminate\Validation\ValidationException) {
                return redirect()->back()->withInput()->with('error', '休日の削除ができませんでした。<br>再度お試しください。')->with('active_tab', $activeTab);
            }
        }
        elseif (isset($request['holiday_edit'])) {
            //back後にactiveにするタブのidを決定
            $activeTab = null;
            $activeTab = $request->input('master_type_id');

            try {
                $request->validate([
                    'id' => ['required'],
                    'holiday' => ['required'],
                    'start_date' => ['required'],
                    'end_date' => ['required'],
                ]);

                $holiday = $request['holiday'];
                $start_date = $request['start_date'];
                $end_date = $request['end_date'];

                DB::table('holidays')
                    ->where('id', $request['id'])
                    ->update([
                        'holiday' => $holiday,
                        'start_date' => date('Y-m-d', strtotime($start_date)),
                        'end_date' => date('Y-m-d', strtotime($end_date)),
                        'updated_at' => Carbon::now(),
                    ]);

                return redirect()->route('admin.setting')->with('success', '休日が更新されました。')->with('active_tab', $activeTab);
            } catch (\Illuminate\Validation\ValidationException) {
                return redirect()->back()->withInput()->with('error', '休日を更新できませんでした。<br>入力内容を確認してください。')->with('active_tab', $activeTab);
            }
        }
        //業務内容の削除と編集
        elseif (isset($request['daily_work_contents_delete'])) {
            //back後にactiveにするタブのidを決定
            $activeTab = null;
            $activeTab = $request->input('master_type_id');

            try {
                DB::statement('SET FOREIGN_KEY_CHECKS=0;');
                DB::table('daily_work_contents')
                    ->where('id', $request['id'])
                    ->delete();
                DB::statement('SET FOREIGN_KEY_CHECKS=1;');

                return redirect()->route('admin.setting')->with('success', '業務内容が削除されました。')->with('active_tab', $activeTab);
            } catch (\Illuminate\Validation\ValidationException) {
                return redirect()->back()->withInput()->with('error', '業務内容の削除ができませんでした。<br>再度お試しください。')->with('active_tab', $activeTab);
            }
        }
        elseif (isset($request['daily_work_contents_edit'])) {
            //back後にactiveにするタブのidを決定
            $activeTab = null;
            $activeTab = $request->input('master_type_id');

            try {
                $request->validate([
                    'id' => ['required'],
                    'daily_work_content' => ['required'],
                    'is_outside' => ['required'],
                ]);

                $daily_work_content = $request['daily_work_content'];
                $is_outside = $request['is_outside'];

                DB::table('daily_work_contents')
                    ->where('id', $request['id'])
                    ->update([
                        'daily_work_content' => $daily_work_content,
                        'is_outside' => $is_outside,
                        'updated_at' => Carbon::now(),
                    ]);

                    return redirect()->route('admin.setting')->with('success', '業務内容が更新されました。')->with('active_tab', $activeTab);
            } catch (\Illuminate\Validation\ValidationException) {
                return redirect()->back()->withInput()->with('error', '業務内容を更新できませんでした。<br>入力内容を確認してください。')->with('active_tab', $activeTab);
            }
        }
        //定期業務の削除と編集
        elseif (isset($request['regular_daily_work_delete'])) {
            //back後にactiveにするタブのidを決定
            $activeTab = null;
            $activeTab = $request->input('master_type_id');

            try {
                DB::table('regular_daily_works')
                    ->where('id', $request['id'])
                    ->delete();

                DB::table('regular_daily_work_user')
                    ->where('regular_daily_work_id', $request['id'])
                    ->delete();

                return redirect()->route('admin.setting')->with('success', '定期業務が削除されました。')->with('active_tab', $activeTab);
            } catch (\Illuminate\Validation\ValidationException) {
                return redirect()->back()->withInput()->with('error', '定期業務の削除ができませんでした。<br>再度お試しください。')->with('active_tab', $activeTab);
            }
        }
        elseif (isset($request['regular_daily_work_edit'])) {
            //back後にactiveにするタブのidを決定
            $activeTab = null;
            $activeTab = $request->input('master_type_id');

            try {
                $request->validate([
                    'id' => ['required'],
                    'work_class' => ['required'],
                    'work_detail' => ['required'],
                    'start_at' => ['required'],
                    'end_at' => ['required'],
                    'day_of_week' => ['required'],
                    'workplace' => ['required_without:users'],
                    'users' => ['required_without:workplace'],
                ]);

                $work_class = $request['work_class'];
                $work_detail = $request['work_detail'];
                $start_at = $request['start_at'];
                $end_at = $request['end_at'];
                $day_of_week = $request->input('day_of_week', []);
                $workplace = $request->input('workplace', []);
                $users = $request->input('users', []);

                //業務時間を求める
                $start_at = Carbon::parse($start_at);
                $end_at = Carbon::parse($end_at);
                $work_total = $start_at->diffInMinutes($end_at);

                //勤務先で選択された場合、勤務先に属するユーザーのidを取得
                if (!empty($workplace)) {
                    $user_id = DB::table('users')
                        ->whereIn('workplace_id', $workplace)
                        ->pluck('id');

                    $array_user_id = $user_id->toArray();
                } else {
                    $array_user_id = $users;
                }

                //$workplaceと$usersの値を結合（重複は削除）
                $merge_user = array_unique(array_merge($users, $array_user_id));

                DB::table('regular_daily_works')
                    ->where('id', $request['id'])
                    ->update([
                        'work_class' => $work_class,
                        'work_detail' => $work_detail,
                        'start_at' => $start_at,
                        'end_at' => $end_at,
                        'work_total' => $work_total,
                        'day_of_week' => implode(',', $day_of_week),
                        'updated_at' => Carbon::now(),
                    ]);

                $data = [];
                foreach ($merge_user as $user_id) {
                    $data[] = [
                        'regular_daily_work_id' => $request['id'],
                        'user_id' => $user_id,
                    ];
                }

                //1. 既存のレコードを削除
                DB::table('regular_daily_work_user')
                    ->where('regular_daily_work_id', $request['id'])
                    ->delete();

                //2. 新しいデータを挿入
                    $data = [];
                    foreach ($merge_user as $user_id) {
                        $data[] = [
                            'regular_daily_work_id' => $request['id'],
                            'user_id' => $user_id,
                        ];
                    }

            DB::table('regular_daily_work_user')->insert($data);

            return redirect()->route('admin.setting')->with('success', '定期業務が更新されました。')->with('active_tab', $activeTab);
            } catch (\Illuminate\Validation\ValidationException) {
                return redirect()->back()->withInput()->with('error', '定期業務を更新できませんでした。<br>入力内容を確認してください。')->with('active_tab', $activeTab);
            }
        }
        return redirect()->back()->with('error', '定期業務を更新できませんでした。<br>再度お試しください。')->with('active_tab', $activeTab);
    }
}
