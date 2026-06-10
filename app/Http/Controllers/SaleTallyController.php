<?php

namespace App\Http\Controllers;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use App\Models\Project;
use App\Models\ProjectStaff;
use App\Models\User;
use App\Models\Department;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class SaleTallyController extends Controller
{
    public function index(Request $request)
    {
        // 基本情報
        $user = Auth::user();
        $users = User::with('department')->get();

        //デフォルトの年度 + フォーム送信時の年度切替え
        $now = now();
        $now_year = $now->year;
        $now_month = $now->month;
        $base_year = ($now_month >= 9) ? $now_year : $now_year -1;
        $report_year = request('select_year', $base_year);
        $report_start = "$report_year-09-01";
        $report_end   = ($report_year + 1) . "-08-31";

        // 部署判定
        $Sales    = $user->department_id == 1;
        $Engineer = $user->department_id == 2;

        //テーブルデータ作成：フォームで指定した年月でデータ抽出
        $select_month = $request->input('select_month', now()->format('Y年m月')); //例）2025-08
        $year = mb_substr($select_month, 0, 4); //例）2025
        $month = mb_substr($select_month, 5, 2); //例）08

        $projects = Project::Join('users', 'projects.assignee', '=', 'users.id')
            ->select([
                'projects.id as project_id',
                'projects.customer_name',
                'projects.project_name',
                'projects.order_date',
                'projects.estimate_money',
                'projects.sales_ratio',
                'projects.tech_ratio',
                'projects.scheduled_billing',
                'projects.state',
                'users.last_name',
            ])
            ->whereYear('scheduled_billing',$year)
            ->whereMonth('scheduled_billing', $month)
            ->where('assignee', Auth::id())
            ->where('accept', '!=', 2)
            ->orderBy('projects.id', 'ASC')
            ->paginate(10);

        //ログインユーザーが技術部の場合、技術部用にテーブルデータを再作成
        if ($Engineer) {
            $projects = Project::join('project_staffs', 'projects.id', '=', 'project_staffs.project_id')
                ->join('users as engineers', 'project_staffs.user_id', '=', 'engineers.id') // 作業担当者
                ->join('users as sales', 'projects.assignee', '=', 'sales.id') // 担当者（営業部 or 技術部）
                ->select([
                    'projects.id as project_id',
                    'projects.customer_name',
                    'projects.project_name',
                    'projects.order_date',
                    'projects.estimate_money',
                    'projects.sales_ratio',
                    'projects.tech_ratio',
                    'projects.scheduled_billing',
                    'projects.state',
                    'sales.last_name as last_name',
                ])
                ->whereYear('projects.scheduled_billing', $year)
                ->whereMonth('projects.scheduled_billing', $month)
                ->where('projects.accept', '!=', 2)
                ->where(function ($query) { //技術部ユーザーが案件担当者の場合もデータに出力できるようにする
                    $query->where('project_staffs.user_id', Auth::id())
                        ->orWhere('projects.assignee', Auth::id());
                })
                ->distinct() //技術部ユーザーが案件担当と作業担当を兼ねている場合データが重複して出力されないように重複削除
                ->orderBy('projects.id', 'ASC')
                ->paginate(10);
        }

        //グラフデータ作成
        $graph_estimate = []; //見積り
        $graph_billing = []; //請求金額
        $graph_start = 9; //グラフの開始月

        for($i = 0; $i < 12; $i++) {
            $graph_month = ($graph_start + $i - 1) % 12 + 1; //9月から8月までの営業月を作成
            $graph_year = $graph_month >= $graph_start ? $report_year : $report_year + 1;
            $startOfMonth = Carbon::create($graph_year, $graph_month, 1)->startOfMonth();
            $endOfMonth = Carbon::create($graph_year, $graph_month, 1)->endOfMonth();

            // 営業部
            if ($Sales) {
                // 見積金額
                $graph_estimate[$i] = Project::whereBetween('scheduled_billing', [$startOfMonth, $endOfMonth])
                    ->where('assignee', '=', Auth::id())
                    ->where('accept', '!=', 2)
                    ->sum('estimate_money');

                // 請求金額
                $graph_billing[$i] = Project::whereBetween('scheduled_billing', [$startOfMonth, $endOfMonth])
                    ->where('assignee', '=', Auth::id())
                    ->where('accept', '!=', 2)
                    ->where('state', '=', 3) //完了案件
                    ->sum('estimate_money');
            }

            // 技術部
            if ($Engineer) {
                // 見積金額
                $graph_estimate[$i] = Project::join('project_staffs', 'projects.id', '=', 'project_staffs.project_id')
                    ->whereBetween('projects.scheduled_billing', [$startOfMonth, $endOfMonth])
                    ->where('projects.accept', '!=', 2)
                    ->where(function($query){
                        $query->where('project_staffs.user_id', Auth::id())
                            ->orWhere('projects.assignee', Auth::id());
                    })
                    ->distinct()
                    ->sum('estimate_money');

                // 請求金額
                $graph_billing[$i] = Project::join('project_staffs', 'projects.id', '=', 'project_staffs.project_id')
                    ->whereBetween('projects.scheduled_billing', [$startOfMonth, $endOfMonth])
                    ->where('projects.accept', '!=', 2)
                    ->where(function($query){
                        $query->where('project_staffs.user_id', Auth::id())
                            ->orWhere('projects.assignee', Auth::id());
                    })
                    ->where('state', '=', 3) //完了案件
                    ->distinct()
                    ->sum('estimate_money');
            }
        }

        //カードデータ作成
        $currentMonthStart = Carbon::now()->startOfMonth(); //今月初め
        $currentMonthEnd = Carbon::now()->endOfMonth(); //今月末
        $startOfLastMonth = Carbon::now()->subMonth()->startOfMonth(); //先月初め
        $endOfLastMonth = Carbon::now()->subMonth()->endOfMonth(); //先月末
        $nextMonthStart = Carbon::now()->addMonth()->startOfMonth(); //来月初め
        $nextMonthEnd = Carbon::now()->addMonth()->endOfMonth(); //来月末
        $currentYearStart = Carbon::createFromDate($base_year, 9, 1)->startOfDay() ;//今年度はじめ
        $currentYearEnd = Carbon::createFromDate($base_year + 1, 8, 31)->endOfDay();//今年度終わり

        // デフォルト値をセット
        $lastMonthSales          = 0; //先月の売上
        $thisMonthSalesForecast  = 0; //今月の売上見込み
        $nextMonthSalesForecast  = 0; //来月の売上見込み
        $currentYearOrderAmount  = 0; //今期の累計売上

        // カード➀：先月の売上
        if ($Sales) {
            $lastMonthSalesSales = Project::whereBetween('scheduled_billing', [$startOfLastMonth, $endOfLastMonth])
                ->where('assignee', '=', Auth::id())
                ->where('accept', '!=', 2)
                ->where('state', '=', 3) //完了案件
                ->sum('estimate_money');

            $lastMonthSales += $lastMonthSalesSales;
        }
        if ($Engineer) {
            $lastMonthSalesStaff = Project::join('project_staffs', 'projects.id', '=', 'project_staffs.project_id')
                ->whereBetween('projects.scheduled_billing', [$startOfLastMonth, $endOfLastMonth])
                ->where('projects.accept', '!=', 2)
                ->where(function($query){
                    $query->where('project_staffs.user_id', Auth::id())
                        ->orWhere('projects.assignee', Auth::id());
                })
                ->where('state', '=', 3) //完了案件
                ->distinct()
                ->sum('estimate_money');

            $lastMonthSales += $lastMonthSalesStaff;
        }

        // カード➁：今月の売上見込み
        if ($Sales) {
            $thisMonthSalesForecastSales = Project::whereBetween('scheduled_billing', [$currentMonthStart, $currentMonthEnd])
                ->where('assignee', '=', Auth::id())
                ->where('accept', '!=', 2)
                ->sum('estimate_money');

            $thisMonthSalesForecast += $thisMonthSalesForecastSales;
        }
        if ($Engineer) {
            $thisMonthSalesForecastStaff = Project::join('project_staffs', 'projects.id', '=', 'project_staffs.project_id')
                ->whereBetween('projects.scheduled_billing', [$currentMonthStart, $currentMonthEnd])
                ->where('projects.accept', '!=', 2)
                ->where(function($query){
                    $query->where('project_staffs.user_id', Auth::id())
                        ->orWhere('projects.assignee', Auth::id());
                })
                ->distinct()
                ->sum('estimate_money');

            $thisMonthSalesForecast += $thisMonthSalesForecastStaff;
        }

        // カード➂：来月の売上見込み
        if ($Sales) {
            $nextMonthSalesForecastSales = Project::whereBetween('scheduled_billing', [$nextMonthStart, $nextMonthEnd])
                ->where('assignee', '=', Auth::id())
                ->where('accept', '!=', 2)
                ->sum('estimate_money');

            $nextMonthSalesForecast += $nextMonthSalesForecastSales;
        }
        if ($Engineer) {
            $nextMonthSalesForecastStaff = Project::join('project_staffs', 'projects.id', '=', 'project_staffs.project_id')
                ->whereBetween('projects.scheduled_billing', [$nextMonthStart, $nextMonthEnd])
                ->where('projects.accept', '!=', 2)
                ->where(function($query){
                    $query->where('project_staffs.user_id', Auth::id())
                        ->orWhere('projects.assignee', Auth::id());
                })
                ->distinct()
                ->sum('estimate_money');

            $nextMonthSalesForecast += $nextMonthSalesForecastStaff;
        }

        // カード➃：今期の累計売上
        if ($Sales) {
            $currentYearOrderAmountSales = Project::whereBetween('scheduled_billing', [$currentYearStart, $currentYearEnd])
                ->where('assignee', '=', Auth::id())
                ->where('accept', '!=', 2)
                ->where('state', '=', 3) //完了案件
                ->sum('estimate_money');

            $currentYearOrderAmount += $currentYearOrderAmountSales;
        }
        if ($Engineer) {
            $currentYearOrderAmountStaff = Project::join('project_staffs', 'projects.id', '=', 'project_staffs.project_id')
                ->whereBetween('projects.scheduled_billing', [$currentYearStart, $currentYearEnd])
                ->where('projects.accept', '!=', 2)
                ->where(function($query){
                    $query->where('project_staffs.user_id', Auth::id())
                        ->orWhere('projects.assignee', Auth::id());
                })
                ->where('state', '=', 3) //完了案件
                ->distinct()
                ->sum('estimate_money');

            $currentYearOrderAmount += $currentYearOrderAmountStaff;
        }

        return view('pages.order.sale_tally',compact(
            'projects',
            'graph_estimate',
            'graph_billing',
            'lastMonthSales',
            'thisMonthSalesForecast',
            'nextMonthSalesForecast',
            'currentYearOrderAmount',
            'users','select_month',
            'report_start',
            'report_end'
        ));
    }
}
