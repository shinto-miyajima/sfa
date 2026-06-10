<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;

class MyPageController extends Controller
{
    public function index()
    {
        $login_userId = Auth::id();

        //ログインユーザーidから勤務先、部署、役職を出力
        $user_data = DB::table('users')
            ->leftjoin('workplaces', 'users.workplace_id', '=', 'workplaces.id')
            ->leftjoin('departments', 'users.department_id', '=', 'departments.id')
            ->leftjoin('positions', 'users.position_id', '=', 'positions.id')
            ->where('users.id', '=', $login_userId)
            ->select(
                'users.id',
                'users.workplace_id',
                'workplaces.workplace',
                'users.department_id',
                'departments.department',
                'users.position_id',
                'positions.position'
            )
            ->first();

        return view('pages.admin.my_page', compact('user_data'));
    }

    public function store(Request $request): RedirectResponse
    {
        try {

            $new_password = $request->input('new_password');
            $confirm_password = $request->input('confirm_password');

            //新しいパスワードの入力形式チェック
            if (!preg_match('/^[a-zA-Z0-9#@]+$/', $new_password) || strlen($new_password) < 8) {
                return redirect()->back()->withInput()->with('error', '新しいパスワードの入力形式が違います。<br>8文字以上の英数字のみで入力してください。');
            }

            //パスワード（確認）の入力形式チェック
            if (!preg_match('/^[a-zA-Z0-9#@]+$/', $confirm_password) || strlen($confirm_password) < 8) {
                return redirect()->back()->withInput()->with('error', 'パスワード（確認）の入力形式が違います。<br>8文字以上の英数字のみで入力してください。');
            }

            if ($new_password !== $confirm_password) {
                return redirect()->back()->withInput()->with('error', '新しいパスワードとパスワード（確認）の<br>入力内容が一致しません。入力内容を確認してください。');
            }

            $password = Hash::make($new_password);

            DB::table('users')
                ->where('id', $request['id'])
                ->update([
                    'password' => $password,
                ]);

            return redirect()->back()->with('success', 'ユーザー情報が更新されました。');
        } catch (\Illuminate\Validation\ValidationException) {
            return redirect()->back()->withInput()->with('error', 'ユーザー情報を更新できませんでした。<br>入力内容を確認してください。');
        }
    }
}
