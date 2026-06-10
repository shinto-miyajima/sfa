<?php

namespace App\Http\Controllers;
use App\Models\ProjectRunningBilling;
use App\models\Project;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Carbon\Carbon;

class SaleTallyRunningController extends Controller
{
    public function index(Request $request)
    {
        //デフォルトの年度 + フォーム送信時の年度切替え
        $now = now();
        $now_year = $now->year;
        $now_month = $now->month;
        $base_year = ($now_month >= 9) ? $now_year : $now_year -1;
        $report_year = request('select_year', $base_year);
        $report_start = "$report_year-09-01";
        $report_end   = ($report_year + 1) . "-08-31";

        //テーブルデータ作成：フォームで指定した年月でデータ抽出
        $select_month = $request->input('select_month', now()->format('Y年m月')); //例）2025-08
        $year = mb_substr($select_month, 0, 4); //例）2025
        $month = mb_substr($select_month, 5, 2); //例）08

        $runningBillings = ProjectRunningBilling::with([
                'project.project_staffs.user'
            ])
            ->whereYear('billing_month', $year)
            ->whereMonth('billing_month', $month)
            ->whereHas('project', function ($query) {
                $query->where('accept', '!=', 2); // 失注を除外
            })
            ->orderBy('billing_month', 'ASC')
            ->get();

        //グラフデータ作成
        $graph_billing = []; //請求金額
        $graph_start = 9; //グラフの開始月

        for($i = 0; $i < 12; $i++) {
            $graph_month = ($graph_start + $i - 1) % 12 + 1; //9月から8月までの営業月を作成
            $graph_year = $graph_month >= $graph_start ? $report_year : $report_year + 1;
            $startOfMonth = Carbon::create($graph_year, $graph_month, 1)->startOfMonth();
            $endOfMonth = Carbon::create($graph_year, $graph_month, 1)->endOfMonth();

            // 請求金額
            $graph_billing[$i] = ProjectRunningBilling::with('project')
                ->whereBetween('billing_month', [$startOfMonth, $endOfMonth])
                ->whereHas('project', function($query){
                    $query->where('accept', '!=', 2);
                })
                ->sum('amount');
        }

        //カードデータ作成
        $nextMonthStart = Carbon::now()->addMonth()->startOfMonth(); //来月初め
        $nextMonthEnd = Carbon::now()->addMonth()->endOfMonth(); //来月末
        $currentYearStart = Carbon::createFromDate($base_year, 9, 1)->startOfDay() ;//今年度はじめ

        // デフォルト値をセット
        $thisMonthSales  = 0; //今月の売上見込み
        $nextMonthEstimatedSales  = 0; //来月の売上見込み
        $thisYearAccumulatedSales  = 0; //今期の累計売上

        // カード➀：今月の売上見込み
        $thisMonthSales = ProjectRunningBilling::where('billing_month', now()->format('Y-m-01'))
                        ->whereHas('project', function ($query) {
                            $query->where('accept', '!=', 2); // 失注を除外
                        })
                        ->sum('amount');

        // カード➁：来月の売上見込み
        $nextMonthEstimatedSales = ProjectRunningBilling::whereBetween('billing_month', [$nextMonthStart,$nextMonthEnd])
                                ->whereHas('project', function ($query) {
                                    $query->where('accept', '!=', 2); // 失注を除外
                                })
                                ->sum('amount');

        // カード➂：今期の累計売上
        $thisYearAccumulatedSales = ProjectRunningBilling::where('billing_month', '<=', now()->format('Y-m-01'))
                                    ->where('billing_month', '>=', $currentYearStart->format('Y-m-01'))
                                    ->whereHas('project', function ($query) {
                                        $query->where('accept', '!=', 2); // 失注を除外
                                    })
                                    ->sum('amount');

    return view('pages.order.sale_tally_running', compact(
        'thisMonthSales',
        'nextMonthEstimatedSales',
        'thisYearAccumulatedSales',
        'report_start',
        'report_end',
        'select_month',
        'graph_billing',
        'runningBillings'
    ));
    }
}

