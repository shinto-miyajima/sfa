<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use App\Models\User;
use App\Models\Department;

class UserController extends Controller
{
    public function fetchData()
    {
        $users = User::all();
        return response()->json($users);
    }

    public function index()
    {
        $users = User::with('department')->get();
        $departments = Department::all();
        return view('pages.order.project_list',compact('users','departments'));
    }
}