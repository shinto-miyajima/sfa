@php
    /** @var \App\Models\User $login_user */
    /** @var int $login_userId */
    use Carbon\Carbon;
    use Carbon\CarbonPeriod;
@endphp
@extends('layouts.base')

@section('title', 'ホーム')

@section('content')
@include('modals.daily_approval_modal')
@include('modals.overtime_modal')
@include('modals.leave_modal')
@include('modals.overtime_approval_modal')
@include('modals.leave_approval_modal')

@php
    $daily_state = $new_daily->where('user_id', $login_user->id)
        ->where('work_date', date('Y-m-d'))
        ->isEmpty();

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /* 基準日（今日の日付） */
    $public_day = date('Y年m月d日') . "(" . $week[date('w')] . ")";

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /* 勤務実績日の取得 */
    $today = date('Y-m-d');
    $month = date('n');
    $year = date('Y');

    if ($today >= date('Y-m-d', strtotime("$year-$month-16")) && $today <= date('Y-m-d', strtotime("$year-$month-31"))) {
        $standard_start = date('Y-m-d', strtotime("$year-$month-16"));
        $standard_end = date('Y-m-d', strtotime("$year-$month-15 +1 month"));
    } else {
        $standard_start = date('Y-m-d', strtotime("$year-$month-16 -1 month"));
        $standard_end = date('Y-m-d', strtotime("$year-$month-15"));
    }

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /* 勤務実績日数のカウント（土日除く） */
    $period_start = new DateTime($standard_start);
    $period_end = new DateTime($standard_end);
    $interval = new DateInterval('P1D');
    $period = new DatePeriod($period_start, $interval, $period_end->modify('+1 day'));

    $business_day = 0;

    foreach ($period as $date) {
        $dayOfWeek = $date->format('N'); // 曜日を取得（1:月曜, 7:日曜）

        if ($dayOfWeek < 6) { // 月曜(1)〜金曜(5) のみカウント
            $business_day++;
        }
    }

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /* 祝日数カウント（土日が祝日の場合その祝日はカウントしない）*/

    $companyHolidays = DB::table('holidays')
    ->whereNull('deleted_at')
    ->where(function ($q) use ($standard_start, $standard_end) {
        $q->whereBetween('start_date', [$standard_start, $standard_end])
          ->orWhereBetween('end_date', [$standard_start, $standard_end])
          ->orWhere(function ($q2) use ($standard_start, $standard_end) {
              $q2->where('start_date', '<=', $standard_start)
                 ->where('end_date', '>=', $standard_end);
          });
    })
    ->get();

    $companyHolidayDates = [];

    foreach ($companyHolidays as $holiday) {
        $start = Carbon::parse($holiday->start_date);
        $end   = Carbon::parse($holiday->end_date);

        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $companyHolidayDates[] = $date->format('Y-m-d');
        }
    }


    $workDayCount = 0;

    $start = Carbon::parse($standard_start);
    $end   = Carbon::parse($standard_end);

    for ($date = $start->copy(); $date->lte($end); $date->addDay()) {

        $ymd = $date->format('Y-m-d');
        $dayOfWeek = $date->dayOfWeekIso; // 1(月)〜7(日)

        // 土日なら除外
        if ($dayOfWeek >= 6) {
            continue;
        }

        // 国民の祝日（平日のみカウント対象）
        if (in_array($ymd, $nationalHolidayDates, true)) {
            continue;
        }

        // 会社指定休日
        if (in_array($ymd, $companyHolidayDates, true)) {
            continue;
        }

        // 勤務日
        $workDayCount++;
    }


/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /* 勤務実績日数 =（ 実績期間 －（土日＋祝日））× ユーザー所定勤務時間 */
    $track_record = $workDayCount * (float) $login_user->working_hour;

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /* 勤務時間の計算 */
    $now = Carbon::today()->endOfDay();
    $carbon_standard_start = Carbon::parse($standard_start)->startOfDay();;
    $carbon_standard_end = Carbon::parse($standard_end)->endOfDay();

    //有給休暇（leave_type_id が 1,2,3）特別休暇（leave_type_id が 5）の場合
    $leave_days = collect();
    $leave_requests->each(function ($value) use (&$leave_days, $carbon_standard_start, $now) {
        if (!in_array($value->leave_type_id, [1, 2, 3, 5]) || !is_null($value->deleted_at)) {
            return;
        }

        $leave_start = Carbon::parse($value->leave_start_at)->startOfDay();
        $leave_end = Carbon::parse($value->leave_end_at)->endOfDay();

        $start = $leave_start->greaterThan($carbon_standard_start) ? $leave_start : $carbon_standard_start;
        $end = $leave_end->lessThan($now) ? $leave_end : $now;

        $period = CarbonPeriod::create($start, $end);
        foreach ($period as $date) {
            $leave_days->push($date->toDateString());
        }
    });
    $leave_day_count = $leave_days->unique()->count();
    $leave_time = $leave_day_count * (float)$login_user->working_hour;

    //TODO:計算が違う↓↓↓↓↓↓↓↓↓↓↓↓
    //勤務時間（時分）に変換
    $working_total = $working->whereBetween('work_date', [$standard_start, $standard_end])->sum('working_time');

    $working_total += $leave_time * 60;
    
    //時間有給休暇（leave_type_id が 4）の場合
    $hourly_leave_minutes = $leave_requests
    ->filter(function ($value) use ($carbon_standard_start, $carbon_standard_end) {
        if ($value->leave_type_id != 4 || !is_null($value->deleted_at)) {
            return false;
        }

        $leaveStart = Carbon::parse($value->leave_start_at);
        $leaveEnd   = Carbon::parse($value->leave_end_at);

        // 集計期間と重なっているか
        return $leaveStart <= $carbon_standard_end && $leaveEnd >= $carbon_standard_start;
    })
    ->sum(function ($value) use ($carbon_standard_start, $carbon_standard_end) {

        $leaveStart = Carbon::parse($value->leave_start_at);
        $leaveEnd   = Carbon::parse($value->leave_end_at);

        // 期間内に切り出す
        $start = $leaveStart->greaterThan($carbon_standard_start) ? $leaveStart : $carbon_standard_start;
        $end   = $leaveEnd->lessThan($carbon_standard_end) ? $leaveEnd : $carbon_standard_end;

        return $start->diffInMinutes($end);
    });

    $working_total += $hourly_leave_minutes;
    // dd($hourly_leave_minutes);
    //最終的な勤務時間
    $working_hours = floor($working_total / 60);
    $working_minutes = $working_total % 60;


/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /* バッジ：カウント */
    $new_daily_count = $new_daily->count();
    $req_count = $req->count();
@endphp

@if (session('open_modal_overtime'))
    <script>
        //リダイレクト時に確実にモーダルを開く
        document.addEventListener('DOMContentLoaded', function () {
            const button = document.getElementById('btn_overtimeModal');
            if (button) {
                button.click();
            }
        });
    </script>
@endif

@if (session('open_modal'))
    <script>
        //リダイレクト時に確実にモーダルを開く
        document.addEventListener('DOMContentLoaded', function () {
            const button = document.getElementById('btn_leaveModal');
            if (button) {
                button.click();
            }
        });

        //モーダルを開いた後に、1日休暇と時間休暇のボタンの切り替えを自動で行う
        document.addEventListener('DOMContentLoaded', function () {
            const leaveType = document.getElementById('leave_types')?.value;
            if (leaveType === '1') {
                document.getElementById('day_request')?.click();
            } else if (leaveType === '0') {
                document.getElementById('hour_request')?.click();
            }
        });
    </script>
@endif

<!-- DB登録結果 -->
<div class="toast-container position-fixed top-0 end-0">
    @if (session('success'))
        <div id="liveToast" class="toast text-bg-success show">
            <div class="toast-body d-flex justify-content-between align-items-center">
                <span>{{ session('success') }}</span>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    @elseif (session('error'))
        <div id="liveToast" class="toast text-bg-danger show">
            <div class="toast-body d-flex justify-content-between align-items-center">
                <span>{!! session('error') !!}</span>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
            <div class="toast-progress">
                <div class="toast-progress-bar"></div>
            </div>
        </div>
    @endif
</div>

