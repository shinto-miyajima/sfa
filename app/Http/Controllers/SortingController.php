<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SortingController extends Controller
{
    //
    public function index(Request $request)
    {
        Log::info('index呼び出し');
        Log::debug($request);
        try {
            $sortColumn = $request->input('sort_column', 'id');
            $sortOrder = $request->input('sort_order', 'asc');

            $validColumns = ['estimate_no', 'customer_no', 'estimate_money', 'scheduled_delivery', 'created_at'];
            if (!in_array($sortColumn, $validColumns)) {
                return response()->json(['error' => 'Invalid sort column'], 400);
            }

            $sortOrder = in_array($sortOrder, ['asc', 'desc']) ? $sortOrder : 'asc';
            
            $projects = Project::orderBy($sortColumn, $sortOrder)->get();
            
            return response()->json(['projects' => $projects]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Server error: ' . $e->getMessage()], 500);
        }
    }

    
}