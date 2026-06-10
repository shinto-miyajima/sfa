<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SwitchController extends Controller
{
    public function index()
    {
        $user_id = Auth::user()->id;
        $last_name = Auth::user()->last_name;
        $first_name = Auth::user()->first_name;
        $user_name = $last_name . '&nbsp' . $first_name;
        $department = Auth::user()->department ?? '技術部';
        $user_type = Auth::user()->user_type ?? 0;

        $week = array ("日", "月", "火", "水", "木", "金", "土");

        return view('pages.setting.switch', compact('user_id', 'user_name', 'department', 'user_type', 'week')); // ダッシュボードのビューを返す
    }
}