<div class="row my-3">
    <div class="col-12 col-md-3">
        <div class="card mb-3 shadow">
            <div class="card-body flex-column text-center pt-4 pb-4">
                <p class="fw-bold card-title mb-1 ">{{ $public_day }}</p>
                <p>日報状況：{{ $today_daily->state_name ?? '未提出' }}</p>
                <div>
                    @if($today_daily == null)
                        <a href="{{ route('daily.create') }}" class="btn btn-primary fw-bold"><i class="bi bi-plus-lg"></i>日報作成</a>
                    @elseif($today_daily->state == 0)
                        <a href="{{ route('daily.edit', $today_daily->id) }}" class="btn btn-primary fw-bold">下書き再開</a>
                    @else
                        <a href="{{ route('daily.edit', $today_daily->id) }}" class="btn btn-primary fw-bold">日報を編集</a>
                    @endif
                </div>
            </div>
        </div>

        <div class="card mb-3 shadow">
            <div class="card-body flex-column text-center pt-3 pb-1">
            <p class="card-title fw-bold">{{ date('n月j日', strtotime($standard_start)) }}〜{{ date('n月j日', strtotime($standard_end)) }}の勤務実績</p>
            </div>
            <ul class="list-group list-group-flush">
                <li class="list-group-item bg-white fw-bold mx-4 px-4 border-top">
                    勤務時間
                    <p class="text-end fs-5 fw-bold">{{ $working_hours }}時間{{ $working_minutes }}分&nbsp;/&nbsp;{{ $track_record }}時間</p>
                </li>
                <li class="list-group-item bg-white fw-bold mx-4 px-4 border-bottom">
                    @php
                        $overtime_total = $working->whereBetween('work_date', [$standard_start, $standard_end])->sum('overtime_total');
                        $overtime_hours = floor($overtime_total / 60);
                        $overtime_minutes = $overtime_total % 60;
                    @endphp
                    残業時間
                    <p class="text-end fs-5 fw-bold">{{ $overtime_hours }}時間{{ $overtime_minutes }}分</p>
                </li>
            </ul>
            <div class="card-body text-end">
                <button class="btn btn-primary fw-bold" id="btn_overtimeModal" data-bs-toggle="modal" data-bs-target="#overtimeModal"><i class="bi bi-plus-lg"></i>残業申請</button>
            </div>
        </div>

        <div class="card mb-3 shadow">
            <div class="card-body text-center pt-3 pb-1">
                <h5 class="card-title text-start fw-bold">休暇取得予定</h5>

                <span class="badge text-bg-warning px-2">※年5日は必ず一日有給を<br class="br_control">取得してください</span>
            </div>
            <div class="overflow-y-scroll">
                <ul class="list-group list-group-flush">
                @foreach ($leave_get as $val)
                    <li class="list-group-item">
                    @php
                        $type = $val->leave_type ?? $val;

                        // 特別有給休暇（id=5）を最優先で設定

                        if ($type->is_day == 0 && $type->is_paid == 0) {
                            $badgeClass = 'hourly_unpaid_color'; // 時間無給
                        } elseif ($type->is_day == 1 && $type->is_paid == 0) {
                            if ($type->id == 5) {
                                $badgeClass = 'bg-secondary';
                            }else{
                                $badgeClass = 'day_unpaid_color'; // 一日無給
                            }
                        } elseif ($type->is_day == 0 && $type->is_paid == 1) {
                            $badgeClass = 'hourly_leave_color'; // 時間有給
                        } else {
                            $badgeClass = 'day_leave_color'; // デフォルト：一日有給
                        }
                    @endphp
                        <span class="text-white {{ $badgeClass }} py-1 px-2 rounded-1">{{ $type->type }}</span>
                        @if ($type->is_day == 1)
                            @php
                                $start = strtotime($val->leave_start_at);
                                $end = strtotime($val->leave_end_at);
                            @endphp

                            @if (date('Y-m-d', $start) === date('Y-m-d', $end))
                                @php $weekDay = date('w', $start); @endphp
                                &nbsp;{{ date('m月d日', $start) }}({{ $week[$weekDay] }})
                            @else
                                @php
                                    $startWeek = date('w', $start);
                                    $endWeek = date('w', $end);
                                @endphp
                                &nbsp;{{ date('m月d日', $start) }}({{ $week[$startWeek] }})～{{ date('m月d日', $end) }}({{ $week[$endWeek] }})
                            @endif
                        @else
                            @php
                                $weekDay = date('w', strtotime($val->leave_start_at));
                            @endphp
                            &nbsp;{{ date('m月d日', strtotime($val->leave_start_at)) }}({{ $week[$weekDay] }})
                            {{ date('H:i', strtotime($val->leave_start_at)) }}～{{ date('H:i', strtotime($val->leave_end_at)) }}
                        @endif
                    </li>
                @endforeach



                </ul>
            </div>
            <div class="card-body text-end">
                <button class="btn btn-primary fw-bold" id="btn_leaveModal" data-bs-toggle="modal" data-bs-target="#leaveModal"><i class="bi bi-plus-lg"></i>休暇申請</button>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-9">
        <div class="card shadow h-auto p-0">
            <nav class="rounded-top bg-secondary-subtle w-100">
                <div class="nav nav-underline gap-0">

                    @php
                        // 初期表示は tab-1、POST 後は session の値
                        $activeTab = session('active_tab', 'tab-1');
                    @endphp

                    <button
                        class="nav-link main_nav rounded-top-1 fw-bold w-15 text-secondary
                            {{ $activeTab === 'tab-1' ? 'active' : '' }}"
                        data-bs-toggle="tab"
                        data-bs-target="#tab-1"
                        role="tab"
                        aria-selected="{{ $activeTab === 'tab-1' ? 'true' : 'false' }}"
                    >
                        担当案件
                    </button>

                    @if ($auth_type_user->contains(fn($daily_tab) => ($daily_tab->auth_type_id == 5 || $daily_tab->auth_type_id == 6) && $daily_tab->user_id == $login_userId))
                        <button
                            class="nav-link main_nav rounded-top-1 fw-bold w-15 text-secondary
                                {{ $activeTab === 'tab-2' ? 'active' : '' }}"
                            data-bs-toggle="tab"
                            data-bs-target="#tab-2"
                            role="tab"
                        >
                            新着日報
                            @if ($new_daily_count > 0)
                                <span class="badge bg-danger rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 2em; height: 2em; padding: 0;">{{ $new_daily_count > 99 ? '99+' : $new_daily_count }}</span>
                            @endif
                        </button>
                    @endif

                    @if ($login_user->auth_project == 1)
                        <button
                            class="nav-link main_nav rounded-top-1 fw-bold w-15 text-secondary
                                {{ $activeTab === 'tab-3' ? 'active' : '' }}"
                            data-bs-toggle="tab"
                            data-bs-target="#tab-3"
                            role="tab"
                        >
                            新着案件
                        </button>
                    @endif

                    @if ($auth_type_user->contains(fn($item) => in_array($item->auth_type_id, [1,2,3,4]) && $item->user_id == $login_userId))
                        <button
                            class="nav-link main_nav rounded-top-1 fw-bold w-15 text-secondary
                                {{ $activeTab === 'tab-4' ? 'active' : '' }}"
                            data-bs-toggle="tab"
                            data-bs-target="#tab-4"
                            role="tab"
                        >
                            申請リスト
                            @if ($req_count > 0)
                                <span class="badge bg-danger rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 2em; height: 2em; padding: 0;">{{ $req_count > 99 ? '99+' : $req_count }}</span>
                            @endif
                        </button>

                        <button
                            class="nav-link main_nav rounded-top-1 fw-bold w-15 text-secondary
                                {{ $activeTab === 'tab-5' ? 'active' : '' }}"
                            data-bs-toggle="tab"
                            data-bs-target="#tab-5"
                            role="tab"
                        >
                            承認済みリスト
                        </button>
                    @endif
                </div>
            </nav>

            <!-- 担当案件 -->
            <div class="tab-content">
                <div class="tab-pane fade {{ $activeTab === 'tab-1' ? 'show active' : '' }}" id="tab-1">
                    <div class="card-body">
                        <div class="table-responsive">
                            @if(count($user_project) > 0)
                                <table class="table text-center table-sm table-bordered text-nowrap">
                                    <thead class="table-light lh-lg">
                                        <tr>
                                            <th style="width: 15%;">顧客名</th>
                                            <th style="width: 30%;">案件名</th>
                                            <th style="width: 10%;">営業担当</th>
                                            <th style="width: 5%;">受注日</th>
                                            <th style="width: 10%;">見積金額</th>
                                            <th style="width: 5%;">進行状況</th>
                                            <th style="width: 10%;">納期</th>
                                            <th style="width: 5%;">累計時間</th>
                                            <th style="width: 5%;">詳細</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($user_project as $val)
                                            <tr>
                                                <td title="{{ $val->customer_name }}" class="pe-auto"><span class="pe-none">{{ $val->customer_name }}</span></td>
                                                <td title="{{ $val->project_name }}"  class="text-start pe-auto"><span class="pe-none">{{ $val->project_name }}</span></td>
                                                <td>
                                                    @php
                                                        $sales_manager = $sales_managers->firstWhere('project_id', $val->project_id);
                                                    @endphp
                                                    @if ($sales_manager)
                                                        {{ $sales_manager->last_name }} {{ $sales_manager->first_name }}
                                                    @else
                                                        不明
                                                    @endif
                                                </td>
                                                <td>{{ $val->order_date }}</td>
                                                <td>{{ number_format($val->estimate_money) }}</td>
                                                <td>
                                                    @if ($val->state == 0)
                                                        開始前
                                                    @elseif ($val->state == 1)
                                                        進行中
                                                    @elseif ($val->state == 2)
                                                        停滞中
                                                    @elseif ($val->state == 3)
                                                        完了
                                                    @endif
                                                </td>
                                                <td>{{ $val->scheduled_delivery }}</td>
                                                @php
                                                    $work = $work_project->firstWhere(fn($w) =>
                                                        $w->project_id == $val->project_id && $w->user_id == $login_userId);
                                                    $work_total = $work?->total_work_total ?? 0;
                                                    $hours = floor($work_total / 60);
                                                    $minutes = $work_total % 60;
                                                @endphp
                                                @if ($work_total)
                                                    <td>
                                                        @if ($hours > 0)
                                                            {{ $hours }}時間
                                                        @endif
                                                        @if ($minutes > 0)
                                                            {{ $minutes }}分
                                                        @endif
                                                    </td>
                                                @else
                                                    <td>0</td>
                                                @endif
                                                <td><a href="{{ route('order.project_edit',[$val->project_id]) }}" target="_blank"><i class="bi bi-box-arrow-up-right"></i></a></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <div class="text-center fw-bold my-5">表示するデータがありません</div>
                            @endif
                        </div>
                    </div>
                    <div class="text-end">
                        <a href="{{ route('order.project_list') }}">
                            <button class="btn btn-primary me-3 mb-3">案件一覧へ&nbsp;&nbsp;<i class="bi bi-chevron-right"></i></button>
                        </a>
                    </div>
                </div>

                <!-- 新着日報 -->
                <div class="tab-pane fade {{ $activeTab === 'tab-2' ? 'show active' : '' }}" id="tab-2">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table text-center table-sm table-bordered text-nowrap table-hover">
                                @if(count($new_daily) > 0)
                                    <thead class="table-light lh-lg">
                                        <tr>
                                            <th style="width: 12%;">承認</th>
                                            <th style="width: 12%;">日にち</th>
                                            <th style="width: 12%;">名前</th>
                                            <th style="width: 12%;">提出状況</th>
                                            <th style="width: 8%;">出勤</th>
                                            <th style="width: 8%;">退勤</th>
                                            <th style="width: 12%;">勤務時間</th>
                                            <th style="width: 12%;">残業時間</th>
                                            <th style="width: 8%;">コメント</th>
                                        </tr>
                                    </thead>
                                    <tbody class="daily_body" data-modal-url="{{ route('daily.modal') }}">
                                        @foreach ($new_daily as $daily)
                                            <tr class="align-middle daily-row" data-href="{{ route('daily.detail', $daily->id) }}" style="cursor: pointer;">
                                                <td class="daily_state" data-daily-id="{{ $daily->id }}">
                                                    @if($login_user->daily_auth == 'labor')
                                                        @if($daily->timecard->approval_labor_at == null && $login_user->id != $daily->user->id)
                                                            <button class="daily-approval-btn px-3 fw-bold approval_modal" data-bs-toggle="modal" data-bs-target="#approvalModal" data-daily-id="{{ $daily->id }}">
                                                                確認
                                                            </button>
                                                        @else
                                                            @include('pages.daily.list_status')
                                                        @endif
                                                    @elseif($login_user->daily_auth == 'manager')
                                                        @if($daily->timecard->approval_manager_at == null && $daily->user->department == $login_user->department && $login_user->id != $daily->user->id)
                                                            <button class="daily-approval-btn px-3 fw-bold approval_modal" data-bs-toggle="modal" data-bs-target="#approvalModal" data-daily-id="{{ $daily->id }}">
                                                                確認
                                                            </button>
                                                        @else
                                                            @include('pages.daily.list_status')
                                                        @endif
                                                    @else
                                                        @include('pages.daily.list_status')
                                                    @endif
                                                </td>
                                                <td>{{ $daily->timecard->work_date }}</td>
                                                <td>{{ $daily->user->full_name }}</td>
                                                <td>
                                                    @if ($daily->state == 1)
                                                        新規提出
                                                    @elseif ($daily->state == 3)
                                                        修正(承認待ち)
                                                    @endif
                                                </td>
                                                <td>{{ Carbon::parse($daily->timecard->start_at)->format('H:i') }}</td>
                                                <td>{{ Carbon::parse($daily->timecard->end_at)->format('H:i') }}</td>
                                                <td>
                                                    @php
                                                        $hours = floor($daily->timecard->working_time / 60);
                                                        $minutes = $daily->timecard->working_time % 60;
                                                    @endphp
                                                    {{ $hours }}時間{{ $minutes }}分
                                                </td>
                                                <td>
                                                    @if(!is_null($daily->timecard->overtime_total) && $daily->timecard->overtime_total > 0)
                                                        @php
                                                            $hours = floor($daily->timecard->overtime_total / 60);
                                                            $minutes = $daily->timecard->overtime_total % 60;
                                                        @endphp
                                                        {{ $hours }}時間{{ $minutes }}分                                                        
                                                    @endif
                                                </td>
                                                <td>
                                                    @php
                                                        $relatedUnreadComments = $daily->unread_comment->filter(function ($comment) use ($login_user) {
                                                            return $comment->user_id === $login_user->id || $comment->reply_to_user === $login_user->id;
                                                        });

                                                        $relatedUnreadReplies = $daily->unread_reply->filter(function ($reply) use ($login_user) {
                                                            return $reply->user_id === $login_user->id || $reply->reply_to_user === $login_user->id;
                                                        });
                                                    @endphp

                                                    @if($relatedUnreadComments->count() > 0 || $relatedUnreadReplies->count() > 0)
                                                        <span class="badge text-bg-danger">new</span>
                                                    @endif
                                                    {{ count($daily->comments) }}件
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                @else
                                    <div class="text-center fw-bold my-5">表示するデータがありません</div>
                                @endif
                            </table>
                        </div>
                    </div>
                    <div class="text-end">
                        <a href="{{ route('daily.list') }}">
                            <button class="btn btn-primary me-3 mb-3">日報一覧へ&nbsp;&nbsp;<i class="bi bi-chevron-right"></i></button>
                        </a>
                    </div>
                </div>
                <script>
                    document.addEventListener('DOMContentLoaded', function () {
                        document.querySelectorAll('.daily-row').forEach(function(row) {
                            row.addEventListener('click', function (e) {
                                // ボタンやリンクがクリックされた場合は、遷移しない
                                if (e.target.closest('button') || e.target.closest('a')) {
                                    return;
                                }

                                const href = this.dataset.href;
                                if (href) {
                                    window.location.href = href;
                                }
                            });
                        });
                    });
                </script>


                <!-- 新着案件 -->
                <div class="tab-pane fade {{ $activeTab === 'tab-3' ? 'show active' : '' }}" id="tab-3">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table text-center table-sm table-bordered text-nowrap">
                                @if(count($new_project) > 0)
                                    <thead class="table-light lh-lg">
                                        <tr>
                                            <th style="width: 15%;">顧客名</th>
                                            <th style="width: 25%;">案件名</th>
                                            <th style="width: 10%;">営業担当</th>
                                            <th style="width: 10%;">受注日</th>
                                            <th style="width: 10%;">受注金額</th>
                                            <th style="width: 10%;">納期</th>
                                            <th style="width: 5%;">詳細</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php
                                            $skip_projects = [];
                                        @endphp

                                        @foreach ($new_project as $val)
                                            @if (!in_array($val->project_id, $skip_projects))
                                                @php
                                                    $skip_projects[] = $val->project_id;
                                                @endphp
                                                <tr>
                                                    <td title="{{ $val->customer_name }}" class="pe-auto"><span class="pe-none">{{ $val->customer_name }}</span></td>
                                                    <td title="{{ $val->project_name }}" class="text-start pe-auto"><span class="pe-none">{{ $val->project_name }}</span></td>
                                                    <td>
                                                        @php
                                                            $sales_manager = $new_project->firstWhere(fn($u) => $u->project_id == $val->project_id);
                                                        @endphp
                                                        @if ($sales_manager)
                                                            {{ $sales_manager->last_name ??'' }} {{ $sales_manager->first_name ??'' }}
                                                        @else
                                                            不明
                                                        @endif
                                                    </td>

                                                    <td>{{ $val->order_date }}</td>
                                                    <td>{{ number_format($val->estimate_money) }}</td>
                                                    <td>{{ $val->scheduled_delivery }}</td>
                                                    <td><a href="{{ route('order.project_edit',[$val->project_id]) }}" target="_blank"><i class="bi bi-box-arrow-up-right"></i></a></td>
                                                </tr>
                                            @endif
                                        @endforeach
                                    </tbody>
                                    <p class="text-end text-muted mb-1">※システム登録後7日間以内の案件を表示</p>
                                @else
                                    <div class="text-center fw-bold my-5">表示するデータがありません</div>
                                @endif
                            </table>
                        </div>
                    </div>
                    <div class="text-end">
                        <a href="{{ route('order.project_list') }}">
                            <button class="btn btn-primary me-3 mb-3">案件管理へ&nbsp;&nbsp;<i class="bi bi-chevron-right"></i></button>
                        </a>
                    </div>
                </div>

                <!-- 申請リスト -->
                <div class="tab-pane fade {{ $activeTab === 'tab-4' ? 'show active' : '' }}" id="tab-4">
                    <div class="card-body">
                        @if(count($req) > 0)
                            @foreach ($req as $val)
                            <div class="card shadow-sm col-md-10 mt-3 mb-4 mx-auto border border-2">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <!-- 休暇 -->
                                    @if ($val->request_type == 'leave')
                                        @php       
                                            if ($val->request_type === 'leave') {
                                                if ($val->is_day == 0 && $val->is_paid == 0) {
                                                    $badgeClass = 'hourly_unpaid_color'; // 時間無給
                                                } elseif ($val->is_day == 1 && $val->is_paid == 0) {
                                                    if ($val->leave_type_id == 5) {
                                                        $badgeClass = 'bg-secondary'; // 特別無給
                                                    } else {
                                                        $badgeClass = 'day_unpaid_color'; // 一日無給
                                                    }
                                                } elseif ($val->is_day == 0 && $val->is_paid == 1) {
                                                    $badgeClass = 'hourly_leave_color'; // 時間有給 
                                                } else {
                                                    $badgeClass = 'day_leave_color'; // 一日有給
                                                }
                                            } else {
                                                $badgeClass = 'overtime_color'; // 残業申請
                                            }
                                        @endphp

                                        <span class="badge fw-bold px-3 py-2 {{ $badgeClass }}">
                                            休暇申請：{{ $val->type }}
                                        </span>
                                    @endif
                                    <!-- 残業 -->
                                    @if ($val->request_type == 'overtime')
                                        <span class="badge fw-bold px-3 py-2 overtime_color">
                                            残業申請
                                        </span>
                                    @endif
                                    <span class="fw-bold">申請日時：{{ Carbon::parse($val->created_at)->format('Y/m/d H:i') }}</span>
                                </div> 

                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-md-6 text-center mb-3 mb-md-0">
                                            <h5 class="fw-bold">{{ $val->last_name }} {{ $val->first_name }}</h5>
                                            <p class="fw-bold">
                                                @php
                                                    $start = Carbon::parse($val->start_at);
                                                    $end = Carbon::parse($val->end_at);

                                                    $noonStart = $start->copy()->setTime(12, 0, 0);
                                                    $noonEnd = $start->copy()->setTime(13, 0, 0);

                                                    //分単位の差を取得
                                                    $diffInMinutes = $start->diffInMinutes($end);

                                                    if ($start->lt($noonEnd) && $end->gt($noonStart)) {
                                                        $diffInMinutes -= 60;
                                                    }

                                                    // マイナスにならないよう補正
                                                    $diffInMinutes = max($diffInMinutes, 0);
                                                    // 時間と分を計算
                                                    $hour = intdiv($diffInMinutes, 60);
                                                    $minute = $diffInMinutes % 60;
                                                @endphp
                                                @if (($val->is_day == 0 && $val->is_paid == 1) ||($val->is_day == 0 && $val->is_paid == 0) || $val->request_type == "overtime")
                                                    {{ date('Y年n月j日', strtotime($val->start_at)) }}({{ ['日', '月', '火', '水', '木', '金', '土'][date('w', strtotime($val->start_at))] }})<br>
                                                    {{ date('H:i', strtotime($val->start_at)) }}～{{ date('H:i', strtotime($val->end_at)) }}
                                                    ({{ $hour }}時間{{ $minute }}分)
                                                @elseif ($val->request_type == 'leave' && Carbon::parse($val->start_at)->toDateString() === Carbon::parse($val->end_at)->toDateString())
                                                    {{ date('Y年n月j日', strtotime($val->start_at)) }}({{ ['日', '月', '火', '水', '木', '金', '土'][date('w', strtotime($val->start_at))] }})
                                                @elseif ($val->request_type == 'leave' && Carbon::parse($val->start_at)->toDateString() != Carbon::parse($val->end_at)->toDateString())
                                                    {{ date('Y年n月j日', strtotime($val->start_at)) }}({{ ['日', '月', '火', '水', '木', '金', '土'][date('w', strtotime($val->start_at))] }})～
                                                    {{ date('Y年n月j日', strtotime($val->end_at)) }}({{ ['日', '月', '火', '水', '木', '金', '土'][date('w', strtotime($val->end_at))] }})
                                                @endif
                                            </p>
                                            <p class="fw-bold">{{ $val->note }}</p>
                                        </div>
                                        <div class="col-md-5">
                                            <div class="d-flex flex-column">
                                                @if (empty($val->confirmed1_by))
                                                        @php
                                                            $modalTarget = $val->request_type == 'leave' ? 'leaveApprovalModal' : 'overtimeApprovalModal';
                                                        @endphp
                                                    @if ($val->request_type == 'leave' || $val->request_type == 'overtime')
                                                        
                                                        <!-- 休暇承認で休暇承認１のidをもつユーザー -->
                                                        @if ($val->request_type == 'leave' && $auth_type_user->contains('auth_type_id', 1) && $val->user_id !== $login_user->id)
                                                            <button class="btn btn-outline-primary mb-2" data-bs-toggle="modal" data-bs-target="#{{ $modalTarget }}"
                                                                data-last-name="{{ $val->last_name }}"
                                                                data-first-name="{{ $val->first_name }}"
                                                                data-department="{{ $val->department }}"
                                                                data-type="{{ $val->type }}"
                                                                data-start-at="{{ $val->start_at }}"
                                                                data-end-at="{{ $val->end_at }}"
                                                                data-note="{{ $val->note }}"
                                                                data-id="{{ $val->id }}"
                                                                data-confirmed="{{ $login_user->id }}"
                                                                data-auth-type-id="1">
                                                                承認者1：未承認
                                                            </button>
                                                        <!-- 休暇承認で休暇承認１のidをもたないユーザー -->
                                                        @elseif ($val->request_type == 'leave' && !$auth_type_user->contains('auth_type_id', 1))
                                                            <button class="btn btn-secondary mb-2 disabled">
                                                                @if ($val->confirmed1_by != "")
                                                                    {{ $val->confirmed1_name ?? '不明のユーザー' }} ： 承認済み<br>  
                                                                    {{ Carbon::parse($val->confirmed1_at)->format('Y/m/d H:i') }}
                                                                @else
                                                                    承認者1：未承認
                                                                @endif
                                                            </button>
                                                        <!-- 残業承認で残業承認３のidをもつユーザー -->
                                                        @elseif ($val->request_type == 'overtime' && $auth_type_user->contains('auth_type_id', 3)&& $val->user_id !== $login_user->id)
                                                            <button class="btn btn-outline-primary mb-2" data-bs-toggle="modal" data-bs-target="#{{ $modalTarget }}"
                                                                data-last-name="{{ $val->last_name }}"
                                                                data-first-name="{{ $val->first_name }}"
                                                                data-department="{{ $val->department }}"
                                                                data-type="{{ $val->type }}"
                                                                data-start-at="{{ $val->start_at }}"
                                                                data-end-at="{{ $val->end_at }}"
                                                                data-note="{{ $val->note }}"
                                                                data-id="{{ $val->id }}"
                                                                data-confirmed="{{ $login_user->id }}"
                                                                data-auth-type-id="1">
                                                                承認者1：未承認
                                                            </button>
                                                        <!-- 残業承認で残業承認３のidをもたないユーザー -->
                                                        @elseif ($val->request_type == 'overtime' && !$auth_type_user->contains('auth_type_id', 3))
                                                            <button class="btn btn-secondary mb-2 disabled">
                                                                @if ($val->confirmed1_by != "")
                                                                    {{ $val->confirmed1_name ?? '不明のユーザー' }} ： 承認済み<br>  
                                                                    {{ Carbon::parse($val->confirmed1_at)->format('Y/m/d H:i') }}
                                                                @else
                                                                    承認者1：未承認
                                                                @endif
                                                            </button>
                                                        @else
                                                            <button class="btn btn-secondary mb-2 disabled">
                                                                @if ($val->confirmed1_by != "")
                                                                    {{ $val->confirmed1_name ?? '不明のユーザー' }} ： 承認済み<br>  
                                                                    {{ Carbon::parse($val->confirmed1_at)->format('Y/m/d H:i') }}
                                                                @else
                                                                    承認者1：未承認
                                                                @endif
                                                            </button>
                                                        @endif
                                                    @endif
                                                @else
                                                    {{-- ここは confirmed1_by が空でない（承認済み）の場合 --}}
                                                    
                                                    @if ($val->confirmed1_by == $login_user->id)
                                                        {{-- 承認した本人なので、承認取消ボタンを表示 --}}
                                                        <button class="btn btn-secondary mb-2"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#approvalCancelModal"
                                                            data-id="{{ $val->id }}"
                                                            data-cancel="1"   {{-- 承認取消フラグ --}}
                                                            data-request-type="{{ $val->request_type == 'leave' ? 1 : ($val->request_type == 'overtime' ? 2 : 3) }}"
                                                            data-auth-type-id="1">
                                                            {{-- ★承認者名 + 承認日時を表示 --}}
                                                            {{ $val->confirmed1_name }} ： 承認済み<br>  
                                                            {{ Carbon::parse($val->confirmed1_at)->format('Y/m/d H:i') }}
                                                        </button>
                                                    @else
                                                        {{-- 本人でないので今まで通りの表示 --}}
                                                        <button class="btn btn-secondary mb-2 disabled">
                                                            {{ $val->confirmed1_name }} ： 承認済み<br>  
                                                            {{ Carbon::parse($val->confirmed1_at)->format('Y/m/d H:i') }}
                                                        </button>
                                                    @endif
                                                @endif
                                                @if (empty($val->confirmed2_by))
                                                    @if ($val->request_type == 'leave' || $val->request_type == 'overtime')
                                                        @php
                                                            $modalTarget = $val->request_type == 'leave' ? 'leaveApprovalModal' : 'overtimeApprovalModal';
                                                        @endphp

                                                        <!-- 休暇承認で休暇承認２のidをもつユーザー -->
                                                        @if ($val->request_type == 'leave' && $auth_type_user->contains('auth_type_id', 2) && $val->user_id !== $login_user->id)
                                                            <button class="btn btn-outline-primary mb-2" data-bs-toggle="modal" data-bs-target="#{{ $modalTarget }}"
                                                                data-last-name="{{ $val->last_name }}"
                                                                data-first-name="{{ $val->first_name }}"
                                                                data-department="{{ $val->department }}"
                                                                data-type="{{ $val->type }}"
                                                                data-start-at="{{ $val->start_at }}"
                                                                data-end-at="{{ $val->end_at }}"
                                                                data-note="{{ $val->note }}"
                                                                data-id="{{ $val->id }}"
                                                                data-confirmed="{{ $login_user->id }}"
                                                                data-auth-type-id="2">
                                                                承認者2：未承認
                                                            </button>
                                                        <!-- 休暇承認で休暇承認２のidをもたないユーザー -->
                                                        @elseif ($val->request_type == 'leave' && !$auth_type_user->contains('auth_type_id', 2))
                                                            <button class="btn btn-secondary mb-2 disabled">
                                                                @if ($val->confirmed2_by != "")
                                                                    {{ $val->confirmed2_name ?? '不明のユーザー' }} ： 承認済み<br>  
                                                                    {{ Carbon::parse($val->confirmed2_at)->format('Y/m/d H:i') }}
                                                                @else
                                                                    承認者2：未承認
                                                                @endif
                                                            </button>
                                                        <!-- 残業承認で残業承認４のidをもつユーザー -->
                                                        @elseif ($val->request_type == 'overtime' && $auth_type_user->contains('auth_type_id', 4) && $val->user_id !== $login_user->id)
                                                            <button class="btn btn-outline-primary mb-2" data-bs-toggle="modal" data-bs-target="#{{ $modalTarget }}"
                                                                data-last-name="{{ $val->last_name }}"
                                                                data-first-name="{{ $val->first_name }}"
                                                                data-department="{{ $val->department }}"
                                                                data-type="{{ $val->type }}"
                                                                data-start-at="{{ $val->start_at }}"
                                                                data-end-at="{{ $val->end_at }}"
                                                                data-note="{{ $val->note }}"
                                                                data-id="{{ $val->id }}"
                                                                data-confirmed="{{ $login_user->id }}"
                                                                data-auth-type-id="2">
                                                                承認者2：未承認
                                                            </button>
                                                        <!-- 残業承認で残業承認４のidをもたないユーザー -->
                                                        @elseif ($val->request_type == 'overtime' && !$auth_type_user->contains('auth_type_id', 4))
                                                            <button class="btn btn-secondary mb-2 disabled">
                                                                @if ($val->confirmed2_by != "")
                                                                    {{ $val->confirmed2_name ?? '不明のユーザー' }} ： 承認済み<br>  
                                                                    {{ Carbon::parse($val->confirmed2_at)->format('Y/m/d H:i') }}
                                                                @else
                                                                    承認者2：未承認
                                                                @endif
                                                            </button>
                                                        @else
                                                            <button class="btn btn-secondary mb-2 disabled">
                                                                @if ($val->confirmed2_by != "")
                                                                    {{ $val->confirmed2_name ?? '不明のユーザー' }} ： 承認済み<br>  
                                                                    {{ Carbon::parse($val->confirmed2_at)->format('Y/m/d H:i') }}
                                                                @else
                                                                    承認者2：未承認
                                                                @endif
                                                            </button>
                                                        @endif
                                                    @endif
                                                @else
                                                    @if ($val->confirmed2_by == $login_user->id)
                                                        {{-- 承認した本人なので、承認取消ボタンを表示 --}}
                                                        <button class="btn btn-secondary mb-2"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#approvalCancelModal"
                                                            data-id="{{ $val->id }}"
                                                            data-cancel="1"   {{-- 承認取消フラグ --}}
                                                            data-request-type="{{ $val->request_type == 'leave' ? 1 : ($val->request_type == 'overtime' ? 2 : 3) }}"
                                                            data-auth-type-id="2">
                                                            {{ $val->confirmed2_name ?? '不明のユーザー' }} ： 承認済み<br>  
                                                            {{ Carbon::parse($val->confirmed2_at)->format('Y/m/d H:i') }}
                                                        </button>
                                                    @else
                                                        {{-- 本人でないので今まで通りの表示 --}}
                                                        <button class="btn btn-secondary mb-2 disabled">
                                                            {{ $val->confirmed2_name ?? '不明のユーザー' }} ： 承認済み<br>  
                                                            {{ Carbon::parse($val->confirmed2_at)->format('Y/m/d H:i') }}
                                                        </button>
                                                    @endif
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        @else
                            <div class="text-center fw-bold my-5">表示するデータがありません</div>
                        @endif
                    </div>
                </div>

                <!-- 承認済みリスト -->
                <div class="tab-pane fade {{ $activeTab === 'tab-5' ? 'show active' : '' }}" id="tab-5">
                    <div class="card-body">
                        @if(count($approval) > 0)
                        @foreach ($approval as $val)
                            @php
                                $date1 = Carbon::parse($val->confirmed1_at);
                                $date2 = Carbon::parse($val->confirmed2_at);

                                //後ろの日付を取得
                                $late_date = $date1->gt($date2) ? $date1 : $date2;

                                //後ろの日付から1週間以内のデータのみ出力
                                $one_week = Carbon::now()->subWeek();
                            @endphp
                                @if ($late_date->greaterThanOrEqualTo($one_week))
                                    <div class="card shadow-sm col-md-10 mt-3 mb-4 mx-auto border border-2 mb-4">
                                        <div class="card-header d-flex justify-content-between align-items-center">
                                            @php
                                                if ($val->request_type === 'leave') {
                                                    if ($val->is_day == 0 && $val->is_paid == 0) {
                                                        $badgeClass = 'hourly_unpaid_color'; // 時間無給
                                                    } elseif ($val->is_day == 1 && $val->is_paid == 0) {
                                                        if ($val->leave_type_id == 5) {
                                                            $badgeClass = 'bg-secondary'; // 特別無給
                                                        } else {
                                                            $badgeClass = 'day_unpaid_color'; // 一日無給
                                                        }
                                                    } elseif ($val->is_day == 0 && $val->is_paid == 1) {
                                                        $badgeClass = 'hourly_leave_color'; // 時間有給 ←★ここ
                                                    } else {
                                                        $badgeClass = 'day_leave_color'; // 一日有給
                                                    }
                                                } else {
                                                    $badgeClass = 'overtime_color'; // 残業申請
                                                }
                                            @endphp
                                            @if ($val->request_type == 'leave' && $val->state == 1)
                                                <span class="badge fw-bold px-3 py-2 {{ $badgeClass }}">
                                                    <span>【承認】 </span>休暇申請：{{ $val->type }}
                                                </span>
                                            @elseif ($val->request_type == 'leave' && $val->state == 2)
                                                <span class="badge fw-bold px-3 py-2 {{ $badgeClass }}">
                                                    <span class="text-danger">【無効】 </span>休暇申請：{{ $val->type }}
                                                </span>
                                            @elseif ($val->request_type == 'overtime' && $val->state == 1)
                                                <span class="badge fw-bold px-3 py-2 overtime_color">
                                                    <span>【承認】 </span>残業申請
                                                </span>
                                            @elseif ($val->request_type == 'overtime' && $val->state == 2)
                                                <span class="badge fw-bold px-3 py-2 overtime_color">
                                                    <span class="text-danger">【無効】 </span>残業申請
                                                </span>
                                            @endif
                                            <span class="fw-bold">申請日時：{{ $val->created_at }}</span>
                                        </div>

                                        <div class="card-body">
                                            <div class="row align-items-center">
                                                <div class="col-md-6 text-center mb-3 mb-md-0">
                                                    <h5 class="fw-bold">{{ $val->last_name }} {{ $val->first_name }}</h5>
                                                    <p class="fw-bold">
                                                        @php
                                                            $start = Carbon::parse($val->start_at);
                                                            $end = Carbon::parse($val->end_at);

                                                            $noonStart = $start->copy()->setTime(12, 0, 0);
                                                            $noonEnd = $start->copy()->setTime(13, 0, 0);

                                                            
                                                            //分単位の差を取得
                                                            $diffInMinutes = $start->diffInMinutes($end);

                                                            if ($start->lt($noonEnd) && $end->gt($noonStart)) {
                                                                $diffInMinutes -= 60;
                                                            }

                                                            // マイナスにならないよう補正
                                                            $diffInMinutes = max($diffInMinutes, 0);
                                                            // 時間と分を計算
                                                            $hour = intdiv($diffInMinutes, 60);
                                                            $minute = $diffInMinutes % 60;
                                                        @endphp
                                                        @if (($val->is_day == 0 && $val->is_paid == 1) ||($val->is_day == 0 && $val->is_paid == 0) || $val->request_type == "overtime")
                                                            {{ date('Y年n月j日', strtotime($val->start_at)) }}
                                                            ({{ ['日', '月', '火', '水', '木', '金', '土'][date('w', strtotime($val->start_at))] }})<br>
                                                            {{ date('H:i', strtotime($val->start_at)) }}～{{ date('H:i', strtotime($val->end_at)) }}
                                                            ({{ $hour }}時間{{ $minute }}分)
                                                        @elseif ($val->request_type == 'leave' 
                                                            && Carbon::parse($val->start_at)->toDateString() === Carbon::parse($val->end_at)->toDateString())
                                                            {{ date('Y年n月j日', strtotime($val->start_at)) }}
                                                            ({{ ['日', '月', '火', '水', '木', '金', '土'][date('w', strtotime($val->start_at))] }})
                                                        @elseif ($val->request_type == 'leave' 
                                                            && Carbon::parse($val->start_at)->toDateString() != Carbon::parse($val->end_at)->toDateString())
                                                            {{ date('Y年n月j日', strtotime($val->start_at)) }}
                                                            ({{ ['日', '月', '火', '水', '木', '金', '土'][date('w', strtotime($val->start_at))] }})
                                                            ～
                                                            {{ date('Y年n月j日', strtotime($val->end_at)) }}
                                                            ({{ ['日', '月', '火', '水', '木', '金', '土'][date('w', strtotime($val->end_at))] }})
                                                        @endif
                                                    </p>
                                                    <p class="fw-bold">{{ $val->note }}</p>
                                                </div>

                                                <div class="col-md-5">
                                                    <div class="d-flex flex-column">
                                                        @if ($val->state == "1")
                                                            <button class="btn btn-secondary mb-2 disabled">
                                                                {{ $val->confirmed1_name ?? '不明のユーザー' }} ：承認済み {{ Carbon::parse($val->confirmed1_at)->format('Y/m/d H:i') }}
                                                            </button>
                                                        @elseif ($val->state =="2")
                                                            <button class="btn btn-secondary mb-2 disabled">
                                                                {{ $val->confirmed1_name ?? '不明のユーザー' }} ：無効 {{ Carbon::parse($val->confirmed1_at)->format('Y/m/d H:i') }}
                                                            </button>
                                                        @endif
                                                        @if ($val->state == "1")
                                                            <button class="btn btn-secondary mb-2 disabled">
                                                                {{ $val->confirmed2_name ?? '不明のユーザー' }} ：承認済み {{ Carbon::parse($val->confirmed2_at)->format('Y/m/d H:i') }}
                                                            </button>
                                                        @elseif ($val->state =="2")
                                                            <button class="btn btn-secondary mb-2 disabled">
                                                                {{ $val->confirmed2_name ?? '不明のユーザー' }} ：無効 {{ Carbon::parse($val->confirmed2_at)->format('Y/m/d H:i') }}
                                                            </button>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                        @endforeach
                        <div class="text-end">
                            <span class="text-secondary">※承認後7日間を表示</span>
                        </div>
                        @else
                            <div class="text-center fw-bold my-5">表示するデータがありません</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection