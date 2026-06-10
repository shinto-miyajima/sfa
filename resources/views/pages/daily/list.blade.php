@extends('layouts.base')

@section('title', '日報一覧')

@section('main_button')
    <a href="{{ route('daily.create') }}" class="btn btn-primary me-3"><i class="bi bi-plus"></i>日報作成</a>
@endsection

@section('content')
@include('modals.daily_approval_modal')

<!-- Toast -->
<div class="toast-container position-fixed top-2 end-1">
    @if ($toast['state'] == 'success')
        <div id="liveToast" class="toast text-bg-success show">
            <div class="toast-body d-flex justify-content-between align-items-center">
                <span>{{ $toast['msg'] }}</span>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    @elseif ($toast['state'] == 'error')
        <div id="liveToast" class="toast text-bg-danger show">
            <div class="toast-body d-flex justify-content-between align-items-center">
                <span>{{ $toast['msg'] }}</span>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    @endif
</div>

<div class="card shadow my-3">
    <nav class="rounded-top bg-secondary-subtle w-100">
        <div class="nav nav-underline gap-0">
            <button id="tab_own" class="nav-link main_nav rounded-top-1 fw-bold w-15 text-secondary {{ $active_own['active'] }}" data-bs-toggle="tab" data-bs-target="#tab-1" role="tab" aria-selected="true">
                <span class="position-relative">
                    マイリスト
                    @if($unread_comment)
                        <span class="position-absolute top-0 start-100 translate-middle p-1 bg-danger rounded-circle"></span>
                    @endif
                </span>
            </button>
            <button id="tab_whole" class="nav-link main_nav rounded-top-1 fw-bold w-15 text-secondary {{ $active_whole['active'] }}" data-bs-toggle="tab" data-bs-target="#tab-2" role="tab" aria-selected="false">
                <span class="position-relative">
                    全体リスト
                    @if($unread_reply)
                        <span class="position-absolute top-0 start-100 translate-middle p-1 bg-danger rounded-circle"></span>
                    @endif
                </span>
            </button>
            <button id="tab_submit" class="nav-link main_nav rounded-top-1 fw-bold w-15 text-secondary {{ $active_submit['active'] }}" data-bs-toggle="tab" data-bs-target="#tab-3" role="tab" aria-selected="false">
                <span class="position-relative">
                    提出状況
                </span>
            </button>
        </div>
    </nav>

    <div class="tab-content">
        <!-- マイリスト -->
        <div class="tab-pane fade {{ $active_own['active'] }} {{ $active_own['show'] }}" id="tab-1">
            <div class="card-body">
                <form method="GET" action="{{ route('daily.list') }}" name="daily_form">
                    <div class="row gap-1 mb-3">
                        <div class="col-12 col-lg-3 col-xl-2">
                            <input type="text" class="form-control form-control-sm f-range" name="date" value="{{ $filters['date_val'] }}" placeholder="勤務日">
                        </div>
                        <div class="col-12 col-lg-3 col-xl-2">
                            <select class="form-select form-select-sm" name="state">
                                <option value="">状態</option>
                                <option value="0" {{ $filters['state'] === "0" ? 'selected' : '' }}>下書き</option>
                                <option value="1" {{ $filters['state'] == 1 ? 'selected' : '' }}>承認待ち</option>
                                <option value="2" {{ $filters['state'] == 2 ? 'selected' : '' }}>承認済み</option>
                                <option value="3" {{ $filters['state'] == 3 ? 'selected' : '' }}>修正承認待ち</option>
                            </select>
                        </div>
                        <div class="col-12 col-lg">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0 me-3">コメント</div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="comment" id="radio_comment1" value="1" {{ $filters['comment'] == 1 ? 'checked' : null }}>
                                    <label class="form-check-label" for="radio_comment1">あり</label>
                                </div>
                                <div class="form-check ms-2">
                                    <input class="form-check-input" type="radio" name="comment" id="radio_comment2" value="2" {{ $filters['comment'] == 2 ? 'checked' : null }}>
                                    <label class="form-check-label" for="radio_comment2">なし</label>
                                </div>
                            </div>
                        </div>
                        <input type="hidden" name="type" value="own">
                        <div class="col-12 col-xl d-flex justify-content-end align-items-end">
                            <button class="btn btn-primary btn-sm me-2 px-3"><i class="bi bi-search me-1"></i>検索</button>
                            <a href="{{ route('daily.list') }}" type="button" id="form_reset_btn" class="btn btn-secondary btn-sm">クリア</a>
                        </div>
                    </div>
                </form>

                <div class="card_height overflow-y-auto">
                    @if(count($my_dailies) > 0)
                    <div class="table-responsive">
                        <table class="table text-center table-bordered table-sm text-nowrap table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th class="w-10">状態</th>
                                    <th class="w-20">勤務日</th>
                                    <th class="w-10">出勤</th>
                                    <th class="w-10">退勤</th>
                                    <th class="w-10">勤務時間</th>
                                    <th class="w-20">送信日時</th>
                                    <th class="w-10">コメント</th>
                                    <th class="w-10">編集</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($my_dailies as $daily)
                                    <tr class="align-middle clickable-row">
                                        <td>
                                            @include('pages.daily.list_status')
                                        </td>
                                        <td><a href="{{ route('daily.detail', $daily->id) }}" class="link-dark link-offset-2 link-underline-opacity-25 link-underline-opacity-100-hover">{{ $daily->timecard->timecard_format['work_date'] }}</a></td>
                                        <td>{{ $daily->timecard->timecard_format['start_at'] }}</td>
                                        <td>{{ $daily->timecard->timecard_format['end_at'] }}</td>
                                        <td>{{ $daily->timecard->timecard_calc['working_time'] }}</td>
                                        <td>{{ $daily->updated_at }}</td>
                                        <td>
                                            @if(count($daily->unread_comment) > 0 || count($daily->unread_reply))
                                                <span class="badge text-bg-danger">new</span>
                                            @endif
                                            {{ count($daily->comments) }}件
                                        </td>
                                        <td><a href="{{ route('daily.edit', $daily->id) }}" class="px-3 daily-edit-btn fw-bold d-inline-block">編集</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                        @if(request()->query('type') != 'own')
                            {{ $my_dailies->appends(['type' => 'own'])->links() }}
                        @else
                            {{ $my_dailies->appends(request()->query())->links() }}
                        @endif
                    @else
                        <div class="text-center fw-bold my-5">表示するデータがありません</div>
                    @endif
                </div>
            </div>
        </div>

        <!-- 全体リスト -->
        <div class="tab-pane fade {{ $active_whole['active'] }} {{ $active_whole['show'] }}" id="tab-2">
            <div class="card-body">
                <form method="GET" action="{{ route('daily.list') }}" name="daily_form">
                    <div class="row gap-1 mb-3">
                        <div class="col-12 col-lg">
                            <input type="text" class="form-control form-control-sm f-range" name="date" value="{{ $filters['date_val'] }}" placeholder="勤務日">
                        </div>
                        <div class="col-12 col-lg">
                            <select class="form-select form-select-sm" name="state">
                                <option value="">状態</option>
                                @if( $login_user->user_type == 0 || $login_user->daily_auth == 'labor' || $login_user->daily_auth == 'manager')
                                <option value="4" {{ $filters['state'] == 4 ? 'selected' : null }}>承認待ち(未確認のみ)</option>
                                @endif
                                <option value="1" {{ $filters['state'] == 1 ? 'selected' : null }}>承認待ち</option>
                                <option value="2" {{ $filters['state'] == 2 ? 'selected' : null }}>承認済み</option>
                                <option value="3" {{ $filters['state'] == 3 ? 'selected' : null }}>修正承認待ち</option>
                            </select>
                        </div>
                        <div class="col-12 col-lg">
                            <select class="form-select form-select-sm" name="department" id="d_select_dept">
                                <option value="">部署</option>
                                @foreach($departments as $department)
                                <option value="{{ $department->id }}" {{ $filters['type'] == 'whole' && $filters['department'] == $department->id ? 'selected' : null }}>{{ $department->alias }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-lg">
                            <select class="form-select form-select-sm" name="user_id">
                                <option value="">ユーザー</option>
                                @foreach($users as $user)
                                <option value="{{ $user->id }}" class="d_select_user dept{{ $user->department_id }}" {{ $filters['type'] == 'whole' && $filters['user_id'] == $user->id ? 'selected' : null }}>{{ $user->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-lg">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0 me-3">コメント</div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="comment" id="radio_comment1" value="1" {{ $filters['comment'] == 1 ? 'checked' : null }}>
                                    <label class="form-check-label" for="radio_comment1">あり</label>
                                </div>
                                <div class="form-check ms-2">
                                    <input class="form-check-input" type="radio" name="comment" id="radio_comment2" value="2" {{ $filters['comment'] == 2 ? 'checked' : null }}>
                                    <label class="form-check-label" for="radio_comment2">なし</label>
                                </div>
                            </div>
                        </div>
                        <input type="hidden" name="type" value="whole">
                        <div class="col-12 col-xl d-flex justify-content-end align-items-end">
                            <button class="btn btn-primary btn-sm me-2 px-3"><i class="bi bi-search me-1"></i>検索</button>
                            <a href="{{ route('daily.list', ['type' => 'whole']) }}" type="button" id="form_reset_btn" class="btn btn-secondary btn-sm">クリア</a>
                        </div>
                    </div>
                </form>

                <div class="card_height overflow-y-auto">
                    @if(count($all_dailies) > 0)
                    <div class="table-responsive">
                        <table class="table text-center table-bordered table-sm text-nowrap table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th class="w-10">状態</th>
                                    <th class="w-15">勤務日</th>
                                    <th class="w-15">ユーザー</th>
                                    <th class="w-10">所属部署</th>
                                    <th class="w-10">出勤</th>
                                    <th class="w-10">退勤</th>
                                    <th class="w-10">勤務時間</th>
                                    <th class="w-10">残業時間</th>
                                    <th class="w-15">送信日時</th>
                                </tr>
                            </thead>
                            <tbody class="daily_body" data-modal-url="{{ route('daily.modal') }}">
                                @foreach ($all_dailies as $daily)
                                    <tr class="align-middle clickable-row">
                                        <td class="daily_state" data-daily-id="{{ $daily->id }}">
                                            @if($login_user->daily_auth == 'labor')
                                                @if($daily->timecard->approval_labor_at == null)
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
                                        <td>
                                            <span class="px-1 position-relative">
                                                <a href="{{ route('daily.detail', $daily->id) }}" class="link-dark link-offset-2 link-underline-opacity-25 link-underline-opacity-100-hover">
                                                    {{ $daily->timecard->timecard_format['work_date'] }}
                                                </a>
                                                @if($daily->user_id != $login_user->id && count($daily->unread_reply) > 0)
                                                    <span class="position-absolute top-0 start-100 translate-middle p-1 bg-danger rounded-circle"></span>
                                                @endif
                                            </span>
                                        </td>
                                        <td>{{ $daily->user?->full_name ?? '未設定' }}</td>
                                        {{-- 部署が未設定のユーザーでも一覧が落ちないようにする --}}
                                        <td>{{ $daily->user?->department?->alias ?? '未設定' }}</td>
                                        <td>{{ $daily->timecard->timecard_format['start_at'] }}</td>
                                        <td>{{ $daily->timecard->timecard_format['end_at'] }}</td>
                                        <td>{{ $daily->timecard->timecard_calc['working_time'] }}</td>
                                        <td>
                                            @php
                                                $overtime = isset($daily->timecard['overtime_total']) 
                                                            ? (int)$daily->timecard['overtime_total'] 
                                                            : 0;
                                            @endphp

                                            @if($overtime > 0)
                                                @php
                                                    $hours = floor($overtime / 60);
                                                    $minutes = $overtime % 60;
                                                @endphp
                                                {{ $hours }}時間{{ sprintf('%02d', $minutes) }}分
                                            @endif
                                        </td>
                                        <td>{{ $daily->updated_at }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                        @if(request()->query('type') != 'whole')
                            {{ $all_dailies->appends(['type' => 'whole'])->links() }}
                        @else
                            {{ $all_dailies->appends(request()->query())->links() }}
                        @endif
                    @else
                        <div class="text-center fw-bold my-5">表示するデータがありません</div>
                    @endif
                </div>
            </div>
        </div>

        <!-- 提出状況 -->
        <div class="tab-pane fade {{ $active_submit['active'] }} {{ $active_submit['show'] }}" id="tab-3">
            <div class="card-body">
                <form method="GET" action="{{ route('daily.list') }}" name="daily_form">
                    <div class="row gap-1 mb-3">
                        <div class="col-12 col-lg">
                            <input type="text" name="submit_date" value="{{ $submit_date ?? null }}" class="form-control form-control-sm d-week">
                        </div>
                        <div class="col-12 col-lg">
                            <select class="form-select form-select-sm" name="department" id="d_select_dept">
                                <option value="">部署</option>
                                @foreach($departments as $department)
                                <option value="{{ $department->id }}" {{ $filters['type'] == 'submit' && $filters['department'] == $department->id ? 'selected' : null }}>{{ $department->alias }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-lg">
                            <select class="form-select form-select-sm" name="user_id">
                                <option value="">ユーザー</option>
                                @foreach($users as $user)
                                <option value="{{ $user->id }}" class="d_select_user dept{{ $user->department_id }}" {{ $filters['type'] == 'submit' && $filters['user_id'] == $user->id ? 'selected' : null }}>{{ $user->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <input type="hidden" name="type" value="submit">
                        <div class="col-12 col-xl d-flex justify-content-end align-items-end">
                            <button class="btn btn-primary btn-sm me-2 px-3"><i class="bi bi-search me-1"></i>検索</button>
                            <a href="{{ route('daily.list', ['type' => 'submit']) }}" type="button" id="form_reset_btn" class="btn btn-secondary btn-sm">クリア</a>
                        </div>
                    </div>
                </form>

                <div class="table-responsive card_height overflow-y-auto">
                    <table class="table table-bordered border-secondary-subtle table-hover" style="table-layout: fixed;">
                        <thead class="sticky-top table-secondary" style="z-index: 500;"><!-- ログアウトメニューとヘッダーが被るのでz-index調整 -->
                            <tr class="text-center">
                                <th class="align-middle">ユーザー</th>
                                @for($i = 0; $i <= 6; $i++)
                                    <th>
                                        <div>{{ $submit_week[$i]['day'] }}</div>
                                        @if($submit_week[$i]['holiday'] != null)
                                            <div class="text-primary">{{ $submit_week[$i]['holiday'] }}</div>
                                        @else
                                            <br>
                                        @endif
                                    </th>
                                @endfor
                            </tr>
                        </thead>
                        <tbody class="text-center">
                            @foreach($submit_data as $data)
                                <tr>
                                    <td class="text-start">
                                        <div class="fw-bold">{{ $data['user']?->full_name ?? '未設定' }}</div>
                                        {{-- 部署が未設定でも提出状況の一覧を表示できるようにする --}}
                                        <div class="text-secondary">{{ $data['user']?->department?->alias ?? '部署未設定' }}</div>
                                    </td>
                                    @for($i = 0; $i <= 6; $i++)
                                        <td @class([
                                                'table-danger' => $i == 0 || $submit_week[$i]['holiday'] != null,
                                                'table-info' => $i == 6
                                            ])>
                                            <div>
                                            @if($data['daily'][$i])
                                                <a href="{{ route('daily.detail', $data['daily'][$i]->daily->id) }}">
                                                    <span @class(['px-2 py-1 badge',
                                                        'bg-secondary' => $data['daily'][$i]->daily->state == 0,
                                                        'bg-danger' => $data['daily'][$i]->daily->state == 1 || $data['daily'][$i]->daily->state == 3,
                                                        'bg-success' => $data['daily'][$i]->daily->state == 2,
                                                        ])>
                                                        {{ $data['daily'][$i]->daily->state_name }}
                                                    </span>
                                                </a>
                                            @else
                                                -
                                            @endif
                                            </div>
                                            <div class="mt-1" style="font-size: 12px;">
                                                @if($data['leave'][$i])
                                                    @foreach($data['leave'][$i] as $leave)
                                                    <div>
                                                        {{ $leave->leave_name['name'] }}
                                                        {{ $leave->leave_name['time'] }}
                                                    </div>
                                                    @endforeach
                                                @endif
                                            </div>
                                        </td>
                                    @endfor
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                
            </div>
        </div>

    </div>
</div>
@endsection
