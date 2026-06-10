@php
    use \Carbon\Carbon;
    use App\Models\SystemSetting;
@endphp

        <!-- 個人管理表 -->
        <div class="retention_pane tab-pane fade {{ $activeTab == 'person' ? 'show active' : '' }}" id="person" role="tabpanel" aria-labelledby="person-tab">
            <div class="overflow-auto  overflow-xxl-visible text-nowrap">
                <div class="manage_scroll">
                    <div class="card-body">
                        <!-- 勤務先、部署、ユーザー選択フォーム -->
                        <div>
                            <div class="row text-start">

                                @if($login_user->user_type == 0)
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

                                    <!-- ユーザー -->
                                    <!-- <div class="col-md-2">
                                        <select class="form-select form-select-sm border-primary" name="user_id">
                                            <option value="">ユーザーを選択</option>
                                            @foreach ($users as $user)
                                                <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                                                    {{ $user->full_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div> -->
                                    <!-- 検索・クリアボタン -->
                                    <!-- <div class="col-md-1">
                                        <button type="submit" class="btn btn-primary btn-sm fw-bold w-100">
                                            <i class="bi bi-search pe-1"></i>検索
                                        </button>
                                    </div>
                                    <div class="col-md-1">
                                        <a href="{{ route('labor.leave') }}?active_tab=person" class="btn btn-secondary btn-sm fw-bold w-100">クリア</a>
                                    </div> -->

                                    <form method="GET" action="{{ route('labor.leave') }}">
                                        <input type="hidden" name="active_tab" value="person">
                                        <div class="row text-end mb-2 px-3">
                                            <div class="col-2">
                                                <select class="form-select form-select-sm" name="department_id" onchange="this.form.submit()">
                                                    <option value="">部署を選択</option>
                                                    @foreach ($departments as $department)
                                                        <option value="{{ $department->id }}" {{ request('department_id') == $department->id ? 'selected' : '' }}>
                                                            {{ $department->department }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-2">
                                                <select class="form-select form-select-sm" name="user_id" onchange="this.form.submit()">
                                                    <option value="">ユーザーを選択</option>
                                                    @foreach ($users as $user)
                                                        <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                                                            {{ $user->full_name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                    </form>
                                @endif
                            </div>
                        </div>

                        <div class="ol-md-12 col-lg-8 d-flex justify-content-between align-items-center mb-2">
                            <div class="d-flex align-items-center mb-2">
                                <div class="fs-5 fw-bold me-3">{{ $selectedUser->full_name }}</div>
                                <div class="fs-6 me-3">{{ $selectedUser->department -> department?? '未設定'}}</div>
                                <div class="fs-6">入社日：{{Carbon::parse($selectedUser->joining_date)->format('Y/m/d ')  }}</div>
                            </div>
                            <div>
                                @php
                                    $leaveInfoEditEnabled = $leaveInfoEditEnabled ?? SystemSetting::leaveInfoEditEnabled();
                                    $canEditLeaveInfo = $leaveInfoEditEnabled && $login_user->user_type == 0 && $login_user->auth_labor == 1;
                                @endphp
                                @if($canEditLeaveInfo)
                                    <div id="leaveInfoEditControls" class="leave-info-edit-controls d-none">
                                        <button type="button" id="leaveInfoClearButton" class="btn btn-secondary btn-sm">クリア</button>
                                        <button type="button" id="leaveInfoSaveButton" class="btn btn-primary btn-sm px-3">登録</button>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="d-flex">
                            <div class="col-md-12 col-lg-8 p-0 overflow-y-scroll pe-2" style="height: 600px;">
                                <div class="table-responsive">
                                    <table
                                        id="leavePersonManagementTable"
                                        class="table table-bordered mb-0"
                                        data-update-url="{{ route('labor.leave.info.update') }}"
                                    >
                                        <thead class="table-light sticky-top text-center">
                                            <tr>
                                                <th>基準日</th>
                                                @foreach ($years as $year)
                                                @php

                                                    $hireDate = App\Models\User::where('id', $selectedUserId)->value('joining_date');
                                                    $hireDate = Carbon::parse($hireDate);

                                                    // 入社6ヶ月後の日付
                                                    $sixMonthsLater = $hireDate->copy()->addMonths(6);

                                                    // 該当する leave_infos を取得
                                                    $leaveInfo = App\Models\LeaveInfo::where('user_id', $selectedUserId)
                                                        ->whereYear('base_date', $year)
                                                        ->first();
                                                    $hasLeaveInfo = (bool) $leaveInfo;

                                                    if ($leaveInfo && Carbon::parse($leaveInfo->base_date)->year <= 2024) {
                                                        // 追加条件：入社日が2019-11-04より前
                                                        if ($hireDate->lt(Carbon::parse('2019-11-04'))) {
                                                            $displayDate = Carbon::create($year, 9, 1)->format('Y/m/d');
                                                        } else {
                                                            // 通常通り、入社6ヶ月後の年月日を使用
                                                            $displayDate = Carbon::create($year, $sixMonthsLater->month, $sixMonthsLater->day)->format('Y/m/d');
                                                        }
                                                    } else {
                                                        // 通常の処理
                                                        $baseDate = $hireDate->copy()->addMonths(6);

                                                        if ($hireDate->lt(Carbon::parse('2019-11-04'))) {
                                                            $baseDate = Carbon::create(null, 8, 16); // 必要に応じて年を合わせる
                                                        } else {
                                                            if ($baseDate->day < 16) {
                                                                $baseDate = $baseDate->copy()->subMonth()->day(16);
                                                            } else {
                                                                $baseDate = $baseDate->copy()->day(16);
                                                            }
                                                        }
                                                        $displayDate = Carbon::create($year, $baseDate->month, $baseDate->day)->format('Y/m/d');
                                                    }
                                                    if ($leaveInfo && $leaveInfo->base_date) {
                                                        $displayDate = Carbon::parse($leaveInfo->base_date)->format('Y/m/d');
                                                    }
                                                    $baseDateValue = Carbon::parse(str_replace('/', '-', $displayDate))->format('Y-m-d');
                                                @endphp
                                                    <th
                                                        class="{{ $canEditLeaveInfo ? 'leave-info-editable' : '' }} {{ $hasLeaveInfo ? 'leave-info-db-cell' : '' }}"
                                                        data-field="base_date"
                                                        data-year="{{ $year }}"
                                                        data-user-id="{{ $selectedUserId }}"
                                                        data-base-date="{{ $baseDateValue }}"
                                                        data-value="{{ $baseDateValue }}"
                                                    >{{ $displayDate }}</th>
                                                @endforeach

                                            </tr>
                                            <tr>
                                                <th>付与日数</th>
                                                @foreach ($years as $year)
                                                    <th
                                                        class="{{ $canEditLeaveInfo ? 'leave-info-editable' : '' }} {{ ($data[$year]['has_leave_info'] ?? false) ? 'leave-info-db-cell' : '' }}"
                                                        data-field="added_leaves"
                                                        data-year="{{ $year }}"
                                                        data-user-id="{{ $selectedUserId }}"
                                                        data-base-date="{{ $data[$year]['base_date'] ?? '' }}"
                                                        data-value="{{ $data[$year]['added_leaves'] }}"
                                                    >{{ $data[$year]['added_leaves'] }}</th>
                                                @endforeach
                                            </tr>
                                            <tr>
                                                <th>前年度繰越</th>
                                                @foreach ($years as $year)
                                                    <th
                                                        class="{{ $canEditLeaveInfo ? 'leave-info-editable' : '' }} {{ ($data[$year]['has_leave_info'] ?? false) ? 'leave-info-db-cell' : '' }}"
                                                        data-field="carried_leaves"
                                                        data-year="{{ $year }}"
                                                        data-user-id="{{ $selectedUserId }}"
                                                        data-base-date="{{ $data[$year]['base_date'] ?? '' }}"
                                                        data-value="{{ $data[$year]['carried_leaves'] }}"
                                                    >{{ $data[$year]['carried_leaves'] }}</th>
                                                @endforeach
                                            </tr>
                                            <tr>
                                                <th>合計</th>
                                                @foreach ($years as $year)
                                                    <th
                                                        class="{{ $canEditLeaveInfo ? 'leave-info-editable' : '' }} {{ ($data[$year]['has_leave_info'] ?? false) ? 'leave-info-db-cell' : '' }}"
                                                        data-field="total_leaves"
                                                        data-year="{{ $year }}"
                                                        data-user-id="{{ $selectedUserId }}"
                                                        data-base-date="{{ $data[$year]['base_date'] ?? '' }}"
                                                        data-value="{{ $data[$year]['total_leaves'] }}"
                                                    >{{ $data[$year]['total_leaves'] }}</th>
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody class="table-group-divider">
                                            @php
                                                $maxRows = 40; // 最大行数
                                                $leaveClasses = [
                                                    'A' => 'table-success',
                                                    'B' => 'table-secondary',
                                                    'C' => 'table-info',
                                                    'D' => 'table-warning',
                                                    'E' => 'table-danger',
                                                ];
                                            @endphp

                                            @for ($row = 1; $row <= $maxRows; $row++) <!-- 最大行数を指定 -->
                                                <tr class="{{ ($row == 6) ? 'border-bottom border-primary border-2' : '' }}"></tr>
                                                    <td>{{ $row }}</td>
                                                    @foreach ($years as $year)
                                                        @php
                                                            $displayDate = $data[$year]['leave_dates'][$row - 1] ?? '-';
                                                            $effectiveLeaveConsumptionOrder = $data[$year]['leave_consumption_order'] ?? ($leaveConsumptionOrder ?? SystemSetting::leaveConsumptionOrder());
                                                            $isCarriedFirst = $effectiveLeaveConsumptionOrder === SystemSetting::ORDER_CARRIED_FIRST;
                                                            $isBeforeLineCutoff = !empty($data[$year]['base_date'])
                                                                && Carbon::parse($data[$year]['base_date'])->startOfDay()->lte(Carbon::parse('2026-04-16')->startOfDay());
                                                            $showAddedLine = ($isBeforeLineCutoff || !$isCarriedFirst)
                                                                && $data[$year]['carried_leaves'] != 0
                                                                && $row == $data[$year]['added_leaves'];
                                                            $showCarriedLine = ($isBeforeLineCutoff || $isCarriedFirst)
                                                                && $data[$year]['carried_leaves'] != 0
                                                                && $row == $data[$year]['carried_leaves'];

                                                            // 時間有給のグループ名（A, B, C, ...）を取得
                                                            $leaveClass = '';
                                                            if (preg_match('/時間有給 (\w)/', $displayDate, $matches)) {
                                                                $group = $matches[1]; // A, B, C, D, E などを取得
                                                                $leaveClass = $leaveClasses[$group] ?? ''; // クラス名を取得
                                                            }
                                                        @endphp
                                                        <td
                                                            class="
                                                            {{ $leaveClass }}
                                                            {{ $row == $data[$year]['total_leaves']        ? ' border_bottom_2 ' : '' }}
                                                            {{ $showAddedLine ? ' border_bottom_1' : '' }}
                                                            {{ $showCarriedLine ? ' border_bottom_carried' : '' }}
                                                            text-center
                                                        "
                                                        >
                                                        {{ $displayDate }}</td>
                                                    @endforeach
                                            @endfor

                                            <tr>
                                                <td>消化数</td>
                                                @foreach ($years as $year)
                                                    @php
                                                        $usedLeaves = count($data[$year]['leave_dates'] ?? []);
                                                    @endphp
                                                    <td>{{ $usedLeaves }}</td>
                                                @endforeach
                                            </tr>

                                            <tr>
                                                <td>残日数</td>
                                                @foreach ($years as $year)
                                                    @php
                                                        $remainingLeaves = $data[$year]['total_leaves'] - count($data[$year]['leave_dates'] ?? []);
                                                    @endphp
                                                    <td>{{ $remainingLeaves }}</td>
                                                @endforeach
                                            </tr>
                                            <tr>
                                                <td>消化率</td>
                                                @foreach ($years as $year)
                                                    @php
                                                        $totalLeaves = $data[$year]['total_leaves'] ?? 0;
                                                        $usedLeaves = count($data[$year]['leave_dates'] ?? []);
                                                        $utilizationRate = $totalLeaves > 0 ? round(($usedLeaves / $totalLeaves) * 100, 2) : 0;
                                                    @endphp
                                                    <td>{{ $utilizationRate }}%</td>
                                                @endforeach
                                            </tr>
                                            <tr>
                                                <td>勤続年数</td>
                                                @foreach ($years as $year)
                                                    @php
                                                        $seniorityYears = max(0, floor((strtotime("$year-10-01") - strtotime($selectedUser->joining_date)) / (365 * 24 * 60 * 60) * 2) / 2);
                                                    @endphp
                                                    <td>{{ $seniorityYears }} 年</td>
                                                @endforeach
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- 一日有給以外 -->
                            <div class="col-md-12 col-lg-4 p-1 overflow-y-scroll ps-2" style="height: 600px;">
                                <div class="card card-body border">
                                    <!-- <div> -->
                                    <form method="GET" action="{{ route('labor.leave') }}">
                                        <input type="hidden" name="active_tab" value="{{ request('active_tab', 'person') }}">
                                        <input type="hidden" name="workplace_id" value="{{ $selectedWorkplaceId }}">
                                        <input type="hidden" name="department_id" value="{{ $selectedDepartmentId }}">
                                        <input type="hidden" name="user_id" value="{{ $selectedUserId }}">
                                        <select class="w-100 text-center form-select" name="year" onchange="this.form.submit()">
                                            @foreach ($availableYears as $year)
                                                <option value="{{ $year }}" {{ $year == $availableselectedYear ? 'selected' : '' }}>
                                                    {{ $year }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </form>
                                    <!-- </div> -->
                                    <ul class="nav nav-tabs" id="paidTime" role="tablist" >
                                        <li class="nav-item" role="presentation">
                                            <a class="nav-link active" id="paid-tab" data-bs-toggle="tab" data-bs-target="#paid" type="button" role="tab" aria-controls="paid" aria-selected="true">有給休暇</a>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <a class="nav-link" id="unpaid-tab" data-bs-toggle="tab" data-bs-target="#unpaid" type="button" role="tab" aria-controls="unpaid" aria-selected="false">無給休暇</a>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <a class="nav-link" id="others-tab" data-bs-toggle="tab" data-bs-target="#others" type="button" role="tab" aria-controls="others" aria-selected="false">その他</a>
                                        </li>
                                    </ul>
                                    <div class="tab-content" id="paidTimeContent" >
                                        <!-- 時間有給休暇 -->
                                        <div class="tab-pane fade show active" id="paid" role="tabpanel" aria-labelledby="paid-tab">
                                            <div class="table-responsive">
                                                <table class="table">
                                                    <thead>
                                                        <tr>
                                                            <th class="text-center">時間</th> <!-- 時間の列 -->
                                                            <th class="text-center">グループ</th>
                                                            <th class="text-center">取得日</th>
                                                            <th class="text-center">開始時間</th>
                                                            <th class="text-center">終了時間</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @php
                                                            $workingMinutesPerDay = 480;

                                                            if (!empty($selectedUser->working_hour)) {
                                                                $parts = explode(':', $selectedUser->working_hour);
                                                                $hours = (int)($parts[0] ?? 0);
                                                                $minutes = (int)($parts[1] ?? 0);
                                                                $workingMinutesPerDay = max(1, $hours * 60 + $minutes);
                                                            }

                                                            $colorChangeEveryRows = $workingMinutesPerDay / 60;
                                                            $groupCounter = 0;
                                                            $alphabet = 'A';
                                                            $colorClasses = [
                                                                'A' => 'table-success',
                                                                'B' => 'table-secondary',
                                                                'C' => 'table-info',
                                                                'D' => 'table-warning',
                                                                'E' => 'table-danger',
                                                            ];
                                                            $rowCounter = 1;

                                                            $rowsToRender = [];

                                                            foreach ($paidLeaves as $leave) {
                                                                $startTime = Carbon::parse($leave->leave_start_at);
                                                                $endTime = Carbon::parse($leave->leave_end_at);
                                                                $minutesTaken = $startTime->diffInMinutes($endTime);
                                                                $date = $startTime->format('Y/m/d');

                                                                if ($minutesTaken > 0) {
                                                                    for ($i = 0; $i < ceil($minutesTaken / 60); $i++) {
                                                                        $currentStartTime = $startTime->copy()->addHours($i);
                                                                        $currentEndTime = $currentStartTime->copy()->addHour();

                                                                        // 休憩時間（12:00〜13:00）の除外
                                                                        if ($currentStartTime->format('H:i') < '13:00' && $currentEndTime->format('H:i') > '12:00') {
                                                                            continue;
                                                                        }

                                                                        $rowsToRender[] = [
                                                                            'rowCounter' => $rowCounter++,
                                                                            'group' => $alphabet,
                                                                            'date' => $date,
                                                                            'start' => ($i == 0) ? $startTime->format('H:i') : '',
                                                                            'end' => ($i == ceil($minutesTaken / 60) - 1) ? $endTime->format('H:i') : '',
                                                                        ];

                                                                        $groupCounter++;
                                                                        if ($colorChangeEveryRows > 0 && $groupCounter % $colorChangeEveryRows === 0) {
                                                                            $alphabet++;
                                                                        }
                                                                    }
                                                                }
                                                            }
                                                            // グループごとにまとめて最大8行になるように調整
                                                            $groupedRows = collect($rowsToRender)->groupBy('group');
                                                        @endphp

                                                        @forelse ($groupedRows as $group => $rows)
                                                            @php
                                                                $class = $colorClasses[$group] ?? '';
                                                                $rowCount = count($rows);
                                                                $maxRows = 8; // デフォルト
                                                                if (!empty($selectedUser->working_hour)) {
                                                                    $parts = explode(':', $selectedUser->working_hour);
                                                                    $hours = (int)($parts[0] ?? 0);
                                                                    $minutes = (int)($parts[1] ?? 0);

                                                                    $totalMinutes = $hours * 60 + $minutes;

                                                                    // 1時間ごとの行に変換（端数があれば切り上げ）
                                                                    $maxRows = (int) ceil($totalMinutes / 60);
                                                                }
                                                            @endphp

                                                            {{-- 実データ行 --}}
                                                            @foreach ($rows as $row)
                                                                <tr class="{{ $class }}">
                                                                    <td class="text-center">{{ $row['rowCounter'] }}</td>
                                                                    <td class="text-center">{{ $row['group'] }}</td>
                                                                    <td class="text-center">{{ $row['date'] }}</td>
                                                                    <td class="text-center">{{ $row['start'] }}</td>
                                                                    <td class="text-center">{{ $row['end'] }}</td>
                                                                </tr>
                                                            @endforeach

                                                            {{-- 空白補完行 --}}
                                                            @for ($i = $rowCount; $i < $maxRows; $i++)
                                                                <tr class="{{ $class }}">
                                                                    <td class="text-center">{{ $rowCounter }}</td>
                                                                    <td class="text-center">{{ $group }}</td>
                                                                    <td class="text-center">-</td>
                                                                    <td class="text-center">-</td>
                                                                    <td class="text-center">-</td>
                                                                </tr>
                                                                @php $rowCounter++; @endphp
                                                            @endfor
                                                        @empty
                                                            <tr>
                                                                <td colspan="5" class="text-center">データがありません</td>
                                                            </tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>

                                        <!-- 無給休暇 -->
                                        <div class="tab-pane fade" id="unpaid" role="tabpanel" aria-labelledby="unpaid-tab">
                                            <div class="table-responsive">
                                                <table class="table">
                                                    <thead>
                                                        <tr>
                                                            <th class="text-center">休暇タイプ</th>
                                                            <th class="text-center">取得日</th>
                                                            <th class="text-center">開始時間</th>
                                                            <th class="text-center">終了時間</th>
                                                            <th class="text-center" style="width : 100px;">備考</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                    @forelse ($unpaidLeaves as $leave)
                                                        @php
                                                            $start = Carbon::parse($leave->leave_start_at);
                                                            $end = Carbon::parse($leave->leave_end_at);
                                                            $days = [];

                                                            // 日ごとの分割処理
                                                            for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
                                                                $isFirst = $date->isSameDay($start);
                                                                $isLast = $date->isSameDay($end);

                                                                $from = $isFirst ? $start->format('H:i') : '00:00';
                                                                $to = $isLast ? $end->format('H:i') : '23:59';

                                                                $days[] = [
                                                                    'date' => $date->format('Y/m/d'),
                                                                    'from' => $leave->leave_type->is_day ? '10:00' : $from,
                                                                    'to'   => $leave->leave_type->is_day ? '16:00' : $to,
                                                                ];
                                                            }
                                                        @endphp

                                                        @foreach ($days as $day)
                                                            <tr>
                                                                <td class="text-center align-middle">{{ $leave->leave_type->type }}</td>
                                                                <td class="text-center align-middle">{{ $day['date'] }}</td>
                                                                <td class="text-center align-middle">{{ $day['from'] }}</td>
                                                                <td class="text-center align-middle">{{ $day['to'] }}</td>
                                                                <td class="text-center align-middle">{{ $leave->note }}</td>
                                                            </tr>
                                                        @endforeach
                                                    @empty
                                                        <tr>
                                                            <td class="text-center" colspan="5">データがありません</td>
                                                        </tr>
                                                    @endforelse
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                        <!-- その他休暇 -->
                                        <div class="tab-pane fade" id="others" role="tabpanel" aria-labelledby="others-tab">
                                            <div class="table-responsive">
                                                <table class="table">
                                                    <thead>
                                                        <tr>
                                                            <th class="text-center">休暇タイプ</th>
                                                            <th class="text-center">取得日</th>
                                                            <th class="text-center">開始時間</th>
                                                            <th class="text-center">終了時間</th>
                                                            <th class="text-center" style="width : 100px;">備考</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                    @forelse ($othersLeaves as $leave)
                                                        @php
                                                            $start = Carbon::parse($leave->leave_start_at);
                                                            $end = Carbon::parse($leave->leave_end_at);
                                                            $days = [];

                                                            // 日ごとの分割処理
                                                            for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
                                                                $isFirst = $date->isSameDay($start);
                                                                $isLast = $date->isSameDay($end);

                                                                $from = $isFirst ? $start->format('H:i') : '00:00';
                                                                $to = $isLast ? $end->format('H:i') : '23:59';

                                                                $days[] = [
                                                                    'date' => $date->format('Y/m/d'),
                                                                    'from' => $leave->leave_type->is_day ? '9:00' : $from,
                                                                    'to'   => $leave->leave_type->is_day ? '18:00' : $to,
                                                                ];
                                                            }
                                                        @endphp

                                                        @foreach ($days as $day)
                                                            <tr>
                                                                <td class="text-center align-middle">{{ $leave->leave_type->type }}</td>
                                                                <td class="text-center align-middle">{{ $day['date'] }}</td>
                                                                <td class="text-center align-middle">{{ $day['from'] }}</td>
                                                                <td class="text-center align-middle">{{ $day['to'] }}</td>
                                                                <td class="text-center align-middle">{{ $leave->note }}</td>
                                                            </tr>
                                                        @endforeach
                                                    @empty
                                                        <tr>
                                                            <td class="text-center" colspan="5">データがありません</td>
                                                        </tr>
                                                    @endforelse
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

<style>
    .leave-info-db-cell {
        background-color: #fdefef !important;
    }

    .border_bottom_1.border_bottom_carried {
        border-bottom: 5px solid var(--bs-info) !important;
        box-shadow: inset 0 -5px 0 0 #9acd32;
    }

    .border_bottom_1.border_bottom_carried::after {
        border-bottom-color: transparent;
    }
</style>

@if($canEditLeaveInfo)
<style>
    .leave-info-editable {
        cursor: pointer;
    }

    .leave-info-editable.leave-info-saving {
        opacity: .65;
    }

    .leave-info-input {
        min-width: 92px;
        height: 30px;
        padding: 2px 6px;
        text-align: center;
    }

    .leave-info-edit-controls {
        display: flex;
        justify-content: flex-end;
        gap: 8px;
        margin-bottom: 6px;
        min-height: 31px;
    }

    .leave-info-edit-controls.d-none {
        display: none !important;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const table = document.getElementById('leavePersonManagementTable');
    if (!table) {
        return;
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const updateUrl = table.dataset.updateUrl;
    const controls = document.getElementById('leaveInfoEditControls');
    const saveButton = document.getElementById('leaveInfoSaveButton');
    const clearButton = document.getElementById('leaveInfoClearButton');
    let activeEdit = null;

    function getCell(year, field) {
        return table.querySelector(`.leave-info-editable[data-year="${year}"][data-field="${field}"]`);
    }

    function getCellValue(year, field) {
        const cell = getCell(year, field);
        return cell?.dataset.value || cell?.textContent.trim() || '';
    }

    function clearActiveEdit(restoreOriginal) {
        if (!activeEdit) {
            return;
        }

        if (restoreOriginal) {
            activeEdit.cell.textContent = activeEdit.originalDisplay;
        }

        controls?.classList.add('d-none');
        if (saveButton) {
            saveButton.disabled = false;
        }
        if (clearButton) {
            clearButton.disabled = false;
        }
        activeEdit = null;
    }

    function updateYearCells(year, data) {
        ['base_date', 'added_leaves', 'carried_leaves', 'total_leaves'].forEach(function (field) {
            const cell = getCell(year, field);
            if (!cell) {
                return;
            }

            const value = field === 'base_date' ? data.base_date : data[field];
            const display = field === 'base_date' ? data.base_date_display : value;

            cell.dataset.value = value;
            cell.dataset.baseDate = data.base_date;
            cell.textContent = display;
        });
    }

    function reloadPersonTab(userId) {
        const url = new URL(window.location.href);
        url.searchParams.set('active_tab', 'person');

        if (userId) {
            url.searchParams.set('user_id', userId);
        }

        const nextUrl = url.toString();
        if (nextUrl === window.location.href) {
            window.location.reload();
            return;
        }

        window.location.href = nextUrl;
    }

    async function saveActiveEdit() {
        if (!activeEdit) {
            return;
        }

        const { cell, input, field, year } = activeEdit;
        const value = input.value.trim();

        if (!value) {
            input.focus();
            return;
        }

        cell.classList.add('leave-info-saving');
        input.disabled = true;
        if (saveButton) {
            saveButton.disabled = true;
        }
        if (clearButton) {
            clearButton.disabled = true;
        }

        const payload = {
            user_id: cell.dataset.userId,
            base_date: cell.dataset.baseDate,
            field,
            value,
            added_leaves: field === 'added_leaves' ? value : getCellValue(year, 'added_leaves'),
            carried_leaves: field === 'carried_leaves' ? value : getCellValue(year, 'carried_leaves'),
            total_leaves: field === 'total_leaves' ? value : getCellValue(year, 'total_leaves'),
        };

        try {
            const response = await fetch(updateUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || '登録できませんでした。');
            }

            clearActiveEdit(false);
            updateYearCells(year, result);
            reloadPersonTab(payload.user_id);
        } catch (error) {
            alert(error.message || '登録できませんでした。');
            clearActiveEdit(true);
        } finally {
            cell.classList.remove('leave-info-saving');
        }
    }

    function startEdit(cell) {
        if (activeEdit?.cell === cell) {
            return;
        }

        clearActiveEdit(true);

        const field = cell.dataset.field;
        const year = cell.dataset.year;
        const originalDisplay = cell.textContent.trim();
        const originalValue = cell.dataset.value || originalDisplay;
        const input = document.createElement('input');

        input.type = field === 'base_date' ? 'date' : 'number';
        input.className = 'form-control form-control-sm leave-info-input';
        input.value = field === 'base_date' ? originalValue : String(originalValue).replace(/[^\d-]/g, '');

        if (field !== 'base_date') {
            input.min = '0';
            input.max = '127';
            input.step = '1';
        }


        cell.textContent = '';
        cell.appendChild(input);
        controls?.classList.remove('d-none');
        if (saveButton) {
            saveButton.disabled = false;
        }
        if (clearButton) {
            clearButton.disabled = false;
        }

        activeEdit = { cell, input, field, year, originalDisplay, originalValue };
        input.focus();
        input.select();

        input.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                saveActiveEdit();
            }

            if (event.key === 'Escape') {
                event.preventDefault();
                clearActiveEdit(true);
            }
        });
    }

    table.addEventListener('dblclick', function (event) {
        const cell = event.target.closest('.leave-info-editable');
        if (!cell || !table.contains(cell)) {
            return;
        }

        startEdit(cell);
    });

    saveButton?.addEventListener('click', saveActiveEdit);
    clearButton?.addEventListener('click', function () {
        clearActiveEdit(true);
    });
});
</script>
@endif
