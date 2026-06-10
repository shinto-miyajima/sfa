<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use App\Exports\ProjectRowExport;
use App\Models\Project;
use App\Models\WorryProject;
use App\Models\User;
use App\Models\ProjectStaff;
use App\Models\ProjectTarget;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;

class ProjectListController extends Controller
{

    public function fetchData()
    {
        $projects = Project::all();
        $users = User::with(['department:id,alias'])->select('id','last_name','first_name','department_id')->get();
        $project_staffs = ProjectStaff::with(['user:id,last_name'])->select('id', 'project_id', 'user_id','role')->get();
        return response()->json([
            'projects' => $projects,
            'users' => $users,
            'project_staffs' => $project_staffs
        ]);
    }

    public function getProjects()
    {
        $projects = Project::with('users')->get();
        return response()->json($projects);
    }

    public function index(Request $request)
    {
        $query = Project::query();
        // 手当画面から来たときは、通常の除外条件をかけずに同条件で一覧化する
        $skipDefaultFilters = $request->boolean('skill_mode');


        if ($skipDefaultFilters) {
            $query->where(function ($q) {
                $q->whereNull('tech_start')
                    ->orWhere('tech_start', '<>', '1000-01-01');
            });
        }

        if (!$skipDefaultFilters && (!$request->filled('accepts') || !in_array(2, $request->input('accepts')))) {
            $query->where(function ($q) {
                $q->where('accept', '!=', 2)
                  ->orWhereNull('accept'); // NULL の場合は除外しない
            });
        }
        if (!$skipDefaultFilters && (!$request->filled('states') || !in_array(3, $request->input('states')))) {
            $query->where(function ($q) {
                $q->where('state', '!=', 3)
                  ->orWhereNull('state'); // NULL の場合は除外しない
            });
        }

        if($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where(function ($q) use ($keyword){
                $q->where('project_name', 'LIKE', "%$keyword%")
                ->orWhere('customer_name', 'LIKE', "%$keyword%");
            });
        }
        //見積No.
        if($request->filled('estimate_no')){
            $query->where('estimate_no', $request->input('estimate_no'));
        }

        // 受注日
        if($request->filled('order_date')) {
            $dates = array_map('trim', explode(' から ', $request->input('order_date')));
            if (count($dates) == 2 && isset($dates[0]) && isset($dates[1])) {
                $query->whereBetween('order_date', [$dates[0], $dates[1]]);
            }
            else{
                $query->whereDate('order_date', $dates[0]);
            }
        }

        //納期
        if($request->filled('scheduled_delivery')) {
            $dates = array_map('trim', explode(' から ', $request->input('scheduled_delivery')));
            if (count($dates) == 2 && isset($dates[0]) && isset($dates[1])) {
                $query->whereBetween('scheduled_delivery', [$dates[0], $dates[1]]);
            }
            else{
                $query->whereDate('scheduled_delivery', $dates[0]);
            }
        }

        //社内納期
        if($request->filled('own_deadline')) {
            $dates = array_map('trim', explode(' から ', $request->input('own_deadline')));
            if (count($dates) == 2 && isset($dates[0]) && isset($dates[1])) {
                $query->whereBetween('own_deadline', [$dates[0], $dates[1]]);
            }
            else{
                $query->whereDate('own_deadline', $dates[0]);
            }
        }

        //得意先名
        if ($request->filled('customer_name')) {
            $customerName = $request->input('customer_name');

            // 顧客番号を取得（NULL も含める）
            $customerNos = DB::table('projects')
                ->where('customer_name', $customerName)
                ->pluck('customer_no');

            $query->where(function($q) use ($customerName, $customerNos) {
                // 顧客番号がある場合は customer_no で検索
                if ($customerNos->isNotEmpty()) {
                    $q->whereIn('customer_no', $customerNos->filter(fn($v) => $v !== null));
                }

                // 顧客番号が NULL の場合も customer_name で検索
                $q->orWhere('customer_name', $customerName);
            });
        }

        //営業担当
        $hasSalesStaff = false;

        if ($request->filled('sales_staff')) {
            $hasSalesStaff = true;

            $salesStaffId = $request->input('sales_staff');

            if ($request->filled('sales_staff')) {
                $salesStaffId = $request->input('sales_staff');
                $query
                    ->where('projects.assignee', $salesStaffId)
                    ->whereNull('deleted_at');
            }
        }

        //進行状況
        if($request->filled('states')) {
            $query->whereIn('state',$request->input('states'));
        }

        $state_labels = [
            0 => '開始前',
            1 => '進行中',
            2 => '停滞中',
            3 => '完了',
        ];

        //成約状況
        if($request->filled('accepts')) {
            $query->whereIn('accept',$request->input('accepts'));
        }

        $accept_labels = [
            0 => '継続',
            1 => '成約',
            2 => '失注',
            3 => '予算',
        ];

        //懸念状況
        if ($request->filled('is_worry')) {
            $query->where('is_worry', $request->input('is_worry'));
        }
        if ($request->filled('category_id')) {
            $categoryId = $request->input('category_id');

            // category_id指定がある場合は、ランニング案件も含めて検索
            $query->where(function ($query) use ($categoryId) {
                $query->whereHas('categories', function ($q) use ($categoryId) {
                        $q->where('category_id', $categoryId);
                    })
                    ->orWhereIn('id', function ($subQuery) {
                        $subQuery->select('project_id')
                                ->from('project_running_billings')
                                ->whereNull('deleted_at');
                    });
            });
        }else if (!$skipDefaultFilters) {
            // 通常時は category_id=4 とランニング請求対象を除外
            $query->whereNotIn('id', function ($subQuery) {
                $subQuery->select('project_id')
                        ->from('project_running_billings')
                        ->whereNull('deleted_at');
            });

            // category_id=4 を除外
            $query->whereDoesntHave('categories', function ($q) {
                $q->where('category_id', 4);
            });
        }

        // 未確認
        if ($request->filled('Unknown')) {
            $acceptFilters = $request->input('Unknown'); // リクエストから取得

            if (in_array('null', $acceptFilters)) {
                $query->where(function ($q) use ($acceptFilters) {
                    $q->whereIn('accept', array_diff($acceptFilters, ['null'])) // null以外の選択肢を適用
                    ->orWhereNull('accept') // acceptがNULL
                    ->orWhere('accept', '') // acceptが空文字
                    ->where('accept', '!=', 0); // 0を除外
                });
            } else {
                $query->whereIn('accept', $acceptFilters);
            }

            $Unknown_labels = [
                'null' => '未確認'
            ];
        }
        //部署
        // departmentId を null に初期化
        $departmentId = null;

        if ($request->filled('department')) {
            $departmentId = (int) $request->input('department');
            // departmentId が指定されている場合にフィルタリングを適用
            if ($departmentId > 0) {
                $query->whereHas('users', function ($query) use ($departmentId) {
                    // department_id でフィルタリングを追加
                    $query->where('department_id', $departmentId);
                });
                \Log::info('Generated SQL:', ['sql' => $query->toSql()]);
            }
        }

        //気掛り状況
        if ($request->filled('is_active') && $request->input('is_active') == '1') {
            // `worry_projects` から `is_active = 1` の `project_id` と `user_id` を取得
            $activeProjects = DB::table('worry_projects')
                                ->where('is_active', 1)
                                ->pluck('project_id')
                                ->toArray();

            $activeUsers = DB::table('worry_projects')
                                ->where('is_active', 1)
                                ->pluck('user_id')
                                ->toArray();

            $query->whereIn('projects.id', $activeProjects)
                    ->whereHas('project_staffs', function ($q) use ($activeUsers) {
                        $q->whereIn('user_id', $activeUsers);
                    });
        }
        // is_active = 1 の worry_projects に登録された user_id を取得
        $worryUserIds = WorryProject::where('is_active', 1)->pluck('user_id')->unique();

        // 取得した user_id に該当するユーザーのみを取得
        $users = User::whereIn('id', $worryUserIds)->get();

        // projects_all のフィルタリングを変更（worry_projects に基づく）
        $projects_all = Project::whereIn('id', function ($query) {
            $query->select('project_id')
                ->from('worry_projects')
                ->where('is_active', 1);
        })->get();

        // ページネーションを適用する前に、フィルタリングされた全案件の見積金額の合計を計算する
        $total_estimate_amount = (clone $query)->sum('estimate_money');

        $sortColumn = $request->input('sortColumn', 'estimate_no');
        $sortOrder = $request->input('sortOrder', 'desc');
        //FIXME: 担当リスト用の案件一覧
        $perPage = $request->input('per_page', 15);
        $projects_all = Project::with('project_staffs.user') // 関連情報を一緒に取得
                        ->whereIn('id', $query->pluck('id')) // フィルタリングされたプロジェクトIDのみを取得
                        ->get(); // ページネーションなしで全データ取得

        if (!empty($sortColumn)) {
            $projects = Project::with('project_staffs.user') // 関連情報を一緒に取得
                            ->whereIn('id', $query->pluck('id')) // フィルタリングされたプロジェクトIDのみを取得
                            ->orderByRaw("CAST($sortColumn AS UNSIGNED) $sortOrder")
                            ->paginate($perPage);

        } elseif ($hasSalesStaff) {
                    // sales_staff フィルタあり＆ソート指定なし → estimate_no 降順
                    $projects=Project::with('project_staffs.user') // 関連情報を一緒に取得
                            ->whereIn('id', $query->pluck('id')) // フィルタリングされたプロジェクトIDのみを取得
                            ->orderBy('estimate_no', 'desc')
                            ->paginate($perPage);

        }else {
            $projects = Project::with('project_staffs.user')
                ->whereIn('id', $query->pluck('id'))
                ->paginate($perPage);
        }

        //$state_labelsで指定したとおりに$project->stateの数値を文字列に変換（bladeファイルにも適用）
        $projects->getCollection()->transform(function ($project) use ($state_labels) {
            $project->state = $state_labels[$project->state] ?? ' ';
            return $project;
        });

        //$accept_labelsで指定したとおりに$project->acceptの数値を文字列に変換（bladeファイルにも適用）
        $projects->getCollection()->transform(function ($project) use ($accept_labels) {
            $project->accept = $accept_labels[$project->accept] ?? ' ';
            return $project;
        });

        $projects_all = Project::with('project_staffs.user') // 関連情報を一緒に取得
                        ->whereIn('id', $query->pluck('id')) // フィルタリングされたプロジェクトIDのみを取得
                        ->get();

        $customers = Project::select('customer_name')->distinct()->get();

        $sales_staffs = DB::table('users')
            ->join('departments','users.department_id','=','departments.id')
            ->where('auth_project', 1)
            ->select(
                'users.id',
                'users.last_name',
                'users.first_name',
                )
            ->whereNull('resignation_date')
            ->orderBy('users.department_id', 'asc')
            ->orderBy('users.id','asc')
            ->orderByRaw("
                departments.department = 'ビジネスソリューション営業部' DESC
            ")
            ->orderBy('users.id','asc')
            ->get();
                    // 期間選択の開始日（なければ今月）
        $targetMonth = Carbon::parse(
    request('month_tally_start', now())
        );

        $targets = ProjectTarget::where('target_type', 2)
            ->whereYear('target_date', $targetMonth->year)
            ->whereMonth('target_date', $targetMonth->month)
            ->get()
            ->keyBy('user_id');


        $total_target_count  = $targets->sum('target_count') ?? 0;
        $total_target_amount = $targets->sum('target_amount') ?? 0;

        $allTargets = ProjectTarget::where('target_type', 1)
            ->whereYear('target_date', $targetMonth->year)
            ->whereMonth('target_date', $targetMonth->month)
            ->get()
            ->keyBy('user_id');
        // dd($allTargets);

        // dd([
        //     'targetMonth' => $targetMonth,
        //     'count' => $allTargets->count(),
        //     'data' => $allTargets->toArray(),
        // ]);

        $allTotalTargetCount  = $allTargets->sum('target_count') ?? 0;
        $allTotalTargetAmount  = $allTargets->sum('target_amount') ?? 0;

        //  dd($allTotalTargetCount);


        $last_name = Auth::user()->last_name;
        $first_name = Auth::user()->first_name;
        $user_name = $last_name . '&nbsp' . $first_name;
        $department = Auth::user()->department->name ?? '技術部';

        $users = User::with('department')->get();
        $project_staffs = ProjectStaff::with('user:id,last_name')->get();
        $user_id = ProjectStaff::where('user_id')->get();
        $worry_projects = WorryProject::all();

        //【追加】集計表 20250723-okabe /////////////////////////////////////////////////////////////////////////
        //集計表（tally-table) DB接続
        // -------------------------
        // 年集計モード（年単位）
        // -------------------------
        $now = now();
        \Log::info(request()->all());
            $now_year = $now->year;
            $now_month = $now->month;
            $base_year = ($now_month >= 9) ? $now_year : $now_year -1;

            $tally_date = $request->input('tally_year', $base_year);
            // 9/1 ～ 翌年 8/31
            $tally_start = "$tally_date-09-01";
            $tally_end   = ($tally_date + 1) . "-08-31";

        $tally = DB::table('projects')
            ->join('users', 'projects.assignee', '=', 'users.id')

            ->where(function ($query) use ($tally_start, $tally_end) {
                //納期が空の場合は見積もり作成日を範囲指定の基準にする
                $query->where(function ($q) use ($tally_start, $tally_end) {
                    $q->whereNull('projects.scheduled_delivery')
                        ->whereBetween('projects.estimate_create_date', [$tally_start, $tally_end]);
                })->orWhere(function ($q) use ($tally_start, $tally_end) {
                    $q->whereNotNull('projects.scheduled_delivery')
                        ->whereBetween('projects.scheduled_delivery', [$tally_start, $tally_end]);
                });
            })

            ->whereNull('projects.deleted_at')
            ->whereNull('users.resignation_date')
            ->get();

        //集計表：社内納期遅延用
        $indelay_count = DB::table('projects')
            ->where(function ($query) use ($tally_start, $tally_end) {
                //納期が空の場合は見積もり作成日を範囲指定の基準にする
                $query->where(function ($q) use ($tally_start, $tally_end) {
                    $q->whereNull('projects.scheduled_delivery')
                        ->whereBetween('projects.estimate_create_date', [$tally_start, $tally_end]);
                })->orWhere(function ($q) use ($tally_start, $tally_end) {
                    $q->whereNotNull('projects.scheduled_delivery')
                        ->whereBetween('projects.scheduled_delivery', [$tally_start, $tally_end]);
                });
            })

            ->where('own_deadline', '<', $now->format('Y-m-d'))
            ->where('accept', '!=', 2)
            ->whereNotNull('accept')
            ->where('state', 1)
            ->whereNull('deleted_at')
            ->select('assignee', DB::raw('count(*) as count'))
            ->groupBy('assignee')
            ->pluck('count', 'assignee');

        //集計表：納期遅延用
        $outdelay_count = DB::table('projects')
            ->where(function ($query) use ($tally_start, $tally_end) {
                //納期が空の場合は見積もり作成日を範囲指定の基準にする
                $query->where(function ($q) use ($tally_start, $tally_end) {
                    $q->whereNull('projects.scheduled_delivery')
                        ->whereBetween('projects.estimate_create_date', [$tally_start, $tally_end]);
                })->orWhere(function ($q) use ($tally_start, $tally_end) {
                    $q->whereNotNull('projects.scheduled_delivery')
                        ->whereBetween('projects.scheduled_delivery', [$tally_start, $tally_end]);
                });
            })

            ->where('scheduled_delivery', '<', $now->format('Y-m-d'))
            ->where('accept', '!=', 2)
            ->whereNotNull('accept')
            ->where('state', 1)
            ->whereNull('deleted_at')
            ->select('assignee', DB::raw('count(*) as count'))
            ->groupBy('assignee')
            ->pluck('count', 'assignee');


            // dd($request->all());

        //集計表からページを開いた場合 $projects を集計表データ用に再構築        
        if ($request->input('tally') === 'year') {
            $assignee = $request->input('sales_staff');
            $accepts  = $request->input('accepts');
            $states   = $request->input('states');
            $worry    = $request->input('is_worry');
            $indelays = $request->input('indelays');
            $outdelays = $request->input('outdelays');
            $acceptValue = is_array($accepts) ? ($accepts[0] ?? null) : $accepts;
            $stateValue = is_array($states) ? ($states[0] ?? null) : $states;
            $indelayValue = is_array($indelays) ? ($indelays[0] ?? null) : $indelays;
            $outdelayValue = is_array($outdelays) ? ($outdelays[0] ?? null) : $outdelays;
            $tally_start = $request->input('tally_start');
            $tally_end = $request->input('tally_end');

            $tally_year_query = DB::table('projects')
                ->join('users', 'projects.assignee', '=', 'users.id')
                ->when(!empty($assignee), function ($query) use ($assignee) {
                    $query->where('assignee', '=', $assignee);
                })
                                ->when(!is_null($acceptValue) && $acceptValue !== '', function ($query) use ($acceptValue) {
                    if ($acceptValue === 'null' || (string) $acceptValue === '9') {
                        $query->where(function ($q) {
                            $q->whereNull('projects.accept')
                              ->orWhere('projects.accept', '');
                        });
                    } else {
                        $query->where('projects.accept', '=', $acceptValue)
                              ->whereNotNull('projects.accept');
                    }
                }, function ($query) {
                    //accept が空の場合は失注と NULL を除外
                    $query->where('projects.accept', '!=', 2)
                            ->whereNotNull('projects.accept');
                })

                ->when(!is_null($stateValue) && $stateValue !== '', function ($query) use ($stateValue) {
                    //state に値がある場合
                    $query->where('state', '=', $stateValue)
                            ->where('accept', '=', 1);
                })

                ->when(!is_null($worry) && $worry !== '', function ($query) use ($worry) {
                    //worry に値がある場合
                    $query->where('is_worry', '=', $worry);
                })

                ->when(!is_null($indelayValue) && $indelayValue !== '', function ($query) use ($indelayValue, $now) {
                    //社内納期遅延, 完了ではない場合
                    $query->where('own_deadline', '<', $now->format('Y-m-d'))
                            ->where('accept','!=', 2)
                            ->where('state', '=', 1);
                })

                ->when(!is_null($outdelayValue) && $outdelayValue !== '', function ($query) use ($outdelayValue, $now) {
                    //納期遅延, 完了ではない場合
                    $query->where('scheduled_delivery', '<', $now->format('Y-m-d'))
                            ->where('accept','!=', 2)
                            ->where('state', '=', 1);
                })

                ->where(function ($query) use ($tally_start, $tally_end) {
                    //納期が空の場合は見積もり作成日を範囲指定の基準にする
                    $query->where(function ($q) use ($tally_start, $tally_end) {
                        $q->whereNull('projects.scheduled_delivery')
                            ->whereBetween('projects.estimate_create_date', [$tally_start, $tally_end]);
                    })->orWhere(function ($q) use ($tally_start, $tally_end) {
                        $q->whereNotNull('projects.scheduled_delivery')
                            ->whereBetween('projects.scheduled_delivery', [$tally_start, $tally_end]);
                    });
                })

                ->whereNull('projects.deleted_at')
                ->whereNull('users.resignation_date');

            // 合計金額を再計算
            $total_estimate_amount = (clone $tally_year_query)->sum('projects.estimate_money');

            $projects = $tally_year_query->select(
                    'projects.*',
                    'users.id as users_id',
                    'users.last_name',
                    'users.first_name'
                )
                ->orderBy('estimate_no', 'DESC')
                ->paginate(15);

            //集計表からのページ表示用に変数の再構築
            $state_labels = [0 => '開始前', 1 => '進行中', 2 => '停滞中', 3 => '完了'];
            $accept_labels = [0 => '継続', 1 => '成約', 2 => '失注', 3 => '予算'];

            $projects->getCollection()->transform(function ($project) use ($state_labels) {
                $project->state = $state_labels[$project->state] ?? ' ';
                return $project;
            });

            $projects->getCollection()->transform(function ($project) use ($accept_labels) {
                $project->accept = $accept_labels[$project->accept] ?? ' ';
                return $project;
            });
        }
        ////////////////////////////////////////////////////////////////////////////////////////////////

        //【追加】集計表 -miyajima
        //集計表（tally-table) DB接続
        // -------------------------
        // 月集計モード（月単位）
        // -------------------------

        $month_tally_start = null;
        $month_tally_end   = null;

        $now = now();

        $month_tally_start = $request->input('month_tally_start');
        $month_tally_end   = $request->input('month_tally_end');

        if (empty($month_tally_start) || empty($month_tally_end)) {
            $now = Carbon::now();
            $month_tally_start = $now->copy()->startOfMonth()->format('Y-m-d');
            $month_tally_end   = $now->copy()->endOfMonth()->format('Y-m-d');
        }


        $month_tally = DB::table('projects')
            ->join('users', 'projects.assignee', '=', 'users.id')
            ->whereBetween('projects.estimate_create_date', [
                $month_tally_start,
                $month_tally_end
            ])
            ->when($request->filled('first_or_reissue'), function ($query) use ($request) {
                $query->where('projects.first_or_reissue', $request->input('first_or_reissue'));
            })
            ->whereNull('projects.deleted_at')
            ->whereNull('users.resignation_date')
            ->get();



        //集計表からページを開いた場合 $projects を集計表データ用に再構築
        if ($request->input('tally') === 'month') {
            $assignee = $request->input('sales_staff');
            $accepts = $request->input('accepts'); 
            $month_tally_start = $request->input('month_tally_start');
            $month_tally_end = $request->input('month_tally_end');

            $tally_month_query = DB::table('projects')
                ->join('users', 'projects.assignee', '=', 'users.id')
                ->where('assignee', '=', $assignee)
                ->when($request->filled('first_or_reissue'), function ($query) use ($request) {
                    $query->where('projects.first_or_reissue', $request->input('first_or_reissue'));
                })

                ->when($request->filled('accepts'), function ($query) use ($accepts) {

                    // 未確認（一覧ページと同条件）
                    if (is_array($accepts) && in_array('null', $accepts, true)) {
                        $query->where(function ($q) {
                            $q->whereNull('projects.accept')
                            ->orWhere('projects.accept', '')
                            ->where('projects.accept', '!=', 0);
                        });
                    } else {
                        // 成約状況（0,1,2,3）
                        $query->whereIn('projects.accept', $accepts)
                            ->whereNotNull('projects.accept');
                    }
                })
                ->whereBetween('projects.estimate_create_date', [
                    $month_tally_start,
                    $month_tally_end
                ])

                ->whereNull('projects.deleted_at')
                ->whereNull('users.resignation_date');

            // 合計金額を再計算
            $total_estimate_amount = (clone $tally_month_query)->sum('projects.estimate_money');
            
            $projects = $tally_month_query->select(
                    'projects.*',
                    'users.id as users_id',
                    'users.last_name',
                    'users.first_name'
                )
                ->orderBy('estimate_no', 'DESC')
                ->paginate(15);

            //集計表からのページ表示用に変数の再構築
            $state_labels = [0 => '開始前', 1 => '進行中', 2 => '停滞中', 3 => '完了'];
            $accept_labels = [0 => '継続', 1 => '成約', 2 => '失注', 3 => '予算'];

            $projects->getCollection()->transform(function ($project) use ($state_labels) {
                $project->state = $state_labels[$project->state] ?? ' ';
                return $project;
            });

            $projects->getCollection()->transform(function ($project) use ($accept_labels) {
                $project->accept = $accept_labels[$project->accept] ?? ' ';
                return $project;
            });
        }
        ////////////////////////////////////////////////////////////////////////////////////////////////

        //CSV最終アップロード:担当＆時間
        $csv_upload = DB::table('projects')
            ->join('users', 'projects.uploaded_by', '=', 'users.id')
            ->orderBy('uploaded_at', 'DESC')
            ->first();

        return view('pages.order.project_list',[
                    'projects' => $projects,
                    'projects_all' => $projects_all,
                    'users' => $users,
                    'user_name' => $user_name,
                    'department' => $department,
                    'project_staffs' => $project_staffs,
                    'customers' => $customers,
                    'sales_staffs' => $sales_staffs,
                    'worry_projects' => $worry_projects,
                    'user_id' => $user_id,
                    'departmentId' => $departmentId,
                    'now' => $now,
                    'tally' => $tally,
                    'month_tally' => $month_tally,
                    'indelay_count' => $indelay_count,
                    'outdelay_count' => $outdelay_count,
                    'tally_start' => $tally_start,
                    'tally_end' => $tally_end,
                    'month_tally_start' => $month_tally_start,
                    'month_tally_end' => $month_tally_end,
                    'csv_upload' => $csv_upload,
                    'total_target_count' => $total_target_count,
                    'total_target_amount' => $total_target_amount,
                    'targets'            => $targets,
                    'allTotalTargetCount' => $allTotalTargetCount,
                    'allTotalTargetAmount' => $allTotalTargetAmount,
                    'allTargets'            => $allTargets,
                    'total_estimate_amount' => $total_estimate_amount,
                ]);
    }

    public function saveWorry(Request $request)
    {
        $request->validate([
            'project_id' => 'required|integer|exists:projects,id',
            'user_id' => 'required|integer|exists:users,id',
            'note' => 'nullable|string|max:255',
            'is_active' => 'required|boolean',
        ]);

        $worryProject = WorryProject::updateOrCreate(
            [
                'project_id' => $request->project_id,
                'user_id' => $request->user_id,
            ],
            [
                'note' => $request->note,
                'is_active' => $request->is_active,
            ],
        );
        return response()->json(['success' => true, 'message' => 'データが保存されました', 'data' => $worryProject]);
    }

    public function export($id)
    {
        $project = Project::with('project_staffs.user')->findOrFail($id);
        return Excel::download(new ProjectRowExport($id),'project_' . $project->id . '.xlsx');
    }

    public function updateGoal(Request $request)
    {
            Log::debug('--- updateGoal 受信データ ---', [
        'all' => $request->all(),
    ]);
        $request->validate([
            'target_date'   => 'required|string',
            'user_id'       => 'required|exists:users,id',
            'target_type'   => 'required|integer',
            'target_count'  => 'required|integer|min:0',
            'target_amount' => 'required|numeric|min:0',
        ]);
        $rawDate = $request->target_date; // 例: 2025年12月

        $targetDate = Carbon::createFromFormat(
            '!Y年m月',// 先頭の ! は他の情報をリセットするため。これをしないと、日付部分が現在の日付になる可能性があります。
            $rawDate
        )->startOfMonth()->toDateString(); // 2025-12-01

        Log::debug('updateOrCreate結果', [
            'rawDate' => $rawDate,
        'target_date' => $targetDate,
    ]);

        try {
    $model = ProjectTarget::updateOrCreate(
        [
            'user_id'     => $request->user_id,
            'target_type' => 2,
            'target_date' => $targetDate,
        ],
        [
            'target_count'  => $request->target_count,
            'target_amount' => $request->target_amount,
        ]
    );

    Log::debug('updateOrCreate結果', [
        'id' => $model->id,
        'wasRecentlyCreated' => $model->wasRecentlyCreated,
        'target_date' => $model->target_date,
    ]);
} catch (\Throwable $e) {
    Log::error('updateOrCreate失敗', [
        'message' => $e->getMessage(),
    ]);
}


        ProjectTarget::updateOrCreate(
            [
                'user_id'     =>  $request->user_id,
                'target_type' => 2, // 個人
                'target_date' => $targetDate,
            ],
            [
                'target_count'  => $request->target_count,
                'target_amount' => $request->target_amount,
            ]
        );


        return back()->with('success', '目標を更新しました');
    }

    public function updateOverallGoal(Request $request)
    {
        // dd($request);
        $request->validate([
            'overall_target_month' => 'required|string',
            'overall_target_count'          => 'required|numeric',
            'overall_target_amount'         => 'required|numeric',
            'select_user'                   => 'required|array',
            'targets'                 => 'required|array',
            'targets.*.project_count' => 'required|numeric',
            'targets.*.amount'        => 'required|numeric',
        ]);

        $targetDate = Carbon::createFromFormat('!Y年m月', $request->overall_target_month)
                            ->startOfMonth()
                            ->toDateString();

        $selectedUserIds = $request->select_user;
        $loninUserId = auth()->id();

        ProjectTarget::updateOrCreate(
            [
                'target_type' => 0,          // ← 全体合計
                'target_date' => $targetDate,
            ],
            [
                'user_id'       => $loninUserId,      
                'target_count'  => $request->overall_target_count,
                'target_amount' => $request->overall_target_amount,
            ]
        );


        foreach ($selectedUserIds as $userId) {
            $target = $request->targets[$userId];

            ProjectTarget::updateOrCreate(
                [
                    'user_id'     => $userId,
                    'target_type' => 1,
                    'target_date' => $targetDate,
                ],
                [
                    'target_count'  => $target['project_count'],
                    'target_amount' => $target['amount'],
                ]
            );
        }

        return back()->with('success', 'チーム目標を更新しました');
    }


    
    public function get(Request $request)
    {
        $request->validate([
            'user_id'     => 'required|integer',
            'target_date' => 'required|date',
            'target_type' => 'required|integer',
        ]);

        $target = ProjectTarget::where('user_id', $request->user_id)
            ->where('target_type', $request->target_type)
            ->where('target_date', $request->target_date)
            ->first();
        
        $summary = ProjectTarget::where('target_type', $request->target_type)
            ->where('target_date', $request->target_date)
            ->selectRaw('
                SUM(target_count)  as total_count,
                SUM(target_amount) as total_amount
            ')
            ->first();

        return response()->json([
            'target_count'  => $target?->target_count ?? 0,
            'target_amount' => $target?->target_amount ?? 0,
            'total_count'  => (int) ($summary->total_count ?? 0),
            'total_amount' => (int) ($summary->total_amount ?? 0),
        ]);
    }

    public function getOverallTarget(Request $request)
    {
        $month = $request->month; // yyyy-mm-01 想定

        if (!$month) {
            return response()->json(null);
        }

        $targetDate = Carbon::createFromFormat('Y-m-d', $month)
            ->startOfMonth()
            ->toDateString();

        $overall = ProjectTarget::where('target_type', 0)
            ->where('target_date', $targetDate)
            ->first();

        $userIds = ProjectTarget::where('target_type', 1)
            ->where('target_date', $targetDate)
            ->pluck('user_id')
            ->unique()
            ->values();

        return response()->json([
            'target_count'  => $overall?->target_count,
            'target_amount' => $overall?->target_amount,
            'user_ids'      => $userIds, // ★ 追加
        ]);
    }

}
