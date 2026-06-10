@extends('layouts.base')
@section('title', 'スケジュール' . '【 ' . $title_date . ' 】')

@if (app()->isLocal())
    @section('main_button')
        <div class="d-flex justify-content-between align-items-center">
            <a class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#upload">CSVアップロード</a>
        </div>
    @endsection
@endif

@section('head')
    <script>
        (function () {
            try {
                const initialTab = sessionStorage.getItem('last_tab') === '#tab-monthly' ? 'monthly' : 'weekly';
                // スケジュール画面だけ、CSS適用前の素のHTMLが一瞬見えるのを防ぐ
                document.documentElement.classList.add('schedule-page-preparing', 'schedule-tab-booting');
                document.documentElement.dataset.scheduleInitialTab = initialTab;
            } catch (e) {
                document.documentElement.classList.add('schedule-page-preparing', 'schedule-tab-booting');
                document.documentElement.dataset.scheduleInitialTab = 'weekly';
            }

            const releaseSchedulePage = function () {
                document.documentElement.classList.remove('schedule-page-preparing');
            };

            window.addEventListener('load', releaseSchedulePage, { once: true });
            setTimeout(releaseSchedulePage, 1500);
        })();
    </script>
    <style>
        /* スケジュール画面のみ、CSS読み込み前の未装飾表示を隠す */
        html.schedule-page-preparing body {
            visibility: hidden;
        }
        /* 初期描画時だけ保存済みタブ以外を隠し、DOMContentLoaded後はJSで通常制御に戻す */
        html.schedule-tab-booting[data-schedule-initial-tab="weekly"] #schedule-page #tab-weekly,
        html.schedule-tab-booting[data-schedule-initial-tab="monthly"] #schedule-page #tab-monthly {
            display: block !important;
            opacity: 1 !important;
        }
        html.schedule-tab-booting[data-schedule-initial-tab="weekly"] #schedule-page #tab-monthly,
        html.schedule-tab-booting[data-schedule-initial-tab="monthly"] #schedule-page #tab-weekly {
            display: none !important;
            opacity: 0 !important;
        }
        html.schedule-tab-booting[data-schedule-initial-tab="monthly"] #schedule-page [data-bs-target="#tab-weekly"] {
            background-color: transparent !important;
        }
        html.schedule-tab-booting[data-schedule-initial-tab="weekly"] #schedule-page [data-bs-target="#tab-weekly"],
        html.schedule-tab-booting[data-schedule-initial-tab="monthly"] #schedule-page [data-bs-target="#tab-monthly"] {
            background-color: #fff !important;
        }
    </style>
@endsection

