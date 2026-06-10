<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\User;
use App\Models\SystemSetting;

class SettingController extends Controller
{

    public function getValue(Request $request)
    {
        //承認追加ボタンクリック時にjavascriptから受け取った値
        $value = $request->input('value');
        return response()->json(['value' => $value]);
    }

    public function index()
    {
        // 管理者以外は設定画面に入れないようにする。
        abort_unless(auth()->check() && (int) auth()->user()->user_type === 0, 403);

        //勤務先
        $workplaces = DB::table('workplaces')
            ->whereNull('deleted_at')
            ->get();

        //休日
        $holidays = DB::table('holidays')
            ->orderBy('holidays.start_date', 'asc')
            ->get();

        //業務内容
        $daily_work_contents = DB::table('daily_work_contents')
            ->get();

        //定期業務
        $regular_daily_works = DB::table('regular_daily_works')
            ->join('regular_daily_work_user', 'regular_daily_works.daily_work_content_id', '=', 'regular_daily_work_user.regular_daily_work_id')
            ->join('users', 'regular_daily_work_user.user_id', '=', 'users.id')
            ->join('workplaces', 'users.workplace_id', '=', 'workplaces.id')
            ->select(
                'regular_daily_works.id',
                'regular_daily_works.work_class',
                'regular_daily_works.work_detail',
                'regular_daily_works.start_at',
                'regular_daily_works.end_at',
                'regular_daily_works.day_of_week',
                'regular_daily_work_user.regular_daily_work_id',
                'regular_daily_work_user.user_id',
                'users.last_name',
                'users.first_name',
                'users.workplace_id',
                'workplaces.workplace',
                'regular_daily_works.created_at',
                'regular_daily_works.updated_at'
            )
            ->orderBy('regular_daily_works.created_at', 'asc')
            ->orderBy('users.workplace_id', 'asc')
            ->orderBy('users.id', 'asc')
            ->get();

        //部署
        $departments = DB::table('departments')
            ->get();

        //ユーザー
        $users = DB::table('users')
            ->where('is_active', 1)
            ->get();

        //承認権限リスト
        $approval_auth = User::join('auth_type_user', 'users.id', '=', 'auth_type_user.user_id')
            ->join('auth_types', 'auth_type_user.auth_type_id', '=', 'auth_types.id')
            ->join('workplaces', 'users.workplace_id', '=', 'workplaces.id')
            ->select('users.id', 'users.last_name', 'users.first_name', 'auth_type_user.auth_type_id', 'auth_types.auth', 'workplaces.id as workplace_id', 'workplaces.workplace')
            ->orderBy('workplaces.id', 'asc')
            ->get();

        //承認権限リストからworkplace_idを取得
        $workplace_ids = $approval_auth->pluck('workplace_id')->unique()->sort();

        $leaveConsumptionOrder = SystemSetting::leaveConsumptionOrder();
        $leaveInfoEditEnabled = SystemSetting::leaveInfoEditEnabled();

        return view('pages.admin.setting', compact('workplaces', 'holidays', 'daily_work_contents', 'regular_daily_works', 'approval_auth', 'departments', 'users', 'workplace_ids', 'leaveConsumptionOrder', 'leaveInfoEditEnabled'));
    }

