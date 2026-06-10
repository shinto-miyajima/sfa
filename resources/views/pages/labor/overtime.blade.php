@extends('layouts.base')

@section('title', '残業')

@section('main_button')
    @if($login_user->user_type == 0 || $login_user->auth_labor == 1)
        @if(app()->isProduction())
            <!-- 本番環境 -->
            <div class="d-flex">
                <!-- <div class="bg-warning-subtle d-flex align-items-center mb-3 mx-4 p-2 rounded">
                    <div>
                        <span class="fw-bold">※ 残業機能は修正作業中です。管理/申請はCAOCAOM-AIで行ってください。</span>
                    </div>
                </div> -->
                <button class="btn btn-primary mb-3"  data-bs-toggle="modal" data-bs-target="#overtimeRegModal">+残業を登録</button>
            </div>
        @elseif(app()->isLocal())
            <!-- ローカル -->
            <button class="btn btn-primary mb-3"  data-bs-toggle="modal" data-bs-target="#overtimeRegModal">+残業を登録</button>
        @endif
    @endif
@endsection

@section('content')
@include('modals.overtime_modal')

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
@php
use \Carbon\Carbon;
@endphp


<div class="card shadow bg-white p-0" style="height:750px;" id="user-info" data-admin="{{ auth()->user()->user_type == 0 ? 'true' : 'false' }}">
    <nav class="rounded-top bg-secondary-subtle w-100">
        <div class="nav nav-underline" id="myTab" role="tablist"  style="max-width: 700px; width: 100%;">
            <!-- 月次ビュー -->
            @if($login_user->user_type == 0|| $login_user->auth_labor == 1)
                <button
                    class="retention_tab nav-link main_nav rounded-top-1 fw-bold flex-fill text-secondary {{ $viewType === 'monthly_view' ? 'active' : '' }}"
                    id="monthly-tab"
                    data-bs-toggle="tab"
                    data-bs-target="#monthly_view"
                    type="button"
                    role="tab"
                    aria-controls="monthly_view"
                    aria-selected="{{ $viewType === 'monthly_view' ? 'true' : 'false' }}">
                    月次ビュー
                </button>
                <!-- 年次ビュー -->
                <button
                    class="retention_tab nav-link main_nav rounded-top-1 fw-bold flex-fill  text-secondary {{ $viewType === 'annual_view' ? 'active' : '' }}"
                    id="annual-tab"
                    data-bs-toggle="tab"
                    data-bs-target="#annual_view"
                    type="button"
                    role="tab"
                    aria-controls="annual_view"
                    aria-selected="{{ $viewType === 'annual_view' ? 'true' : 'false' }}">
                    年次ビュー
                </button>
            @endif
            <!-- 残業情報 -->
            <button
                class="retention_tab nav-link main_nav rounded-top-1 fw-bold flex-fill text-secondary {{ request('active_tab', $viewType) === 'overtime_view' ? 'active' : '' }}"
                id="overtime-tab"
                data-bs-toggle="tab"
                data-bs-target="#overtime_view"
                type="button"
                role="tab"
                aria-controls="overtime_view"
                aria-selected="{{ request('active_tab', $viewType) === 'overtime_view' ? 'true' : 'false' }}">
                残業情報
            </button>
            <!-- ログ -->
            @if($login_user->user_type == 2)<!--完成したら０に変更-->
                <button
                    class="retention_tab nav-link main_nav rounded-top-1 fw-bold flex-fill  text-secondary"
                    id="overtime-log-tab"
                    data-bs-toggle="tab"
                    data-bs-target="#overtime_log"
                    type="button"
                    role="tab"
                    aria-controls="overtime_log"
                    aria-selected="false">
                    ログ
                </button>
            @endif
        </div>
    </nav>

    <div class="tab-content" id="myTabContent">
        <!-- 月次ビュー -->
        @if($login_user->user_type == 0 || $login_user->auth_labor == 1)
            <div class="retention_pane tab-pane fade "
                id="monthly_view"
                role="tabpanel"
                aria-labelledby="monthly-tab">
                <div class="table-responsive">
                    <div class="card-body ">
                        <div class="d-md-flex mb-3">
                            <div class="fs-4 fw-bolder text-center flex-grow-1">{{ $displayMonth }} 残業リスト</div>
                            <form method="GET">
                                <label class="date-edit text-white">
                                    <input type="hidden" name="view_type" value="monthly">
                                    <input type="text" name="month"
                                    value="{{ $displayMonth }}"
                                    placeholder="{{ date('Y年m月') }}"
                                    class="form-control form-control-sm f-month"
                                    onchange="this.form.submit()">
                                </label>
                            </form>
                        </div>
                        <div class="table-responsive overtime_scroll" >
                            <table class="table table-bordered mb-0">
                                <thead class="table-light sticky-top bg-white">
                                    <tr>
                                        <th class="text-center" style="width: 100px;">日付</th>
                                        <th class="text-center" style="width: 100px;">曜日</th>
                                        @foreach ($allUsers as $user)
                                            <th class="text-center " style="width: 100px;" scope="col">
                                                <span>
                                                    {{ $user->last_name }}<br>{{ $user->first_name }}
                                                </span>
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @php
                                        $daysInMonth = Carbon::parse($month)->daysInMonth;
                                    @endphp
                                    @for ($day = 1; $day <= $daysInMonth; $day++)
                                        @php
                                            $date = Carbon::parse("$month-$day");
                                            $formattedDate = $date->format('Y-m-d');
                                            $dayOfWeek = $date->dayOfWeek;
                                        @endphp
                                        <tr class="text-center {{ $dayOfWeek == 6 ? 'table-info' : '' }}"> <!-- 土曜日 -->
                                            <td class="text-center {{ $dayOfWeek == 0 ? 'table-danger' : '' }}">{{ $date->format('m/d') }}</td> <!-- 日付 -->
                                            <td class="text-center {{ $dayOfWeek == 0 ? 'table-danger' : '' }}">{{ $date->isoFormat('ddd') }}</td> <!-- 曜日 -->
                                            @foreach ($allUsers as $user)
                                                <td class="{{ $dayOfWeek == 0 ? 'table-danger' : '' }}"> <!-- 日曜日 -->
                                                    @if (isset($monthlyOvertimeData[$formattedDate]))
                                                        @php
                                                            $userOvertime = $monthlyOvertimeData[$formattedDate]->where('user_id', $user->id)->first() ?? null;
                                                        @endphp
                                                        {{ $userOvertime->formatted_time ?? '-' }}
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endfor
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- 年次ビュー -->
        @if($login_user->user_type == 0 || $login_user->auth_labor == 1)
            <div class="retention_pane tab-pane fade"
                id="annual_view"
                role="tabpanel"
                aria-labelledby="annual-tab">
                <div class="card-body">
                    <div class="overflow-auto  overflow-xxl-visible text-nowrap">
                        <div class="">
                            <div class="d-md-flex mb-3">
                                <div class="fs-4 fw-bolder text-center flex-grow-1">{{ $year }}年 残業リスト</div>
                                <form method="GET" class="d-flex" action="{{ route('labor.overtime') }}">
                                    <!-- active_tabを送信するためのhidden input -->
                                    <input type="hidden" name="active_tab" id="active_tab_input" value="{{'annual_view' }}">
                                    <label class="form-control" style="width: 60px" for="year">年度</label>
                                    <select class="form-control" style="width:150px" name="year" onchange="this.form.submit()">
                                        @foreach ($availableYears as $availableYear)
                                            <option value="{{ $availableYear }}" {{ $availableYear == $year ? 'selected' : '' }}>
                                                {{ $availableYear }}
                                            </option>
                                        @endforeach
                                    </select>
                                </form>


                            </div>
                            <div class="card-body p-0">
                                <div class="overflow-y-scroll" style="height: 600px;">
                                    <div class="table-responsive" style="max-height: 600px;">
                                        <table class="table table-bordered mb-0">
                                            <thead>
                                                <tr>
                                                    <th class="text-center" style="width: 10%;">名前</th>
                                                    <th class="text-center" style="width: 10%">所属部署</th>
                                                    @for ($i = 1; $i <= 12; $i++)
                                                        <th class="text-center">{{ $i }}月</th>
                                                    @endfor
                                                    <th class="text-center">合計</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($allUsers as $user)
                                                    <tr class="text-center">
                                                        <td>{{ $user->full_name }}</td>
                                                        {{-- 部署が未設定でも残業一覧を表示できるようにする --}}
                                                        <td>{{ $user?->department?->alias ?? '未設定' }}</td>
                                                        @php
                                                            $userOvertimeData = $annualOvertimeData->get($user->id);
                                                            $totalYearSeconds = 0;
                                                        @endphp

                                                        @for ($i = 1; $i <= 12; $i++)
                                                            @php
                                                                $monthData = $userOvertimeData ? $userOvertimeData->get($i) : null;
                                                                $sec = $monthData->net_seconds ?? 0;
                                                                $totalYearSeconds += $sec;
                                                            @endphp
                                                            <td>{{ $sec > 0 ? sprintf('%02d:%02d', intdiv($sec,3600), intdiv($sec %3600,60)) : '-' }}</td>
                                                        @endfor

                                                        <td>{{ sprintf('%02d:%02d', intdiv($totalYearSeconds,3600), intdiv($totalYearSeconds %3600,60)) }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
        <!-- 残業情報 -->
        <div  class="retention_pane tab-pane fade show  "
        id="overtime_view"
        role="tabpanel"
        aria-labelledby="overtime-tab">
            <div class="card-body">
            <!-- 勤務先、部署、ユーザー選択フォーム -->
                @if($login_user->user_type == 0 || $login_user->auth_labor == 1)
                    <form method="GET" action="{{ route('labor.overtime') }}">
                    <!-- アクティブタブの保持 -->
                        <input type="hidden" name="active_tab" value="{{ $activeTab ?? 'overtime_view' }}">
                        <div class="row g-2 align-items-end p-3">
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
                            <div class="col-6 col-md-3 col-lg-2">
                                <select class="form-select form-select-sm" name="user_id">
                                    <option value="">ユーザ―を選択</option>
                                    @foreach ($users as $user)
                                        <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                                            {{ $user->full_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- 月選択 -->
                            <div class=" col-md-3 col-lg-2">
                                <input type="text" name="month" class="form-control form-control-sm f-month w-100"
                                    placeholder="{{ date('Y年m月') }}" value="{{ $selectedMonthRaw }}">
                            </div>

                                <!-- 検索・クリアボタン -->
                            <div class="col-md-3 col-lg-2 ms-auto d-flex justify-content-end gap-2">
                                <div  class="w-50">
                                    <button type="submit" class="btn btn-primary btn-sm fw-bold w-100">
                                        <i class="bi bi-search"></i>
                                        <span class="d-none d-md-inline ps-1">検索</span>
                                    </button>
                                </div>

                                <!-- クリアボタン -->
                                <div  class="w-50">
                                    <a href="{{ route('labor.overtime') }}?active_tab=overtime_view" class="btn btn-secondary btn-sm fw-bold w-100">
                                        <i class="bi bi-x-circle"></i>
                                        <span class="d-none d-md-inline ps-1">クリア</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>
                @elseif($login_user->user_type == 1)
                    <form method="GET" action="{{ route('labor.overtime') }}">
                        <div class="row text-end mb-2 px-3 justify-content-end">
                            <!-- 月選択 -->
                            <div class="col-md-2  ">
                                <input type="text" name="month" class="form-control form-control-sm f-month w-100"
                                    placeholder="{{ date('Y年m月') }}" value="{{ $selectedMonthRaw }}" onchange="this.form.submit()">
                            </div>
                        </div>
                    </form>
                @endif
                <div class="overflow-auto  overflow-xxl-visible text-nowrap scroll_container">
                    <div class="scroll_inner" >
                        <div class="container-fluid p-3">
                            <div class="overtime_user_mini_block">
                                <span class="fw-bold">{{ $selectedUser->full_name}}</span>
                                <span class="px-2 pb-2">{{ $selectedUser->department->department ?? '部署未設定' }}</span>
                            </div> 
                            <div class="row">
                                <div class="col-3 overtime_user_block">
                                    <div class="card border card-body">
                                        <h5 class="fw-bold">{{ $selectedUser->full_name}}</h5>
                                        <span class="py-1">{{ $selectedUser->department->department ?? '部署未設定' }}</span>
                                    </div>
                                </div>
                                <div class="col-9 overtime_info_col">
                                    <div class="fs-5 fw-bold text-center d-flex border bg-light">
                                        <div class="p-3 flex-fill">
                                            <div class="text-start">  {{ $selectedMonthRaw }}</div>
                                            <div class="d-flex justify-content-around">
                                                <div>
                                                    勤務時間
                                                    <span class="ms-3">
                                                        {{ floor(($totalWorkingMinutes ) / 60) }}時間{{ ($totalWorkingMinutes ) % 60 }}分
                                                    </span>
                                                </div>
                                                <div>
                                                    月間残業時間合計
                                                    <span class="ms-3">
                                                        {{ floor(($monthlyOvertimeMinutes ) / 60) }}時間{{ ($monthlyOvertimeMinutes ) % 60  }}分
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="vr m-2"></div>
                                        <div class="p-3 flex-fill">
                                            <div class="text-start">
                                            {{ Carbon::createFromFormat('Y年n月', $selectedMonthRaw)->year }}年
                                            </div>
                                            <div class="d-flex justify-content-around">
                                                <div>
                                                    年間残業時間合計
                                                    <span class="ms-3">
                                                        {{ floor(($totalOvertimeForYear?? 0 ) / 60) }}時間{{ ($totalOvertimeForYear ?? 0 ) % 60 }}分
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-center ">
                            <!-- 承認待ち -->
                            <div class="overtime_approved text-center border m-3 card">
                                <div class="card-header bg-primary-subtle">
                                    <h4 class="fs-5 fw-bold pt-2">承認待ち</h4>
                                </div>
                                <div class="overflow-y-auto m-3" style="height:80%;">
                                    @php
                                        $filteredPendingOvertimeRequests = $pendingOvertimeRequests->filter(function($request) {
                                            return $request->state === 0; // stateが0のものだけをフィルタリング
                                        });
                                    @endphp

                                    @if ($filteredPendingOvertimeRequests->isEmpty())
                                        <div class="card card-body m-3 border">承認待ちの申請はありません</div>
                                    @else
                                        @foreach ($filteredPendingOvertimeRequests as $request)
                                        <div class="card card-body z-0 m-3 border">
                                            <div class="d-md-flex justify-content-md-between">
                                                <div class="text-start">
                                                    <span class="badge overtime_color px-3 py-2">残業申請</span>
                                                </div>
                                                <div class="text-end fw-bold d-flex gap-3">
                                                    @if (!$request->confirmed1_at && !$request->confirmed2_at)
                                                        <button class="text-success px-2 cursor-pointer border border-success rounded-pill"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#editModal"
                                                                data-id="{{ $request->id }}"
                                                                data-start="{{ $request->overtime_start_at }}"
                                                                data-end="{{ $request->overtime_end_at }}"
                                                                data-note="{{ $request->note }}">
                                                            <span class="badge text-success btn_label">編集</span>
                                                            <i class="bi bi-pencil-square ">
                                                            </i>
                                                        </button>
                                                    @endif
                                                    <button class="approval_del_overtime text-danger px-2 cursor-pointer border border-danger rounded-pill" data-id="{{ $request->id }}">
                                                        <span  class="badge text-danger btn_label">削除</span>
                                                        <i class="bi bi-trash3-fill">
                                                        </i>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="text-start">
                                                <div class="fw-bold">
                                                    {{ Carbon::parse($request->overtime_start_at)->format('Y/m/d H:i') }} ~
                                                    {{ Carbon::parse($request->overtime_end_at)->format(' H:i') }}
                                                </div>
                                                <div class="narrow_box">({{ $request->note }})</div>
                                            </div>
                                            <div class="text-end">
                                                <button class="btn btn-outline-secondary btn-sm z-3" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-{{ $request->id }}" aria-expanded="false" aria-controls="collapse-{{ $request->id }}">
                                                    承認フロー▼
                                                </button>
                                            </div>
                                            @php
                                                    $confirmed1At = $request->confirmed1_at;
                                                    $confirmed2At = $request->confirmed2_at;
                                                    // confirmed1_atのフォーマット
                                                    $formattedConfirmed1At = $confirmed1At ? Carbon::parse($confirmed1At)->format('Y/m/d H:i') : '-';
                                                    // confirmed2_atのフォーマット
                                                    $formattedConfirmed2At = $confirmed2At ? Carbon::parse($confirmed2At)->format('Y/m/d H:i') : '-';
                                            @endphp
                                            <div id="collapse-{{ $request->id }}" class="collapse dropdown-content">
                                                <div class="card p-2">
                                                    {{-- 申請者 --}}
                                                    <div class="card text-center p-1 bg-body-secondary">
                                                        <div>
                                                            <span class="badge bg-secondary px-2 me-2">申請者</span>
                                                            <small class="text-muted">{{ Carbon::parse($request->created_at)->format('Y/m/d H:i')??'' }}</small>
                                                        </div>
                                                        <div>{{ $request->user->full_name }}</div>
                                                    </div>
                                                </div>
                                                <div class="card p-2">
                                                    {{-- 承認者1 --}}
                                                    <div class="card text-center p-1 bg-body-secondary">
                                                        <div>
                                                            <span class="badge bg-secondary me-2">承認１</span>
                                                            <small class="text-muted">{{ $formattedConfirmed1At ?? '-' }}</small>
                                                        </div>
                                                        <div>{{ $request->confirmed1User->full_name ?? '' }}</div>
                                                    </div>
                                                </div>
                                                <div class="card p-2">
                                                    {{-- 承認者2 --}}
                                                    <div class="card text-center p-1 bg-body-secondary">
                                                        <div>
                                                            <span class="badge bg-secondary me-2">承認２</span>
                                                            <small class="text-muted">{{ $formattedConfirmed2At ?? '-' }}</small>
                                                        </div>
                                                        <div>{{ $request->confirmed2User->full_name ?? '' }}</div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        @endforeach
                                    @endif
                                </div>
                            </div>

                            <!-- 承認済み -->
                            <div class="overtime_approved text-center border mt-3 card">
                                <div class="card-header bg-success-subtle">
                                    <h4 class="fs-5 fw-bold pt-2">承認済み</h4>
                                </div>
                                <div class="overflow-y-auto m-3" style="height:80%;">
                                    @php
                                        $now = Carbon::now();
                                        $filteredApprovedOvertimeRequests = $approvedOvertimeRequests->filter(function($request) use ($now) {
                                            $overtimeStartAt = Carbon::parse($request->overtime_start_at);
                                            return $request->state === 1 && $overtimeStartAt->isFuture();
                                        });
                                    @endphp

                                    @if ($filteredApprovedOvertimeRequests->isEmpty())
                                        <div class="card card-body m-3 border">承認待ちの申請はありません</div>
                                    @else
                                        @foreach ($filteredApprovedOvertimeRequests as $request)
                                            <div class="card card-body m-3 border">
                                                <div class="d-md-flex justify-content-md-between">
                                                    <div class="text-start">
                                                        <span class="badge overtime_color px-3 py-2">
                                                            残業申請
                                                        </span>
                                                    </div>
                                                    <div class="text-end fw-bold">
                                                        <button class="approval_del_overtime text-danger px-2 fs-6 cursor-pointer border border-danger rounded-pill" data-id="{{ $request->id }}">
                                                            <span class="badge text-danger btn_label">削除</span>
                                                            <i class="bi bi-trash3-fill">
                                                            </i>
                                                        </button>
                                                    </div>
                                                </div>
                                                <div class="text-start">
                                                    <div class="fw-bold">{{  Carbon::parse($request->overtime_start_at)->format('Y/m/d H:i') }} ~ {{  Carbon::parse( $request->overtime_end_at)->format('H:i') }}</div>
                                                    <div class="narrow_box">({{ $request->note }})</div>
                                                </div>
                                                <div class="text-end">
                                                    <button class="btn btn-outline-secondary btn-sm z-3" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-{{ $request->id }}" aria-expanded="false" aria-controls="collapse-{{ $request->id }}">
                                                        承認フロー▼
                                                    </button>
                                                </div>
                                                @php
                                                        $confirmed1At = $request->confirmed1_at;
                                                        $confirmed2At = $request->confirmed2_at;
                                                        // confirmed1_atのフォーマット
                                                        $formattedConfirmed1At = $confirmed1At ? Carbon::parse($confirmed1At)->format('Y/m/d H:i') : '-';
                                                        // confirmed2_atのフォーマット
                                                        $formattedConfirmed2At = $confirmed2At ? Carbon::parse($confirmed2At)->format('Y/m/d H:i') : '-';
                                                @endphp
                                                <div id="collapse-{{ $request->id }}" class="collapse dropdown-content">
                                                    <div class="card p-2">
                                                        {{-- 申請者 --}}
                                                        <div class="card text-center p-1 bg-body-secondary">
                                                            <div>
                                                                <span class="badge bg-secondary px-2 me-2">申請者</span>
                                                                <small class="text-muted">{{ Carbon::parse($request->created_at)->format('Y/m/d H:i') }}</small>
                                                            </div>
                                                            <div>{{ $request->user->full_name }}</div>
                                                        </div>
                                                    </div>
                                                    <div class="card p-2">
                                                        {{-- 承認者1 --}}
                                                        <div class="card text-center p-1 bg-body-secondary">
                                                            <div>
                                                                <span class="badge bg-secondary me-2">承認１</span>
                                                                <small class="text-muted">{{ $formattedConfirmed1At ?? '-' }}</small>
                                                            </div>
                                                            <div>{{ $request->confirmed1User->full_name ?? '' }}</div>
                                                        </div>
                                                    </div>
                                                    <div class="card p-2">
                                                        {{-- 承認者2 --}}
                                                        <div class="card text-center p-1 bg-body-secondary">
                                                            <div>
                                                                <span class="badge bg-secondary me-2">承認２</span>
                                                                <small class="text-muted">{{ $formattedConfirmed2At ?? '-' }}</small>
                                                            </div>
                                                            <div>{{ $request->confirmed2User->full_name ?? '' }}</div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    @endif
                                </div>
                            </div>

                            <!-- 過去の申請 -->
                            <div class="overtime_approved text-center border m-3 card">
                                <div class="card-header">
                                    <h4 class="fs-5 fw-bold pt-2">過去の申請</h4>
                                </div>
                                <div class="overflow-y-auto m-3" style="height:80%;">
                                    @php
                                    // 現在の日付と1年前の日付を取得（コピーを作成）
                                        $now = Carbon::now();
                                        $oneYearAgo = $now->copy()->subYear();  // ここでコピーを使用

                                        $filteredPastOvertimeRequests = $approvedOvertimeRequests->filter(function($request) use ($oneYearAgo, $now) {
                                            $overtimeStartAt = Carbon::parse($request->overtime_start_at);
                                            return $request->state === 1 && $overtimeStartAt->between($oneYearAgo, $now);
                                        });
                                    @endphp

                                    @if ($filteredPastOvertimeRequests->isEmpty())
                                        <div class="card card-body m-3 border">過去の申請はありません</div>
                                    @else
                                        @foreach ($filteredPastOvertimeRequests as $request)
                                            <div class="card card-body m-3 border">
                                                <div class="d-md-flex justify-content-md-between">
                                                    <div class="text-start">
                                                        <span class="badge overtime_color px-3 py-2">
                                                            残業申請
                                                        </span>
                                                    </div>
                                                    @php
                                                        // 残業開始日からその月の直前の16日を算出
                                                        $overtimeStart = Carbon::parse($request->overtime_start_at);
                                                        $cutoffDate = $overtimeStart->copy()->day < 16
                                                            ? $overtimeStart->copy()->subMonth()->day(16)
                                                            : $overtimeStart->copy()->day(16);

                                                        // 該当ユーザーのその16日が monthly_work_infos に存在するか
                                                        $isLocked = \DB::table('monthly_work_infos')
                                                            ->where('user_id', $request->user_id)
                                                            ->whereDate('work_month', $cutoffDate->toDateString())
                                                            ->exists();
                                                    @endphp

                                                    @if(($login_user->user_type == 0 || $login_user->auth_labor == 1) && !$isLocked)
                                                        <div class="text-end fw-bold">
                                                            <button class="approval_del_overtime text-danger px-2 fs-6 cursor-pointer border border-danger rounded-pill" data-id="{{ $request->id }}">
                                                                <span class="badge text-danger">削除</span>
                                                                <i class="bi bi-trash3-fill">
                                                                </i>
                                                            </button>
                                                        </div>
                                                    @endif
                                                </div>
                                                <div class="text-start">
                                                    <div class="fw-bold">{{  Carbon::parse($request->overtime_start_at)->format('Y/m/d H:i') }} ~ {{  Carbon::parse( $request->overtime_end_at)->format('H:i') }}</div>
                                                    <div class="narrow_box">({{ $request->note }})</div>
                                                </div>
                                                <div class="text-end">
                                                    <button class="btn btn-outline-secondary btn-sm z-3" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-{{ $request->id }}" aria-expanded="false" aria-controls="collapse-{{ $request->id }}">
                                                        承認フロー▼
                                                    </button>
                                                </div>
                                                @php
                                                        $confirmed1At = $request->confirmed1_at;
                                                        $confirmed2At = $request->confirmed2_at;
                                                        // confirmed1_atのフォーマット
                                                        $formattedConfirmed1At = $confirmed1At ? Carbon::parse($confirmed1At)->format('Y/m/d H:i') : '-';
                                                        // confirmed2_atのフォーマット
                                                        $formattedConfirmed2At = $confirmed2At ? Carbon::parse($confirmed2At)->format('Y/m/d H:i') : '-';
                                                @endphp
                                                <div id="collapse-{{ $request->id }}" class="collapse dropdown-content">
                                                    <div class="card p-2">
                                                        {{-- 申請者 --}}
                                                        <div class="card text-center p-1 bg-body-secondary">
                                                            <div>
                                                                <span class="badge bg-secondary px-2 me-2">申請者</span>
                                                                <small class="text-muted">{{ Carbon::parse($request->created_at)->format('Y/m/d H:i') }}</small>
                                                            </div>
                                                            <div>{{ $request->user->full_name }}</div>
                                                        </div>
                                                    </div>
                                                    <div class="card p-2">
                                                        {{-- 承認者1 --}}
                                                        <div class="card text-center p-1 bg-body-secondary">
                                                            <div>
                                                                <span class="badge bg-secondary me-2">承認１</span>
                                                                <small class="text-muted">{{ $formattedConfirmed1At ?? '-' }}</small>
                                                            </div>
                                                            <div>{{ $request->confirmed1User->full_name ?? '' }}</div>
                                                        </div>
                                                    </div>
                                                    <div class="card p-2">
                                                        {{-- 承認者2 --}}
                                                        <div class="card text-center p-1 bg-body-secondary">
                                                            <div>
                                                                <span class="badge bg-secondary me-2">承認２</span>
                                                                <small class="text-muted">{{ $formattedConfirmed2At ?? '-' }}</small>
                                                            </div>
                                                            <div>{{ $request->confirmed2User->full_name ?? '' }}</div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ログ -->
        @if($login_user->user_type == 2)<!--完成したら０に変更-->
            <div class="retention_pane tab-pane fade show h-100 mb-3 overflow-y-hidden" id="overtime_log" role="tabpanel" aria-labelledby="overtime-log-tab">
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
