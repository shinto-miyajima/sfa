@extends('layouts.base')
@section('title', '案件一覧')
{{-- <link href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script> --}}
@section('main_button')
    <div class="d-flex justify-content-between align-items-center">
        <div class="fw-bold me-3">
            @if ($csv_upload)
                <div>最終アップロード担当：{{ $csv_upload->last_name }} {{ $csv_upload->first_name }}</div>
            @else
                <div>最終アップロード担当：</div>
            @endif

            @if ($csv_upload && $csv_upload->uploaded_at)
                <div>最終アップロード日時：{{ \Carbon\Carbon::parse($csv_upload->uploaded_at)->format('Y-m-d H:i') }}</div>
            @else
                <div>最終アップロード日時：</div>
            @endif
        </div>
        <a class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#upload">CSVアップロード</a>
    </div>
@endsection

@section('content')
@include('modals.file_upload_modal')
@include('modals.sorting_modal')
@include('modals.project_goal_modal')

@php
    use Carbon\Carbon;
@endphp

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

    <script>
        window.addEventListener('DOMContentLoaded', () => {
            const success = localStorage.getItem('toast_success');
            if (success) {
                showToast('success', success);
                localStorage.removeItem('toast_success'); // 表示後に削除
            }
        });
    </script>

    <div class="card shadow mt-3">
        <nav class="rounded-top bg-secondary-subtle w-100">
            <div class="nav nav-underline gap-0">
                <button class="nav-link main_nav rounded-top-1 fw-bold w-15 text-secondary active" data-bs-toggle="tab" data-bs-target="#tab-1" role="tab" aria-selected="true">受注案件一覧</button>
                <button class="nav-link main_nav rounded-top-1 fw-bold w-15 text-secondary" data-bs-toggle="tab" data-bs-target="#tab-2" role="tab" aria-selected="false">担当リスト</button>
                <button class="nav-link main_nav rounded-top-1 fw-bold w-15 text-secondary" data-bs-toggle="tab" data-bs-target="#tab-3" role="tab" aria-selected="false">集計表（年次）</button>
                <button class="nav-link main_nav rounded-top-1 fw-bold w-15 text-secondary"
                    data-bs-toggle="tab" data-bs-target="#tab-4" role="tab" aria-selected="false">
                    集計表（月次）
                </button>

            </div>
        </nav>
        <div class="tab-content">
            <!--受注案件一覧-->
            <div class="tab-pane fade show active" id="tab-1">
                <form action="{{ route('order.project_list') }}" method="GET" id="refinesearch" autocomplete="off">
                    <input type="hidden" name="active_tab" id="active_tab" value="{{ request('active_tab', '#tab-1') }}">
                    <input type="hidden" name="per_page" value="{{ request('per_page', 15) }}">
                    <div class="mx-3 my-2 mt-3 mb-4 search-box">
                        <h5 class="ms-3 mt-3 fw-bold">絞り込み検索</h5>
                        <p class="ms-4">※「受注日」と「納期」の両方を指定すると、どちらも満たすデータのみ表示されます。</p>
                        <div class="row mt-3 ms-3">
                            <div class="col-2">
                                <input type="number" name="estimate_no" id="estimate_no" class="form-control" value="{{ request('estimate_no') }}" placeholder="見積No.">
                            </div>
                            <div class="col-2 ">
                                <input type="text" name="order_date" id="order_date" class="form-control f-range" value="{{ request('order_date') }}" placeholder="受注日（受付日）">
                            </div>
                            <div class="col-2 ">
                                <input type="text" name="scheduled_delivery" id="scheduled_delivery" class="form-control f-range" value="{{ request('scheduled_delivery') }}" placeholder="納期">
                            </div>
                            <div class="col-2 ">
                                <input type="text" name="own_deadline" id="own_deadline" class="form-control f-range" value="{{ request('own_deadline') }}" placeholder="社内納期">
                            </div>
                            
                            <div class="col-2">
                                <select name="customer_name" id="customer_name" class="customer_select form-control ">
                                    <option value="" >顧客名</option>
                                        @foreach ($customers as $customer)
                                            <option value="{{ $customer->customer_name }}" {{ request('customer_name') === $customer->customer_name ? 'selected' : '' }}>{{ $customer->customer_name }}</option>
                                        @endforeach
                                </select>
                            </div>
                            <div class="col-2">
                                <select name="sales_staff" id="sales_staff" class="form-select ">
                                    <option value="">担当者</option>
                                        @foreach ($sales_staffs as $staff)
                                            <option value="{{ $staff->id }}" {{ request('sales_staff') == $staff->id ? 'selected' : '' }}>
                                                {{ $staff->last_name }} {{ $staff->first_name }}
                                            </option>
                                        @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap mt-3 mx-3">
                            <div class="d-flex mt-2 mx-3" >
                                <h6 class="mt-1 me-2 fw-bold">懸念案件</h6>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_worry" id="is_worry" value="1" {{ request('is_worry') == '1' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="is_worry">懸念</label>
                                </div>
                            </div>
                            <div class="d-flex mx-3 mt-2">
                                <h6 class="mt-1 me-2 fw-bold">ランニングリスト</h6>
                                <div class="form-check ">
                                    <input class="form-check-input" type="checkbox" name="category_id" id="category_id" value="4" {{ request('category_id') == '4' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="category_id">ランニング</label>
                                    <a class="text-secondary ps-2" data-bs-toggle="tooltip" title="ランニングにチェックを入れると通常の案件は表示されず、ランニング案件のみ表示されるようになります。"><i class="bi bi-question-circle"></i></a>
                                </div>
                            </div>
                            <div class="d-flex ms-3 mt-2">
                                <h6 class="mt-1 fw-bold">成約状況<h6>
                                <div class="d-flex mx-3">
                                    @foreach (['0'=>'継続','1'=>'成約','2'=>'失注','3'=>'予算'] as $key => $value)
                                        <div class="form-check me-3">
                                            <input type="checkbox" name="accepts[]" value="{{ $key }}" id="accept_{{ $key }}" class="form-check-input"
                                                {{ is_array(request('accepts')) && in_array($key, request('accepts')) ? 'checked' : '' }}>
                                            <label for="accept_{{ $key }}" class="form-check-label mt-1">{{ $value }}</label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            <div class="d-flex mx-3 mt-2">
                                <h6 class="mt-1 fw-bold">確認状況<h6>
                                <div class="d-flex mx-3">
                                    @foreach (['null'=>'未確認'] as $key => $value)
                                        <div class="form-check me-3">
                                            <input type="checkbox" name="Unknown[]" value="{{ $key }}" id="Unknown_{{ $key }}" class="form-check-input"
                                                {{ is_array(request('Unknown')) && in_array($key, request('Unknown')) ? 'checked' : '' }}>
                                            <label for="Unknown_{{ $key }}" class="form-check-label mt-1">{{ $value }}</label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            <div class="col d-flex ms-3 mt-2 progress-status" style="flex: 1 1 400px; min-width: 400px;">
                                <h6 class="mt-1 fw-bold">進行状況<h6>
                                <div class="d-flex mx-3">
                                    @foreach (['0'=>'開始前','1'=>'進行中','2'=>'停滞中','3'=>'完了'] as $key => $value)
                                        <div class="form-check pe-3">
                                            <input type="checkbox" name="states[]" value="{{ $key }}" id="state_{{ $key }}" class="form-check-input"
                                                {{ is_array(request('states')) && in_array($key, request('states')) ? 'checked' : '' }}>
                                            <label for="state_{{ $key }}" class="form-check-label mt-1">{{ $value }}</label>
                                        </div>
                                    @endforeach
                                    <a class="text-secondary pt-1" data-bs-toggle="tooltip" title="こちらの完了にチェックを入れると通常表示されていなかった完了済み案件を確認することができます。"><i class="bi bi-question-circle"></i></a>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-center border-bottom">
                            <button type="submit" class="btn btn-primary btn-sm mt-2 mb-3 mx-2 fw-bold"><i class="bi bi-search pe-1"></i>検索</button>
                            <a href="{{ route('order.project_list') }}" type="button" id="form_reset_btn" class="btn btn-secondary btn-sm mt-2 mb-3 mx-2 fw-bold">クリア</a>
                        </div>

                        <div class="row my-3 mx-3">
                            <h6 class="col-auto mt-2 mb-2 fw-bold">キーワード検索</h6>
                            <div class="col-12 col-sm-3 mb-2">
                                <input type="search" name="keyword" value="{{ request('keyword') }}" class="form-control" id="input_searchid" placeholder="顧客名または案件名">
                            </div>
                            <div class="col mt-1">
                                <button type="submit" id="searchButton" class="btn btn-primary btn-sm fw-bold"><i class="bi bi-search pe-1"></i>検索</button>
                            </div>
                        </div>
                    </div>

                    <input type="hidden" id="sortColumn" name="sortColumn" value="{{ request('sortColumn', '') }}">
                    <input type="hidden" id="sortOrder"  name="sortOrder" value="{{ request('sortOrder', '') }}">
                </form>
                <div class="d-flex justify-content-between mx-3">
                    <div class="pt-2"><span>合計表示件数：{{ $projects->total() }}件</span><span>（見積書合計金額：{{ number_format($total_estimate_amount) }}円）</span></div>
                    <div>
                        <a class="btn btn-primary mx-1" onclick="printTable()"><i class="bi bi-printer"></i>印刷</a>
                        <a class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#sorting">並べ替え</a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered text-nowrap" id="table_all">
                            @if(count($projects) > 0)
                                <thead class="table-light" id="table_head">
                                    <tr class="text-center">
                                        <th></th>
                                        <th>見積No.</th>
                                        <th>
                                            見積作成日
                                            <a class="text-secondary ps-1" data-bs-toggle="tooltip" title="見積作成日が前月以前で、成約状況が未確認の案件は日付が赤色で表示されます。該当する案件については、成約状況の入力をお願いします。"><i class="bi bi-question-circle"></i></a>
                                        </th>
                                        <th>顧客No.</th>
                                        <th>顧客名</th>
                                        <th>担当</th>
                                        <th>案件名</th>
                                        <th>見積金額</th>
                                        <th>受注日</th>
                                        <th>社内納期</th>
                                        <th>納期</th>
                                        <th>成約<br>状況</th>
                                        <th>進行<br>状況</th>
                                        <th>編集</th>
                                        <th>受注<br>管理表</th>
                                    </tr>
                                </thead>
                                <tbody id="table_body">
                                    @foreach ($projects as $project)
                                        @if(!(($project->accept == "失注" || $project->state == "完了") && !in_array("2", request('accepts', [])) && !in_array("3", request('states', [])) && !request()->has('tally')))
                                            <tr>
                                                <!-- アイコン表示 -->
                                                <td class="text-center">
                                                    <a href="{{ route('order.project_detail', ['project' => $project->id]) }}" style="display:block; width:100%; height:100%; text-decoration:none; color:inherit;">
                                                        @if(($project->state !== "完了") && !in_array("3", request('states', [])))
                                                            @php
                                                                $columnsToCheck = ['accept'];
                                                                $isNullOrEmpty = false;

                                                                foreach($columnsToCheck as $column) {
                                                                    // null または 空文字の場合に未確認とする
                                                                    if(is_null($project->$column) || trim($project->$column) === '') {
                                                                        $isNullOrEmpty = true;
                                                                        break;
                                                                    }
                                                                }
                                                            @endphp

                                                            {!! $isNullOrEmpty ? '<i class="bi bi-exclamation-triangle-fill text-warning fs-5" data-bs-toggle="tooltip" title="未確認案件"></i>' : '' !!}

                                                            @php
                                                                $columnsToCheck = ['is_worry'];
                                                                $isWorry = false;

                                                                foreach($columnsToCheck as $column) {
                                                                    if($project->$column == 1) {
                                                                        $isWorry = true;
                                                                        break;
                                                                    }
                                                                }
                                                            @endphp

                                                            {!! $isWorry ? '<i class="bi bi-emoji-frown-fill text-info fs-5" data-bs-toggle="tooltip" title="懸念案件"></i>' : '' !!}

                                                            @php
                                                                $ownDeadline = false;
                                                                if (!empty($project->own_deadline) && strtotime($project->own_deadline) >= strtotime('today') && strtotime($project->own_deadline) <= strtotime('+14 days') && strtotime($project->own_deadline) <= strtotime($project->tech_check_date)) {
                                                                    $ownDeadline = true;
                                                                }elseif (!empty($project->own_deadline) && strtotime($project->own_deadline) < strtotime('today')) {
                                                                    $ownDeadline = false; // 期限切れなら非表示
                                                                }
                                                            @endphp

                                                            {!! $ownDeadline ? '<i class="bi bi-flag-fill text-warning fs-5" data-bs-toggle="tooltip" title="社内納期2週間前"></i>' : '' !!}

                                                            @php
                                                                $ownDeadline = false;
                                                                if (!empty($project->own_deadline) && strtotime($project->own_deadline) < strtotime('today') && strtotime($project->own_deadline) <= strtotime($project->tech_check_date)) {
                                                                    $ownDeadline = true;
                                                                }
                                                            @endphp

                                                            {!! $ownDeadline ? '<i class="bi bi-flag-fill text-danger fs-5" data-bs-toggle="tooltip" title="社内納期終了"></i>' : '' !!}
                                                        @else
                                                            <span style="display:inline-block; width:1em;"></span>
                                                        @endif
                                                    </a>
                                                </td>
                                                <!--見積No-->
                                                <td @class(['text-center',
                                                        'bg-info-subtle' => ($project->is_worry == 1),
                                                        'bg-warning-subtle' => (!empty($project->scheduled_delivery) && strtotime($project->scheduled_delivery) >= strtotime('today') && strtotime($project->scheduled_delivery) <= strtotime('+14 days')),
                                                        'bg-danger-subtle' => (!empty($project->scheduled_delivery) && $project->scheduled_delivery < Carbon::today()->toDateString()),
                                                    ])
                                                    @if($project->state == "完了" && $project->accept != "失注") 
                                                        style="background-color:#d1e7dd !important;  padding:0 !important;"
                                                    @elseif($project->accept == "失注" && $project->state != "完了") 
                                                        style="background-color:#6c757d !important;  padding:0 !important;" 
                                                    @else
                                                        style="padding:0 !important;"
                                                    @endif
                                                    >
                                                    <a href="{{ route('order.project_detail', ['project' => $project->id]) }}" class="p-2"
                                                    style="display:block; width:100%; height:100%; text-decoration:none; color:inherit;">
                                                        {{ $project->estimate_no  ?? ''}}&nbsp;
                                                    </a>
                                                </td>
                                                <!-- 見積作成日 -->
                                                <td @class(['text-center',
                                                    'bg-info-subtle' => ($project->is_worry == 1),
                                                    'bg-warning-subtle' => (!empty($project->scheduled_delivery) && strtotime($project->scheduled_delivery) >= strtotime('today') && strtotime($project->scheduled_delivery) <= strtotime('+14 days')),
                                                    'bg-danger-subtle' => (!empty($project->scheduled_delivery) && $project->scheduled_delivery < Carbon::today()->toDateString()),
                                                ])
                                                @if($project->state == "完了" && $project->accept != "失注") 
                                                    style="background-color:#d1e7dd !important;  padding:0 !important;"
                                                @elseif($project->accept == "失注" && $project->state != "完了") 
                                                    style="background-color:#6c757d !important;  padding:0 !important;" 
                                                @else
                                                    style="padding:0 !important;"
                                                @endif
                                                >
                                                    @php
                                                        $isUnconfirmed = is_null($project->accept) || trim($project->accept) === '';

                                                        $dateRed = false;
                                                        if ($isUnconfirmed && !empty($project->estimate_create_date)) {
                                                            $estimateDate = Carbon::parse($project->estimate_create_date);
                                                            $dateRed = $estimateDate->lt(Carbon::now()->startOfMonth());
                                                        }
                                                    @endphp

                                                    <a href="{{ route('order.project_detail', ['project' => $project->id]) }}" 
                                                        class="p-2 {{ $dateRed ? 'text-danger fw-bold fst-italic' : '' }}"
                                                    style="display:block; width:100%; height:100%; text-decoration:none; color:inherit;">
                                                        {{ $project->estimate_create_date  ?? ''}}&nbsp;
                                                    </a>
                                                </td>
                                                <!-- 顧客No -->
                                                <td @class(['text-center',
                                                        'bg-info-subtle' => ($project->is_worry == 1),
                                                        'bg-warning-subtle' => (!empty($project->scheduled_delivery) && strtotime($project->scheduled_delivery) >= strtotime('today') && strtotime($project->scheduled_delivery) <= strtotime('+14 days')),
                                                        'bg-danger-subtle' => (!empty($project->scheduled_delivery) && $project->scheduled_delivery < Carbon::today()->toDateString()),
                                                    ])
                                                    @if($project->state == "完了" && $project->accept != "失注") 
                                                        style="background-color:#d1e7dd !important;  padding:0 !important;" 
                                                    @elseif($project->accept == "失注" && $project->state != "完了") 
                                                        style="background-color:#6c757d !important;  padding:0 !important;" 
                                                    @else
                                                        style="padding:0 !important;"
                                                    @endif
                                                    >
                                                    <a href="{{ route('order.project_detail', ['project' => $project->id]) }}" class="p-2"
                                                    style="display:block; width:100%; height:100%; text-decoration:none; color:inherit;">
                                                        {{ $project->customer_no  ?? ''}}&nbsp;
                                                    </a>
                                                </td>
                                                <!-- 顧客名 -->
                                                <td @class([
                                                        'text-center',
                                                        'bg-info-subtle' => ($project->is_worry == 1),
                                                        'bg-warning-subtle' => (!empty($project->scheduled_delivery) && strtotime($project->scheduled_delivery) >= strtotime('today') && strtotime($project->scheduled_delivery) <= strtotime('+14 days')),
                                                        'bg-danger-subtle' => (!empty($project->scheduled_delivery) && $project->scheduled_delivery < Carbon::today()->toDateString()),
                                                    ])
                                                    @if($project->state == "完了" && $project->accept != "失注") 
                                                        style="background-color:#d1e7dd !important; padding:0 !important;"
                                                    @elseif($project->accept == "失注" && $project->state != "完了") 
                                                        style="background-color:#6c757d !important; padding:0 !important;"
                                                    @else
                                                        style="padding:0 !important;"
                                                    @endif
                                                >
                                                    <a href="{{ route('order.project_detail', ['project' => $project->id]) }}" class="p-2"
                                                    style="display:block; width:100%; height:100%; text-decoration:none; color:inherit;">
                                                        {{ $project->customer_name  ?? '' }}&nbsp;
                                                    </a>
                                                </td>
                                                <!-- 担当者 -->
                                                @php
                                                    $staff = DB::table('projects')
                                                    ->join('users', 'users.id', '=', 'projects.assignee')
                                                    ->select('users.last_name', 'users.first_name')
                                                    ->where('projects.id', '=', $project->id)
                                                    ->first();
                                                @endphp
                                                <td @class(['text-center',
                                                        'bg-info-subtle' => ($project->is_worry == 1),
                                                        'bg-warning-subtle' => (!empty($project->scheduled_delivery) && strtotime($project->scheduled_delivery) >= strtotime('today') && strtotime($project->scheduled_delivery) <= strtotime('+14 days')),
                                                        'bg-danger-subtle' => (!empty($project->scheduled_delivery) && $project->scheduled_delivery < Carbon::today()->toDateString()),
                                                    ])
                                                    @if($project->state == "完了" && $project->accept != "失注") 
                                                        style="background-color:#d1e7dd !important;  padding:0 !important;" 
                                                    @elseif($project->accept == "失注" && $project->state != "完了") 
                                                        style="background-color:#6c757d !important; padding:0 !important;"
                                                    @else
                                                        style="padding:0 !important;"
                                                    @endif
                                                    >
                                                    <a href="{{ route('order.project_detail', ['project' => $project->id]) }}" class="p-2"
                                                    style="display:block; width:100%; height:100%; text-decoration:none; color:inherit;">
                                                        @if (request()->input('tally') == 1)
                                                            <!-- 集計表から絞り込んでいる場合の表示 -->
                                                            {{ $project->last_name ?? '未登録' }}
                                                        @else
                                                            {{ $staff->last_name ?? '未登録' }}
                                                        @endif
                                                    </a>
                                                </td>
                                                <!-- 案件名 -->
                                                <td @class(['text-center',
                                                        'bg-info-subtle' => ($project->is_worry == 1),
                                                        'bg-warning-subtle' => (!empty($project->scheduled_delivery) && strtotime($project->scheduled_delivery) >= strtotime('today') && strtotime($project->scheduled_delivery) <= strtotime('+14 days')),
                                                        'bg-danger-subtle' => (!empty($project->scheduled_delivery) && $project->scheduled_delivery < Carbon::today()->toDateString()),
                                                    ])
                                                    @if($project->state == "完了" && $project->accept != "失注") 
                                                        style="background-color:#d1e7dd !important; padding:0 !important;" 
                                                    @elseif($project->accept == "失注" && $project->state != "完了") 
                                                        style="background-color:#6c757d !important;  padding:0 !important;"
                                                    @else
                                                        style="padding:0 !important;"
                                                    @endif
                                                    >
                                                    <a href="{{ route('order.project_detail', ['project' => $project->id]) }}" class="p-2"
                                                    style="display:block; width:100%; height:100%; text-decoration:none; color:inherit;">
                                                        {{ \Illuminate\Support\Str::limit($project->project_name, 40,'...') ?? ''}}
                                                    </a>
                                                </td>
                                                <!-- 見積金額 -->
                                                <td @class(['text-center',
                                                        'bg-info-subtle' => ($project->is_worry == 1),
                                                        'bg-warning-subtle' => (!empty($project->scheduled_delivery) && strtotime($project->scheduled_delivery) >= strtotime('today') && strtotime($project->scheduled_delivery) <= strtotime('+14 days')),
                                                        'bg-danger-subtle' => (!empty($project->scheduled_delivery) && $project->scheduled_delivery < Carbon::today()->toDateString()),
                                                    ])
                                                    @if($project->state == "完了" && $project->accept != "失注") 
                                                        style="background-color:#d1e7dd !important;  padding:0 !important;" 
                                                    @elseif($project->accept == "失注" && $project->state != "完了") 
                                                        style="background-color:#6c757d !important;  padding:0 !important;"
                                                    @else
                                                        style="padding:0 !important;"
                                                    @endif 
                                                    >
                                                    <a href="{{ route('order.project_detail', ['project' => $project->id]) }}" class="p-2"
                                                    style="display:block; width:100%; height:100%; text-decoration:none; color:inherit;">
                                                        {{ number_format($project->estimate_money) }}&nbsp;円
                                                    </a>
                                                </td>
                                                <!-- 受注日 -->
                                                <td @class(['text-center',
                                                        'bg-info-subtle' => ($project->is_worry == 1),
                                                        'bg-warning-subtle' => (!empty($project->scheduled_delivery) && strtotime($project->scheduled_delivery) >= strtotime('today') && strtotime($project->scheduled_delivery) <= strtotime('+14 days')),
                                                        'bg-danger-subtle' => (!empty($project->scheduled_delivery) && $project->scheduled_delivery < Carbon::today()->toDateString()),
                                                    ])
                                                    @if($project->state == "完了" && $project->accept != "失注") 
                                                        style="background-color:#d1e7dd !important; padding:0 !important;" 
                                                    @elseif($project->accept == "失注" && $project->state != "完了") 
                                                        style="background-color:#6c757d !important;  padding:0 !important;"
                                                    @else
                                                        style="padding:0 !important;"
                                                    @endif
                                                    ><a href="{{ route('order.project_detail', ['project' => $project->id]) }}" class="p-2"
                                                    style="display:block; width:100%; height:100%; text-decoration:none; color:inherit;">
                                                        {{ $project->order_date  ?? ''}}&nbsp;
                                                    </a>
                                                </td>
                                                <!-- 社内納期 -->
                                                <td @class(['text-center',
                                                        'bg-info-subtle' => ($project->is_worry == 1),
                                                        'bg-nearwarning-subtle' => (!empty($project->own_deadline) && strtotime($project->own_deadline) >= strtotime('today') && strtotime($project->own_deadline) <= strtotime('+14 days') && strtotime($project->own_deadline) <= strtotime($project->tech_check_date)),
                                                        'text-nearwarning-emphasis fw-bold fst-italic' => (!empty($project->own_deadline) && strtotime($project->own_deadline) >= strtotime('today') && strtotime($project->own_deadline) <= strtotime('+14 days') && strtotime($project->own_deadline) <= strtotime($project->tech_check_date)),
                                                        'bg-secondary-subtle' => (!empty($project->own_deadline) && $project->own_deadline < Carbon::today()->toDateString() && strtotime($project->own_deadline) <= strtotime($project->tech_check_date)),
                                                        'text-secondary fw-bold fst-italic' => (!empty($project->own_deadline) && $project->own_deadline < Carbon::today()->toDateString() && strtotime($project->own_deadline) <= strtotime($project->tech_check_date)),

                                                        'bg-warning-subtle' => (!empty($project->scheduled_delivery) && strtotime($project->scheduled_delivery) >= strtotime('today') && strtotime($project->scheduled_delivery) <= strtotime('+14 days')),
                                                        'text-warning-emphasis fw-bold fst-italic' => (!empty($project->scheduled_delivery) && strtotime($project->scheduled_delivery) >= strtotime('today') && strtotime($project->scheduled_delivery) <= strtotime('+14 days')),
                                                        'bg-danger-subtle' => (!empty($project->scheduled_delivery) && $project->scheduled_delivery < Carbon::today()->toDateString()),
                                                        'text-danger fw-bold fst-italic' => (!empty($project->scheduled_delivery) && $project->scheduled_delivery < Carbon::today()->toDateString()),
                                                    ])
                                                    @if($project->state == "完了" && $project->accept != "失注") 
                                                        style="background-color:#d1e7dd !important; color: inherit !important;  padding:0 !important;"
                                                    @elseif($project->accept == "失注" && $project->state != "完了") 
                                                        style="background-color:#6c757d !important; color: inherit !important;  padding:0 !important;"
                                                    @else 
                                                        style="padding:0 !important;"
                                                    @endif 
                                                    >
                                                    <a href="{{ route('order.project_detail', ['project' => $project->id]) }}" class="p-2"
                                                    style="display:block; width:100%; height:100%; text-decoration:none; color:inherit;">
                                                        {{ $project->own_deadline  ?? ''}}&nbsp;
                                                    </a>
                                                </td>
                                                <!-- 納期 -->
                                                <td @class(['text-center',
                                                        'bg-info-subtle' => ($project->is_worry == 1),
                                                        'bg-warning-subtle' => (!empty($project->scheduled_delivery) && strtotime($project->scheduled_delivery) >= strtotime('today') && strtotime($project->scheduled_delivery) <= strtotime('+14 days')),
                                                        'text-warning-emphasis fw-bold fst-italic' => (!empty($project->scheduled_delivery) && strtotime($project->scheduled_delivery) >= strtotime('today') && strtotime($project->scheduled_delivery) <= strtotime('+14 days')),
                                                        'bg-danger-subtle' => (!empty($project->scheduled_delivery) && $project->scheduled_delivery < Carbon::today()->toDateString()),
                                                        'text-danger fw-bold fst-italic' => (!empty($project->scheduled_delivery) && $project->scheduled_delivery < Carbon::today()->toDateString()),
                                                    ])
                                                    @if($project->state == "完了" && $project->accept != "失注") 
                                                        style="background-color:#d1e7dd !important; color: inherit !important; padding:0 !important;"
                                                    @elseif($project->accept == "失注" && $project->state != "完了") 
                                                        style="background-color:#6c757d !important; color: inherit !important;  padding:0 !important;"
                                                    @else
                                                        style="padding:0 !important;"
                                                    @endif 
                                                    ><a href="{{ route('order.project_detail', ['project' => $project->id]) }}" class="p-2"
                                                    style="display:block; width:100%; height:100%; text-decoration:none; color:inherit;">
                                                        {{ $project->scheduled_delivery  ?? ''}}&nbsp;
                                                    </a>
                                                </td>
                                                <!-- 成約状況 -->
                                                <td @class(['text-center',
                                                        'bg-info-subtle' => ($project->is_worry == 1),
                                                        'bg-warning-subtle' => (!empty($project->scheduled_delivery) && strtotime($project->scheduled_delivery) >= strtotime('today') && strtotime($project->scheduled_delivery) <= strtotime('+14 days')),
                                                        'bg-danger-subtle' => (!empty($project->scheduled_delivery) && $project->scheduled_delivery < Carbon::today()->toDateString()),
                                                    ])
                                                    @if($project->state == "完了" && $project->accept != "失注") 
                                                        style="background-color:#d1e7dd !important; padding:0 !important;" 
                                                    @elseif($project->accept == "失注" && $project->state != "完了") 
                                                        style="background-color:#6c757d !important; padding:0 !important;"
                                                    @else
                                                        style="padding:0 !important;"
                                                    @endif
                                                    >
                                                    <a href="{{ route('order.project_detail', ['project' => $project->id]) }}" class="p-2"
                                                        style="display:block; width:100%; height:100%; text-decoration:none; color:inherit;">
                                                            {{ trim($project->accept ?? '') === '' ? '未確認' : $project->accept }}
                                                    </a>
                                                </td>
                                                <!-- 進行状況 -->
                                                <td 
                                                    @class([
                                                        'text-center',
                                                        'bg-info-subtle' => ($project->is_worry == 1),
                                                        'bg-warning-subtle' => (!empty($project->scheduled_delivery) && strtotime($project->scheduled_delivery) >= strtotime('today') && strtotime($project->scheduled_delivery) <= strtotime('+14 days')),
                                                        'bg-danger-subtle' => (!empty($project->scheduled_delivery) && $project->scheduled_delivery < Carbon::today()->toDateString()),
                                                    ])
                                                    @style([
                                                        'background-color:#d1e7dd !important;' => ($project->state == "完了" && $project->accept != "失注"),
                                                        'background-color:#6c757d !important;' => ($project->accept == "失注" && $project->state != "完了"),
                                                        'font-size:10px;' => ($project->state === "完了" && !empty($project->completed_at)),
                                                        'padding:0 !important;',
                                                    ])
                                                >   
                                                    <a href="{{ route('order.project_detail', ['project' => $project->id]) }}" class="p-2"
                                                    style="display:block; width:100%; height:100%; text-decoration:none; color:inherit;">
                                                        {{ $project->state }}
                                                        @if($project->state === "完了" && !empty($project->completed_at))
                                                            <div style="font-size:12px;">
                                                                ({{ Carbon::parse($project->completed_at)->format('Y-m-d') }})
                                                            </div>
                                                        @endif
                                                    </a>
                                                </td>
                                                <!-- 編集 -->
                                                <td @class(['text-center',
                                                        'bg-info-subtle' => ($project->is_worry == 1),
                                                        'bg-warning-subtle' => (!empty($project->scheduled_delivery) && strtotime($project->scheduled_delivery) >= strtotime('today') && strtotime($project->scheduled_delivery) <= strtotime('+14 days')),
                                                        'bg-danger-subtle' => (!empty($project->scheduled_delivery) && $project->scheduled_delivery < Carbon::today()->toDateString()),
                                                    ])
                                                    @if($project->state == "完了" && $project->accept != "失注") style="background-color:#d1e7dd !important;" @endif
                                                    @if($project->accept == "失注" && $project->state != "完了") style="background-color:#6c757d !important;" @endif
                                                    onclick="event.stopPropagation();"><a href="{{ route('order.project_edit',['project' => $project->id]) }}" target="_blank"><i class="bi bi-pencil-square fs-5 project_cursor_change"></i></a>
                                                </td>
                                                <!-- 受注管理表 -->
                                                <td @class(['text-center',
                                                        'bg-info-subtle' => ($project->is_worry == 1),
                                                        'bg-warning-subtle' => (!empty($project->scheduled_delivery) && strtotime($project->scheduled_delivery) >= strtotime('today') && strtotime($project->scheduled_delivery) <= strtotime('+14 days')),
                                                        'bg-danger-subtle' => (!empty($project->scheduled_delivery) && $project->scheduled_delivery < Carbon::today()->toDateString()),
                                                    ])
                                                    @if($project->state == "完了" && $project->accept != "失注") style="background-color:#d1e7dd !important;" @endif
                                                    @if($project->accept == "失注" && $project->state != "完了") style="background-color:#6c757d !important;" @endif
                                                    onclick="event.stopPropagation();"><a href="{{ route('order.project_list.export',['id' => $project->id]) }}"><i class="bi bi-file-earmark-excel fs-5 project_cursor_change"></i></a>
                                                </td><!--出力する名前は見積No_案件名-->
                                            </tr>
                                        @endif
                                    @endforeach
                                </tbody>
                            @else
                                <div class="text-center fw-bold my-5">表示するデータがありません</div>
                            @endif
                        </table>
                    </div>
                </div>
                <div class="d-flex justify-content-center align-items-start my-3">
                    {{ $projects->appends(request()->query())->links() }}
                    <form method="GET" id="paginationForm" class="d-flex align-items-center mx-2">
                        @if (request()->input('tally') == 1)
                        <!-- 集計表から絞り込んでいる場合の表示 -->

                        @else
                            <input type="hidden" name="order_date" value="{{ request('order_date') }}">
                            <input type="hidden" name="billing_date" value="{{ request('billing_date') }}">
                            <input type="hidden" name="scheduled_delivery" value="{{ request('scheduled_delivery') }}">
                            <input type="hidden" name="own_deadline" value="{{ request('own_deadline') }}">
                            <input type="hidden" name="customer_name" value="{{ request('customer_name') }}">
                            <input type="hidden" name="sales_staff" value="{{ request('sales_staff') }}">
                            @foreach((array) request('states') as $state)
                                <input type="hidden" name="states[]" value="{{ $state }}">
                            @endforeach
                            @foreach((array) request('accepts') as $accept)
                                <input type="hidden" name="accepts[]" value="{{ $accept }}">
                            @endforeach
                            @foreach((array) request('Unknown') as $unknown)
                                <input type="hidden" name="Unknown[]" value="{{ $unknown }}">
                            @endforeach
                            <input type="hidden" name="is_worry" value="{{ request('is_worry') }}">
                            <input type="hidden" name="estimate_no" value="{{ request('estimate_no') }}">
                            <input type="hidden" name="category_id" value="{{ request('category_id') }}">
                            <input type="hidden" name="keyword" value="{{ request('keyword') }}">
                            <input type="hidden" name="sortColumn" value="{{ request('sortColumn') }}">
                            <input type="hidden" name="sortOrder" value="{{ request('sortOrder') }}">
                            <label for="per_page" class="ms-3 mx-1 mb-3" style="white-space: nowrap;">表示件数:</label>
                            <select name="per_page" id="per_page" class="form-select mb-3" onchange="document.getElementById('paginationForm').submit()">
                                <option value="15" {{ request('per_page') == 15 ? 'selected' : '' }}>15件</option>
                                <option value="20" {{ request('per_page') == 20 ? 'selected' : '' }}>20件</option>
                                <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50件</option>
                                <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100件</option>
                            </select>
                            
                        @endif
                    </form>
                </div>
            </div>
            <!--担当リスト-->

            @php
                // ログインユーザーを取得
                $loggedInUser = Auth::user();

                // ユーザーリストを並び替える（ログインユーザーを最初に）
                $sortedUsers = $users->sortByDesc(fn($user) => $user->id === $loggedInUser->id ? 1 : 0);
            @endphp

            <div id="tab-2" class="tab-pane fade overflow-auto" data-bs-toggle="tab">
                <form action="{{ route('order.project_list') }}" method="GET" id="refinesearch" autocomplete="off">
                    <input type="hidden" name="active_tab" id="active_tab" value="{{ request('active_tab', '#tab-2') }}">
                    <div class="mx-3 my-2 mt-3 search-box">
                        <h5 class="ms-3 mt-3 fw-bold">絞り込み検索</h5>
                        <div class="row mt-3 mx-3">
                            <div class="col-2 mx-3">
                                <input type="date" name="scheduled_delivery" id="scheduled_delivery" class="form-control f-range" value="{{ request('scheduled_delivery') }}" placeholder="納期">
                            </div>

                            <div class="col-2">
                                <select name="customer_name" class="customer_select form-control mx-3">
                                    <option value="" >顧客名</option>
                                        @foreach ($customers as $customer)
                                            <option value="{{ $customer->customer_name }}" {{ request('customer_name') === $customer->customer_name ? 'selected' : '' }}>{{ $customer->customer_name }}</option>
                                        @endforeach
                                </select>
                            </div>

                            <div class="col-2">
                                <select name="department" id="department" class="form-control mx-3">
                                    <option value="" {{ request('department') == '' ? 'selected' : '' }}>部署</option>
                                    <option value="1" {{ request('department') == '1' ? 'selected' : '' }}>営業部</option>
                                    <option value="2" {{ request('department') == '2' ? 'selected' : '' }}>技術部</option>
                                    <option value="3" {{ request('department') == '3' ? 'selected' : '' }}>その他</option>
                                </select>
                            </div>

                            <div class="col d-flex ms-3 mt-2" style="flex: 1 1 430px; min-width: 430px;">
                                <h6 class="mt-1 fw-bold">進行状況<h6>
                                <div class="d-flex mx-3">
                                    @foreach (['0'=>'開始前','1'=>'進行中','2'=>'停滞中','3'=>'完了'] as $key => $value)
                                        <div class="form-check me-3">
                                            <input type="checkbox" name="states[]" value="{{ $key }}" id="state_{{ $key }}" class="form-check-input"
                                                {{ is_array(request('states')) && in_array($key, request('states')) ? 'checked' : '' }}>
                                            <label for="state_{{ $key }}" class="form-check-label mt-1">{{ $value }}</label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="d-flex mt-3 mx-3">
                            <div class="d-flex mx-3 mt-2">
                                <h6 class="mt-1 mx-3 fw-bold">気掛り状況<h6>
                                <input type="checkbox" name="is_active" id="is_active" value="1" class="form-check-input"
                                    {{ request('is_active') == '1' ? 'checked' : '' }}>
                                <label for="is_active" class="form-check-label mt-1">気掛り</label>
                            </div>

                            <div class="d-flex mx-3 mt-2">
                                <h6 class="mt-1 fw-bold">成約状況<h6>
                                <div class="d-flex mx-3">
                                    @foreach (['0'=>'継続','1'=>'成約','2'=>'失注','3'=>'予算'] as $key => $value)
                                        <div class="form-check me-3">
                                            <input type="checkbox" name="accepts[]" value="{{ $key }}" id="accept_{{ $key }}" class="form-check-input"
                                                {{ is_array(request('accepts')) && in_array($key, request('accepts')) ? 'checked' : '' }}>
                                            <label for="accept_{{ $key }}" class="form-check-label mt-1">{{ $value }}</label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-center border-bottom">
                            <button type="submit" class="btn btn-primary btn-sm mt-2 mb-3 mx-2 fw-bold"><i class="bi bi-search pe-1"></i>検索</button>
                            <a href="{{ route('order.project_list') }}?active_tab=%23tab-2" type="button" id="form_reset_btn" class="btn btn-secondary btn-sm mt-2 mb-3 mx-2 fw-bold">クリア</a>
                        </div>

                        <div class="row my-3 mx-3" style="width: 50%;">
                            <h6 class="col-auto mb-0 mt-2 fw-bold">キーワード検索</h6>
                            <div class="col">
                                <input type="search" name="keyword" value="{{ request('keyword') }}" class="form-control w-100" id="input_searchid" placeholder="顧客名または案件名">
                            </div>
                            <div class="col mt-1">
                                <button type="submit" class="btn btn-primary btn-sm fw-bold"><i class="bi bi-search pe-1"></i>検索</button>
                            </div>
                        </div>
                    </div>

                    <input type="hidden" id="sortColumn" name="sortColumn">
                    <input type="hidden" id="sortOrder" name="sortOrder">
                </form>
                <div class="container">
                    <div class="row">
                        @php
                            $loggedInUserId = Auth::id();

                            // ログインユーザーを最優先に表示するために並び替え
                            $sortedUsers = $users->sortByDesc(function ($user) use ($loggedInUserId) {
                                return $user->id === $loggedInUserId ? 1 : 0;
                            });
                        @endphp
                        @foreach ($sortedUsers as $user)
                            @if (!$departmentId || $user->department_id == $departmentId)
                                @php
                                    // ユーザーが関わっているプロジェクトを最初に絞り込み
                                    $userProjects = $projects_all->filter(function ($project) use ($user, $worry_projects) {
                                        // ユーザーがプロジェクトに関与しているか（project_staffs または assignee）
                                        $isUserRelated = $project->project_staffs->pluck('user_id')->contains($user->id)
                                            || $project->assignee == $user->id;

                                        if (request('is_active') == '1') {
                                            if ($isUserRelated) {
                                                $worry = $worry_projects->where('project_id', $project->id)->where('user_id', $user->id)->first();
                                                return $worry && $worry->is_active == 1;
                                            }
                                            return false;
                                        }

                                        return $isUserRelated;
                                    });
                                @endphp

                                @if ($userProjects->isNotEmpty())
                                    <div class="col-12 mb-4">
                                        <div class="card border-0 bg-transparent">
                                            <div class="card-body border-bottom">
                                                <h4 class="card-title fw-bold">{{ $user->last_name }} {{ $user->first_name }}</h4>
                                                <p class="card-submit text-muted mb-3 fs-5">{{ $user->department?->alias ?? '未設定' }}</p>

                                                <div class="d-flex flex-nowrap overflow-auto align-items-start">
                                                    @foreach ($userProjects as $project)
                                                        <div class="card mb-2 border bg-light mx-2" style="width: 300px; flex-shrink: 0;">
                                                            <div class="card-body">
                                                                <div class="d-flex justify-content-between">
                                                                    <p class="fs-5 mb-0">{{ $project->customer_name }}</p>
                                                                    <div>
                                                                        @php
                                                                            $worry = $worry_projects->where('project_id', $project->id)->where('user_id', $user->id)->first();
                                                                            $isActive = $worry ? $worry->is_active : 0;
                                                                        @endphp
                                                                        @if ($isActive == 1)
                                                                            <i class="bi bi-emoji-dizzy-fill text-danger fs-5" data-bs-toggle="tooltip" title="気掛り事項あり"></i>
                                                                        @endif
                                                                    </div>
                                                                </div>
                                                                <p class="fs-5">{{ $project->project_name }}</p>
                                                                <p class="fs-5 mb-0 text-end">納期: {{ $project->scheduled_delivery }}</p>
                                                                <button class="btn btn-link text-dark justify-content-center w-100 fs-5" type="button" data-bs-toggle="collapse" data-bs-target="#additionalInfo_{{$project->id}}_{{$user->id}}" aria-expanded="false" aria-controls="additionalInfo_{{$project->id}}_{{$user->id}}">
                                                                    <i class="bi bi-caret-down-fill"></i>
                                                                </button>
                                                                <div id="additionalInfo_{{$project->id}}_{{$user->id}}" class="collapse mt-2">
                                                                    @if($project->project_staffs->isNotEmpty())
                                                                        @foreach ($project->project_staffs as $staff)
                                                                            <div class="d-flex text-center">
                                                                                <p class="fs-5 mb-0 mx-3">{{ $staff->user->last_name ?? '未登録' }} {{ $staff->user->first_name ?? 'ユーザー' }}</p>
                                                                                <p class="fs-5 mb-0">{{ $staff->user->department?->alias ?? '未設定' }}</p>
                                                                            </div>
                                                                        @endforeach
                                                                    @endif
                                                                    <div class="concern mt-2" id="concern">
                                                                        @if(Auth::id() == $user->id)
                                                                            <div class="d-flex">
                                                                                <p class="fs-5 mx-2">気掛り案件に設定</p>
                                                                                <div class="form-check form-switch concern-switch">
                                                                                    <input type="hidden" name="worry" value="0" id="hiddenWorry_{{$project->id}}_{{$user->id}}">
                                                                                    <input class="form-check-input concern-switch" type="checkbox" role="switch"
                                                                                    id="toggleSwitch_{{$project->id}}_{{$user->id}}" data-bs-toggle="collapse"
                                                                                    data-bs-target="#concern_content_{{$project->id}}_{{$user->id}}"
                                                                                    aria-expanded="false" aria-controls="concern_content_{{$project->id}}_{{$user->id}}"
                                                                                    value="1" {{ $isActive == 1 ? 'checked' : '' }}>
                                                                                </div>
                                                                            </div>
                                                                            <div class="collapse show" id="concern_content_{{$project->id}}_{{$user->id}}" style="{{ $isActive == 1 ? 'display: block;' : 'display: none;' }}">
                                                                                <textarea cols="19" rows="3" class="fs-6 w-100" id="note_{{$project->id}}_{{$user->id}}" placeholder="備考">{{ $worry->note ?? '' }}</textarea>
                                                                            </div>
                                                                            <div class="d-flex justify-content-center">
                                                                                <button class="btn btn-outline-secondary mt-2 save-worry" data-project-id="{{$project->id}}" data-user-id="{{$user->id}}">気掛り状態の保存</button>
                                                                            </div>
                                                                        @else
                                                                            @if($isActive == 1)
                                                                                <div class="mt-2">
                                                                                    <textarea cols="19" rows="3" class="fs-6 w-100 bg-light" readonly>{{ $worry->note ?? '(内容無し)' }}</textarea>
                                                                                </div>
                                                                            @endif
                                                                        @endif
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>

            <div id="tab-3" class="tab-pane fade">
                <div class="card-body">
                    <div class="table-responsive">
                        <div class="w-95 mx-auto mt-3 mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="mb-0 mx-3 fs-4 fw-bold">
                                        {{ Carbon::parse($tally_start)->format('Y年m月d日') }} ～ {{ Carbon::parse($tally_end)->format('Y年m月d日') }}
                                        <a class="text-secondary ps-2" data-bs-toggle="tooltip" title="この期間は納期または見積作成日の日にちで表示しています。"><i class="bi bi-question-circle"></i></a>
                                    </p>
                                </div>
                                <form action="{{ route('order.project_list') }}" method="GET" id="tallySearch" autocomplete="off" class="d-flex align-items-center">
                                    <input type="hidden" name="active_tab" id="active_tab" value="#tab-3">
                                    @php
                                        $start_year = 2023;
                                        $now = now();
                                        $now_year = $now->year;
                                        $now_month = $now->month;
                                        $base_year = ($now_month >= 9) ? $now_year : $now_year -1;
                                    @endphp

                                    <select name="tally_year" class="tally-select me-2" onchange="this.form.submit()">
                                        <option value="{{ $base_year }}">年度選択</option>
                                        @for ($year = $start_year; $year <= $base_year; $year++)
                                            <option value="{{ $year }}" @selected(request('tally_year') == $year)>{{ $year }}年度</option>
                                        @endfor
                                    </select>
                                </form>
                            </div>
                        </div>
                        <table class="tally-table tally_table_year w-95 mb-2">
                            <thead>
                                <tr>
                                    <th rowspan="2">担当者</th>
                                    <th rowspan="2">案件数</th>
                                    <th colspan="4">成約状況</th>
                                    <th colspan="4">進行状況（成約案件）</th>
                                    <th colspan="4">要確認</th>
                                </tr>
                                <tr>
                                    <th>継続</th>
                                    <th>成約</th>
                                    <th>失注</th>
                                    <th>予算</th>
                                    <th>開始前</th>
                                    <th>進行中</th>
                                    <th>停滞中</th>
                                    <th>完了</th>
                                    <th>未確認</th>
                                    <th>懸念</th>
                                    <th>社内納期<br>（遅延）</th>
                                    <th>納期<br>（遅延）</th>
                                </tr>
                            </thead>
                            <tbody class="fs-5">
                                <form id="tally_form" action="{{ route('order.project_list') }}" method="GET" >
                                    <input type="hidden" name="tally" value="year">
                                    <input type="hidden" name="sales_staff" id="form_sales_staff">
                                    <input type="hidden" name="accepts[]" id="form_accept">
                                    <input type="hidden" name="states[]" id="form_state">
                                    <input type="hidden" name="is_worry" id="form_worry">
                                    <input type="hidden" name="indelays[]" id="form_indelay">
                                    <input type="hidden" name="outdelays[]" id="form_outdelay">
                                    <input type="hidden" name="tally_start" value="{{ $tally_start }}">
                                    <input type="hidden" name="tally_end" value="{{ $tally_end }}">
                                </form>

                                <script>
                                    document.addEventListener('DOMContentLoaded', function () {
                                        document.querySelectorAll('.tally_td').forEach(function (td) {
                                            td.addEventListener('click', function () {

                                                const sales = this.dataset.sales;
                                                const accept = this.dataset.accept;
                                                const state = this.dataset.state;
                                                const worry = this.dataset.worry;
                                                const indelay = this.dataset.indelay;
                                                const outdelay = this.dataset.outdelay;

                                                document.getElementById('form_sales_staff').value = sales;

                                                // accept, state, worry, indelay(社内納期遅延), outdelay(納期遅延) の送信値を作成
                                                const accept_input = document.getElementById('form_accept');
                                                const state_input = document.getElementById('form_state');
                                                const worry_input = document.getElementById('form_worry');
                                                const indelay_input = document.getElementById('form_indelay');
                                                const outdelay_input = document.getElementById('form_outdelay');
                                                if (!accept) {
                                                    accept_input.removeAttribute('name');
                                                } else {
                                                    accept_input.setAttribute('name', 'accepts[]');
                                                    accept_input.value = accept;
                                                }

                                                if (!state) {
                                                    state_input.removeAttribute('name');
                                                } else {
                                                    state_input.setAttribute('name', 'states[]');
                                                    state_input.value = state;

                                                    accept_input.setAttribute('name', 'accepts[]');
                                                    accept_input.value = 1;
                                                }

                                                if (!worry) {
                                                    worry_input.removeAttribute('name');
                                                } else {
                                                    worry_input.setAttribute('name', 'is_worry');
                                                    worry_input.value = worry;
                                                }

                                                if (!indelay) {
                                                    indelay_input.removeAttribute('name');
                                                } else {
                                                    indelay_input.setAttribute('name', 'indelays[]');
                                                    indelay_input.value = indelay;

                                                    accept_input.setAttribute('name', 'states[]');
                                                    accept_input.value = 1;
                                                }

                                                if (!outdelay) {
                                                    outdelay_input.removeAttribute('name');
                                                } else {
                                                    outdelay_input.setAttribute('name', 'outdelays[]');
                                                    outdelay_input.value = outdelay;

                                                    accept_input.setAttribute('name', 'states[]');
                                                    accept_input.value = 1;
                                                }


                                                document.getElementById('tally_form').submit();
                                            });
                                        });
                                    });
                                </script>

                                @foreach ($sales_staffs as $s)
                                    @php
                                        //全案件から担当者ごとの案件データを出力
                                        $user_project = $tally->where('assignee', $s->id);
                                    @endphp
                                    <tr>
                                        <td>{{ $s->last_name }}</td>
                                        <td>{{ $user_project-> count() }}</td>
                                        <!-- 成約状況 -->
                                        <td class="tally_td" data-sales="{{ $s->id }}" data-accept="0"><span class="tally_cursor_change">{{ $user_project-> where('accept', 0)-> whereNotNull('accept')-> count() }}</span></td>
                                        <td class="tally_td" data-sales="{{ $s->id }}" data-accept="1"><span class="tally_cursor_change">{{ $user_project-> where('accept', 1)-> whereNotNull('accept')-> count() }}</span></td>
                                        <td class="tally_td" data-sales="{{ $s->id }}" data-accept="2"><span class="tally_cursor_change">{{ $user_project-> where('accept', 2)-> whereNotNull('accept')-> count() }}</span></td>
                                        <td class="tally_td" data-sales="{{ $s->id }}" data-accept="3"><span class="tally_cursor_change">{{ $user_project-> where('accept', 3)-> whereNotNull('accept')-> count() }}</span></td>
                                        <!-- 進行状況 -->
                                        <td class="tally_td" data-sales="{{ $s->id }}" data-state="0"><span class="tally_cursor_change">{{ $user_project-> where('state', 0)-> where('accept', '=', 1)-> whereNotNull('accept')-> count() }}</span></td>
                                        <td class="tally_td" data-sales="{{ $s->id }}" data-state="1"><span class="tally_cursor_change">{{ $user_project-> where('state', 1)-> where('accept', '=', 1)-> whereNotNull('accept')-> count() }}</span></td>
                                        <td class="tally_td" data-sales="{{ $s->id }}" data-state="2"><span class="tally_cursor_change">{{ $user_project-> where('state', 2)-> where('accept', '=', 1)-> whereNotNull('accept')-> count() }}</span></td>
                                        <td class="tally_td" data-sales="{{ $s->id }}" data-state="3"><span class="tally_cursor_change">{{ $user_project-> where('state', 3)-> where('accept', '=', 1)-> whereNotNull('accept')-> count() }}</span></td>
                                        <!-- 要確認 -->
                                        <td class="tally_td" data-sales="{{ $s->id }}" data-accept="null"><span class="tally_cursor_change">{{ $user_project-> whereNull('accept')-> count() }}</span></td> <!-- accept が NULL をカウント -->
                                        <td class="tally_td" data-sales="{{ $s->id }}" data-worry="1"><span class="tally_cursor_change">{{ $user_project-> where('is_worry', 1)-> whereNotNull('accept')-> count() }}</span></td>
                                        <td class="tally_td" data-sales="{{ $s->id }}" data-indelay="9"><span class="tally_cursor_change">{{ $indelay_count[$s->id] ?? 0 }}</span></td>
                                        <td class="tally_td" data-sales="{{ $s->id }}" data-outdelay="9"><span class="tally_cursor_change">{{ $outdelay_count[$s->id] ?? 0 }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="fs-5">
                                <tr>
                                    <td>合計</td>
                                    <td>{{ $tally-> count() }}</td>
                                    <!-- 成約状況 -->
                                    <td>{{ $tally-> where('accept', 0)-> whereNotNull('accept')-> count() }}</td>
                                    <td>{{ $tally-> where('accept', 1)-> whereNotNull('accept')-> count() }}</td>
                                    <td>{{ $tally-> where('accept', 2)-> whereNotNull('accept')-> count() }}</td>
                                    <td>{{ $tally-> where('accept', 3)-> whereNotNull('accept')-> count() }}</td>
                                    <!-- 進行状況 -->
                                    <td>{{ $tally-> where('state', 0)-> where('accept', '=', 1)-> whereNotNull('accept')-> count() }}</td>
                                    <td>{{ $tally-> where('state', 1)-> where('accept', '=', 1)-> whereNotNull('accept')-> count() }}</td>
                                    <td>{{ $tally-> where('state', 2)-> where('accept', '=', 1)-> whereNotNull('accept')-> count() }}</td>
                                    <td>{{ $tally-> where('state', 3)-> where('accept', '=', 1)-> whereNotNull('accept')-> count() }}</td>
                                    <!-- 要確認 -->
                                    <td>{{ $tally-> whereNull('accept')-> count() }}</td>
                                    <td>{{ $tally-> where('is_worry', 1)-> whereNotNull('accept')-> count() }}</td>
                                    <td>{{ $indelay_count->sum() }}</td>
                                    <td>{{ $outdelay_count->sum() }}</td>
                                </tr>
                            </tfoot>
                        </table>
                        <div class="w-95 mx-auto text-end text-muted mb-3">
                            ※見積り作成日が空白の案件はカウントされていません
                        </div>
                    </div>
                </div>
            </div>
            <div id="tab-4" class="tab-pane fade">
                <div class="card-body">
                    <div class="table-responsive">
                        <div class="w-95 mx-auto mt-3 mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="d-flex justify-content-between align-items-center">
                                    @php
                                        $currentStart = Carbon::parse($month_tally_start);
                                        $currentEnd   = Carbon::parse($month_tally_end);

                                        $prevStart = $currentStart->copy()->subMonth()->startOfMonth();
                                        $prevEnd   = $currentStart->copy()->subMonth()->endOfMonth();

                                        $nextStart = $currentStart->copy()->addMonth()->startOfMonth();
                                        $nextEnd   = $currentStart->copy()->addMonth()->endOfMonth();
                                    @endphp
                                    <div>
                                        <p class="mb-0 mx-3 fs-4 fw-bold d-flex align-items-center gap-3">
                                            {{-- ← 前月 --}}
                                            <a href="{{ route('order.project_list', [
                                                'active_tab' => '#tab-4',
                                                'tally_mode' => 'month',
                                                'month_tally_start' => $prevStart->format('Y-m-d'),
                                                'month_tally_end'   => $prevEnd->format('Y-m-d'),
                                            ]) }}" class="text-secondary">
                                                <i class="bi bi-arrow-left-circle"></i>
                                            </a>

                                            {{-- 表示期間 --}}
                                            <span>
                                                {{ $currentStart->format('Y/m/d') }}
                                                ～ 
                                                {{ $currentEnd->format('Y/m/d') }}
                                            </span>

                                            {{-- 次月 → --}}
                                            <a href="{{ route('order.project_list', [
                                                'active_tab' => '#tab-4',
                                                'tally_mode' => 'month',
                                                'month_tally_start' => $nextStart->format('Y-m-d'),
                                                'month_tally_end'   => $nextEnd->format('Y-m-d'),
                                            ]) }}" class="text-secondary">
                                                <i class="bi bi-arrow-right-circle"></i>
                                            </a>

                                            {{-- ツールチップ --}}
                                            <a class="text-secondary ps-2" data-bs-toggle="tooltip"
                                            title="この期間は見積作成日の日にちで表示しています。">
                                                <i class="bi bi-question-circle"></i>
                                            </a>
                                        </p>
                                    </div>
                                    <form action="{{ route('order.project_list') }}" method="GET" id="tallyMonthSearch" autocomplete="off" class="d-flex align-items-center px-3">
                                        <input type="hidden" name="active_tab" id="active_tab" value="#tab-4">
                                        <input type="hidden" name="tally_mode" value="month">
                                        <input type="text"  class=" form-control f-project-range me-2"  placeholder="期間選択">
                                        <!-- ★ hidden 追加 -->
                                        <input type="hidden" name="month_tally_start" id="month_tally_start" value="{{ request('month_tally_start', $month_tally_start) }}">
                                        <input type="hidden" name="month_tally_end" id="month_tally_end" value="{{ request('month_tally_end', $month_tally_end) }}">
                                        
                                    </form>
                                    <div class="btn btn-secondary mx-1">
                                        <a href="{{ route('order.project_list', [
                                            'active_tab' => request('active_tab', '#tab-4'),
                                        ]) }}" class="text-white text-decoration-none clear-btn">
                                            <span class="tally-clear-text">クリア</span>
                                            <i class="bi bi-x-circle tally-clear-icon"></i>
                                        </a>
                                    </div>
                                </div>
                                @php
                                    $loginUserButton = auth()->user();
                                @endphp
                                @if ($loginUserButton->user_type == 0 || $loginUserButton->auth_project == 1)
                                    <button type="button" class="btn btn-primary fw-bold mx-1"
                                            data-bs-toggle="modal"
                                            data-bs-target="#goalModal">
                                            目標設定
                                    </button>
                                @endif
                                <a href="{{ route('order.day_excel', ['day_tally_start' => $month_tally_start, 'day_tally_end' => $month_tally_end]) }}"
                                class="btn btn-success mx-1">
                                    日ごとの集計表<i class="ps-1 bi bi-box-arrow-up-right"></i>
                                </a>
                                <a href="{{ route('order.month_excel', ['month_tally_start' => $month_tally_start, 'month_tally_end' => $month_tally_end]) }}"
                                class="btn btn-success mx-1">
                                    月ごとの集計表<i class="ps-1 bi bi-box-arrow-up-right"></i>
                                </a>
                            </div>
                        </div>
                        <table class="tally-table tally_table_month w-95 mb-2">
                            <thead>
                                <tr>
                                    <th rowspan="2" class="w-10 text-center">担当者</th>
                                    <th class="w-8 text-center" >見積作成数</th>
                                    <th class="w-10 text-center" >見積合計金額（円）</th>
                                    <th class="w-8 text-center" >見積作成数</th>
                                    <th class="w-10 text-center" >見積合計金額（円）</th>
                                    <th class="text-center" colspan="5">成約状況</th>
                                </tr>
                                <tr>
                                    <th colspan="2" >
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="d-flex flex-column ">
                                                <span>全体</span><hr style="margin: 0px;"><span>個人</span>
                                            </span>
                                            <span>目標</span>
                                            <span class="w-10"></span>
                                        </div>
                                    </th>
                                    <th colspan="2" class="text-center">実績</th>
                                    <th class="text-center">継続</th>
                                    <th class="text-center">成約</th>
                                    <th class="text-center">失注</th>
                                    <th class="text-center">予算</th>
                                    <th class="text-center">未確認</th>
                                </tr>
                            </thead>
                            <tbody class="fs-5">
                                <form id="month_tally_form" action="{{ route('order.project_list') }}" method="GET" >
                                    <input type="hidden" name="tally" value="month">
                                    <input type="hidden" name="sales_staff" id="month_form_sales_staff">
                                    <input type="hidden" name="accepts[]" id="month_form_accept">
                                    <input type="hidden" name="active_tab" id="month_form_active_tab" value="#tab-1">
                                    <input type="hidden" name="month_tally_start" value="{{ $month_tally_start }}">
                                    <input type="hidden" name="month_tally_end" value="{{ $month_tally_end }}">
                                </form>
                                <script>
                                    document.addEventListener('DOMContentLoaded', function () {
                                        document.querySelectorAll('.month_tally_td').forEach(function (td) {
                                            td.addEventListener('click', function () {

                                                console.log("---- クリック ----");
                                                console.log("td:", this);
                                                console.log("data-sales:", this.dataset.sales);
                                                console.log("data-accept:", this.dataset.accept);

                                                const sales = this.dataset.sales;
                                                const accept = this.dataset.accept;

                                                document.getElementById('month_form_sales_staff').value = sales;
                                                document.getElementById('month_form_active_tab').value = '#tab-1';

                                                // accept, state, worry, indelay(社内納期遅延), outdelay(納期遅延) の送信値を作成
                                                const accept_input = document.getElementById('month_form_accept');
                                                if (accept === undefined) {
                                                    console.log("accept が undefined → name 削除");
                                                    accept_input.removeAttribute('name');
                                                } else {
                                                    console.log("accept が取得されました →", accept);
                                                    accept_input.setAttribute('name', 'accepts[]');
                                                    accept_input.value = accept;
                                                }
                                                document.getElementById('month_tally_form').submit();
                                            });
                                        });
                                    });
                                </script>


                                @foreach ($sales_staffs as $s)

                                    @php
                                        // 個人の案件実績
                                        $user_project = $month_tally->where('assignee', $s->id);
                                        $personalCount  = $user_project->count();
                                        $personalAmount = $user_project->sum('estimate_money');
                                        $allCount = $month_tally->count();
                                        $allAmount = $month_tally->sum('estimate_money');


                                        // 個人目標
                                        $personalTarget = $targets[$s->id] ?? null;
                                        $personalTargetCount  = $personalTarget->target_count  ?? 0;
                                        $personalTargetAmount = $personalTarget->target_amount ?? 0;

                                        // 全体目標
                                        $allTarget = $allTargets[$s->id] ?? null;
                                        $allTargetCount  = $allTarget->target_count  ?? 0;
                                        $allTargetAmount = $allTarget->target_amount ?? 0;

                                        // 差分
                                        $diffPersonalCount = $personalCount - $personalTargetCount;
                                        $diffAllCount      = $personalCount - $allTargetCount;

                                        // 未達判定
                                        $isPersonalUnderAmount = $personalTarget && $personalAmount < $personalTargetAmount;
                                        $isAllUnderAmount      = $allTarget && $personalAmount < $allTargetAmount;
                                    @endphp

                                    <tr class="month-row  month-row-top user-row user-{{ $s->id }}">
                                        <td class="text-center" rowspan="2">{{ $s->last_name }}{{ $s->first_name }}</td>
                                            {{-- 全体 目標件数 --}}
                                        <td class="text-center">{{ $allTargetCount }}</td>
                                            {{-- 全体 目標金額 --}}
                                        <td>
                                            <span class="mx-2">
                                                {{ number_format($allTargetAmount) }}
                                            </span>
                                        </td>
                                            {{-- 全体 実績件数（差分 ±表示） --}}
                                        <td class="month_tally_td text-center tally_cursor_change" data-sales="{{ $s->id }}">
                                            <span>
                                                {{ $personalCount }}
                                            </span>
                                            <small class="{{ $diffAllCount < 0 ? 'text-danger' : 'text-success' }}">
                                                ({{ $diffAllCount >= 0 ? '+' : '' }}{{ $diffAllCount }})
                                            </small>
                                        </td>
                                            {{-- 全体 実績金額（未達なら赤） --}}
                                        <td>
                                            <span class="mx-2 {{ $isAllUnderAmount ? 'text-danger fw-bold' : '' }}">
                                                {{ number_format($personalAmount) }}
                                            </span>
                                        </td>
                                        

                                        <!-- 成約状況 -->
                                        <td class="month_tally_td text-center" data-sales="{{ $s->id }}" data-accept="0">
                                            <span class="tally_cursor_change">
                                                {{ $user_project-> where('accept', 0)-> whereNotNull('accept')-> count() }}
                                            </span>
                                        </td>
                                        <td class="month_tally_td text-center" data-sales="{{ $s->id }}" data-accept="1">
                                            <span class="tally_cursor_change">
                                                {{ $user_project-> where('accept', 1)-> whereNotNull('accept')-> count() }}
                                            </span>
                                        </td>
                                        <td class="month_tally_td text-center" data-sales="{{ $s->id }}" data-accept="2">
                                            <span class="tally_cursor_change">
                                                {{ $user_project-> where('accept', 2)-> whereNotNull('accept')-> count() }}
                                            </span>
                                        </td>
                                        <td class="month_tally_td text-center" data-sales="{{ $s->id }}" data-accept="3">
                                            <span class="tally_cursor_change">
                                                {{ $user_project-> where('accept', 3)-> whereNotNull('accept')-> count() }}
                                            </span>
                                        </td>
                                        <td class="month_tally_td text-center" data-sales="{{ $s->id }}" data-accept="null">
                                            <span class="tally_cursor_change">
                                                {{ $user_project->whereNull('accept')-> count() }}
                                            </span>
                                        </td>
                                    </tr>
                                    <tr class="month-row month-row-bottom user-row user-{{ $s->id }}">
                                        {{-- 個人 目標件数 --}}
                                        <td class="text-center">{{ $personalTargetCount }}</td>

                                        {{-- 個人 目標金額 --}}
                                        <td>
                                            <span class="mx-2">{{ number_format($personalTargetAmount) }}</span>
                                        </td>

                                        {{-- 個人 実績件数（差分 ±表示） --}}
                                        <td class="month_tally_td text-center tally_cursor_change" data-sales="{{ $s->id }}">
                                            <span>
                                                {{ $personalCount }}
                                            </span>
                                            <small class="{{ $diffPersonalCount < 0 ? 'text-danger' : 'text-success' }}">
                                                ({{ $diffPersonalCount >= 0 ? '+' : '' }}{{ $diffPersonalCount }})
                                            </small>
                                        </td>

                                        {{-- 個人 実績金額（未達なら赤） --}}
                                        <td>
                                            <span class="mx-2 {{ $isPersonalUnderAmount ? 'text-danger fw-bold' : '' }}">
                                                {{ number_format($personalAmount) }}
                                            </span>
                                        </td>
                                        <!-- 成約状況 金額-->
                                        <td class="month_tally_td" data-sales="{{ $s->id }}" data-accept="0">
                                            <span>
                                                {{ number_format($user_project->where('accept', 0) ->whereNotNull('accept')->sum('estimate_money')) }}
                                            </span>
                                        </td>
                                        <td class="month_tally_td" data-sales="{{ $s->id }}" data-accept="1">
                                            <span class="tally_cursor_change">
                                                {{ number_format($user_project->where('accept', 1) ->whereNotNull('accept')->sum('estimate_money')) }}
                                            </span>
                                        </td>
                                        <td class="month_tally_td"  data-sales="{{ $s->id }}" data-accept="2">
                                            <span class="tally_cursor_change">
                                                {{ number_format($user_project->where('accept', 2) ->whereNotNull('accept')->sum('estimate_money')) }}
                                            </span>
                                        </td>
                                        <td class="month_tally_td" data-sales="{{ $s->id }}" data-accept="3">
                                            <span class="tally_cursor_change">
                                                {{ number_format($user_project->where('accept',3) ->whereNotNull('accept')->sum('estimate_money')) }}
                                            </span>
                                        </td>
                                        <td class="month_tally_td" data-sales="{{ $s->id }}" data-accept="null">
                                            <span class="tally_cursor_change">
                                                {{ number_format($user_project->whereNull('accept')->sum('estimate_money')) }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                                
                            </tbody>
                            <tfoot class="fs-5">
                                <tr class="month-row-top">
                                    <td class="text-center" rowspan="2">合計</td>
                                    <td class="text-center">
                                        @php
                                            
                                        @endphp
                                        <span class="">
                                            {{ $allTotalTargetCount}}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="mx-2">
                                            {{  number_format($allTotalTargetAmount)}}
                                        </span>
                                    </td>
                                    <td class="text-center td-relative">
                                        @php
                                            $total_count = $month_tally-> count();
                                            $isUnderTotalCount = $total_count < $allTotalTargetCount;
                                            $diffTotalCount = $total_count - $allTotalTargetCount;
                                        @endphp
                                        <span class="{{ $isUnderTotalCount ? 'text-danger fw-bold' : '' }}">
                                            {{ $total_count }}
                                        </span>
                                        <small class="{{ $diffTotalCount < 0 ? 'text-danger' : 'text-success' }}">
                                            ({{ $diffTotalCount >= 0 ? '+' : '' }}{{ $diffTotalCount }})
                                        </small>
                                    </td>
                                    <td class=" td-relative">
                                        @php
                                            $total_amount = $month_tally->sum('estimate_money');
                                            $isUnderTotalAmount = $total_amount < $allTargetAmount;
                                        @endphp
                                        <span class="mx-2 {{ $isUnderTotalAmount ? 'text-danger fw-bold' : '' }}">
                                            {{ number_format($total_amount) }}
                                        </span>
                                        
                                    </td>
                                    <!-- 成約状況 -->
                                    <td class="text-center">{{ $month_tally-> where('accept', 0)-> whereNotNull('accept')-> count() }}</td>
                                    <td class="text-center">{{ $month_tally-> where('accept', 1)-> whereNotNull('accept')-> count() }}</td>
                                    <td class="text-center">{{ $month_tally-> where('accept', 2)-> whereNotNull('accept')-> count() }}</td>
                                    <td class="text-center">{{ $month_tally-> where('accept', 3)-> whereNotNull('accept')-> count() }}</td>
                                    <td class="text-center">{{ $month_tally->whereNull('accept')-> count() }}</td>
                                </tr>
                                <tr class="month-row-bottom">
                                    <td class="text-center"> <span class="">
                                            {{ $total_target_count }}
                                        </span>
                                    </td>
                                    <td> <span class="mx-2">
                                            {{ number_format($total_target_amount) }}
                                        </span>
                                    </td>
                                    <td class="text-center td-relative">
                                        @php
                                            $total_count = $month_tally-> count();
                                            $isUnderTotalCount = $total_count < $total_target_count;
                                            $diffTotalPersonalCount = $total_count - $total_target_count;
                                        @endphp
                                        <span>
                                            {{ $total_count }}
                                        </span>
                                        <small class="{{ $diffTotalPersonalCount < 0 ? 'text-danger' : 'text-success' }}">
                                            ({{ $diffTotalPersonalCount >= 0 ? '+' : '' }}{{ $diffTotalPersonalCount }})
                                        </small>
                                    </td>
                                    <td class=" td-relative">
                                        @php
                                            $total_amount = $month_tally->sum('estimate_money');
                                            $isUnderTotalAmount = $total_amount < $total_target_amount;
                                        @endphp
                                        <span class="mx-2 {{ $isUnderTotalAmount ? 'text-danger fw-bold' : '' }}">
                                            {{ number_format($total_amount) }}
                                        </span>
                                        
                                    </td>
                                    <td >
                                        <span class="mx-2">{{ number_format($month_tally->where('accept', 0) ->whereNotNull('accept')->sum('estimate_money')) }}</span>
                                    </td>
                                    <td >
                                        <span class="mx-2">{{ number_format($month_tally->where('accept', 1)->whereNotNull('accept')->sum('estimate_money')) }}</span>
                                    </td>
                                    <td >
                                        <span class="mx-2">{{ number_format($month_tally->where('accept', 2)->whereNotNull('accept')->sum('estimate_money')) }}</span>
                                    </td>
                                    <td >
                                        <span class="mx-2">{{ number_format($month_tally->where('accept', 3)->whereNotNull('accept')->sum('estimate_money')) }}</span>
                                    </td>
                                    <td>
                                        <span class="mx-2">{{ number_format($month_tally->whereNull('accept')->sum('estimate_money')) }}</span>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                        <div class="w-95 mx-auto text-end text-muted mb-3">
                            ※見積り作成日が空白の案件はカウントされていません
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
        document.querySelectorAll('.save-worry').forEach(button => {
            button.addEventListener('click', function () {
                const projectId = this.getAttribute('data-project-id');
                const userId = this.getAttribute('data-user-id');
                const note = document.getElementById(`note_${projectId}_${userId}`).value;
                const isActive = document.getElementById(`toggleSwitch_${projectId}_${userId}`).checked ? 1 : 0;

                // POSTリクエストを送信
                fetch('/order/project/list/save_worry', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({
                        project_id: projectId,
                        user_id: userId,
                        note: note,
                        is_active: isActive
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showToast('success', data.message);
                    } else {
                        showToast('error', 'データの保存に失敗しました');
                    }
                })
                .catch(error => {
                    console.error('エラー:', error);
                    showToast('error', '予期せぬエラーが発生しました');
                });
            });
        });

        document.querySelectorAll('.form-check-input.concern-switch').forEach(toggleSwitch => {
            toggleSwitch.addEventListener('change', function () {
                const projectId = this.id.split('_')[1]; // プロジェクトIDを取得
                const userId = this.id.split('_')[2];    // ユーザーIDを取得
                const hiddenField = document.getElementById(`hiddenWorry_${projectId}_${userId}`);
                hiddenField.value = this.checked ? '1' : '0';

                const concernContent = document.getElementById(`concern_content_${projectId}_${userId}`);
                if (this.checked) {
                    concernContent.style.display = 'block';
                } else {
                    concernContent.style.display = 'none';
                }
            });
        });

        $('.customer_select').select2({
            width: '100%',
            theme: 'classic'
        }).addClass('form-control');

        $('#customer_name').select2({
            width: '100%',
            theme: 'classic'
        }).addClass('form-control');

        // トーストを表示する関数
        function showToast(type, message) {
            const toastContainer = document.querySelector('.toast-container');
            const toastClass = type === 'success' ? 'text-bg-success' : 'text-bg-danger';
            const toastId = 'toast-' + Date.now();

            const toastHTML = `
                <div id="${toastId}" class="toast fade ${toastClass}" role="alert" aria-live="assertive" aria-atomic="true">
                    <div class="toast-body d-flex justify-content-between align-items-center">
                        <span>${message}</span>
                        <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
                    </div>
                </div>
            `;

            toastContainer.insertAdjacentHTML('beforeend', toastHTML);

            const toastEl = document.getElementById(toastId);
            const toast = new bootstrap.Toast(toastEl, {
                delay: 5000,
                autohide: true,
                animation: true
            });
            toast.show();

            // 表示が終わったらDOMから削除（メモリ・表示崩れ防止）
            toastEl.addEventListener('hidden.bs.toast', () => {
                toastEl.remove();
            });
        }


        document.addEventListener("DOMContentLoaded", function () {
            const tabs = document.querySelectorAll(".main_nav");
            tabs.forEach(tab => {
                tab.addEventListener("click", function () {
                    const selectedTab = this.getAttribute("data-bs-target");
                    const url = new URL(window.location);
                    url.searchParams.set("active_tab", selectedTab);
                    history.replaceState(null, "", url.toString());
                });
            });

            // ページ読み込み時に URL のパラメータからタブを設定
            const urlParams = new URLSearchParams(window.location.search);
            const activeTab = urlParams.get("active_tab");
            if (activeTab) {
                const targetTab = document.querySelector(`button[data-bs-target="${activeTab}"]`);
                if (targetTab) {
                    targetTab.click();  // タブをアクティブにする
                }
            }
        });

        document.getElementById("refinesearch").addEventListener("submit", function () {
            const urlParams = new URLSearchParams(window.location.search);
            document.getElementById("active_tab").value = urlParams.get("active_tab") || "#tab-1";
        });

        document.getElementById("tallySearch").addEventListener("submit", function () {
            const urlParams = new URLSearchParams(window.location.search);
            document.getElementById("active_tab").value = urlParams.get("active_tab") || "#tab-3";
        });

        function printTable(){
            let table = document.getElementById("table_all").cloneNode(true);
            let rows = table.getElementsByTagName("tr");

            for (let row of rows) {
                if(row.children.length > 3) {
                    row.removeChild(row.children[0]);
                    row.removeChild(row.children[row.children.length - 1]);
                    row.removeChild(row.children[row.children.length - 1]);
                    row.removeChild(row.children[row.children.length - 1]);
                    row.removeChild(row.children[row.children.length - 1]);
                }
            }

            // Bootstrapの影響を受けるクラスを削除
            // 印刷時は hover の色変化を防ぐため、table-hover クラスを外す
            table.classList.remove("table-hover");

            // 印刷時は状態色（薄赤など）と強調文字を解除する
            table.querySelectorAll("th, td").forEach(cell => {
                cell.classList.remove(
                    "text-warning-emphasis", "text-danger", "text-primary", "text-nearwarning-emphasis",
                    "fw-bold", "fst-italic",
                    "bg-info-subtle", "bg-warning-subtle", "bg-danger-subtle", "bg-secondary-subtle", "bg-nearwarning-subtle"
                );
                cell.style.color = "black";
                cell.style.fontWeight = "normal";
                cell.style.fontStyle = "normal";
                cell.style.setProperty("background-color", "white", "important");
            });

            let printContents = table.outerHTML;
            let originalContents = document.body.innerHTML;

            document.body.innerHTML = `
                <html>
                    <head>
                        <title>印刷</title>
                        <style>
                            body { font-family: Arial, sans-serif; }
                            table { width: 100%; border-collapse: collapse; }
                            /* 印刷時にhoverで1行だけ色が変わらないように固定する */
                            .table-hover > tbody > tr:hover > * { background-color: white !important; }
                            th, td { border: 1px solid #ddd; padding: 8px; text-align: left;
                                    color: black !important;
                                    font-weight: normal !important;
                                    font-style: normal !important;
                                    background-color: white !important;}
                            th { background-color: #f2f2f2;}
                        </style>
                    </head>
                    <body>
                        <h2>案件一覧</h2>
                        ${printContents}
                    </body>
                </html>
            `;
            window.print();
            document.body.innerHTML = originalContents;
        }

    </script>

    <style>
        .tab-content {
            position: relative;
            height: auto;
            overflow: hidden;
        }

        .tab-pane {
            position: absolute;
            top: 0;
            left: 0;
            visibility: hidden;
        }

        .tab-pane.show {
            position: relative;
            visibility: visible;
        }

        table td.bg-nearwarning-subtle{
            background-color: #fff3cc; /* 文字色ではなく背景色を設定 */
            color: #664d02;
        }

        table td.text-nearwarning-emphasis{
            color: #664d02;
        }
    </style>
@endsection
