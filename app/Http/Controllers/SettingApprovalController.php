<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class SettingApprovalController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $authTypeGroups = [
            [1, 2],
            [3, 4],
            [5, 6],
        ];

        $auth_type_id = $request->input('auth_type_id');

        //back後にactiveにするタブのidを決定
        $activeTab = null;
        if (in_array($auth_type_id, $authTypeGroups[0])) {
            $activeTab = 'approvalTab-1';  //休暇
        } elseif (in_array($auth_type_id, $authTypeGroups[1])) {
            $activeTab = 'approvalTab-2';  //残業
        } elseif (in_array($auth_type_id, $authTypeGroups[2])) {
            $activeTab = 'approvalTab-3';  //日報
        }

        if (isset($request['delete'])) {
            //削除
            try {
                $request->validate([
                    'id' => ['required'],
                    'auth_type_id' => ['required'],
                    'last_name' => ['required'],
                    'first_name' => ['required'],
                    'approval_title' => ['required'],
                ]);

                $user_id = $request->input('id');
                $name = $request->input('last_name') . $request->input('first_name');

                DB::table('auth_type_user')
                    ->where('user_id', $user_id)
                    ->where('auth_type_id', $auth_type_id)
                    ->delete();

                return redirect()->back()->with('success', $name . 'を' . $request['approval_title'] . 'から削除しました。')->with('active_tab', $activeTab);
            } catch (\Illuminate\Validation\ValidationException) {
                return redirect()->back()->with('error', '削除できませんでした。')->with('active_tab', $activeTab);
            }
        } else {
            //登録
            try {
                $request->validate([
                    //'workplace' => ['required'],
                    //'department' => ['required'],
                    'users' => ['required'],
                ]);

                $users = $request->input('users', []);
                $names = [];

                foreach ($users as $val) {
                    list($id, $last_name, $first_name) = explode(',', $val);

                    //承認１と承認２で同じユーザーを登録できない

                    if (in_array($activeTab, ['approvalTab-1', 'approvalTab-3'])) {
                        $existingAuthType = DB::table('auth_type_user')
                            ->where('user_id', $id)
                            ->whereIn('auth_type_id', $authTypeGroups[array_search($activeTab, ['approvalTab-1', 'approvalTab-2', 'approvalTab-3'])])
                            ->first();

                        if ($existingAuthType) {
                            return redirect()->back()->with('error', $last_name . $first_name . 'は同じグループ内で登録されています。')->with('active_tab', $activeTab);
                        }
                    }

                    DB::table('auth_type_user')->insert([
                        'user_id' => $id,
                        'auth_type_id' => $auth_type_id,
                    ]);

                    $names[] = $last_name . $first_name;
                }

                if (!empty($names)) {
                    $name = implode('、', $names);
                    return redirect()->back()->with('success', $name . 'を' . $request['approval_title'] . 'に登録しました。')->with('active_tab', $activeTab);
                }

                return redirect()->back()->with('info', '新たに登録されたユーザーはありませんでした。')->with('active_tab', $activeTab);
            } catch (\Illuminate\Validation\ValidationException) {
                return redirect()->back()->with('error', '登録できませんでした。')->with('active_tab', $activeTab);
            }
        }
    }
}