    public function store(Request $request): RedirectResponse
    {
        if (isset($request['system_setting_btn'])) {
            // システム設定タブから有給消化順の設定を保存する
            abort_unless(auth()->check() && (int) auth()->user()->user_type === 0, 403);

            $activeTab = $request->input('master_type_id', 'masterTab-5');

            try {
                $request->validate([
                    'leave_consumption_order' => ['required', 'in:' . SystemSetting::ORDER_ADDED_FIRST . ',' . SystemSetting::ORDER_CARRIED_FIRST],
                    'leave_info_edit_enabled' => ['required', 'in:' . SystemSetting::DISABLED . ',' . SystemSetting::ENABLED],
                ]);

                SystemSetting::updateOrCreate(
                    ['setting_key' => SystemSetting::LEAVE_CONSUMPTION_ORDER],
                    ['setting_value' => $request->input('leave_consumption_order')]
                );
                SystemSetting::updateOrCreate(
                    ['setting_key' => SystemSetting::LEAVE_INFO_EDIT_ENABLED],
                    ['setting_value' => $request->input('leave_info_edit_enabled')]
                );

                return redirect()->back()->with('success', 'システム設定を更新しました。')->with('active_tab', $activeTab);
            } catch (\Illuminate\Validation\ValidationException) {
                return redirect()->back()->withInput()->with('error', 'システム設定を更新できませんでした。<br>入力内容を確認してください。')->with('active_tab', $activeTab);
            }
        }
        elseif (isset($request['workplace_btn'])){
            //back後にactiveにするタブのidを決定
            $activeTab = null;
            $activeTab = $request->input('master_type_id');

            try {
                $request->validate([
                    'workplace' => ['required'],
                    'alias' => ['required'],
                    'department' => ['required'],
                ]);

                $workplace = $request['workplace'];
                $alias = $request['alias'];
                $department = $request['department'];

                //workplacesテーブルへの挿入を行いつつオートインクリメントのidを取得
                $insert_id = DB::table('workplaces')->insertGetId([
                    'workplace' => $workplace,
                    'alias' => $alias,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('departments')->insert([
                    'department' => $department,
                    'alias' => $department,
                    'workplace_id' => $insert_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return redirect()->back()->with('success', '勤務先が登録されました。')->with('active_tab', $activeTab);
            } catch (\Illuminate\Validation\ValidationException) {
                return redirect()->back()->withInput()->with('error','勤務先の登録ができませんでした。<br>入力内容を確認してください。')->with('active_tab', $activeTab);
            }
        }
        elseif (isset($request['holiday_btn'])){
            //back後にactiveにするタブのidを決定
            $activeTab = null;
            $activeTab = $request->input('master_type_id');

            try {
                $request->validate([
                    'holiday' => ['required'],
                    'start_date' => ['required'],
                    'end_date' => ['required'],
                ]);

                $holiday = $request['holiday'];
                $start_date = $request['start_date'];
                $end_date = $request['end_date'];

                DB::table('holidays')->insert([
                    'holiday' => $holiday,
                    'start_date' => $start_date,
                    'end_date' => $end_date,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return redirect()->back()->with('success', '休日が登録されました。')->with('active_tab', $activeTab);
            } catch (\Illuminate\Validation\ValidationException) {
                return redirect()->back()->withInput()->with('error','休日の登録ができませんでした。<br>入力内容を確認してください。')->with('active_tab', $activeTab);
            }
        }
        elseif (isset($request['daily_work_btn'])){
            //back後にactiveにするタブのidを決定
            $activeTab = null;
            $activeTab = $request->input('master_type_id');

            try {
                $request->validate([
                    'daily_work_content' => ['required'],
                    'is_outside' => ['required'],
                ]);

                $daily_work_content = $request['daily_work_content'];
                $is_outside = $request['is_outside'];

                DB::table('daily_work_contents')->insert([
                    'daily_work_content' => $daily_work_content,
                    'is_outside' => $is_outside,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return redirect()->back()->with('success', '業務内容が登録されました。')->with('active_tab', $activeTab);
            } catch (\Illuminate\Validation\ValidationException) {
                return redirect()->back()->withInput()->with('error','業務内容の登録ができませんでした。<br>入力内容を確認してください。')->with('active_tab', $activeTab);
            }
        }
        elseif (isset($request['regular_works_btn'])){
            //back後にactiveにするタブのidを決定
            $activeTab = null;
            $activeTab = $request->input('master_type_id');

            try {
                $request->validate([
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

                //DBへの挿入を行いつつ、挿入された行のid（オートインクリメント）を取得
                $insert_id = DB::table('regular_daily_works')->insertGetId([
                    'work_class' => $work_class,
                    'daily_work_content_id' => 1,
                    'work_detail' => $work_detail,
                    'start_at' => $start_at,
                    'end_at' => $end_at,
                    'work_total' => $work_total,
                    'day_of_week' => implode(',', $day_of_week),
                    'work_detail' => $work_detail,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                //↑で取得したオートインクリメントのidで更新
                DB::statement('SET FOREIGN_KEY_CHECKS = 0;');
                DB::table('regular_daily_works')
                    ->where('id', $insert_id)
                    ->update(['daily_work_content_id' => $insert_id]);
                DB::statement('SET FOREIGN_KEY_CHECKS = 1;');

                $data = [];
                foreach ($merge_user as $user_id) {
                    $data[] = [
                        'regular_daily_work_id' => $insert_id,
                        'user_id' => $user_id,
                    ];
                }
                DB::table('regular_daily_work_user')->insert($data);

                return redirect()->back()->with('success', '定期業務が登録されました。')->with('active_tab', $activeTab);
            } catch (\Illuminate\Validation\ValidationException) {
                return redirect()->back()->withInput()->with('error','定期業務の登録ができませんでした。<br>入力内容を確認してください。')->with('active_tab', $activeTab);
            }
        }
    }
}
