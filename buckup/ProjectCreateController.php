<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use App\Models\User;
use App\Models\Department;
use App\Models\Project;
use App\Models\ProjectStaff;
use App\Models\Category;

class ProjectCreateController extends Controller
{
    public function index()
    {
        $last_name = Auth::user()->last_name;
        $first_name = Auth::user()->first_name;
        $user_name = $last_name . '&nbsp' . $first_name;
        $users = User::with('department')->get();
        $sales_users = User::where('auth_project' , 1)->get();
        $technology_users = User::where('department_id' , 2)->get();
        $categories = Category::all();
        $department = Department::all();
        return view('pages.order.project_create', compact('users','sales_users','technology_users','user_name','department','categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = auth()->user();

        try{
            
            $validatedData = $request->validate([
                'own_reporter' => 'required|exists:users,id',
                'customer_reporter' => 'required|exists:users,id',
                'clientName' => 'required|string|max:100',
                'projectName' => 'required|string|max:300',

                'sales_charge' => 'required|exists:users,id',
                'technology_charge' => 'required|array|min:1',
                'technology_charge.*' => 'exists:users,id',
                'time' => 'required|array|min:1',
                'time.*' => 'numeric|min:0',
                'ratio' => 'required|array|min:0',
                'ratio.*' => 'numeric|min:0|max:100',
                'money' => 'required|array|min:1',
                'money.*' => 'numeric|min:0',
            ]);

            
        
            $project = new Project;

            $project->accept = $request->input('contract');
            $project->customer_no = $request->input('clientNo');
            $project->customer_name = $request->input('clientName');
            $project->estimate_no = $request->input('estimateNo');
            $project->estimate_money = $request->input('estimateAmount');
            $project->sales_money = $request->input('salesAmount');
            $project->sales_ratio = $request->input('salesPercent');
            $project->tech_money = $request->input('technologyAmount');
            $project->tech_ratio = $request->input('technologyPercent');
            $project->project_name = $request->input('projectName');
            $project->order_date = $request->input('contractDay');
            $project->scheduled_delivery = $request->input('deadline');
            $project->scheduled_billing = $request->input('scheduled_billing');
            $project->sales_check_date = $request->input('salesCheck');
            $project->delivery_date = $request->input('deliveryDay');
            $project->billing_date = $request->input('billing_date');
            $project->own_deadline = $request->input('own_deadline');
            $project->order_sheet_received = $request->input('order_sheet_received');
            $project->target_work_time = $request->input('target_work_time');
            $project->tech_start = $request->input('tech_start');
            $project->tech_end = $request->input('tech_end');
            $project->tech_check_date = $request->input('tech_check_date');
            $project->note = $request->input('note');
            $project->own_reporter = $validatedData['own_reporter'];
            $project->customer_reporter = $validatedData['customer_reporter'];
            $project->state = 0;
            $project->customer_id = 1;

             // 入力形式チェック
            if ($request->has('clientNo')) {
                $project->customer_no = $request->input('clientNo');
                if (!preg_match('/\A[0-9]+\z/u', $project->customer_no)) {
                    return redirect()->back()->withInput()->with('error', '顧客Noの入力形式が違います。');
                }
            }

            if ($request->has('estimateNo')) {
                $project->estimate_no = $request->input('estimateNo');
                if (!preg_match('/\A[0-9]+\z/u', $project->estimate_no)) {
                    return redirect()->back()->withInput()->with('error', '見積Noの入力形式が違います。');
                }
            }

            if ($request->has('estimateAmount')) {
                $project->estimate_money = $request->input('estimateAmount');
                if (!preg_match('/\A[0-9]+\z/u', $project->estimate_money)) {
                    return redirect()->back()->withInput()->with('error', '見積金額の入力形式が違います。');
                }
            }

            //作業割合のチェック
            if(($project->sales_ratio + $project->tech_ratio) > 101){
                return redirect()->back()->withInput()->with('error', '作業割合の合計は100以下にしてください。');
            }

            $ratioSum = array_sum($validatedData['ratio']);
                if ($ratioSum > 101) {
                    return redirect()->back()->withInput()->with('error', '作業割合の合計は100以下にしてください。');
                }

            $project->save();
            
            //$project = $this->getProject($request->input('project_id'));
            ProjectStaff::create([
                'user_id' => $validatedData['sales_charge'],
                'project_id' => $project->id,
                'role' => 0,
            ]);
                
            foreach ($request->input('technology_charge') as $index => $technology_chargeid){
                ProjectStaff::create([
                    'user_id' => $validatedData['technology_charge'][$index],
                    'project_id' => $project->id,
                    'role' => 1,
                    'target_work_time' => $validatedData['time'][$index],
                    'ratio' => $validatedData['ratio'][$index],
                    'money' => $validatedData['money'][$index],
            ]);
            }
            
            if($request->has('categories')){
                $project->categories()->attach($request->input('categories'));
            }
            DB::commit();

            return redirect()->back()->with('success', 'データが保存されました');
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', '入力内容を確認してください。');
        } 
            
    }
}