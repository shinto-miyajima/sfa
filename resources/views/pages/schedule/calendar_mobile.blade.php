<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <body>
        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <meta name="csrf-token" content="{{ csrf_token() }}">

            <title>SFA｜スケジュール_スマホ版</title>

            <!-- Fonts -->
            <link href="https://fonts.gstatic.com" rel="preconnect">

            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
            @vite([
                'resources/sass/app.scss',
                'resources/js/app.js',
                'resources/js/daily.js',
                'resources/js/calendar.js',
                ])

            <!-- jQuery 最新版 -->
            <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>

            <!-- Select2 最新版 -->
            <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
            <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
        </head>

        @include('modals.calendar_mobile_modal')
        <div class="container-fluid d-flex flex-column">

            <!-- ================= ヘッダー ================= -->
            <header class="d-flex justify-content-center align-items-center my-2 bg-white flex-shrink-0">
                <a href="{{ route('schedule.calendar_mobile') }}" class="ps-3 logo d-flex align-items-center">
                    <img src="{{ asset('build/sysad_logo.png') }}" alt="system advance" style="height: 30%; height: 30%;">
                </a>
                <div class="ms-auto d-flex align-items-center">
                    <div class="btn-group" style="z-index: 999;">
                        <a class="btn btn-white dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">{{ $login_user->full_name }}</a>
                        <ul class="dropdown-menu dropdown-menu-end bg-white">
                            <li class="text-center">
                                <span class="dropdown-item disabled">{{ $login_user->department->department ?? '未設定' }}</span>
                            </li>
                            <li class="text-center mb-3">
                                <hr class="dropdown-divider">
                            </li>
                            <li class="text-center mb-3">
                                <a class="dropdown-item" href="{{ url('/manual') }}" target="_blank"><i class="bi bi-question-circle"></i><span>&nbsp;マニュアル</span></a>
                            </li>
                            <li class="text-center">
                                <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                                    @csrf
                                </form>
                                <a href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" class="dropdown-item">ログアウト</a>
                            </li>
                        </ul>
                    </div>
                </div>
            </header>

            <!-- ================= メイン（カレンダー） ================= -->
            <main class="calendar_mobile mb-5 pb-5">
                <!-- DB登録結果 -->
                <div class="toast-container position-fixed top-0 end-0 ">
                    @if (session('success'))
                        <div id="liveToast" class="toast text-bg-success show">
                            <div class="toast-body d-flex justify-content-between align-items-center">
                                <span>{{ session('success') }}</span>
                                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
                            </div>
                        </div>
                    @endif
                </div>
                <div class="d-md-flex justify-content-between mt-2">
                    <div class="fs-5 fw-bold">スケジュール 【  {{ $title_date  }} 】</div>
                </div>
                <div id="mobile_tab_monthly" style="display: block;">
                    <div class="gap-2 d-flex flex-wrap justify-content-start mb-3">
                        <div id="searchAreaMonthly" class="d-flex flex-wrap align-items-center gap-2 small mt-2"
                            style="flex-wrap: nowrap; overflow-x: auto; display: none; transition: all 0.3s ease;">
                            <div class="input-group" style="width: auto;">
                                <select name="department" id="department_filter_month" class="form-select-sm search-box small"
                                    style="padding-right: 1.5rem; padding-top: 0.25rem;">
                                    <option value="all">すべての部署</option>
                                    <option value="1">BS営業部</option>
                                    <option value="2">SS技術部</option>
                                    <option value="3">その他</option>
                                </select>
                            </div>
                            <div class="input-group" style="width: auto;">
                                <select name="user" id="user_filter_month" class="form-select-sm search-box small"
                                    style="padding-right: 1rem; padding-top: 0.25rem;">
                                    @foreach($users as $user)
                                        <option value="{{ $user->id }}" data-department="{{ $user->department_id }}"
                                            data-user-name="{{ $user->last_name }}{{ $user->first_name }}"
                                            @if($user->id == (request('user') ?? Auth::id())) selected @endif>
                                            {{ $user->last_name }} {{ $user->first_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="input-group" style="width: auto;">
                                <div class="input-group-text d-flex align-items-center fs-6 gap-3 search-box">
                                    <div class="form-check-sm">
                                        <input type="checkbox" class="form-check-input" id="schedule_check_month" checked>
                                        <label class="form-check-label small" for="schedule_check_month">スケジュール</label>
                                    </div>
                                    <div class="form-check-sm">
                                        <input type="checkbox" class="form-check-input" id="leave_check_month" checked>
                                        <label class="form-check-label small" for="leave_check_month">休暇</label>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <button id="clear_check_month" class="btn btn-secondary btn-sm mx-1" style="padding-bottom: 6px;">クリア</button>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2 ms-auto">
                            <form method="GET" action="{{ route('schedule.calendar_mobile') }}" id="calendarForm_month" class="d-flex align-items-center gap-1">
                                {{-- ★ 現在選択中の部署を維持 --}}
                                <input type="hidden" name="department" value="{{ request('department') }}">
                                {{-- ★ 現在選択中のユーザーを維持 --}}
                                <input type="hidden" name="user" value="{{ request('user', Auth::id()) }}">
                                <input type="hidden" name="tab" id="current_tab_month" value="{{ request('tab', 'mobile_tab_monthly') }}">
                                <button type="button" class="btn bg-primary border rounded text-white" style="width: 60px; height: 36px;" onclick="shiftDateMonth(-1)"><i class="bi bi-chevron-double-left"></i></button>
                                <button type="button" class="btn bg-primary border rounded text-white" style="width: 60px; height: 36px;" onclick="shiftDateMonth(0)">今月</button>
                                <button type="button" class="btn bg-primary border rounded text-white" style="width: 60px; height: 36px;" onclick="shiftDateMonth(1)"><i class="bi bi-chevron-double-right"></i></button>
                                <input type="text" name="base_date_month" class="form-control ms-2 f-schedule_month small" style="width: 100px;" value="{{ $base_date->format('Y-m-d') }}">
                            </form>
                        </div>
                    </div>
                    <div class="schedule_wrapper">
                        <table class="schedule_table">
                            <thead>
                                <tr>
                                    @foreach ($week_date as $day)
                                        @if ($day['holiday'])
                                            <th class="fw-bold fs-6">
                                                {{ $day['weekday'] }}
                                            </th>
                                        @elseif ($day['weekday'] == '日')
                                            <th class="fw-bold fs-6" style="background-color: #eeeeeeff !important;">{{ $day['weekday'] }}</th>
                                        @elseif ($day['weekday']  == '土')
                                            <th class="fw-bold fs-6" style="background-color: #eeeeeeff !important;">{{ $day['weekday'] }}</th>
                                        @else
                                            <th class="fw-bold fs-6" style="background-color: #eeeeeeff !important;">{{ $day['weekday'] }}</th>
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
                                                            $class = 'sunday'; // ← 日曜を最優先
                                                        } elseif ($day['weekday'] === '土') {
                                                            $class = 'saturday';
                                                        } elseif (!empty($day['holiday'])) {
                                                            $class = 'holiday';
                                                        }
                                                    // 繰り返し判定などをして $schedules を作成
                                                    $total_schedule = $all_schedule->concat($secret_schedule ?? collect());
                                                    $selectedUserId = request('user') ?? Auth::id();
                                                    $schedules = $total_schedule->filter(function($schedule) use ($day) {
                                                        $target = Carbon\Carbon::parse($day['full_date']);
                                                        $repeatStart = $schedule->repeat_start_date ? Carbon\Carbon::parse($schedule->repeat_start_date) : null;
                                                        $repeatEnd   = $schedule->repeat_end_date   ? Carbon\Carbon::parse($schedule->repeat_end_date)   : null;

                                                        if ($schedule->repeat_type == 0) {
                                                            $start = Carbon\Carbon::parse($schedule->schedule_start_date);
                                                            $end   = Carbon\Carbon::parse($schedule->schedule_end_date);
                                                            return $target->between($start, $end);
                                                        }

                                                        if (!$repeatStart) return false;
                                                        if ($repeatEnd && !$target->between($repeatStart, $repeatEnd)) return false;
                                                        if (!$repeatEnd && $target->lt($repeatStart)) return false;

                                                        switch ($schedule->repeat_type) {
                                                            case 1: return true; // 毎日
                                                            case 2:
                                                                $weekdays = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
                                                                $target_weekday = $weekdays[$target->dayOfWeek];
                                                                $repeatWeeks = is_array($schedule->repeat_weeks) ? $schedule->repeat_weeks : explode(',', $schedule->repeat_weeks);
                                                                return in_array($target_weekday, $repeatWeeks);
                                                            case 3: return $target->day == $repeatStart->day; // 毎月
                                                            case 4: return $target->format('m-d') == $repeatStart->format('m-d'); // 毎年
                                                            default: return false;
                                                        }
                                                    });

                                                    // ⭐ ここで "選択ユーザーの予定だけ" に絞り込む
                                                    // 指定がなければログインユーザーを対象とする
                                                    $selectedUserId = request('user') ?? Auth::id();
                                                    $schedules = $schedules->filter(function($schedule) use ($selectedUserId) {
                                                        $userIds = explode(',', $schedule->user_ids ?? '');
                                                        return in_array($selectedUserId, $userIds);
                                                    });

                                                    // 並び替え
                                                    // 並び替え前にユーザー表示制限を考慮
                                                    $sort_schedules = $schedules
                                                        
                                                        ->sortBy(function($schedule) {
                                                        if (!empty($schedule->repeat_start_date) && empty($schedule->repeat_start_time)) {
                                                            $sort_number = 1;
                                                            $time = Carbon\Carbon::parse($schedule->repeat_start_date)->startOfDay();
                                                        } elseif (!empty($schedule->repeat_start_date) && !empty($schedule->repeat_start_time)) {
                                                            $sort_number = 2;
                                                            $time = Carbon\Carbon::parse($schedule->repeat_start_date . ' ' . $schedule->repeat_start_time);
                                                        } elseif (!empty($schedule->schedule_start_date) && empty($schedule->schedule_start_time)) {
                                                            $sort_number = 3;
                                                            $time = Carbon\Carbon::parse($schedule->schedule_start_date)->startOfDay();
                                                        } elseif (!empty($schedule->schedule_start_date) && !empty($schedule->schedule_start_time)) {
                                                            $sort_number = 4;
                                                            $time = Carbon\Carbon::parse($schedule->schedule_start_date . ' ' . $schedule->schedule_start_time);
                                                        } else {
                                                            $sort_number = 99;
                                                            $time = Carbon\Carbon::now()->addYears(100);
                                                        }
                                                        return $sort_number . $time->format('YmdHi');
                                                    });
                                                    // JSON に渡す用の配列
                                                    // サーバー側で選択ユーザー・期間に合わせたスケジュールのみ取得済み
                                                    // ここでは当該日のリストを組みなおすだけ
                                                    $scheduleArray = $sort_schedules->map(function($s) {
                                                        return [
                                                            "schedule_id"   => $s->schedule_id ?? '',
                                                            "schedule_title"=> $s->schedule_title   ?? '',
                                                            "schedule_content"=> $s->schedule_content   ?? '',
                                                            "schedule_start_date" => $s->schedule_start_date ?? '',
                                                            "schedule_start_time" => $s->schedule_start_time ??'',
                                                            "schedule_end_date"   => $s->schedule_end_date ??'',
                                                            "schedule_end_time"   => $s->schedule_end_time ??'',
                                                            "repeat_type"   => $s->repeat_type ?? 0,
                                                            "color_type"    => $s->color_type   ?? '',
                                                            "place"              => $s->place  ?? '',                // 予定の場所
                                                            "view_restriction"   => $s->view_restriction??'',     // 閲覧制限
                                                            "user_id"   => explode(',', $s->user_ids ?? ''),
                                                            "user_name" => explode(',', $s->user_names ?? ''),
                                                            "repeat_start_date" => $s->repeat_start_date ?? '',
                                                            "repeat_start_time" => $s->repeat_start_time ?? '',
                                                            "repeat_end_date"   => $s->repeat_end_date ?? '',
                                                            "repeat_end_time"   => $s->repeat_end_time ?? '',
                                                            "repeat_weeks"      => is_array($s->repeat_weeks) ? $s->repeat_weeks : explode(',', $s->repeat_weeks),
                                                            "registrant" => $s->registrant_last_name . ' ' . $s->registrant_first_name , 
                                                            "updater" => $s->updater_last_name . ' ' . $s->updater_first_name , 
                                                            "created_at" => $s->schedule_created_at, 
                                                            "updated_at" => $s->schedule_updated_at,
                                                        ];
                                                    })->values()->all();

                                                    
                                                @endphp

                                                {{-- 🔍 デバッグ出力 --}}
                                                {{-- <script>
                                                    console.group('📅 Schedule Debug: {{ $day['full_date'] }}');
                                                    console.log('scheduleArray:', @json($scheduleArray));
                                                    console.groupEnd();
                                                </script> --}}
                                                @php
                                                    $isToday = Carbon\Carbon::parse($day['full_date'])->isToday();
                                                @endphp
                                                <td 
                                                class="{{ $class }} {{ $isToday ? 'today_mobile' : '' }} calendar-day"
                                                style="position: relative; height: 100px; cursor:pointer;"
                                                data-date="{{ $day['full_date'] }}"
                                                data-bs-toggle="modal"
                                                data-bs-target="#dayScheduleModal"
                                                data-schedules='@json($scheduleArray)'>
                                                    <div class="day-header">
                                                        <div class="fw-bold ">
                                                            {{ $day['date'] }}
                                                        </div>
                                                    </div>
                                                    @if ($day['holiday_name'])
                                                        <div class="fw-bold text-danger text-truncate" style="font-size: 11px">&nbsp;{{ $day['holiday_name'] }}</div>
                                                    @endif
                                                    <div class="leave_list_month">
                                                        @foreach ($users_leave as $leave)
                                                            @php
                                                                $leave_start_at = Carbon\Carbon::parse($leave->leave_start_at)->format('Y-m-d');
                                                                $leave_end_at   = Carbon\Carbon::parse($leave->leave_end_at)->format('Y-m-d');
                                                                $target_at      = Carbon\Carbon::parse($day['full_date']);
                                                                if ($leave->is_day == 0 && $leave->is_paid == 0) {
                                                                    $badgeColor = '#ff3c00'; // 時間無給
                                                                } elseif ($leave->is_day == 1 && $leave->is_paid == 0) {
                                                                    if ($leave->leave_type_id == 5) {
                                                                        $badgeColor = '#6c757d';
                                                                    }else{
                                                                        $badgeColor = '#3258ff'; // 一日無給
                                                                    }
                                                                } elseif ($leave->is_day == 0 && $leave->is_paid == 1) {
                                                                    $badgeColor = '#FFBB00'; // 時間有給
                                                                } else {
                                                                    $badgeColor = '#3ec1d3'; // デフォルト：一日有給
                                                                }
                                                            @endphp

                                                            @if ($target_at->between($leave_start_at, $leave_end_at))
                                                                @php
                                                                    $currentUserId = (string)(request('user') ?? Auth::id());
                                                                    $isLeaveHidden = (string)$leave->user_id !== $currentUserId;
                                                                @endphp
                                                                <div class="leave_tag_month" data-user-id="{{ $leave->user_id }}" style="{{ $isLeaveHidden ? 'display: none;' : '' }}">
                                                                    <button class=" mobile_event event fw-bold text-start w-100 mb-0 schedule-edit leave_tag_cursor" style="border-left: 3px solid  {{ $badgeColor }};" disabled>
                                                                        <div class="fw-bold text-truncate" style="color: {{ $badgeColor }};">
                                                                            {{ $leave->type }}
                                                                        </div>
                                                                    </button>
                                                                </div>
                                                            @endif
                                                        @endforeach
                                                    </div>

                                                    <div class="schedule_list_month">
                                                        <div class="schedule_tag">
                                                            @foreach ($sort_schedules as $schedule) {{-- 外側でスケジュールを回す --}}
                                                                @foreach (explode(',', $schedule->user_ids ?? '') as $uid) {{-- 内側でユーザーIDを回す --}}
                                                                    @php
                                                                        $currentUserId = (string)(request('user') ?? Auth::id());
                                                                        $isHidden = trim($uid) !== trim($currentUserId);
                                                                    @endphp
                                                                    <div class="schedule_tag_month" data-user-id="{{ trim($uid) }}" data-date="{{ $day['full_date'] }}" style="{{ $isHidden ? 'display: none;' : '' }}">
                                                                        <button class="mobile_event event fw-bold text-start w-100 schedule-edit"
                                                                            style="border-left: 3px solid {{ $schedule->color_type }};"
                                                                            >
                                                                            <div class="d-flex">
                                                                                <span class="text-truncate" style="color: {{ $schedule->color_type }};">{{ $schedule->schedule_title }}</span>
                                                                            </div>
                                                                        </button>
                                                                    </div>
                                                                @endforeach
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
                <div id="mobile_tab_weekly" style="display: none;">
                    <div id="searchAreaWeekly" 
                        class="searchArea gap-2 d-flex flex-wrap justify-content-start mb-3">
                        <div class="input-group" style="width: auto;">
                            <span class="input-group-text search-box-title">部署</span>
                            <select name="department" id="department_filter" class="form-select search-box"
                                style="padding-right: 2rem; padding-top: 0.25rem;">
                                <option value="all">すべての部署</option>
                                @foreach($departments as $department)
                                    <option value="{{ $department->id }}">{{ $department->alias }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="input-group" style="width: auto;">
                            <span class="input-group-text search-box-title">ユーザー</span>
                            <select name="user" id="user_filter" class="form-select search-box"
                                style="padding-right: 1.5rem; padding-top: 0.25rem;">
                                @foreach($users as $user)
                                    <option value="{{ $user->id }}" 
                                        data-department="{{ $user->department_id }}"
                                        data-user-name="{{ $user->last_name }}{{ $user->first_name }}"
                                        @if(request('user') == $user->id) selected @endif>
                                        {{ $user->last_name }} {{ $user->first_name }}
                                    </option>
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
                    </div>
                    <div class="d-flex align-items-center gap-2 ms-auto">
                        <form method="GET" action="{{ route('schedule.calendar_mobile') }}" id="calendarForm" class="d-flex align-items-center gap-1">
                            <input type="hidden" name="tab" id="current_tab" value="{{ request('tab', 'mobile_tab_weekly') }}">
                            {{-- ★ 検索条件を維持する hidden --}}
                            <input type="hidden" name="department" value="{{ request('department') }}">
                            <input type="hidden" name="user" value="{{ request('user', Auth::id()) }}">
                            <input type="hidden" name="schedule_check" value="{{ request('schedule_check', '1') }}">
                            <input type="hidden" name="leave_check" value="{{ request('leave_check', '1') }}">

                            <button type="button" class="btn bg-primary border rounded text-white" style="width: 60px; height: 36px;" onclick="shiftDate(-7)"><i class="bi bi-chevron-double-left"></i></button>
                            <button type="button" class="btn bg-primary border rounded text-white" style="width: 60px; height: 36px;" onclick="shiftDate(0)">今週</button>
                            <button type="button" class="btn bg-primary border rounded text-white" style="width: 60px; height: 36px;" onclick="shiftDate(7)"><i class="bi bi-chevron-double-right"></i></button>
                            <input type="date" name="base_date" class="form-control ms-2 f-calender-week" style="width: 200px;"
                                value="{{ $base_date->format('Y-m-d') }}"
                                onchange="document.getElementById('calendarForm').submit();">
                        </form>
                    </div>
                    <div class="schedule_wrapper">
                        @php
                            use Carbon\Carbon;

                            // 曜日配列
                            $weekdays = ['日曜日', '月曜日', '火曜日', '水曜日', '木曜日', '金曜日', '土曜日'];
                        @endphp

                        <table class="schedule_table">
                            <tbody>
                                @for ($i = 0; $i < 7; $i++)
                                    @php

                                        $date = $startOfWeek->copy()->addDays($i);

                                        $holidays = Yasumi\Yasumi::create('Japan', $baseDate->year, 'ja');
                                        $holidays = collect($holidays)->mapWithKeys(function ($holiday) {
                                            return [$holiday->format('Y-m-d') => $holiday->getName()];
                                        });

                                        // デフォルトクラス
                                        $class = '';

                                        // 祝日 → 最優先で青系
                                        if ($date->isSunday()){;
                                            $class = 'sunday';
                                        } elseif  ($date->isSaturday()) {
                                            $class = 'saturday';
                                        } elseif (!empty($holidays[ $date->format('Y-m-d')])) {
                                            $class = 'holiday';
                                        }
                                        // 繰り返し判定などをして $schedules を作成
                                        $total_schedule = $all_schedule->concat($secret_schedule ?? collect());
                                        $schedules = $total_schedule->filter(function($schedule) use ($date) {
                                            $target = Carbon::parse($date);
                                            $repeatStart = $schedule->repeat_start_date ? Carbon::parse($schedule->repeat_start_date) : null;
                                            $repeatEnd   = $schedule->repeat_end_date   ? Carbon::parse($schedule->repeat_end_date)   : null;

                                            if ($schedule->repeat_type == 0) {
                                                $start = Carbon::parse($schedule->schedule_start_date);
                                                $end   = Carbon::parse($schedule->schedule_end_date);
                                                return $target->between($start, $end);
                                            }

                                            if (!$repeatStart) return false;
                                            if ($repeatEnd && !$target->between($repeatStart, $repeatEnd)) return false;
                                            if (!$repeatEnd && $target->lt($repeatStart)) return false;

                                            switch ($schedule->repeat_type) {
                                                case 1: return true; // 毎日
                                                case 2:
                                                    $weekdays = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
                                                    $target_weekday = $weekdays[$target->dayOfWeek];
                                                    $repeatWeeks = is_array($schedule->repeat_weeks) ? $schedule->repeat_weeks : explode(',', $schedule->repeat_weeks);
                                                    return in_array($target_weekday, $repeatWeeks);
                                                case 3: return $target->day == $repeatStart->day; // 毎月
                                                case 4: return $target->format('m-d') == $repeatStart->format('m-d'); // 毎年
                                                default: return false;
                                            }
                                        });

                                        // ログインユーザーに限らず、ユーザー指定がある場合のみ保持
                                        $selectedUserId = request('user');

                                        // 並び替え
                                        $sort_schedules = $schedules;
                                        if ($selectedUserId) {
                                            $sort_schedules = $sort_schedules->filter(function ($schedule) use ($selectedUserId) {
                                                if (!empty($schedule->user_ids)) {
                                                    $userIds = is_array($schedule->user_ids)
                                                        ? $schedule->user_ids
                                                        : explode(',', $schedule->user_ids);

                                                    return in_array($selectedUserId, $userIds);
                                                }
                                                return false;
                                            });
                                        }
                                        $sort_schedules = $sort_schedules->sortBy(function($schedule) {
                                            if (!empty($schedule->repeat_start_date) && empty($schedule->repeat_start_time)) {
                                                $sort_number = 1;
                                                $time = Carbon::parse($schedule->repeat_start_date)->startOfDay();
                                            } elseif (!empty($schedule->repeat_start_date) && !empty($schedule->repeat_start_time)) {
                                                $sort_number = 2;
                                                $time = Carbon::parse($schedule->repeat_start_date . ' ' . $schedule->repeat_start_time);
                                            } elseif (!empty($schedule->schedule_start_date) && empty($schedule->schedule_start_time)) {
                                                $sort_number = 3;
                                                $time = Carbon::parse($schedule->schedule_start_date)->startOfDay();
                                            } elseif (!empty($schedule->schedule_start_date) && !empty($schedule->schedule_start_time)) {
                                                $sort_number = 4;
                                                $time = Carbon::parse($schedule->schedule_start_date . ' ' . $schedule->schedule_start_time);
                                            } else {
                                                $sort_number = 99;
                                                $time = Carbon::now()->addYears(100);
                                            }
                                            return $sort_number . $time->format('YmdHi');
                                        });

                                        // JSON に渡す用の配列
                                        $scheduleArray = $sort_schedules->map(function($s) {
                                            return [
                                                "schedule_id"   => $s->schedule_id ?? '',
                                                "schedule_title"=> $s->schedule_title   ?? '',
                                                "schedule_content"=> $s->schedule_content   ?? '',
                                                "schedule_start_date" => $s->schedule_start_date ?? '',
                                                "schedule_start_time" => $s->schedule_start_time ??'',
                                                "schedule_end_date"   => $s->schedule_end_date ??'',
                                                "schedule_end_time"   => $s->schedule_end_time ??'',
                                                "repeat_type"   => $s->repeat_type ?? 0,
                                                "color_type"    => $s->color_type   ?? '',
                                                "place"              => $s->place  ?? '',                // 予定の場所
                                                "view_restriction"   => $s->view_restriction??'',     // 閲覧制限
                                                "user_id"   => explode(',', $s->user_ids ?? ''),
                                                "user_name" => explode(',', $s->user_names ?? ''),
                                                "repeat_start_date" => $s->repeat_start_date ?? '',
                                                "repeat_start_time" => $s->repeat_start_time ?? '',
                                                "repeat_end_date"   => $s->repeat_end_date ?? '',
                                                "repeat_end_time"   => $s->repeat_end_time ?? '',
                                                "repeat_weeks"      => is_array($s->repeat_weeks) ? $s->repeat_weeks : explode(',', $s->repeat_weeks),
                                                "registrant" => $s->registrant_last_name . ' ' . $s->registrant_first_name , 
                                                "updater" => $s->updater_last_name . ' ' . $s->updater_first_name , 
                                                "created_at" => $s->schedule_created_at, 
                                                "updated_at" => $s->schedule_updated_at,
                                            ];
                                        })->values()->all();
                                    @endphp
                                    <tr class="{{ $class }} ">
                                        <td class="fw-bold border-bottom p-1">
                                            <div class="d-flex justify-content-between align-items-start   p-1">
                                                <div class="text-center w-15" >
                                                    <h1 class="">{{ $date->day }}</h1>
                                                    <div class="small">{{ $weekdays[$i] }}</div>
                                                </div>
                                                <div class="flex-grow-1 w-80 ms-3">
                                                    @if (!empty($holidays[$date->format('Y-m-d')]))
                                                        <div class="fw-bold text-danger text-truncate mb-2">
                                                            &nbsp;{{ $holidays[$date->format('Y-m-d')] }}
                                                        </div>
                                                    @endif
                                                    <div class="leave_tag">
                                                        @foreach ($users_leave as $leave)
                                                            @php
                                                                $leave_start_at = Carbon::parse($leave->leave_start_at)->format('Y-m-d');
                                                                $leave_end_at   = Carbon::parse($leave->leave_end_at)->format('Y-m-d');
                                                                $target_at      = $date->copy()->format('Y-m-d');

                                                                if ($leave->is_day == 0 && $leave->is_paid == 0) {
                                                                    $badgeColor = '#ff3c00'; // 時間無給
                                                                } elseif ($leave->is_day == 1 && $leave->is_paid == 0) {
                                                                    if ($leave->leave_type_id == 5) {
                                                                        $badgeColor = '#6c757d';
                                                                    }else{
                                                                        $badgeColor = '#3258ff'; // 一日無給
                                                                    }
                                                                } elseif ($leave->is_day == 0 && $leave->is_paid == 1) {
                                                                    $badgeColor = '#FFBB00'; // 時間有給
                                                                } else {
                                                                    $badgeColor = '#3ec1d3'; // デフォルト：一日有給
                                                                }
                                                            @endphp

                                                            @if ($target_at >= $leave_start_at && $target_at <= $leave_end_at)
                                                                <div class="leave_tag_month" data-user-id="{{ $leave->user_id }}" style="display: none;">
                                                                    <button class="event fw-bold text-start w-100 mb-2 schedule-edit leave_tag_cursor" style="border-left: 3px solid  {{ $badgeColor }};" disabled>
                                                                        @if ($leave->is_day == 0)
                                                                            <div class="text-dark">
                                                                                {{ Carbon::parse($leave->leave_start_at)->format('H:i') }} ～ {{ \Carbon\Carbon::parse($leave->leave_end_at)->format('H:i') }}
                                                                                <br><hr class="my-1">
                                                                            </div>
                                                                        @endif
                                                                        <div class="fw-bold text-truncate" style="color: {{ $badgeColor }};">
                                                                            {{ $leave->type }}
                                                                        </div>
                                                                    </button>
                                                                </div>
                                                            @endif
                                                        @endforeach
                                                    </div>

                                                    <div class="schedule_list_month">
                                                        <div class="schedule_tag">
                                                            @foreach ($sort_schedules as $schedule)
                                                                @php

                                                                    $merged_schedules = $all_schedule->concat($secret_schedule ?? collect());

                                                                    $userIdGroups = $merged_schedules
                                                                        ->where('schedule_id', $schedule->schedule_id ?? $schedule->id)
                                                                        ->pluck('user_ids');

                                                                    $select_user_id = collect($userIdGroups)
                                                                        ->flatMap(function($ids){
                                                                            return is_array($ids) ? $ids : explode(',', $ids);
                                                                        })
                                                                        ->unique()
                                                                        ->values()
                                                                        ->toArray();

                                                                    $select_user_id_str = implode(',', $select_user_id);

                                                                    $select_user_name = collect($select_user_id)->map(function($id) use ($users) {
                                                                        $user = $users->firstWhere('id', $id);
                                                                        return $user ? $user->last_name . ' ' . $user->first_name : null;
                                                                    })->filter()->values()->toArray();

                                                                    $select_user_name_str = implode(',', $select_user_name);

                                                                    $schedule_id = $schedule->schedule_id;
                                                                @endphp
                                                                
                                                                
                                                                <script>
                                                                    console.log('registrant: {{ $select_user_id_str }}');
                                                                    console.log('updater User IDs: {{ $select_user_name_str }}');
                                                                </script>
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
                                                                    data-registrant="{{ $schedule->registrant_last_name }} {{ $schedule->registrant_first_name }}"
                                                                    data-updater="{{ $schedule->updater_last_name }} {{ $schedule->updater_first_name }}"
                                                                    data-created-at="{{ $schedule->schedule_created_at }}"
                                                                    data-updated-at="{{ $schedule->schedule_updated_at }}"
                                                                    >
                                                                    {{-- 時間表示 --}}
                                                                    @if($schedule->schedule_start_date)
                                                                        @if(!empty($schedule->schedule_start_time))
                                                                            <div class="text-dark">
                                                                                {{ Carbon::parse($schedule->schedule_start_time)->format('H:i') }} ～ {{ \Carbon\Carbon::parse($schedule->schedule_end_time)->format('H:i') }}
                                                                                <br><hr class="my-1">
                                                                            </div>
                                                                        @endif
                                                                    @elseif($schedule->repeat_start_date)
                                                                        @if(!empty($schedule->repeat_start_time))
                                                                            <div class="text-dark d-flex justify-content-between flex-md-row align-items-start align-items-md-center">
                                                                                {{ Carbon::parse($schedule->repeat_start_time)->format('H:i') }} ～ {{ \Carbon\Carbon::parse($schedule->repeat_end_time)->format('H:i') }}
                                                                                <div class="mt-1 mt-md-0 ms-md-auto">
                                                                                    <span style="color: {{ $schedule->color_type }}">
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
                                                                    <div class="d-flex justify-content-between flex-md-row align-items-center align-items-md-center">
                                                                        <span   class="schedule-title"
                                                                                style="color: {{ $schedule->color_type }};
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
                                                                                <span style="color: {{ $schedule->color_type }}">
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
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endfor
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
            <!-- ================= フッター ================= -->
            <footer class="calendar_footer fixed-bottom bg-white border-top shadow-sm ">
                <div class="d-flex text-center pb-2">
                    <!-- 更新 -->
                    <button type="button" class="footer-btn " onclick="localStorage.clear(); location.href='{{ route('schedule.calendar_mobile') }}'">
                        <i class="bi bi-arrow-repeat"></i>
                        <span >更新</span>
                    </button>
                    <!-- 登録 -->
                    <button type="button" class="footer-btn " data-bs-toggle="modal" data-bs-target="#mobileRegModal">
                        <i class="bi bi-plus-circle"></i>
                        <span class="pb-2">登録</span>
                    </button>

                    <!-- 検索 -->
                    <button type="button" id="toggleSearchBtn" class="footer-btn ">
                        <i class="bi bi-search"></i>
                        <span class="pb-2">検索</span>
                    </button>


                    <!-- 表示切替 -->
                    <button type="button" class="footer-btn" id="switchTabBtn">
                        <i class="bi bi-calendar2-week" id="switchIcon"></i>
                        <span id="switchLabel" class="pb-2">週間</span>
                    </button>
                </div>
            </footer>
            <!-- SweetAlert2 -->
            <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

            <script>
                document.addEventListener("DOMContentLoaded", function () {
                    const userFilterMonth = document.getElementById("user_filter_month");
                    const departmentFilterMonth = document.getElementById("department_filter_month");
                    const clearButtonMonth = document.getElementById("clear_check_month");
                    const calendarFormMonth = document.getElementById("calendarForm_month");

                    function updateMonthScheduleVisibility(userId) {
                        // 月間タブのスケジュール表示を更新（クライアント側のみ）
                        const scheduleTagsMonth = document.querySelectorAll('.schedule_tag_month');
                        const leaveTagsMonth = document.querySelectorAll('.leave_tag_month');
                        
                        scheduleTagsMonth.forEach(tag => {
                            const tagUserId = tag.getAttribute('data-user-id');
                            if (String(tagUserId) === String(userId)) {
                                tag.style.display = '';
                            } else {
                                tag.style.display = 'none';
                            }
                        });

                        leaveTagsMonth.forEach(tag => {
                            const tagUserId = tag.getAttribute('data-user-id');
                            if (String(tagUserId) === String(userId)) {
                                tag.style.display = '';
                            } else {
                                tag.style.display = 'none';
                            }
                        });
                    }

                    function updateFormHiddenValues() {
                        // フォーム内の隠し入力を現在のセレクト値で更新
                        const userInput = calendarFormMonth.querySelector('input[name="user"]');
                        const deptInput = calendarFormMonth.querySelector('input[name="department"]');
                        
                        if (userInput && userFilterMonth) {
                            userInput.value = userFilterMonth.value;
                        }
                        if (deptInput && departmentFilterMonth) {
                            deptInput.value = departmentFilterMonth.value;
                        }
                    }

                    // ユーザー選択変更時は表示を切り替え＆フォーム送信
                    if (userFilterMonth) {
                        userFilterMonth.addEventListener("change", function () {
                            updateMonthScheduleVisibility(this.value);
                            updateFormHiddenValues(); // 隠し入力を更新
                            // 選択されたユーザーで再読み込み
                            calendarFormMonth.submit();
                        });
                    }

                    // 部署選択変更時も隠し入力を更新＆再送信
                    if (departmentFilterMonth) {
                        departmentFilterMonth.addEventListener("change", function () {
                            updateFormHiddenValues();
                            calendarFormMonth.submit();
                        });
                    }

                    // クリアボタン処理
                    if (clearButtonMonth) {
                        clearButtonMonth.addEventListener("click", function (e) {
                            e.preventDefault();
                            
                            // ユーザーを初期値に戻す
                            const firstUserOption = userFilterMonth.options[0];
                            userFilterMonth.value = firstUserOption.value;
                            departmentFilterMonth.value = 'all';
                            updateMonthScheduleVisibility(firstUserOption.value);
                            updateFormHiddenValues();
                            calendarFormMonth.submit();
                        });
                    }

                    // 月の切り替えボタン（前月・翌月・今月）のクリック時に隠し入力を更新
                    const dateChangeButtons = calendarFormMonth.querySelectorAll('button[onclick*="shiftDateMonth"]');
                    dateChangeButtons.forEach(btn => {
                        btn.addEventListener('click', function () {
                            updateFormHiddenValues();
                        });
                    });

                    // ページ読み込み時に現在のユーザーの予定を表示
                    const currentUserId = userFilterMonth ? userFilterMonth.value : null;
                    if (currentUserId) {
                        updateMonthScheduleVisibility(currentUserId);
                    }
                    
                    // 初期表示時も隠し入力を設定
                    updateFormHiddenValues();

                    // 日付入力が変わった場合（datepickerやスワイプで月移動）にも隠し入力を更新
                    const baseDateInput = document.querySelector('input[name="base_date_month"]');
                    if (baseDateInput) {
                        baseDateInput.addEventListener('change', updateFormHiddenValues);
                    }
                });
            </script>

            <script>
                // モバイル版：週間タブ用のユーザーフィルタ処理
                document.addEventListener("DOMContentLoaded", function () {
                    const userFilter = document.getElementById("user_filter");
                    const departmentFilter = document.getElementById("department_filter");
                    const calendarForm = document.getElementById("calendarForm");
                    
                    if (!userFilter || !calendarForm) return;

                    // 部署フィルタでユーザーを絞り込み
                    departmentFilter?.addEventListener("change", function () {
                        const selectedDept = this.value;
                        
                        Array.from(userFilter.options).forEach(option => {
                            const optionDept = option.getAttribute('data-department');
                            if (selectedDept === 'all' || optionDept === selectedDept) {
                                option.hidden = false;
                            } else {
                                option.hidden = true;
                            }
                        });

                        // 選択中のユーザーが非表示になった場合は最初のオプションを選択
                        if (userFilter.options[userFilter.selectedIndex]?.hidden) {
                            const firstVisible = Array.from(userFilter.options).find(opt => !opt.hidden);
                            if (firstVisible) {
                                userFilter.value = firstVisible.value;
                            }
                        }
                    });

                    // ユーザー選択変更時はフォーム送信
                    userFilter.addEventListener("change", function () {
                        const userInput = calendarForm.querySelector('input[name="user"]');
                        if (userInput) {
                            userInput.value = this.value;
                        }
                        calendarForm.submit();
                    });

                    // 部署選択変更時もフォーム送信
                    departmentFilter?.addEventListener("change", function () {
                        const deptInput = calendarForm.querySelector('input[name="department"]');
                        if (deptInput) {
                            deptInput.value = this.value;
                        }
                        calendarForm.submit();
                    });
                });
            </script>

            <script>
                function shiftDate(days) {
                    const baseDateInput = document.querySelector('input[name="base_date"]');
                    const currentTab = document.getElementById('current_tab').value;
                    const currentDate = new Date(baseDateInput.value);
                    
                    // days分移動（例: -7 → 前週, +7 → 翌週, 0 → 今週）
                    if (days === 0) {
                        // 今週の月曜日を基準日に
                        const today = new Date();
                        const dayOfWeek = today.getDay();
                        const diffToMonday = (dayOfWeek === 0 ? -6 : 1) - dayOfWeek; // 日曜なら-6
                        today.setDate(today.getDate() + diffToMonday);
                        baseDateInput.value = today.toISOString().split('T')[0];
                    } else {
                        currentDate.setDate(currentDate.getDate() + days);
                        baseDateInput.value = currentDate.toISOString().split('T')[0];
                    }

                    // 現在のタブも保持して再読み込み
                    const form = document.getElementById('calendarForm');
                    form.querySelector('#current_tab').value = currentTab;
                    form.submit();
                }
            </script>
            {{-- スマホ用スクロール --}}
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const calendarArea = document.getElementById('mobile_tab_weekly');
                    let touchStartX = 0;
                    let touchMoveX = 0;
                    let touchEndX = 0;
                    let touchStartY = 0;
                    let isScrolling = false;

                    // スワイプ開始
                    calendarArea.addEventListener('touchstart', function(e) {
                        touchStartX = e.touches[0].clientX;
                        touchStartY = e.touches[0].clientY;
                        isScrolling = false;
                    }, { passive: true });

                    // スワイプ中
                    calendarArea.addEventListener('touchmove', function(e) {
                        const diffX = Math.abs(e.touches[0].clientX - touchStartX);
                        const diffY = Math.abs(e.touches[0].clientY - touchStartY);

                        // 縦スクロールの方が大きいならスワイプ扱いしない
                        if (diffY > diffX) {
                            isScrolling = true;
                            return;
                        }
                        touchMoveX = e.touches[0].clientX;
                    }, { passive: true });

                    // スワイプ終了
                    calendarArea.addEventListener('touchend', function(e) {
                        if (isScrolling) return; // 縦スクロール中は無視

                        touchEndX = e.changedTouches[0].clientX;
                        handleSwipeGesture();
                    }, { passive: true });

                    function handleSwipeGesture() {
                        const diffX = touchEndX - touchStartX;
                        const threshold = 80; // スワイプ判定の閾値(px)

                        if (Math.abs(diffX) < threshold) return;

                        // 右スワイプ → 前週
                        if (diffX > 0) {
                            shiftDate(-7);
                        }
                        // 左スワイプ → 翌週
                        else {
                            shiftDate(7);
                        }
                    }
                });
                document.addEventListener('DOMContentLoaded', function() {
                    const calendarArea = document.getElementById('mobile_tab_monthly');
                    let touchStartX = 0;
                    let touchMoveX = 0;
                    let touchEndX = 0;
                    let touchStartY = 0;
                    let isScrolling = false;

                    // スワイプ開始
                    calendarArea.addEventListener('touchstart', function(e) {
                        touchStartX = e.touches[0].clientX;
                        touchStartY = e.touches[0].clientY;
                        isScrolling = false;
                    }, { passive: true });

                    // スワイプ中
                    calendarArea.addEventListener('touchmove', function(e) {
                        const diffX = Math.abs(e.touches[0].clientX - touchStartX);
                        const diffY = Math.abs(e.touches[0].clientY - touchStartY);

                        // 縦スクロールの方が大きいならスワイプ扱いしない
                        if (diffY > diffX) {
                            isScrolling = true;
                            return;
                        }
                        touchMoveX = e.touches[0].clientX;
                    }, { passive: true });

                    // スワイプ終了
                    calendarArea.addEventListener('touchend', function(e) {
                        if (isScrolling) return; // 縦スクロール中は無視

                        touchEndX = e.changedTouches[0].clientX;
                        handleSwipeGesture();
                    }, { passive: true });

                    function handleSwipeGesture() {
                        const diffX = touchEndX - touchStartX;
                        const threshold = 80; // スワイプ判定の閾値(px)

                        if (Math.abs(diffX) < threshold) return;

                        // 右スワイプ → 前月
                        if (diffX > 0) {
                            shiftDateMonth(-1);
                        }
                        // 左スワイプ → 翌月
                        else {
                            shiftDateMonth(1);
                        }
                    }
                });
            </script>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const toggleBtn = document.getElementById('toggleSearchBtn');
                    const searchAreaMonthly = document.getElementById('searchAreaMonthly');
                    const searchAreaWeekly = document.getElementById('searchAreaWeekly');

                    // --- 保存されている状態を復元 ---
                    const isOpen = localStorage.getItem('searchAreaOpen') === 'true';
                    if (isOpen) {
                        searchAreaMonthly.classList.add('show');
                        searchAreaWeekly.classList.add('show');
                    } else {
                        searchAreaMonthly.classList.remove('show');
                        searchAreaWeekly.classList.remove('show');
                    }

                    // --- ボタンを押したときの動作 ---
                    toggleBtn.addEventListener('click', function() {
                        const nowOpen = !searchAreaMonthly.classList.contains('show');

                        searchAreaMonthly.classList.toggle('show');
                        searchAreaWeekly.classList.toggle('show');

                        // 状態を保存
                        localStorage.setItem('searchAreaOpen', nowOpen);
                    });
                });
            </script>
            {{-- 週→月切り替え --}}
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const monthly = document.getElementById('mobile_tab_monthly');
                    const weekly = document.getElementById('mobile_tab_weekly');
                    const label = document.getElementById('switchLabel');
                    const icon = document.getElementById('switchIcon');
                    const currentTabInput = document.getElementById('current_tab'); // hidden input
                    const userFilterWeekly = document.getElementById('user_filter');
                    const userFilterMonthly = document.getElementById('user_filter_month');
                    const deptFilterWeekly = document.getElementById('department_filter');
                    const deptFilterMonthly = document.getElementById('department_filter_month');

                    // ✅ ページ読み込み時に保存されたタブを復元
                    const savedTab = localStorage.getItem('current_tab') || 'mobile_tab_monthly';
                    if (savedTab === 'mobile_tab_monthly') {
                        monthly.style.display = 'block';
                        weekly.style.display = 'none';
                        label.textContent = '週間';
                        icon.className = 'bi bi-calendar2-week';
                    } else {
                        monthly.style.display = 'none';
                        weekly.style.display = 'block';
                        label.textContent = '月間';
                        icon.className = 'bi bi-calendar3';
                    }
                    currentTabInput.value = savedTab;

                    document.getElementById('switchTabBtn').addEventListener('click', function() {
                        if (monthly.style.display === 'none') {
                            // 現在「週 → 月」に切り替える
                            // 週間で選択中のユーザーを月間にも反映
                            if (userFilterWeekly && userFilterMonthly) {
                                userFilterMonthly.value = userFilterWeekly.value;
                            }
                            if (deptFilterWeekly && deptFilterMonthly) {
                                deptFilterMonthly.value = deptFilterWeekly.value;
                            }
                            monthly.style.display = 'block';
                            weekly.style.display = 'none';
                            label.textContent = '週間';
                            icon.className = 'bi bi-calendar2-week';
                            currentTabInput.value = 'mobile_tab_monthly';
                            localStorage.setItem('current_tab', 'mobile_tab_monthly');
                        } else {
                            // 現在「月 → 週」に切り替える
                            // 月間で選択中のユーザーを週間にも反映
                            if (userFilterMonthly && userFilterWeekly) {
                                userFilterWeekly.value = userFilterMonthly.value;
                            }
                            if (deptFilterMonthly && deptFilterWeekly) {
                                deptFilterWeekly.value = deptFilterMonthly.value;
                            }
                            monthly.style.display = 'none';
                            weekly.style.display = 'block';
                            label.textContent = '月間';
                            icon.className = 'bi bi-calendar3';
                            currentTabInput.value = 'mobile_tab_weekly';
                            localStorage.setItem('current_tab', 'mobile_tab_weekly');
                        }
                    });
                });
            </script>


        </div>




        @include('components.footer')
    </body>
</html>