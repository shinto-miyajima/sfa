<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Helpers\Helper;

class UserListController extends Controller
{
    public function index(Request $request)
    {
        // 管理者以外のユーザー一覧に入れないようにする。
        abort_unless(auth()->check() && (int) auth()->user()->user_type === 0, 403);

        $query = DB::table('users')
            ->leftJoin('workplaces', 'users.workplace_id', '=', 'workplaces.id')
            ->leftJoin('departments', 'users.department_id', '=', 'departments.id')
            ->select('users.*', 'workplaces.workplace', 'departments.department', 'departments.alias')
            ->where('users.tenant_id', Helper::tenantId()) // テナント絞り込み（生クエリのためスコープ非適用）
            ->whereNull('users.deleted_at')
            ->orderBy('users.department_id', 'asc')
            ->orderBy('users.joining_date', 'asc');

        //絞り込み検索用
        if ($request->filled('last_name')) {
            $query->where('users.last_name', 'LIKE', '%' . $request->last_name . '%');
        }
        if ($request->filled('first_name')) {
            $query->where('users.first_name', 'LIKE', '%' . $request->first_name . '%');
        }
        if ($request->filled('last_name_kana')) {
            $query->where('users.last_name_kana', 'LIKE', '%' . $request->last_name_kana . '%');
        }
        if ($request->filled('first_name_kana')) {
            $query->where('users.first_name_kana', 'LIKE', '%' . $request->first_name_kana . '%');
        }
        if ($request->filled('workplace')) {
            $query->where('workplaces.workplace', 'LIKE', '%' . $request->workplace . '%');
        }
        if ($request->filled('department')) {
            $query->where('departments.department', 'LIKE', '%' . $request->department . '%');
        }
        if ($request->filled('user_type')) {
            $query->where('users.user_type', $request->user_type);
        }
        if ($request->filled('auth_labor')) {
            $query->where('users.auth_labor', $request->auth_labor);
        }
        if ($request->filled('auth_project')) {
            $query->where('users.auth_project', $request->auth_project);
        }
        if ($request->has('is_active')) {
            if ($request->is_active == 99) {
                $query->whereIn('users.is_active', [0, 1]);
            } else {
                $query->where('users.is_active', (int)$request->is_active);
            }
        } else {
            //is_activeで絞り込みされてない時はデフォルトでis_active
            $query->where('users.is_active', 1);
        }

        //ページネーション
        $users = $query->paginate(10)->withQueryString();

        return view('pages.admin.user_list', ['users' => $users]);
    }
}
