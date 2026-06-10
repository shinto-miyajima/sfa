@php
    use \Carbon\Carbon;
@endphp

        <!-- 休暇情報 -->
        <div class="retention_pane tab-pane fade {{ $activeTab == 'leave' ? 'show active' : '' }}" id="leave" role="tabpanel" aria-labelledby="leave-tab">
            <div class="card-body">
                <div class=" overflow-xxl-visible text-nowrap">
                    <!-- 勤務先、部署、ユーザー選択フォーム -->
                    @if($login_user->user_type == 0 || $login_user->auth_labor == 1)
                        <form id="autoSubmitForm" method="GET" action="{{ route('labor.leave') }}">
                            <!-- アクティブタブの保持 -->
                            <input type="hidden" name="active_tab" value="{{ request('active_tab', 'leave')}}">

                            <div class="row g-2 align-items-end p-3 ">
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
                                    <select class="form-select form-select-sm " name="department_id" onchange="this.form.submit()">
                                        <option value="">部署を選択</option>
                                        @foreach ($departments as $department)
                                            <option value="{{ $department->id }}" {{ request('department_id') == $department->id ? 'selected' : '' }}>
                                                {{ $department->department }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                @php

                                    $today = now();
                                    $currentYear = $today->year;

                                    // 現在年の基準日（4月16日）


                                    // デフォルト基準年を設定
                                    $defaultYear = ($today->between(
                                        Carbon::create($currentYear, 4, 16),
                                        Carbon::create($currentYear + 1, 4, 15)
                                    )) ? $currentYear : $currentYear - 1;

                                    // → 追加処理: 基準日が未来の場合は defaultYear を1つ戻す
                                    if ($baseDate->gt($today)) {
                                        $defaultYear -= 1;
                                    }

                                    $startYear = $defaultYear - 5;
                                    $endYear = $defaultYear + 5;
                                    $selectedYear = request('year', $defaultYear);
                                @endphp

                                <!-- ユーザー -->
                                <div  class="col-6 col-md-3 col-lg-2">
                                    <select class="form-select form-select-sm" name="user_id">
                                        <option value="" {{ request('sales_staff') == '' ? 'selected' : '' }}>ユーザーを選択</option>
                                        @foreach ($users as $user)
                                            <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                                                {{ $user->full_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- 年選択 -->
                                <div class=" col-md-3 col-lg-2">
                                    <select name="year" class="form-select form-select-sm">
                                    @php
                                        $defaultYear = $baseDate->year;

                                            $startYear = $defaultYear - 5; // 5年前から選択可能
                                            $endYear = $defaultYear + 5;   // 5年後まで選択可能
                                            $selectedYear = request('year', $defaultYear);
                                        @endphp


                                        @for ($year = $startYear; $year <= $endYear; $year++)
                                            <option value="{{ $year }}" {{ $selectedYear == $year ? 'selected' : '' }}>
                                                {{ $year  }}年
                                            </option>
                                        @endfor
                                    </select>
                                    <script>
                                        document.addEventListener('DOMContentLoaded', function () {
                                            const urlParams = new URLSearchParams(window.location.search);
                                            const hasYearParam = urlParams.has('year');
                                            const isLeaveTabActive = document.querySelector('#leave-tab')?.classList.contains('active');
                                            const clearParam = urlParams.has('clear');

                                            // 初回表示時で、タブがすでに「休暇情報」かつ year パラメータが無ければ送信
                                            if (isLeaveTabActive && !hasYearParam && !clearParam) {
                                                document.getElementById('autoSubmitForm').submit();
                                            }

                                            // タブが切り替えられた時の動作
                                            const leaveTab = document.getElementById('leave-tab');
                                            leaveTab?.addEventListener('shown.bs.tab', function (event) {
                                                // タブが開かれた時に、year が無ければ送信
                                                if (!urlParams.has('year') && !urlParams.has('clear')) {
                                                    document.getElementById('autoSubmitForm').submit();
                                                }
                                            });
                                        });
                                    </script>
                                </div>


                                <!-- 検索・クリアボタン -->

                                <div class="col-md-3 col-lg-2 ms-auto d-flex justify-content-end gap-2">
                                    <!-- 検索ボタン -->
                                    <div class="w-50">
                                        <button type="submit" class="btn btn-primary btn-sm fw-bold w-100">
                                            <i class="bi bi-search"></i>
                                            <span class="d-none d-md-inline ps-1">検索</span>
                                        </button>
                                    </div>

                                    <!-- クリアボタン -->
                                    <div class="w-50">
                                        <a href="{{ route('labor.leave') }}?active_tab=leave" class="btn btn-secondary btn-sm fw-bold w-100">
                                            <i class="bi bi-x-circle"></i>
                                            <span class="d-none d-md-inline ps-1">クリア</span>
                                        </a>
                                    </div>
                                </div>


                            </div>
                        </form>
                    @elseif($login_user->user_type == 1)
                        <form  id="autoSubmitForm" method="GET" action="{{ route('labor.leave') }}">
                            <!-- アクティブタブの保持 -->
                            <input type="hidden" name="active_tab" value="{{ request('active_tab', 'leave')}}">
                            <div class="row text-end mb-2 px-3  justify-content-end">
                                <!-- 年選択 -->
                                <div class="col-2">
                                    <select name="year" class="form-select form-select-sm" onchange="this.form.submit()">
                                    @php
                                        $today = now();
                                        $currentYear = $today->year;

                                        $defaultYear = $baseDate->year;

                                        if ($baseDate->gt($today)) {
                                            $defaultYear -= 1;
                                        }

                                        $startYear = $defaultYear - 5;
                                        $endYear = $defaultYear + 5;
                                        $selectedYear = request('year', $defaultYear);
                                    @endphp

                                        @for ($year = $startYear; $year <= $endYear; $year++)
                                            <option value="{{ $year }}" {{ $selectedYear == $year ? 'selected' : '' }}>
                                                {{ $year  }}年
                                            </option>
                                        @endfor
                                    </select>
                                    <script>
                                        document.addEventListener('DOMContentLoaded', function () {
                                            const urlParams = new URLSearchParams(window.location.search);
                                            const hasYearParam = urlParams.has('year');
                                            const clearParam = urlParams.has('clear');

                                            const leaveTabPane = document.getElementById('leave');

                                            // タブが表示されている状態を確認（"show" クラスを見る）
                                            const isLeaveTabActive = leaveTabPane?.classList.contains('show');

                                            if (isLeaveTabActive && !hasYearParam && !clearParam) {
                                                document.getElementById('autoSubmitForm').submit();
                                            }

                                            const leaveTab = document.getElementById('leave-tab');
                                            leaveTab?.addEventListener('shown.bs.tab', function () {
                                                if (!urlParams.has('year') && !urlParams.has('clear')) {
                                                    document.getElementById('autoSubmitForm').submit();
                                                }
                                            });
                                        });

                                    </script>
                                </div>
                            </div>
                        </form>

                    @endif
                </div>

                <div class="overflow-auto  overflow-xxl-visible text-nowrap scroll_container">
                    <div class="scroll_inner">
                        <div class="d-flex justify-content-between">
                            <div>
                                <div class="d-flex user_mini_block">
                                    <h6 class="px-2 fw-bold">{{ $selectedUser->full_name}}</h6>
                                    {{-- 部署未設定のユーザーでも休暇画面を落とさない --}}
                                    <div class="px-2">{{ $selectedUser?->department?->alias ?? '部署未設定' }}</div>
                                    @php
                                        $currentDate = Carbon::now();

                                        if (!empty($selectedUser) && !empty($selectedUser->joining_date)) {
                                            $joiningDate = Carbon::parse($selectedUser->joining_date);
                                            $monthsDiff = $joiningDate->diffInMonths($currentDate);
                                            $joinYears = intdiv($monthsDiff, 12);
                                            $joinMonths = $monthsDiff % 12;
                                            $yearsOfServiceText = $joinYears . '年' . $joinMonths . 'ヶ月';
                                        } else {
                                            $joiningDate = null; // 明示的に定義しておく
                                            $yearsOfServiceText = '入社日未設定';
                                        }

                                    @endphp
                                    <div class="px-2">勤続年数：{{ $yearsOfServiceText }}</div>
                                </div>
                            </div>
                            <div class="text-end pe-3">基準日:{{ $leaveInfo->base_date ? Carbon::parse($leaveInfo->base_date)->format('Y/m/d') : '-/-/-' }}</div>
                        </div>
                        <div class="container-fluid px-3">
                            <div class="row">
                                <div class="col-3 user_info_col">
                                    <div class="card border card-body p-2">
                                        <h5 class="px-2 fw-bold">{{ $selectedUser->full_name}}</h5>
                                        <div class="px-2">{{ $selectedUser->department->department ?? '部署未設定' }}</div>
                                        <div class="px-2">勤続年数：{{ $yearsOfServiceText }}</div>
                                    </div>
                                </div>
                                <div class="col-9 leave_info_col">
                                    <div class="fs-5 text-center d-flex border bg-light">
                                        <div class="p-3 flex-fill d-flex justify-content-around">
                                        <div class="text-start fw-bold d-lg-flex align-items-lg-center">
                                            <div>付与合計</div>
                                            <div class="ms-2">{{ $leaveInfo->total_leaves ?? '0' }}日</div>
                                        </div>
                                        <div class="text-start">
                                            <div>
                                                前年繰越<span class="ms-3">{{ $leaveInfo->carried_leaves ?? '0' }}日</span>
                                            </div>
                                            <div>
                                                付与日数<span class="ms-3">{{ $leaveInfo->added_leaves ?? '0' }}日</span>
                                            </div>
                                        </div>

                                        </div>
                                        <div class="vr m-2"></div>
                                        <div class="p-3 flex-fill d-flex justify-content-around">
                                                <div class="text-start fw-bold d-lg-flex align-items-lg-center">
                                                    <div>消化数</div>
                                                    <div class="ms-2">{{ $leaveInfo->total_token ?? '0'}}日</div>
                                                </div>
                                                <div class="text-start d-flex align-items-center">
                                                    @php
                                                        $dailyLeavesTaken = $leaveInfo->daily_leaves_taken ?? 0;
                                                        // 時間有給廃止に伴い、時間有給、残時間の非表示2026.04　d-noneで対応
                                                    @endphp
                                                    <div>
                                                        有給休暇
                                                        <span class="ms-3 {{ $dailyLeavesTaken < 5 ? 'text-danger' : '' }}">
                                                            {{ $dailyLeavesTaken }}日
                                                        </span>
                                                    </div>
                                                    <div class="d-none">
                                                        時間有給<span class="ms-3">{{ $leaveInfo->hourly_leaves_taken ?? '0' }}時間</span>
                                                    </div>
                                                </div>
                                        </div>
                                        <div class="vr m-2"></div>
                                        <div class="p-3 flex-fill d-flex justify-content-around">
                                            @if ($leaveInfo)
                                                @php

                                                    //時間有給上限設定
                                                    $workingHourSeconds = strtotime($selectedUser->working_hour) - strtotime('00:00:00'); // 秒で取得
                                                    $workingHourInHours = $workingHourSeconds / 3600; // 時間に変換（例：6時間）

                                                    $remainingLeaveDays = $leaveInfo->total_leaves - $leaveInfo->total_token;

                                                    // 残時間：初期は「5日分の上限時間 - 取得済み時間」
                                                    $maxHourLimit = $workingHourInHours * 5;
                                                    $remainingLeaveHours = $maxHourLimit - $leaveInfo->hourly_leaves_taken;
                                                    // 残日数が5日以下かつ、現在の残時間が上限より多い場合に再制限
                                                    if ($remainingLeaveDays <= 5) {
                                                        $limitedMaxHour = $workingHourInHours * $remainingLeaveDays;
                                                        if ($remainingLeaveHours > $limitedMaxHour) {
                                                            $remainingLeaveHours = $limitedMaxHour;

                                                            // 剰余を取得し、それを残時間に加算（必要なら条件を調整）
                                                            $mod = fmod($leaveInfo->hourly_leaves_taken, $workingHourInHours);
                                                            $remainder = $mod == 0 ? 0 : $workingHourInHours - $mod;
                                                            $remainingLeaveHours += $remainder;
                                                        }
                                                    }
                                                @endphp
                                                <div class="text-start fw-bold d-flex align-items-center">
                                                    <div>
                                                        残日数<span class="ms-3">{{ max($remainingLeaveDays, 0) }}日</span>
                                                    </div>

                                                    <div class="d-none">
                                                        残時間<span class="ms-3 ">{{ max($remainingLeaveHours, 0) }}時間</span>
                                                    </div>
                                                </div>
                                            @else
                                                <div class="text-start fw-bold d-flex align-items-center">
                                                    <div>残日数<span class="ms-3">0日</span> </div>
                                                    <div class="d-none">残時間<span class="ms-3 ">0時間</span></div>
                                                    
                                            @endif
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
                                        $filteredPendingRequests = $pendingRequests->filter(function($request) {
                                            return $request->state === 0; // stateが0のものだけをフィルタリング
                                        });
                                    @endphp

                                    @if ($filteredPendingRequests->isEmpty())
                                        <div class="card card-body m-3 border">承認待ちの申請はありません</div>
                                    @else
                                        @foreach ($filteredPendingRequests as $request)
                                        <div class="card card-body z-0 m-3 border" >
                                                <div class="d-flex justify-content-between">
                                                    <div class="text-start">
                                                        <span class="badge
                                                            {{ $request->leave_type->id === 5
                                                                ? 'bg-secondary text-white'
                                                                : ($request->leave_type->is_day === 1
                                                                    ? ($request->leave_type->is_paid === 1
                                                                        ? 'day_leave_color'     // 一日有給
                                                                        : 'day_unpaid_color')   // 一日無給
                                                                    : ($request->leave_type->is_paid === 1
                                                                        ? 'hourly_leave_color'  // 時間有給
                                                                        : 'hourly_unpaid_color' // 時間無給
                                                                    )
                                                                )
                                                            }} px-3 py-2">
                                                            {{ $request->leave_type->type ?? '' }}
                                                        </span>
                                                    </div>
                                                    <div class="text-end fw-bold d-flex gap-3">
                                                        @if (!$request->confirmed1_at && !$request->confirmed2_at)
                                                            <button class="text-success px-2 cursor-pointer border border-success rounded-pill"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#editModal"
                                                                data-id="{{ $request->id }}"
                                                                data-start="{{ $request->leave_start_at }}"
                                                                data-end="{{ $request->leave_end_at }}"
                                                                data-note="{{ $request->note }}"
                                                                data-is_day="{{ $request->leave_type->is_day }}">
                                                                <span class="badge text-success btn_label">編集</span>
                                                                <i class="bi bi-pencil-square ">
                                                                </i>
                                                            </button>
                                                        @endif
                                                        <button class="approval_del text-danger px-2 cursor-pointer border border-danger rounded-pill" data-id="{{ $request->id }}">
                                                            <span class="badge text-danger btn_label">削除</span>
                                                            <i class="bi bi-trash3-fill">
                                                            </i>
                                                        </button>
                                                    </div>
                                                </div>
                                                <div class="text-start">
                                                    <div class="fw-bold">
                                                            @if ($request->leave_type->is_day === 1)
                                                                @php
                                                                    $start = Carbon::parse($request->leave_start_at);
                                                                    $end = Carbon::parse($request->leave_end_at);
                                                                @endphp
                                                                @if ($start->isSameDay($end))
                                                                    {{ $start->format('Y/m/d') }}
                                                                @else
                                                                    {{ $start->format('Y/m/d') }} ~ {{ $end->format('Y/m/d') }}
                                                                @endif
                                                            @else
                                                                {{ Carbon::parse($request->leave_start_at)->format('Y/m/d H:i') }} ~ {{ Carbon::parse($request->leave_end_at)->format('H:i') }}
                                                            @endif
                                                    </div>
                                                    <div class="narrow_box">({{ $request->note }})</div>
                                                </div>
                                                <div class="text-end">
                                                    <button class="btn btn-outline-secondary btn-sm z-3" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-{{ $request->id }}" aria-expanded="false" aria-controls="collapse-{{ $request->id }}">
                                                        承認フロー▼
                                                    </button>
                                                </div>
                                                <div id="collapse-{{ $request->id }}" class="collapse dropdown-content">
                                                    @php
                                                    $confirmed1At = $request->confirmed1_at;
                                                    $confirmed2At = $request->confirmed2_at;
                                                    // confirmed1_atのフォーマット
                                                    $formattedConfirmed1At = $confirmed1At ? Carbon::parse($confirmed1At)->format('Y/m/d H:i') : '-';
                                                    // confirmed2_atのフォーマット
                                                    $formattedConfirmed2At = $confirmed2At ? Carbon::parse($confirmed2At)->format('Y/m/d H:i') : '-';
                                                    @endphp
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
                                                                <small class="text-muted">{{ $formattedConfirmed1At }}</small>
                                                            </div>
                                                            <div>{{ $request->confirmed1User->full_name ?? '' }}</div>
                                                        </div>
                                                    </div>
                                                    <div class="card p-2">
                                                        {{-- 承認者2 --}}
                                                        <div class="card text-center p-1 bg-body-secondary">
                                                            <div>
                                                                <span class="badge bg-secondary me-2">承認２</span>
                                                                <small class="text-muted">{{ $formattedConfirmed2At }}</small>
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

                                        // 現在の日付を取得
                                        $now = Carbon::now();

                                        // 承認済みのリクエストをフィルタリング（state = 1、かつ leave_start_at が現在以降）
                                        $filteredApprovedRequests = $approvedRequests->filter(function($request) use ($now) {
                                            $leaveStartAt = Carbon::parse($request->leave_end_at);
                                            return $request->state === 1 && $leaveStartAt->isFuture(); // leave_start_at が未来のものだけ
                                        });
                                    @endphp

                                    @if ($filteredApprovedRequests->isEmpty())
                                        <div class="card card-body m-3 border">承認済みの申請はありません</div>
                                    @else
                                        @foreach ($filteredApprovedRequests as $request)
                                            <div class="card card-body m-3 border">
                                                <div class="d-flex justify-content-between">
                                                    <div class="text-start">
                                                        <span class="badge
                                                            {{ $request->leave_type->id === 5
                                                                ? 'bg-secondary text-white'
                                                                : ($request->leave_type->is_day === 1
                                                                    ? ($request->leave_type->is_paid === 1
                                                                        ? 'day_leave_color'     // 一日有給
                                                                        : 'day_unpaid_color')   // 一日無給
                                                                    : ($request->leave_type->is_paid === 1
                                                                        ? 'hourly_leave_color'  // 時間有給
                                                                        : 'hourly_unpaid_color' // 時間無給
                                                                    )
                                                                )
                                                            }} px-3 py-2">
                                                            {{ $request->leave_type->type ?? '' }}
                                                        </span>
                                                    </div>
                                                    <div class="text-end fw-bold d-flex gap-3">
                                                        <button class="approval_del text-danger px-2 cursor-pointer border border-danger rounded-pill" data-id="{{ $request->id }}">
                                                            <span class="badge text-danger btn_label">削除</span>
                                                            <i class="bi bi-trash3-fill">
                                                            </i>
                                                        </button>
                                                    </div>
                                                </div>
                                                <div class="text-start">
                                                    <div class="fw-bold">
                                                        @if ($request->leave_type->is_day === 1)
                                                            @php
                                                                $start = Carbon::parse($request->leave_start_at);
                                                                $end = Carbon::parse($request->leave_end_at);
                                                            @endphp
                                                            @if ($start->isSameDay($end))
                                                                {{ $start->format('Y/m/d') }}
                                                            @else
                                                                {{ $start->format('Y/m/d') }} ~ {{ $end->format('Y/m/d') }}
                                                            @endif
                                                        @else
                                                            {{ Carbon::parse($request->leave_start_at)->format('Y/m/d H:i') }} ~ {{ Carbon::parse($request->leave_end_at)->format('H:i') }}
                                                        @endif
                                                    </div>
                                                    <div class="narrow_box">({{ $request->note }})</div>
                                                </div>
                                                <div class="text-end">
                                                    <button class="btn btn-outline-secondary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-{{ $request->id }}" aria-expanded="false" aria-controls="collapse-{{ $request->id }}">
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
                                                                <small class="text-muted">{{ $formattedConfirmed1At }}</small>
                                                            </div>
                                                            <div>{{ $request->confirmed1User->full_name ?? '' }}</div>
                                                        </div>
                                                    </div>
                                                    <div class="card p-2">
                                                        {{-- 承認者2 --}}
                                                        <div class="card text-center p-1 bg-body-secondary">
                                                            <div>
                                                                <span class="badge bg-secondary me-2">承認２</span>
                                                                <small class="text-muted">{{ $formattedConfirmed2At }}</small>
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
                                        $now = Carbon::now();

                                        // stateが1 かつ leave_end_at が現在より前（過去）の申請のみを抽出
                                        $filteredPastRequests = $approvedRequests->filter(function($request) use ($now) {
                                            $leaveEndAt = Carbon::parse($request->leave_end_at);
                                            return $request->state === 1 && $leaveEndAt->lt($now);
                                        });
                                    @endphp

                                    @if ($filteredPastRequests->isEmpty())
                                        <div class="card card-body m-3 border">過去の申請はありません</div>
                                    @else
                                        @foreach ($filteredPastRequests as $request)
                                            <div class="card card-body m-3 border">
                                                <div class="d-flex justify-content-between">
                                                    <div class="text-start">
                                                        <span class="badge
                                                            {{ $request->leave_type->id === 5
                                                                ? 'bg-secondary text-white'
                                                                : ($request->leave_type->is_day === 1
                                                                    ? ($request->leave_type->is_paid === 1
                                                                        ? 'day_leave_color'     // 一日有給
                                                                        : 'day_unpaid_color')   // 一日無給
                                                                    : ($request->leave_type->is_paid === 1
                                                                        ? 'hourly_leave_color'  // 時間有給
                                                                        : 'hourly_unpaid_color' // 時間無給
                                                                    )
                                                                )
                                                            }} px-3 py-2">
                                                            {{ $request->leave_type->type ?? '' }}
                                                        </span>
                                                    </div>
                                                    @php
                                                        // 残業開始日からその月の直前の16日を算出
                                                        $leavetimeStart = Carbon::parse($request->leave_start_at);
                                                        $leaveCutoffDate = $leavetimeStart->copy()->day < 16
                                                            ? $leavetimeStart->copy()->subMonth()->day(16)
                                                            : $leavetimeStart->copy()->day(16);

                                                        // 該当ユーザーのその16日が monthly_work_infos に存在するか
                                                        $leaveIsLocked = \DB::table('monthly_work_infos')
                                                            ->where('user_id', $request->user_id)
                                                            ->whereDate('work_month', $leaveCutoffDate->toDateString())
                                                            ->exists();
                                                    @endphp
                                                    @if(($login_user->user_type == 0 || $login_user->auth_labor == 1) && !$leaveIsLocked)
                                                        <div class="text-end fw-bold d-flex gap-3">
                                                            <button class="approval_del text-danger px-2 cursor-pointer border border-danger rounded-pill" data-id="{{ $request->id }}">
                                                                <span class="badge text-danger btn_label">削除</span>
                                                                <i class="bi bi-trash3-fill">
                                                                </i>
                                                            </button>
                                                        </div>
                                                    @endif
                                                </div>
                                                <div class="text-start">
                                                    <div class="fw-bold">
                                                        @if ($request->leave_type->is_day === 1)
                                                            @php
                                                                $start = Carbon::parse($request->leave_start_at);
                                                                $end = Carbon::parse($request->leave_end_at);
                                                            @endphp
                                                            @if ($start->isSameDay($end))
                                                                {{ $start->format('Y/m/d') }}
                                                            @else
                                                                {{ $start->format('Y/m/d') }} ~ {{ $end->format('Y/m/d') }}
                                                            @endif
                                                        @else
                                                            {{ Carbon::parse($request->leave_start_at)->format('Y/m/d H:i') }} ~ {{ Carbon::parse($request->leave_end_at)->format('H:i') }}
                                                        @endif
                                                    </div>
                                                    <div class="narrow_box">({{ $request->note }})</div>
                                                </div>
                                                <div class="text-end">
                                                    <button class="btn btn-outline-secondary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-{{ $request->id }}" aria-expanded="false" aria-controls="collapse-{{ $request->id }}">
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
                                                                <small class="text-muted">{{   Carbon::parse($formattedConfirmed1At)->format('Y/m/d H:i') }}</small>
                                                            </div>
                                                            <div>{{ $request->confirmed1User->full_name ?? '' }}</div>
                                                        </div>
                                                    </div>
                                                    <div class="card p-2">
                                                        {{-- 承認者2 --}}
                                                        <div class="card text-center p-1 bg-body-secondary">
                                                            <div>
                                                                <span class="badge bg-secondary me-2">承認２</span>
                                                                <small class="text-muted">{{ Carbon::parse($formattedConfirmed2At )->format('Y/m/d H:i')  }}</small>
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