@section('content')
    {{-- モーダルは本文セクション内に置き、CSS適用前にタイトルだけ見える状態を防ぐ --}}
    @include('modals.schedule_registration', [
        'login_userId' => $login_userId,
        'login_userFullName' => $login_userFullName,
        'users' => $users,
        'departments' => $departments,
        'week_date' => $week_date,
        'base_date' => $base_date
    ])

    @include('modals.schedule_edit', [
        'login_userId' => $login_userId,
        'login_userFullName' => $login_userFullName,
        'users' => $users,
        'departments' => $departments,
        'week_date' => $week_date,
        'base_date' => $base_date
    ])

    <!-- スピナー表示 -->
    <div id="load_spinner" style="display: none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); z-index: 9999;">
        <div class="custom_spinner">
            <div class="spinner-grow text-secondary" role="status"></div>
            <div class="spinner-grow text-secondary" role="status"></div>
            <div class="spinner-grow text-secondary" role="status"></div>
        </div>
    </div>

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

    <!-- 登録エラー時にモーダルを再表示する -->
    @if (session('modal_reopen'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const trigger = document.querySelector('.plus-btn');
                if (trigger) trigger.click();
            });
        </script>
    @endif
    @if (session('modal_reopen_edit'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const trigger = document.querySelector('.event');
                if (trigger) trigger.click();
            });
        </script>
    @endif

    <div class="card shadow mt-3" id="schedule-page">
        <nav class="rounded-top bg-secondary-subtle w-100">
            <div class="nav nav-underline gap-0">
                <button class="nav-link main_nav rounded-top-1 fw-bold w-15 text-secondary active bg-white" data-bs-toggle="tab" data-bs-target="#tab-weekly" role="tab" aria-selected="true">週間</button>
                <button class="nav-link main_nav rounded-top-1 fw-bold w-15 text-secondary" data-bs-toggle="tab" data-bs-target="#tab-monthly" role="tab" aria-selected="false">月間</button>
            </div>
        </nav>
        <div class="tab-content p-3 calendar">
            <!-- 週間 -->
            <div class="tab-pane fade show active" id="tab-weekly">
                <div class="gap-2 d-flex flex-wrap justify-content-start mb-3">
                    <div class="input-group" style="width: auto;">
                        <span class="input-group-text search-box-title">部署</span>
                        <select name="department" id="department_filter" class="form-select search-box" style="padding-right: 2rem; padding-top: 0.25rem;">
                            <option value="all">すべての部署</option>
                            @foreach($departments as $department)
                                <option value="{{ $department->id }}">{{ $department->alias }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="input-group" style="width: auto;">
                        <span class="input-group-text search-box-title">表示</span>
                        <div class="input-group-text d-flex align-items-center gap-3 search-box">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="schedule_check" checked>
                                <label class="form-check-label" for="schedule_check">スケジュール</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="leave_check" checked>
                                <label class="form-check-label" for="leave_check">休暇</label>
                            </div>
                        </div>
                    </div>
                    <div>
                        <button id="clear_check" class="btn btn-secondary btn-sm mx-1" style="padding-bottom: 6px;">クリア</button>
                    </div>
                    <div class="d-flex align-items-center gap-2 ms-auto">
                        <form method="GET" action="{{ route('schedule.calendar') }}" id="calendarForm" class="d-flex align-items-center gap-1">
                            <button type="button" class="btn bg-primary border rounded text-white" style="width: 60px; height: 36px;" onclick="shiftDate(-7)"><i class="bi bi-chevron-double-left"></i></button>
                            <button type="button" class="btn bg-primary border rounded text-white" style="width: 60px; height: 36px;" onclick="shiftDate(0)">今週</button>
                            <button type="button" class="btn bg-primary border rounded text-white" style="width: 60px; height: 36px;" onclick="shiftDate(7)"><i class="bi bi-chevron-double-right"></i></button>
                            
                            <!-- 週選択入力 -->
                            <input type="text" name="base_date" class="form-control ms-2 f-calender-week" style="width: 200px;" value="{{ $base_date->format('Y-m-d') }}">
                        </form>
                    </div>
                </div>
                <div class="schedule_wrapper schedule_scroll">
                    <div class="table-responsive">
                        <table class="schedule_table schedule_table_scroll">
                            <thead>
                                <tr>
                                    <th class="fw-bold fs-6">ユーザー</th>
                                    @foreach ($week_date as $day)
                                    @php
                                        $isToday = \Carbon\Carbon::parse($day['full_date'])->isToday();
                                    @endphp
                                        @if ($day['weekday'] == '日')
                                            {{-- 日曜を最優先 --}}
                                            <th class="fw-bold fs-6 ">
                                                {{ $day['date'] }} ({{ $day['weekday'] }})
                                                @if (!empty($day['holiday_name']))
                                                    <br>{{ $day['holiday_name'] }}
                                                @endif
                                            </th>
                                        @elseif ($day['weekday'] == '土')
                                            {{-- 土曜 --}}
                                            <th class="fw-bold fs-6 ">
                                                {{ $day['date'] }} ({{ $day['weekday'] }})
                                                @if (!empty($day['holiday_name']))
                                                    <br>{{ $day['holiday_name'] }}
                                                @endif
                                            </th>
                                        @elseif (!empty($day['holiday']))
                                            {{-- 祝日（ただし日曜・土曜以外） --}}
                                            <th class="fw-bold fs-6">
                                                {{ $day['date'] }} ({{ $day['weekday'] }})<br>{{ $day['holiday_name'] }}
                                            </th>
                                        @else
                                            {{-- 平日 --}}
                                            <th class="fw-bold fs-6">
                                                {{ $day['date'] }} ({{ $day['weekday'] }})
                                            </th>
                                        @endif
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($users as $user)
                                    <tr class="py-3 user_row" data-department="{{ $user->department_id }}">
                                        <td class="fw-bold" style="height: 120px">
                                            {{-- 部署未設定のユーザーでもカレンダーを表示できるようにする --}}
                                            {{ $user->last_name }}{{ $user->first_name }}<br>（{{ $user?->department?->alias ?? '未設定' }}）
                                        </td>
                                        @foreach ($week_date as $day)
                                            @php
                                                $isToday = \Carbon\Carbon::parse($day['full_date'])->isToday();//今日の日付判定
                                                $class = '';
                                                 // 曜日・祝日ごとのクラス付与
                                                if ($day['weekday'] === '日') {
                                                    $class = 'sunday';
                                                } elseif ($day['weekday'] === '土') {
                                                    $class = 'saturday';
                                                }

                                                if (!empty($day['holiday'])) {
                                                    $class .= ' holiday';
                                                }

                                                // 今日ならさらにクラスを追加
                                                if ($isToday) {
                                                    $class .= ' today_mobile';
                                                }
                                                // 週間セルの予定は、コントローラで作成済みの
                                                // [userId_YYYY-mm-dd] マップから取得する。
                                                // ここで再検索しないことで、件数増加時の描画遅延を防ぐ。
                                                $scheduleKey = $user->id . '_' . $day['full_date'];
                                                $sort_schedules = $schedulesByUserDate_week[$scheduleKey] ?? collect();

                                            @endphp

                                            <td class="{{ $class }}" style="position: relative;">
                                                <button class="plus-btn"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#scheduleRegModal"
                                                    data-date="{{ $day['full_date'] }}"
                                                    data-user-id="{{ $user->id }}"
                                                    data-user-name="{{ $user->last_name }}{{ $user->first_name }}"
                                                    >＋
                                                </button><br>

                                                <div class="leave_tag">
                                                    @php
                                                        // 週間セルの休暇も同様に [userId_YYYY-mm-dd] マップから取得する。
                                                        // テンプレート内で期間判定を行わず、キー参照のみで描画する。
                                                        $leaveKey = $user->id . '_' . $day['full_date'];
                                                        $dayLeaves = $leavesByUserDate_week[$leaveKey] ?? [];
                                                    @endphp
                                                    @foreach ($dayLeaves as $leave)
                                                        <button class="event fw-bold text-start w-100 mb-2 schedule-edit leave_tag_cursor" style="border-left: 3px solid {{ $leave['badge_color'] }};" disabled>
                                                            @if (($leave['is_day'] ?? 0) == 0)
                                                                <div class="text-dark">
                                                                    {{ \Carbon\Carbon::parse($leave['leave_start_at'])->format('H:i') }} ～ {{ \Carbon\Carbon::parse($leave['leave_end_at'])->format('H:i') }}
                                                                    <br><hr class="my-1">
                                                                </div>
                                                            @endif
                                                            <div class="fw-bold text-truncate mt-1">
                                                                <i class="bi bi-moon-stars-fill text-secondary fs-6 me-1"></i>
                                                                <span style="color: {{ $leave['badge_color'] }};">{{ $leave['type'] }}</span>
                                                            </div>
                                                        </button>
                                                    @endforeach
                                                </div>

                                                <div class="schedule_tag">
                                                    @foreach ($sort_schedules as $schedule)
                                                        @php
                                                            $schedule_id = $schedule->schedule_id;
                                                            $select_user_id_str = $scheduleUserIdsBySchedule_week[$schedule_id] ?? '';
                                                            $select_user_name_str = $scheduleUserNamesBySchedule_week[$schedule_id] ?? '';
                                                        @endphp

                                                        <button class="event fw-bold text-start w-100 mb-2 schedule-edit" style="border-left: 3px solid {{ $schedule->color_type }};"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#scheduleEditModal"
                                                            data-id="{{ $schedule->schedule_id }}"
                                                            data-schedule-id="{{ $schedule_id }}"
                                                            data-schedule-title="{{ $schedule->schedule_title }}"
                                                            data-schedule-content="{{ $schedule->schedule_content }}"
                                                            data-schedule-start-date="{{ $schedule->schedule_start_date }}"
                                                            data-schedule-start-time="{{ $schedule->schedule_start_time }}"
                                                            data-schedule-end-date="{{ $schedule->schedule_end_date }}"
                                                            data-schedule-end-time="{{ $schedule->schedule_end_time }}"
                                                            data-repeat-type="{{ $schedule->repeat_type }}"
                                                            data-repeat-weeks="{{ $schedule->repeat_weeks }}"
                                                            data-repeat-start-date="{{ $schedule->repeat_start_date }}"
                                                            data-repeat-start-time="{{ $schedule->repeat_start_time }}"
                                                            data-repeat-end-date="{{ $schedule->repeat_end_date }}"
                                                            data-repeat-end-time="{{ $schedule->repeat_end_time }}"
                                                            data-color-type="{{ $schedule->color_type }}"
                                                            data-place="{{ $schedule->place }}"
                                                            data-view-restriction="{{ $schedule->view_restriction }}"
                                                            data-user-id="{{ $select_user_id_str }}"
                                                            data-user-name="{{ $select_user_name_str }}"
                                                            data-registrant="{{ $schedule->registrant_name }}"
                                                            data-updater="{{ $schedule->updater_name }}"
                                                            data-created-at="{{ \Carbon\Carbon::parse($schedule->schedule_created_at)->format('Y年 m月 d日 H:i') }}"
                                                            data-updated-at="{{ \Carbon\Carbon::parse($schedule->schedule_updated_at)->format('Y年 m月 d日 H:i') }}"

                                                            >
                                                            {{-- 時間表示 --}}
                                                            @if($schedule->schedule_start_date)
                                                                @if(!empty($schedule->schedule_start_time))
                                                                    <div class="text-dark">
                                                                        {{ \Carbon\Carbon::parse($schedule->schedule_start_time)->format('H:i') }} ～ {{ \Carbon\Carbon::parse($schedule->schedule_end_time)->format('H:i') }}
                                                                        <br><hr class="my-1">
                                                                    </div>
                                                                @endif
                                                            @elseif($schedule->repeat_start_date)
                                                                @if(!empty($schedule->repeat_start_time))
                                                                    <div class="text-dark d-flex flex-column flex-md-row align-items-start align-items-md-center">
                                                                        {{ \Carbon\Carbon::parse($schedule->repeat_start_time)->format('H:i') }} ～ {{ \Carbon\Carbon::parse($schedule->repeat_end_time)->format('H:i') }}
                                                                        <div class="mt-1 mt-md-0 ms-md-auto">
                                                                            <span style="color: {{ $schedule->color_type }} flex-shrink: 0; white-space: nowrap;">
                                                                                <i class="bi bi-arrow-repeat fs-5" style="text-shadow: 0 0 1px currentColor;"></i>
                                                                                @if($schedule->repeat_type == 1) 毎日
                                                                                @elseif($schedule->repeat_type == 2) 毎週
                                                                                @elseif($schedule->repeat_type == 3) 毎月
                                                                                @elseif($schedule->repeat_type == 4) 毎年
                                                                                @endif
                                                                            </span>
                                                                        </div>
                                                                    </div>
                                                                    <hr class="my-1">
                                                                @endif
                                                            @endif

                                                            {{-- タイトル --}}
                                                            <div class="d-flex">
                                                                <span class="schedule-title"
                                                                    style="
                                                                        color: {{ $schedule->color_type }};
                                                                        display: -webkit-box;
                                                                        -webkit-line-clamp: 2;
                                                                        -webkit-box-orient: vertical;
                                                                        overflow: hidden;
                                                                        text-overflow: ellipsis;
                                                                        white-space: normal;
                                                                        word-break: break-all;
                                                                    ">
                                                                    {{ $schedule->schedule_title }}
                                                                </span>
                                                                @if($schedule->repeat_type != 0 && empty($schedule->repeat_start_time))
                                                                    <div class="mt-1 mt-md-0 ms-md-auto">
                                                                        <span style="color: {{ $schedule->color_type }} flex-shrink: 0; white-space: nowrap;">
                                                                            <i class="bi bi-arrow-repeat fs-5" style="text-shadow: 0 0 1px currentColor;"></i>
                                                                            @if($schedule->repeat_type == 1) 毎日
                                                                            @elseif($schedule->repeat_type == 2) 毎週
                                                                            @elseif($schedule->repeat_type == 3) 毎月
                                                                            @elseif($schedule->repeat_type == 4) 毎年
                                                                            @endif
                                                                        </span>
                                                                    </div>
                                                                @endif
                                                            </div>

                                                            @if($schedule->schedule_content)
                                                                <div class="text-secondary fw-medium text-truncate mt-1">
                                                                    {!! nl2br(e(Str::limit($schedule->schedule_content, 50))) !!}
                                                                </div>
                                                            @endif
                                                            {{-- 場所 --}}
                                                            @if($schedule->place == 1)
                                                                <div class="text-secondary fw-medium text-truncate mt-1">
                                                                    <i class="bi bi-geo-alt-fill me-1" style="color: {{ $schedule->color_type }} ;"></i>本社2F
                                                                </div>
                                                            @elseif($schedule->place == 2)
                                                                <div class="text-secondary fw-medium text-truncate mt-1">
                                                                    <i class="bi bi-geo-alt-fill me-1" style="color: {{ $schedule->color_type }} ;"></i>本社会議室
                                                                </div>
                                                            @elseif($schedule->place == 3)
                                                                <div class="text-secondary fw-medium text-truncate mt-1">
                                                                    <i class="bi bi-geo-alt-fill me-1" style="color: {{ $schedule->color_type }} ;"></i>Rickshaw Inn
                                                                </div>
                                                            @endif
                                                        </button>
                                                    @endforeach
                                                </div>
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <!-- 月間 -->
            <div class="tab-pane fade" id="tab-monthly">
                <div class="gap-2 d-flex flex-wrap justify-content-start mb-3">
                    <div class="input-group" style="width: auto;">
                        <span class="input-group-text search-box-title">部署</span>
                        <select name="department" id="department_filter_month" class="form-select search-box" style="padding-right: 2rem; padding-top: 0.25rem;">
                            <option value="all">すべての部署</option>
                            <option value="1">BS営業部</option>
                            <option value="2">SS技術部</option>
                            <option value="3">その他</option>
                        </select>
                    </div>
                    <div class="input-group" style="width: auto;">
                        <span class="input-group-text search-box-title">ユーザー</span>
                        <select name="user" id="user_filter_month" class="form-select search-box" style="padding-right: 2rem; padding-top: 0.25rem;">
                            @foreach($users as $user)
                                <option value="{{ $user->id }}" data-department="{{ $user->department_id }}" data-user-name="{{ $user->last_name }}{{ $user->first_name }}"
                                    @if($user->id === $month_selected_user_id) selected @endif>{{ $user->last_name }} {{ $user->first_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="input-group" style="width: auto;">
                        <span class="input-group-text search-box-title">表示</span>
                        <div class="input-group-text d-flex align-items-center gap-3 search-box">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="schedule_check_month" checked>
                                <label class="form-check-label" for="schedule_check_month">スケジュール</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="leave_check_month" checked>
                                <label class="form-check-label" for="leave_check_month">休暇</label>
                            </div>
                        </div>
                    </div>
                    <div>
                        <button id="clear_check_month" class="btn btn-secondary btn-sm mx-1" style="padding-bottom: 6px;">クリア</button>
                    </div>
                    <div class="d-flex align-items-center gap-2 ms-auto">
                        <form method="GET" action="{{ route(name: 'schedule.calendar') }}" id="calendarForm_month" class="d-flex align-items-center gap-1">
                            {{-- 月間は選択ユーザー1名分だけをサーバーで再取得する設計。
                                 hidden の month_user_id を GET で渡し、返却データと表示対象を一致させる。 --}}
                            <input type="hidden" name="month_user_id" id="month_user_id_input" value="{{ $month_selected_user_id }}">
                            <button type="button" class="btn bg-primary border rounded text-white" style="width: 60px; height: 36px;" onclick="shiftDateMonth(-1)"><i class="bi bi-chevron-double-left"></i></button>
                            <button type="button" class="btn bg-primary border rounded text-white" style="width: 60px; height: 36px;" onclick="shiftDateMonth(0)">今月</button>
                            <button type="button" class="btn bg-primary border rounded text-white" style="width: 60px; height: 36px;" onclick="shiftDateMonth(1)"><i class="bi bi-chevron-double-right"></i></button>
                            <input type="text" name="base_date_month" class="form-control ms-2 f-schedule_month" style="width: 200px;" value="{{ $base_date->format('Y-m-d') }}">
                        </form>
                    </div>
                </div>
                <div class="schedule_wrapper schedule_scroll">
                    <div class="table-responsive">
                        <table class="schedule_table schedule_table_scroll">
                            <thead>
                                <tr>
                                    @foreach ($week_date as $day)
                                        @if ($day['holiday'])
                                            <th class="fw-bold fs-6">
                                                {{ $day['weekday'] }}曜日
                                            </th>
                                        @elseif ($day['weekday'] == '日')
                                            <th class="fw-bold fs-6" style="background-color: #eeeeeeff !important;">{{ $day['weekday'] }}曜日</th>
                                        @elseif ($day['weekday']  == '土')
                                            <th class="fw-bold fs-6" style="background-color: #eeeeeeff !important;">{{ $day['weekday'] }}曜日</th>
                                        @else
                                            <th class="fw-bold fs-6" style="background-color: #eeeeeeff !important;">{{ $day['weekday'] }}曜日</th>
                                        @endif
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $weekdays = ['日', '月', '火', '水', '木', '金', '土'];
                                    $weeks = [];
                                    foreach ($month_date as $day) {
                                        $dow = array_search($day['weekday'], $weekdays);
                                        $weekIndex = floor((Carbon\Carbon::parse($day['full_date'])->day - 1 + Carbon\Carbon::parse($day['full_date'])->copy()->startOfMonth()->dayOfWeek) / 7);
                                        $weeks[$weekIndex][$dow] = $day;
                                    }
                                @endphp

                                @foreach ($weeks as $week)
                                    <tr>
                                        @for ($i = 0; $i < 7; $i++)
                                            @php $day = $week[$i] ?? null; @endphp
                                            @if ($day)
                                                @php
                                                    $class = '';
                                                        if ($day['weekday'] === '日') {
                                                            $class = 'sunday';
                                                        } elseif ($day['weekday'] === '土') {
                                                            $class = 'saturday';
                                                        }
                                                        // 祝日ならクラスを追加（ただし日曜・土曜優先）
                                                        elseif ($day['holiday']) {
                                                            $class = 'holiday';
                                                        }
                                                    $isToday = Carbon\Carbon::parse($day['full_date'])->isToday();//今日の日付判定
                                                @endphp
                                                <td class="{{ $class }} {{ $isToday ? 'today_mobile' : '' }}" style="position: relative; height: 130px">
                                                    <div class="day-header">
                                                        <div class="fw-bold ">
                                                            {{ $day['date'] }}
                                                        </div>
                                                        @if ($day['holiday_name'])
                                                            <div class="fw-bold text-danger" style="font-size: 11px">&nbsp;{{ $day['holiday_name'] }}</div>
                                                        @endif
                                                    </div>
                                                    <button class="plus-btn plus-btn-month"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#scheduleRegModal"
                                                        data-date="{{ $day['full_date'] }}"
                                                        data-user-id="{{ $month_selected_user_id }}"
                                                        data-user-name="{{ $month_selected_user_name }}"
                                                        >＋
                                                    </button><br>

                                                    <div class="leave_list_month">
                                                        @php
                                                            // 月間の休暇は [YYYY-mm-dd] マップから即時参照する。
                                                            // セルごとの期間計算を避けることで描画負荷を抑える。
                                                            $monthLeaveKey = $day['full_date'];
                                                            $monthLeaves = $leavesByDate_month[$monthLeaveKey] ?? [];
                                                        @endphp
                                                        @foreach ($monthLeaves as $leave)
                                                            <div class="leave_tag_month">
                                                                <button class="event fw-bold text-start w-100 mb-2 schedule-edit leave_tag_cursor" style="border-left: 3px solid {{ $leave['badge_color'] }};" disabled>
                                                                    @if (($leave['is_day'] ?? 0) == 0)
                                                                        <div class="text-dark">
                                                                            {{ \Carbon\Carbon::parse($leave['leave_start_at'])->format('H:i') }} ～ {{ \Carbon\Carbon::parse($leave['leave_end_at'])->format('H:i') }}
                                                                            <br><hr class="my-1">
                                                                        </div>
                                                                    @endif
                                                                    <div class="fw-bold text-truncate mt-1">
                                                                        <i class="bi bi-moon-stars-fill text-secondary fs-6 me-1"></i>
                                                                        <span style="color: {{ $leave['badge_color'] }};">{{ $leave['type'] }}</span>
                                                                    </div>
                                                                </button>
                                                            </div>
                                                        @endforeach
                                                    </div>

                                                    <div class="schedule_list_month">
                                                        @php
                                                            // 月間の予定は [YYYY-mm-dd] マップから取得する。
                                                            // 日付ごとの絞り込みをここで再実行しないため、表示が重くなりにくい。
                                                            $scheduleKey = $day['full_date'];
                                                            $sort_schedules = $schedulesByDate_month[$scheduleKey] ?? collect();
                                                        @endphp
                                                        <div class="schedule_tag">
                                                            @foreach ($sort_schedules as $schedule)
                                                                <div class="schedule_tag_month" data-date="{{ $day['full_date'] }}">
                                                                    @php
                                                                        $schedule_id = $schedule->schedule_id;
                                                                        $select_user_id_str = $scheduleUserIdsBySchedule_month[$schedule_id] ?? '';
                                                                        $select_user_name_str = $scheduleUserNamesBySchedule_month[$schedule_id] ?? '';
                                                                    @endphp

                                                                    <button class="event fw-bold text-start w-100 mb-2 schedule-edit"
                                                                        style="border-left: 3px solid {{ $schedule->color_type }};"
                                                                        data-bs-toggle="modal"
                                                                        data-bs-target="#scheduleEditModal"
                                                                        data-id="{{ $schedule->schedule_id }}"
                                                                        data-schedule-id="{{ $schedule->schedule_id }}"
                                                                        data-schedule-title="{{ $schedule->schedule_title }}"
                                                                        data-schedule-content="{{ $schedule->schedule_content }}"
                                                                        data-schedule-start-date="{{ $schedule->schedule_start_date }}"
                                                                        data-schedule-start-time="{{ $schedule->schedule_start_time }}"
                                                                        data-schedule-end-date="{{ $schedule->schedule_end_date }}"
                                                                        data-schedule-end-time="{{ $schedule->schedule_end_time }}"
                                                                        data-repeat-type="{{ $schedule->repeat_type }}"
                                                                        data-repeat-weeks="{{ $schedule->repeat_weeks }}"
                                                                        data-repeat-start-date="{{ $schedule->repeat_start_date }}"
                                                                        data-repeat-start-time="{{ $schedule->repeat_start_time }}"
                                                                        data-repeat-end-date="{{ $schedule->repeat_end_date }}"
                                                                        data-repeat-end-time="{{ $schedule->repeat_end_time }}"
                                                                        data-color-type="{{ $schedule->color_type }}"
                                                                        data-place="{{ $schedule->place }}"
                                                                        data-view-restriction="{{ $schedule->view_restriction }}"
                                                                        data-user-id="{{ $select_user_id_str }}"
                                                                        data-user-name="{{ $select_user_name_str }}"
                                                                        data-registrant="{{ $schedule->registrant_name }}"
                                                                        data-updater="{{ $schedule->updater_name }}"
                                                                        data-created-at="{{ \Carbon\Carbon::parse($schedule->schedule_created_at)->format('Y年 m月 d日 H:i') }}"
                                                                        data-updated-at="{{ \Carbon\Carbon::parse($schedule->schedule_updated_at)->format('Y年 m月 d日 H:i') }}"

                                                                        >
                                                                        {{-- 時間表示 --}}
                                                                        @if($schedule->schedule_start_date)
                                                                            @if(!empty($schedule->schedule_start_time))
                                                                                <div class="text-dark">
                                                                                    {{ \Carbon\Carbon::parse($schedule->schedule_start_time)->format('H:i') }} ～ {{ \Carbon\Carbon::parse($schedule->schedule_end_time)->format('H:i') }}
                                                                                    <br><hr class="my-1">
                                                                                </div>
                                                                            @endif
                                                                        @elseif($schedule->repeat_start_date)
                                                                            @if(!empty($schedule->repeat_start_time))
                                                                                <div class="text-dark d-flex flex-column flex-md-row align-items-start align-items-md-center">
                                                                                    {{ \Carbon\Carbon::parse($schedule->repeat_start_time)->format('H:i') }} ～ {{ \Carbon\Carbon::parse($schedule->repeat_end_time)->format('H:i') }}
                                                                                    <div class="mt-1 mt-md-0 ms-md-auto">
                                                                                        <span style="color: {{ $schedule->color_type }} flex-shrink: 0; white-space: nowrap;">
                                                                                            <i class="bi bi-arrow-repeat fs-5" style="text-shadow: 0 0 1px currentColor;"></i>
                                                                                            @if($schedule->repeat_type == 1) 毎日
                                                                                            @elseif($schedule->repeat_type == 2) 毎週
                                                                                            @elseif($schedule->repeat_type == 3) 毎月
                                                                                            @elseif($schedule->repeat_type == 4) 毎年
                                                                                            @endif
                                                                                        </span>
                                                                                    </div>
                                                                                </div>
                                                                                <hr class="my-1">
                                                                            @endif
                                                                        @endif

                                                                        {{-- タイトル --}}
                                                                        <div class="d-flex justify-content-between align-items-center">
                                                                            <span class="schedule-title"
                                                                                style="
                                                                                    color: {{ $schedule->color_type }};
                                                                                    display: -webkit-box;
                                                                                    -webkit-line-clamp: 2;
                                                                                    -webkit-box-orient: vertical;
                                                                                    overflow: hidden;
                                                                                    text-overflow: ellipsis;
                                                                                    white-space: normal;
                                                                                    word-break: break-all;
                                                                                    
                                                                                ">
                                                                                {{ $schedule->schedule_title }}
                                                                            </span>
                                                                            @if($schedule->repeat_type != 0 && empty($schedule->repeat_start_time))
                                                                                <div class="mt-1 mt-md-0 ms-md-auto " >
                                                                                    <span style="color: {{ $schedule->color_type }} flex-shrink: 0; white-space: nowrap;">
                                                                                        <i class="bi bi-arrow-repeat fs-5" style="text-shadow: 0 0 1px currentColor;"></i>
                                                                                        @if($schedule->repeat_type == 1) 毎日
                                                                                        @elseif($schedule->repeat_type == 2) 毎週
                                                                                        @elseif($schedule->repeat_type == 3) 毎月
                                                                                        @elseif($schedule->repeat_type == 4) 毎年
                                                                                        @endif
                                                                                    </span>
                                                                                </div>
                                                                            @endif
                                                                        </div>


                                                                        {{-- 内容 --}}
                                                                        @if($schedule->schedule_content)
                                                                            <div class="text-secondary fw-medium text-truncate mt-1">
                                                                                {!! nl2br(e(Str::limit($schedule->schedule_content, 50))) !!}
                                                                            </div>
                                                                        @endif

                                                                        {{-- 場所 --}}
                                                                        @if($schedule->place == 1)
                                                                            <div class="text-secondary fw-medium text-truncate mt-1">
                                                                                <i class="bi bi-geo-alt-fill me-1" style="color: {{ $schedule->color_type }} ;"></i>本社２階
                                                                            </div>
                                                                        @elseif($schedule->place == 2)
                                                                            <div class="text-secondary fw-medium text-truncate mt-1">
                                                                                <i class="bi bi-geo-alt-fill me-1" style="color: {{ $schedule->color_type }} ;"></i>本社会議室
                                                                            </div>
                                                                        @elseif($schedule->place == 3)
                                                                            <div class="text-secondary fw-medium text-truncate mt-1">
                                                                                <i class="bi bi-geo-alt-fill me-1" style="color: {{ $schedule->color_type }} ;"></i>Rickshaw Inn
                                                                            </div>
                                                                        @endif
                                                                    </button>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                </td>
                                            @else
                                                <td style="background-color: #efefefff;"></td>
                                            @endif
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

<script>
//タブ切り替え + リロード時の表示タブの保持／復元
document.addEventListener("DOMContentLoaded", function () {
    const schedulePage = document.getElementById('schedule-page');
    if (!schedulePage) {
        return;
    }

    const tabs = schedulePage.querySelectorAll('[data-bs-toggle="tab"]');
    const panes = schedulePage.querySelectorAll('.tab-pane');

    const stored_tab_id = sessionStorage.getItem('last_tab');
    const last_tab_id = stored_tab_id === '#tab-monthly' ? '#tab-monthly' : '#tab-weekly';
    const last_tab = schedulePage.querySelector(`[data-bs-target="${last_tab_id}"]`);
    const last_pane = schedulePage.querySelector(last_tab_id);

    //復元前にリセット
    tabs.forEach(t => t.classList.remove('active','bg-white'));
    panes.forEach(p => p.classList.remove('active','show'));

    //復元したタブに active と bg-white を付与
    if (last_tab && last_pane) {
        last_tab.classList.add('active','bg-white');
        last_pane.classList.add('active','show');
    }
    document.documentElement.classList.remove('schedule-tab-booting');
    delete document.documentElement.dataset.scheduleInitialTab;

    //タブの切替処理
    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            const target = tab.getAttribute('data-bs-target');

            tabs.forEach(t => t.classList.remove('active','bg-white'));
            panes.forEach(p => p.classList.remove('active','show'));

            //クリックしたタブに active と bg-white を付与
            tab.classList.add('active','bg-white');
            const targetPane = schedulePage.querySelector(target);
            if (targetPane) {
                targetPane.classList.add('active','show');
            }

            sessionStorage.setItem('last_tab', target);

            
        });
    });
});
</script>
