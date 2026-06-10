@php
    $allowance_sales = $allowance_sales ?? collect();
    $users = $users ?? collect();
    $selectedUserId = $selectedUserId ?? null;
    $selectedUserIds = $selectedUserIds ?? (filled($selectedUserId) ? [(int) $selectedUserId] : []);
    $month = $month ?? now()->format('Y-m');
    $totalEstimate = $totalEstimate ?? 0;
    $totalProfit = $totalProfit ?? 0;
    $profit_margin = $profit_margin ?? 0;
    $matchedRule = $matchedRule ?? (object) ['kubun' => '-', 'payment' => null];
    $projects = $projects ?? collect();
    $userSummaries = $userSummaries ?? collect();
    $isAllUsersSelected = $isAllUsersSelected ?? (empty($selectedUserIds) && blank($selectedUserId));
    $selectedUserIsTrialPeriod = $selectedUserIsTrialPeriod ?? false;
    $salesStart = $salesStart ?? ($start ?? now());
    $salesEnd = $salesEnd ?? ($end ?? now());
    $salaryStart = $salaryStart ?? ($salesStart ?? now());
    $salaryEnd = $salaryEnd ?? ($salesEnd ?? now());

    $projectListQuery = [
        'active_tab' => '#tab-1',
        'month' => $month,
        'skill_mode' => 1,
        'order_date' => $salesStart->format('Y-m-d') . ' から ' . $salesEnd->format('Y-m-d'),
        'accepts' => [1],
        'states' => [0, 1, 2, 3],
    ];

    if (filled($selectedUserId)) {
        $projectListQuery['sales_staff'] = $selectedUserId;
    }
@endphp

<div class="container-fluid">
    <div class="d-flex justify-content-end align-items-center">
        @if ($canViewAllowanceManagement)
            <div class="d-flex align-items-center mb-3">
                <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#salesExportModal">
                    <i class="bi bi-file-earmark-arrow-down-fill"></i> エクセル出力
                </button>
            </div>
        @endif
    </div>

    <div class="mb-4">
        <div class="d-flex justify-content-between align-items-center pb-2 mb-0">
            <h5 class="mb-0 fs-80">営業手当管理表</h5>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-bordered text-center align-middle allowance_table_month fs-70">
                    <thead class="table-light">
                        <tr>
                            <th>区分</th>
                            <th>見積金額合計</th>
                            <th>利益率</th>
                            <th>支給額</th>
                        </tr>
                    </thead>
                    @php
                        $allowanceSalesRows = $allowance_sales
                            ->reject(fn ($row) => (int) $row->id === 5)
                            ->values()
                            ->map(fn ($row) => [
                                [
                                    'column' => 0,
                                    'value' => (string) $row->kubun,
                                    'display' => $row->kubun,
                                    'rowspan' => 1,
                                    'hidden' => false,
                                ],
                                [
                                    'column' => 1,
                                    'value' => is_null($row->amount) ? '-' : number_format($row->amount) . '万円以上',
                                    'display' => is_null($row->amount) ? '-' : number_format($row->amount) . '万円以上',
                                    'rowspan' => 1,
                                    'hidden' => false,
                                ],
                                [
                                    'column' => 2,
                                    'value' => is_null($row->profit_rate) ? '-' : number_format($row->profit_rate) . '%',
                                    'display' => is_null($row->profit_rate) ? '-' : number_format($row->profit_rate) . '%',
                                    'rowspan' => 1,
                                    'hidden' => false,
                                ],
                                [
                                    'column' => 3,
                                    'value' => is_null($row->payment) ? '-' : number_format($row->payment) . '円',
                                    'display' => is_null($row->payment) ? '-' : number_format($row->payment) . '円',
                                    'rowspan' => 1,
                                    'hidden' => false,
                                ],
                            ])
                            ->push([
                                [
                                    'column' => 0,
                                    'value' => '-',
                                    'display' => '-',
                                    'rowspan' => 1,
                                    'hidden' => false,
                                ],
                                [
                                    'column' => 1,
                                    'value' => '200万円未満',
                                    'display' => '200万円未満',
                                    'rowspan' => 1,
                                    'hidden' => false,
                                ],
                                [
                                    'column' => 2,
                                    'value' => '-',
                                    'display' => '-',
                                    'rowspan' => 1,
                                    'hidden' => false,
                                ],
                                [
                                    'column' => 3,
                                    'value' => '-',
                                    'display' => '-',
                                    'rowspan' => 1,
                                    'hidden' => false,
                                ],
                            ])
                            ->all();

                        foreach ($allowanceSalesRows as $rowIndex => &$cells) {
                            foreach ($cells as $cellIndex => &$cell) {
                                if ($cell['hidden']) {
                                    continue;
                                }

                                $rowspan = 1;

                                for ($nextRowIndex = $rowIndex + 1; $nextRowIndex < count($allowanceSalesRows); $nextRowIndex++) {
                                    $nextCell = $allowanceSalesRows[$nextRowIndex][$cellIndex] ?? null;

                                    if (!$nextCell || $nextCell['hidden'] || $nextCell['value'] !== $cell['value']) {
                                        break;
                                    }

                                    $allowanceSalesRows[$nextRowIndex][$cellIndex]['hidden'] = true;
                                    $rowspan++;
                                }

                                $cell['rowspan'] = $rowspan;
                            }
                            unset($cell);
                        }
                        unset($cells);
                    @endphp
                    <tbody>
                        @foreach ($allowanceSalesRows as $allowanceSalesCells)
                            <tr>
                                @foreach ($allowanceSalesCells as $cell)
                                    @continue($cell['hidden'])
                                    <td @if($cell['rowspan'] > 1) rowspan="{{ $cell['rowspan'] }}" @endif>
                                        {{ $cell['display'] }}
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mb-4">
        <div class="d-flex justify-content-between align-items-center pb-2">
            <div class="d-flex align-items-center">
                <div>
                    <h6 class="mb-0">評価対象期間: {{ $salesStart->format('Y-m-d') }} ～ {{ $salesEnd->format('Y-m-d') }}</h6>
                    <h6 class="mb-0">給与締切期間: {{ $salaryStart->format('Y-m-d') }} ～ {{ $salaryEnd->format('Y-m-d') }}</h6>
                </div>
                <a class="text-secondary px-2" data-bs-toggle="tooltip" title="対象案件は成約済み案件のみとなります。"><i class="bi bi-question-circle"></i></a>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('order.project_list', $projectListQuery) }}">
                    受注一覧へ
                </a>
            </div>
            <form method="GET" id="filterForm" class="d-flex align-items-center gap-2 me-2">
                <input type="hidden" name="active_tab" value="sales">
                <input
                    name="month"
                    id="month"
                    class="f-month-target form-control form-control-sm"
                    value="{{ $month }}"
                    onchange="document.getElementById('filterForm').submit()"
                    style="width: 100px;"
                >
                <select
                    name="user_id"
                    id="user_id"
                    class="form-select form-select-sm"
                    onchange="document.getElementById('filterForm').submit()"
                    style="width: 220px;"
                >
                    <option value="">全ユーザーに戻る</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" @selected((string) $selectedUserId === (string) $user->id)>
                            {{ $user->last_name }} {{ $user->first_name }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>

        @if ($isAllUsersSelected)
            <div class="table-responsive m-2 mb-3">
                <table class="table table-bordered table-hover align-middle text-center">
                    <thead class="table-light">
                        <tr>
                            <th>ユーザー名</th>
                            <th>件数</th>
                            <th>見積金額合計</th>
                            <th>利益率</th>
                            <th>区分</th>
                            @if ($canViewAllowanceManagement)
                                <th>支給額</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($userSummaries as $summary)
                            @php
                                $summaryRule = $summary->matchedRule ?? (object) ['kubun' => '-', 'payment' => null];
                                $isTrialPeriod = (bool) ($summary->is_trial_period ?? false);
                                $detailUrl = route('admin.allowance_sales', [
                                    'active_tab' => 'sales',
                                    'month' => $month,
                                    'user_id' => $summary->user_id,
                                ]);
                            @endphp
                            <tr
                                onclick="window.location='{{ $detailUrl }}'"
                                style="cursor: pointer;"
                                title="クリックするとこのユーザーの詳細を表示します"
                            >
                                <td class="text-start">{{ $summary->user_name }}</td>
                                <td>{{ $summary->project_count }}件</td>
                                <td>{{ number_format($summary->totalEstimate) }}円</td>
                                <td>{{ number_format($summary->profit_margin, 1) }}%</td>
                                <td @if($isTrialPeriod) title="試用期間中です" data-bs-toggle="tooltip" @endif>
                                    {{ $summaryRule->kubun ?? '-' }}
                                </td>
                                @if ($canViewAllowanceManagement)
                                    <td @if($isTrialPeriod) title="試用期間中です" data-bs-toggle="tooltip" @endif>
                                        {{ isset($summaryRule->payment) && $summaryRule->payment !== null ? number_format($summaryRule->payment) . '円' : '-' }}
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-muted">対象ユーザーがありません。</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
            @php
                $selectedUserSummary = $selectedUserSummary ?? (object) ['user_name' => '-', 'project_count' => 0];
            @endphp
            <div class="row text-center border rounded m-2 mb-3">
                <div class="col my-2">
                    <h6 class="fw-bold">見積金額合計</h6>
                    <span class="fw-medium">{{ number_format($totalEstimate) }}円</span>
                </div>
                <div class="vr d-none d-md-block p-0"></div>
                <div class="col my-2">
                    <h6 class="fw-bold">
                        利益率
                        <a class="text-secondary ps-2 pt-2" data-bs-toggle="tooltip" title="利益率 = 合計利益金額 ÷ 合計見積金額 × 100"><i class="bi bi-question-circle"></i></a>
                    </h6>
                    <span class="fw-medium">{{ number_format($profit_margin, 1) }}%</span>
                </div>
                <div class="vr d-none d-md-block p-0"></div>
                <div class="col my-2">
                    <h6 class="fw-bold">区分</h6>
                    <span class="fw-medium" @if($selectedUserIsTrialPeriod) title="試用期間中です" data-bs-toggle="tooltip" @endif>
                        {{ $matchedRule->kubun ?? '-' }}
                    </span>
                </div>
                @if ($canViewAllowanceManagement)
                    <div class="vr d-none d-md-block p-0"></div>
                    <div class="col my-2">
                        <h6 class="fw-bold">支給額</h6>
                        <span class="fw-medium" @if($selectedUserIsTrialPeriod) title="試用期間中です" data-bs-toggle="tooltip" @endif>
                            {{ isset($matchedRule->payment) && $matchedRule->payment !== null ? number_format($matchedRule->payment) . '円' : '-' }}
                        </span>
                    </div>
                @endif
            </div>
            <div style="height: 400px; overflow-y: auto;">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover text-center align-middle fs-90">
                        <thead class="table-light">
                            <tr>
                                <th>案件名</th>
                                <th>顧客名</th>
                                <th>担当者</th>
                                <th>受注日</th>
                                <th>見積金額</th>
                                <th>外注費</th>
                                <th>その他経費</th>
                                <th>
                                    利益
                                    <a class="text-secondary ps-2 pt-2" data-bs-toggle="tooltip" title="見積金額から外注費とその他経費を差し引いた利益です。"><i class="bi bi-question-circle"></i></a>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($projects as $project)
                                <tr
                                    onclick="window.location='{{ route('order.project_detail', ['project' => $project->id]) }}'"
                                    style="cursor: pointer;"
                                    title="クリックすると案件詳細を表示します"
                                >
                                    <td class="text-start w-30">{{ \Illuminate\Support\Str::limit($project->project_name, 40, '...') }}</td>
                                    <td>{{ $project->customer_name }}</td>
                                    <td>{{ $project->user_name }}</td>
                                    <td>{{ $project->order_date ? \Carbon\Carbon::parse($project->order_date)->format('Y-m-d') : '-' }}</td>
                                    <td class="text-center">{{ $project->estimate_money !== null ? number_format($project->estimate_money) : '-' }}</td>
                                    <td class="text-center">{{ $project->outsourcing_cost !== null ? number_format($project->outsourcing_cost) : '-' }}</td>
                                    <td class="text-center">{{ $project->other_expenses !== null ? number_format($project->other_expenses) : '-' }}</td>
                                    @php
                                        $profit = ($project->estimate_money ?? 0) - ($project->outsourcing_cost ?? 0) - ($project->other_expenses ?? 0);
                                    @endphp
                                    <td class="text-center">{{ number_format($profit) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-muted">営業案件がありません。</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        
    </div>
</div>

@include('modals.allowance_sales_export_modal')
