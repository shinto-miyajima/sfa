@extends('layouts.base')

@section('title', 'タイムカード')

@section('main_button')
@if($login_user->user_type == 0 || $login_user->auth_labor == 1)
    <div class="">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#confirmTableModal">勤怠確定  <i class="bi bi-check-circle"></i> </button>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#csvTableModal">実績表出力  <i class="bi bi-box-arrow-up-right"></i></button>
    </div>
@endif
@endsection

@section('content')
@include('modals.time_card_modal')
@include('modals.time_card_output_modal')
@include('modals.daily_approval_modal')

<style>
    .no-click {
        pointer-events: none;
    }
</style>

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
        </div>
    @endif
</div>

<div class="time_card card shadow my-3">
    <nav class="rounded-top bg-secondary-subtle w-100">
        <div class="nav nav-underline gap-0" id="myTab" role="tablist">
            <button class="nav-link main_nav rounded-top-1 fw-bold w-15 text-secondary active" id="time_card-tab" data-bs-toggle="tab" data-bs-target="#time_card" type="button" role="tab" aria-controls="time_card" aria-selected="true">タイムカード</button>
            @if($login_user->user_type == 2)<!--完成したら０に変更-->
                <button class="nav-link main_nav rounded-top-1 fw-bold w-15 text-secondary" id="time_card_log-tab" data-bs-toggle="tab" data-bs-target="#time_card_log" type="button" role="tab" aria-controls="time_card_log" aria-selected="false">ログ</button>
            @endif
        </div>
    </nav>

    <div class="card-body tab-content overflow-scroll " id="myTabContent"style="max-width: 100%;">
        <!-- タイムカード -->
        <div class="tab-pane fade show active" id="time_card" role="tabpanel" aria-labelledby="time_card-tab">
            <!-- 検索 -->
            @if($hasAdminAccess)
                <form method="GET" action="{{ route('labor.timecard') }}">
                    <div class="row g-2 align-items-end ">
                        <!-- 勤務先 -->
                        <!-- <div class="col-md-2">
                            <select class="form-select form-select-sm border-primary" name="workplace_id" onchange="this.form.submit()">
                                <option value="">勤務先を選択</option>
                                @foreach ($workplaces as $workplace)
                                    <option value="{{ $workplace->id }}" {{ request('workplace_id') == $workplace->id ? 'selected' : '' }}>
                                        {{ $workplace->workplace }}
                                    </option>
                                @endforeach
                            </select>
                        </div> -->

                        <!-- 部署 -->
                        <div class="col-6 col-md-2">
                            <select class="form-select form-select-sm" name="department_id" onchange="this.form.submit()">
                                <option value="">部署を選択</option>
                                @foreach ($departments as $department)
                                    <option value="{{ $department->id }}" {{ request('department_id') == $department->id ? 'selected' : '' }}>
                                        {{ $department->department }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- ユーザー -->
                        <div class=" col-6 col-md-3 col-lg-2">
                            <select class="form-select form-select-sm" name="user_id">
                                <option value="{{ Auth::id() }}">ユーザーを選択</option>
                                @foreach ($users as $user)
                                    <option value="{{ $user->id }}" {{ request('user_id', Auth::id()) == $user->id ? 'selected' : '' }}>
                                        {{ $user->full_name }}
                                    </option>
                                @endforeach

                            </select>
                        </div>
                        <!-- 月選択 -->
                        <div class="col-md-3 col-lg-2">
                            <input type="text" name="month" class="form-control form-control-sm f-month"
                                placeholder="{{ now()->addMonth()->format('Y年m月') }}"
                                value="{{ request('month', $selectedMonthInput) }}">
                        </div>
                        <!-- 検索・クリアボタン -->
                        <div class="col-md-3 col-lg-2 ms-auto d-flex justify-content-end gap-2">
                            <div class="w-50">
                                <button type="submit" class="btn btn-primary btn-sm fw-bold text-nowrap w-100">
                                    <i class="bi bi-search pe-1"></i>検索
                                </button>
                            </div>
                            <div class="w-50">
                                <a href="{{ route('labor.timecard') }}" class="btn btn-secondary btn-sm fw-bold text-nowrap w-100">クリア</a>
                            </div>
                        </div>
                    </div>
                </form>
            @else
                <form method="GET" action="{{ route('labor.timecard') }}">
                    <div class="row mb-2 px-3  justify-content-end">
                        <!-- 月選択 -->
                        <div class="col-md-2">
                            <input type="text" name="month" class="form-control form-control-sm f-month"
                                placeholder="{{ date('Y年m月') }}" value="{{ request('month', date('Y年m月')) }}" onchange="this.form.submit()">
                        </div>
                    </div>
                </form>
            @endif
            <div class="my-2 px-3 text-nowrap">
                <span class="pe-2 fw-bold fs-5">{{ $selectedUser->full_name }}</span>
                <span class="px-2 fw-bold"> {{ $selectedUser->department->department ?? '未設定' }}</span>
                @php
                    $position = DB::table('positions')
                    ->where('id', $selectedUser->position_id)
                    ->value('position');
                @endphp
                <span class="px-2">
                    <span class="fw-bold">役職：</span>{{ $position }}
                </span>
                @php
                    // 入社年月日をCarbonインスタンスに変換
                    $joiningDate = \Carbon\Carbon::parse($selectedUser->joining_date);

                    // 表示している対象の月（フィルタで選択された月）をCarbonに変換
                    // 格納されているのは "YYYY年MM月" 形式
                    try {
                        $targetMonth = \Carbon\Carbon::createFromFormat('!Y年m月', $selectedMonthInput)->startOfMonth();
                    } catch (\Exception $e) {
                        // パースに失敗した場合は現在日を代替として使用
                        $targetMonth = \Carbon\Carbon::now();
                    }

                    // 入社日から対象月までの経過月数を計算
                    $monthsDiff = $joiningDate->diffInMonths($targetMonth);

                    // 年と月に分解
                    $years = floor($monthsDiff / 12);   // 経過年
                    $months = $monthsDiff % 12;         // 残りの月
                @endphp
                <span class="px-2">
                    <span class="fw-bold">入社日：</span> {{ $joiningDate->year }}年{{ $joiningDate->month }}月{{ $joiningDate->day }}日（{{ $years }}年{{ $months }}ヶ月）
                </span>

                @php
                    $birthDate = \Carbon\Carbon::parse($selectedUser->birth_date);
                    // 年齢もフィルタで選択した月時点の値を出す
                    // 先に定義した$targetMonthがあればそれを使い、無ければ現在日
                    $referenceDate = isset($targetMonth) ? $targetMonth : \Carbon\Carbon::now();
                    $age = (int) floor($birthDate->diffInYears($referenceDate));
                @endphp
                <span class="px-2 ">
                    <span class="fw-bold">生年月日：</span>  {{ $birthDate->year }}年{{ $birthDate->month }}月{{ $birthDate->day }}日（{{ $age }}歳）
                </span>

            </div>
            <!-- main -->
            <div class="d-md-flex align-items-center justify-content-between px-3">
                <div class="timecard-collapse" data-bs-toggle="collapse" href="#collapseExample" role="button" aria-expanded="false" aria-controls="collapseExample">
                    <div class="fs-5 fw-bold d-flex align-items-center">
                        <span class="me-3">{{$selectedMonthInput}}</span>勤怠情報
                        <span class="ms-3 me-1 timecard-collapse-msg text-primary fw-normal text-secondary" style="font-size: 12px;">折りたたむ</span><i class="timecard-collapse-icon bi bi-caret-up-fill d-block text-secondary"></i>
                    </div>
                </div>
                <div>
                    
                    @php
                        if (!is_null($selectedUser) && !is_null($selectedUser->working_hour)) {
                            // 所定労働時間を取得（"08:00:00" 形式の場合、時間に変換）
                            $workingHour = \Carbon\Carbon::createFromFormat('H:i:s', $selectedUser->working_hour)->hour;

                            // 所定労働時間を掛け算
                            $workingTimes = $workingDays * $workingHour;
                        } else {
                            // デフォルトの8時間を使用
                            $workingTimes = $workingDays * 8;
                        }
                         // コアタイムの規定時間（所定労働日数 × 5時間）
                        $coreTimeLimit = $workingDays * 5;
                        // フレックスタイムの規定時間
                        $flexTimeLimit = $workingTimes - $coreTimeLimit;

                        // 計算前にそれぞれ確認
                        //Log::debug('coreTimeLimit', ['coreTimeLimit' => $coreTimeLimit*60]);
                        //Log::debug('flexTimeLimit', ['flexTimeLimit' => $flexTimeLimit*60]);
                        //Log::debug('attendance core_time_total', ['core' => $attendanceInfo->core_time_total*60]);
                        //Log::debug('attendance flex_time_total', ['flex' => $attendanceInfo->flex_time_total*60]);

                        $restCoreTime = $coreTimeLimit*60 - $attendanceInfo->core_time_total*60;
                        $restFlexTime = $flexTimeLimit*60 - $attendanceInfo->flex_time_total*60;

                        // 計算結果を確認
                        //Log::debug('restCoreTime (分)', ['restCoreTime' => $restCoreTime]);
                        //Log::debug('restFlexTime (分)', ['restFlexTime' => $restFlexTime]);
                        $coreHours   = intdiv($restCoreTime, 60);
                        $coreMinutes = $restCoreTime % 60;
                        $flexHours   = intdiv($restFlexTime, 60);
                        $flexMinutes = $restFlexTime % 60;

                        //出勤日数
                        $restworkingDays = $workingDays - $attendanceInfo->total_days;
                        // コアタイム
                        $signCore = $restCoreTime < 0 ? '-' : '';
                        $absCoreTime = abs($restCoreTime);
                        $coreHours = intdiv($absCoreTime, 60);
                        $coreMinutes = $absCoreTime % 60;
                        $coreTimeFormatted = sprintf('%s%d:%02d', $signCore, $coreHours, $coreMinutes);

                        // フレックスタイム
                        $signFlex = $restFlexTime < 0 ? '-' : '';
                        $absFlexTime = abs($restFlexTime);
                        $flexHours = intdiv($absFlexTime, 60);
                        $flexMinutes = $absFlexTime % 60;
                        $flexTimeFormatted = sprintf('%s%d:%02d', $signFlex, $flexHours, $flexMinutes);

                        // —————————— 既存の計算ロジック —————————
                        $workingTimes    = $workingDays * $workingHour;        // 合計所定労働時間（時間）
                        $coreTimeLimit   = $workingDays * 5;                   // コアタイム（時間）
                        $flexTimeLimit   = $workingTimes - $coreTimeLimit;     // フレキシブル（時間）

                        //勤務外残業
                        $outsideOvertimeMinutes = ($attendanceInfo->overtime_outside_hours ?? 0) * 60
                                                + ($attendanceInfo->overtime_outside_minutes ?? 0);
                        // dd($outsideOvertimeMinutes);

                        // 実績（分単位）
                        $coreDoneMin     = ($attendanceInfo->core_time_hours  ?? 0) * 60
                                        + ($attendanceInfo->core_time_minutes ?? 0);
                        $flexDoneMin     = ($attendanceInfo->flex_time_hours  ?? 0) * 60
                                        + ($attendanceInfo->flex_time_minutes ?? 0);
                        $totalDoneMin    = $coreDoneMin + $flexDoneMin + $outsideOvertimeMinutes;

                        //有給（分単位）
                        $leaveCoreDoneMin     = ($attendanceInfo->additional_core_hours  ?? 0) * 60
                                        + ($attendanceInfo->additional_core_minutes ?? 0);
                        $leaveFlexDoneMin     = ($attendanceInfo->additional_flex_hours  ?? 0) * 60
                                        + ($attendanceInfo->additional_flex_minutes ?? 0);
                        $leaveTotalDoneMin    = $leaveCoreDoneMin + $leaveFlexDoneMin;


                        // 目標（分単位）
                        $coreLimitMin    = $coreTimeLimit * 60;
                        $flexLimitMin    = $flexTimeLimit * 60;
                        $totalLimitMin   = $workingTimes * 60;

                        // 差分（分単位）
                        $restday         =($attendanceInfo->work_day  +  $attendanceInfo->leave_day) - $workingDays ;
                        $restCoreMin     =($coreDoneMin + $leaveCoreDoneMin) - $coreLimitMin ;
                        $restFlexMin     =($flexDoneMin + $leaveFlexDoneMin) - $flexLimitMin ;
                        $restTotalMin    =($totalDoneMin + $leaveTotalDoneMin) - $totalLimitMin;

                        $totalWorking = ($attendanceInfo->flex_time_total + $attendanceInfo->core_time_total);

                         // ▼ ここでログ出力 ▼
                            // Log::debug('totalWorking を確認', [
                            //     'core_time_total' => $attendanceInfo->core_time_total,
                            //     'flex_time_total' => $attendanceInfo->flex_time_total,
                            //     'totalWorking'    => $totalWorking,
                            //     'totalLimitMin'    => $totalLimitMin,
                            // ]);
                        // フォーマット関数
                        $fmt = fn($min) => sprintf(
                            '%s%d:%02d',
                            $min < 0 ? '-' : '',
                            intdiv(abs($min), 60),
                            abs($min) % 60
                        );

                    @endphp
                </div>
            </div>

            <div class="time_crad_scroll"> <!-- 横スクロールを持たせる要素 -->
                <div class="time_crad_scroll_inner" >
                    <div class="mb-3">
                        <div class="collapse show" id="collapseExample">
                            <table class="w-100 text-center">
                                <thead class=" align-middle">

                                    <tr>
                                        <th>基準</th>
                                        <td class="fw-medium">{{ $workingDays }}日</td>
                                        @if ($selectedUser && $selectedUser->working_system == 1)
                                            <td class="fw-medium">{{ sprintf('%02d:%02d', $coreTimeLimit, 0) }}</td>
                                            <td class="fw-medium">{{ sprintf('%02d:%02d', $flexTimeLimit, 0) }}</td>
                                        @endif
                                        <td class="fw-medium">{{ sprintf('%02d:%02d', $workingTimes, 0) }}</td>
                                    </tr>
                                </thead>
                                <tbody >
                                    <tr >
                                        <th class=" border" style="width: 7%;"></th>
                                        <th class=" border" style="width: 11%;">出動日数</th>
                                        @if ($selectedUser && $selectedUser->working_system == 1)
                                            <th class=" border" style="width: 11%;">コアタイム</th>
                                            <th class=" border" style="width: 11%;">フレキシブルタイム</th>
                                        @endif
                                        <th class=" border" style="width: 11%;">合計</th>
                                        <th class=" border" style="width: 8%;">合計残業</th>
                                        <th class=" border" style="width: 8%;">通常残業<small>(<i class="bi bi-x"></i>1.25)</small></th>
                                        <th class=" border" style="width: 8%;">深夜残業<small>(<i class="bi bi-x"></i>1.50)</small></th>
                                        <th class=" border" style="width: 10%;">法定休日勤務<small>(<i class="bi bi-x"></i>1.35)</small></th>
                                        <th class=" border" style="width: 10%;">法定休日残業<small>(<i class="bi bi-x"></i>1.60)</small></th>
                                    </tr>
                                    {{-- 稼働 --}} 
                                    <tr>
                                        <th class="border fw-bold">稼働</th>
                                        <td class="border fw-medium">{{ $attendanceInfo->work_day ?? 0 }}日</td>
                                        @if ($selectedUser && $selectedUser->working_system == 1)
                                            <td class="border fw-medium">{{ sprintf('%02d:%02d', intdiv($coreDoneMin,60), $coreDoneMin % 60) }}</td>
                                            <td class="border fw-medium">{{ sprintf('%02d:%02d', intdiv($flexDoneMin,60), $flexDoneMin % 60) }}</td>
                                        @endif
                                        <td class="border fw-medium">{{ sprintf('%02d:%02d', intdiv($totalDoneMin,60), $totalDoneMin % 60) }}</td>
                                        <td class="border fw-medium">{{ sprintf('%02d:%02d', $attendanceInfo->overtime_hours ?? 0, $attendanceInfo->overtime_minutes ?? 0) }}</td>
                                        <td class="border fw-medium">{{ sprintf('%02d:%02d', $attendanceInfo->usually_overtime_hours ?? 0, $attendanceInfo->usually_overtime_minutes ?? 0) }}</td>
                                        <td class="border fw-medium">{{ sprintf('%02d:%02d', $attendanceInfo->night_overtime_hours ?? 0, $attendanceInfo->night_overtime_minutes ?? 0) }}</td>
                                        <td class="border fw-medium">{{ sprintf('%02d:%02d', $attendanceInfo->statutory_holiday_work_hours ?? 0, $attendanceInfo->statutory_holiday_work_minutes ?? 0) }}</td>
                                        <td class="border fw-medium">{{ sprintf('%02d:%02d', $attendanceInfo->statutory_holiday_work_night_hours ?? 0, $attendanceInfo->statutory_holiday_work_night_minutes ?? 0) }}</td>

                                    </tr>
                                    {{-- 有給 --}}
                                    <tr>
                                        <th class="fw-bold border">有給</th>
                                        <td class="border fw-medium">{{ $attendanceInfo->leave_day ?? 0 }}日</td>
                                        @if ($selectedUser && $selectedUser->working_system == 1)
                                            <td class="border fw-medium">{{ sprintf('%02d:%02d',$attendanceInfo->additional_core_hours ?? 0, $attendanceInfo->additional_core_minutes ?? 0)}}</td>
                                            <td class="border fw-medium">{{ sprintf('%02d:%02d',$attendanceInfo->additional_flex_hours ?? 0, $attendanceInfo->additional_flex_minutes ?? 0) }}</td>
                                        @endif
                                        <td class="border fw-medium">{{ sprintf('%02d:%02d', intdiv($leaveTotalDoneMin,60), $leaveTotalDoneMin % 60)  }}</td>
                                        <td colspan="4"></td>
                                    </tr>
                                    {{-- 過不足 --}}
                                    <tr >
                                        <th class="fw-bold border">過不足</th>
                                        {{-- 日数 --}}
                                        <td class="{{ $attendanceInfo->total_days < $workingDays ? 'text-danger' : '' }} border fw-medium" >
                                            @if($restday > 0)
                                            +{{ $restday }}日
                                            @else
                                            {{ $restday }}日
                                            @endif
                                        </td>
                                        @if ($selectedUser && $selectedUser->working_system == 1)
                                            {{-- コアタイム --}}
                                            <td class="{{ ($attendanceInfo->core_time_total ?? 0) < $coreTimeLimit ? 'text-danger' : '' }} border fw-medium">
                                                @if($restCoreMin > 0)
                                                +{{ $fmt($restCoreMin) }}
                                                @else
                                                {{ $fmt($restCoreMin) }}
                                                @endif
                                            </td>
                                            {{-- フレックスタイム --}}
                                            <td class="{{ ($attendanceInfo->flex_time_total ?? 0) < $flexTimeLimit ? 'text-danger' : '' }} border fw-medium">
                                                @if($restFlexMin > 0)
                                                +{{ $fmt($restFlexMin) }}
                                                @else
                                                {{ $fmt($restFlexMin) }}
                                                @endif
                                            </td>
                                        @endif
                                        {{-- 合計 --}}
                                        <td class="{{ $totalWorking < $workingTimes ? 'text-danger' : '' }} border fw-medium">
                                            @if($restTotalMin > 0)
                                            +{{ $fmt($restTotalMin) }}
                                            @else
                                            {{ $fmt($restTotalMin) }}
                                            @endif
                                        </td>
                                        <td colspan="4"></td>
                                        </tr>
                                </tbody>
                            </table>

                            <h6 class="fw-bold mt-2">休暇情報</h6>
                            <div class="row text-center border rounded mx-1">
                                <div class="col my-2">
                                    <h6 class="fw-bold">前月残日数</h6>
                                    <span class="fw-medium">{{ $attendanceInfo->last_month_remaining_leave_days ?? '0' }}日</span>
                                </div>
                                {{-- <div class="vr d-none d-md-block p-0"></div> --}}
                                <div class="col my-2 d-none">{{-- 時間有給廃止につき非表示2026.04　d-noneで対応 --}}
                                    <h6 class="fw-bold">前月残時間</h6>
                                    <span class="fw-medium">{{ $attendanceInfo->last_month_remaining_leave_hours ?? '0' }}時間</span>
                                </div>
                                <div class="vr d-none d-md-block p-0"></div>
                                <div class="col my-2">
                                    <h6 class="fw-bold">消化日数</h6>
                                    <span class="fw-medium">{{ $attendanceInfo->daily_leaves_taken ?? '0' }}日</span>
                                </div>
                                {{-- <div class="vr d-none d-md-block p-0"></div> --}}
                                <div class="col my-2 d-none">
                                    <h6 class="fw-bold">消化時間</h6>{{-- 時間有給廃止につき非表示2026.04 d-noneで対応 --}}
                                    <span class="fw-medium">{{ $attendanceInfo->hourly_leaves_taken ?? '0' }}時間</span>
                                </div>
                                <div class="vr d-none d-md-block p-0"></div>
                                <div class="col my-2">
                                    <h6 class="fw-bold">残日数</h6>
                                    <span class="fw-medium">{{ $attendanceInfo->remaining_leave_days ?? '0' }}日</span>
                                </div>
                                {{-- <div class="vr d-none d-md-block p-0"></div> --}}
                                <div class="col my-2 d-none">{{-- 時間有給廃止につき非表示2026.04　d-noneで対応 --}}
                                    <h6 class="fw-bold">残時間</h6>
                                    <span class="fw-medium">{{ $attendanceInfo->remaining_leave_hours  ?? '0' }}時間</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-sm text-center table-hover">
                            <thead class="sticky-top bg-white">
                                <tr>
                                    <th style="width: 5%;"></th>
                                    <th style="width: 5%;">日</th>
                                    <th style="width: 5%;">曜日</th>
                                    <th class="text-nowrap" style="width: 10%;" colspan="2">打刻時間</th>
                                    <th style="width: 5%;">出勤</th>
                                    <th style="width: 5%;">退勤</th>
                                    @if ($selectedUser && $selectedUser->working_system == 1)
                                        <th style="width: 5%;"><small>コア<br>タイム</small></th>
                                        <th style="width: 6%;"><small>フレキシブル<br>タイム</small></th>
                                    @endif
                                    <th style="width: 5%;">勤務時間</th>
                                    <th style="width: 5%;">通常<br>残業</th>
                                    <th style="width: 5%;">法定休日/<br>深夜残業</th>
                                    <th style="width: 14%;">休暇/時間外残業</th>
                                    <th style="width: 14%;">備考</th>
                                    <th style="width: 5%;">上長確認</th>
                                    <th style="width: 5%;">総務確認</th>
                                    
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $currentMonth = null;
                                    $monthCount = 0;
                                @endphp
                                @foreach ($dates as $index => $date)
                                    @php
                                        // 月の初出現時の処理
                                        if ($currentMonth !== $date['month']) {
                                            $currentMonth = $date['month'];
                                            // 同じ月のカウントを計算
                                            $monthCount = collect($dates)->where('month', $currentMonth)->count();
                                        }
                                    @endphp
                                    <tr id="datePicker"
                                        data-bs-toggle="modal"
                                        data-bs-target="#timeCardEditModal"
                                        data-id="{{ $date['timecard'] ? $date['timecard']->id : '' }}"
                                        data-daily-id="{{ $date['daily'] ? $date['daily']->id : '' }}"
                                        data-date="{{ $date['day'] }}"
                                        data-month="{{ $date['month'] }}"
                                        data-weekday="{{ $date['weekday'] }}"
                                        data-total="{{ $date['year'] }}-{{ str_pad($date['month'], 2, '0', STR_PAD_LEFT) }}-{{ str_pad($date['day'], 2, '0', STR_PAD_LEFT) }}"
                                        data-user="{{$selectedUserId}}"
                                        data-note="{{ $date['note'] }}"
                                        class="{{ $date['backgroundClass'] }} fw-medium">
                                        @if ($index === 0 || $dates[$index - 1]['month'] !== $date['month'])
                                            <td rowspan="{{ $monthCount }}" class="fs-3 table-secondary align-middle vertical-text no-click">
                                                {{ $date['month'] }}月
                                            </td>
                                        @endif

                                        <td>{{ $date['day'] }}</td>
                                        <td>
                                            {{ $date['weekday'] }}
                                        </td>
                                        <td class="text-body-tertiary">{{ $date['caocam_timestamp'] && $date['caocam_timestamp']->in_time ? \Carbon\Carbon::parse($date['caocam_timestamp']->in_time)->format('H:i') : '-' }}</td>
                                        <td class="text-body-tertiary">{{ $date['caocam_timestamp'] && $date['caocam_timestamp']->out_time ? \Carbon\Carbon::parse($date['caocam_timestamp']->out_time)->format('H:i') : '-' }}</td>
                                        <td>{{ $date['timecard'] && $date['timecard']->start_at ? \Carbon\Carbon::parse($date['timecard']->start_at)->format('H:i') : '-' }}</td>
                                        <td>{{ $date['timecard'] && $date['timecard']->end_at ? \Carbon\Carbon::parse($date['timecard']->end_at)->format('H:i') : '-' }}</td>
                                        @if ($selectedUser && $selectedUser->working_system == 1)
                                            <td>{{ $date['core_time'] }}</td>
                                            <td>{{ $date['flex_time']}}</td>
                                        @endif
                                        <td>{{ $date['working_hours']}}</td>
                                        <td>{{ $date['usually_overtime'] }}</td>
                                        <td>{{ $date['total_overtime'] }}</td>
                                        <td>
                                            @php
                                                $descriptions = [];

                                                if (!empty($date['leave_descriptions'])) {
                                                    $descriptions = array_merge($descriptions, $date['leave_descriptions']);
                                                }

                                                if (!empty($date['overtime_descriptions'])) {
                                                    $descriptions = array_merge($descriptions, $date['overtime_descriptions']);
                                                }
                                            @endphp

                                            @if (!empty($descriptions))
                                                {!! implode('<br>', array_map('e', $descriptions)) !!}
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>{!! !empty($date['note']) ? nl2br(e($date['note'])) : '-' !!}</td>
                                        <td data-mg-daily-id="{{ $date['daily'] ? $date['daily']->id : '' }}">
                                            @if ($date['timecard'])
                                                @if ($date['timecard'] && $date['timecard']->approval_manager_by)
                                                    <i class="bi bi-check-circle-fill text-success"></i>
                                                @else
                                                    <i class="bi bi-dash-circle text-danger"></i>
                                                @endif
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td data-lb-daily-id="{{ $date['daily'] ? $date['daily']->id : '' }}">
                                            @if ($date['timecard'])
                                                @if ($date['timecard'] && $date['timecard']->approval_labor_by)
                                                    <i class="bi bi-check-circle-fill text-success"></i>
                                                @else
                                                    <i class="bi bi-dash-circle text-danger"></i>
                                                @endif
                                            @else
                                                -
                                            @endif
                                        </td>
                                        
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <!-- ログ -->
        @if($login_user->user_type == 2)<!--完成したら０に変更-->
            <div class="tab-pane fade show " id="time_card_log" role="tabpanel" aria-labelledby="time_card_log-tab">
                <div class="card-body">
                    <div class="d-md-flex mb-3">
                        <div class="dropdown">
                            <button class="btn btn-outline-primary btn-sm dropdown-toggle px-5" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                ログ番号
                            </button>
                            <ul class="dropdown-menu department_item">
                                
                            </ul>
                            <button class="btn btn-outline-primary btn-sm dropdown-toggle px-5" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                操作
                            </button>
                            <ul class="dropdown-menu department_item">
                                
                            </ul>
                            <button class="btn btn-outline-primary btn-sm dropdown-toggle px-5" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                期間
                            </button>
                            <ul class="dropdown-menu department_item">
                                
                            </ul>
                            <button class="btn btn-outline-primary btn-sm dropdown-toggle px-5" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                期間
                            </button>
                        </div>
                        <div class="ms-4">
                            <button class="btn btn-primary btn-sm px-3"><i class="bi bi-search"></i></button>
                            <button class="btn btn-primary btn-sm">クリア</button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>ログ番号</th>
                                    <th>操作</th>
                                    <th>ユーザー</th>
                                    <th>残業日時</th>
                                    <th>操作したユーザー</th>
                                    <th>ログ内容</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>1</td>
                                    <td>2024/04/8</td>
                                    <td>宮嶋</td>
                                    <td>11-12</td>
                                    <td>管理者</td>
                                    <td></td>
                                </tr>
                                <!-- さらに行を追加 -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection