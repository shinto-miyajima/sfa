@php
    $allowance_skills = $allowance_skills ?? collect();
    $projects = $projects ?? collect();
    $projectTechStaffs = $projectTechStaffs ?? collect();
    $selectedProjectId = $selectedProjectId ?? null;
    $selectedProject = $selectedProject ?? null;
    // 月の初期値は、16日以降なら翌月を表示する。
    $defaultMonth = now()->day >= 16
        ? now()->copy()->addMonthNoOverflow()->format('Y-m')
        : now()->format('Y-m');
    $month = $month ?? $defaultMonth;
    $avgAchievementRate = $avgAchievementRate ?? 0;
    $matchedRule = $matchedRule ?? (object) ['kubun' => '-', 'payment' => 0];
    $hasTrialPeriodStaff = $hasTrialPeriodStaff ?? false;
    $hasAllowanceEligibleStaff = $hasAllowanceEligibleStaff ?? true;
    $showTrialTooltipForSelectedProject = $hasTrialPeriodStaff && !$hasAllowanceEligibleStaff;
    $periodStart = $periodStart ?? $start ?? $salesStart ?? now();
    $periodEnd = $periodEnd ?? $end ?? $salesEnd ?? now();
    $salaryStart = $salaryStart ?? $periodStart;
    $salaryEnd = $salaryEnd ?? $periodEnd;

    $skillExportQuery = ['month' => $month];
    if (!empty($selectedProjectId)) {
        $skillExportQuery['project_id'] = $selectedProjectId;
    }

    $projectListQuery = [
        'active_tab' => '#tab-1',
        'month' => $month,
        'skill_mode' => 1,
        'scheduled_delivery' => $periodStart->format('Y-m-d') . ' から ' . $periodEnd->format('Y-m-d'),
        'accepts' => [1],
        'states' => [3],
    ];

@endphp

<div class="container-fluid">
    <div class="mb-4">
        <div class="d-flex justify-content-end align-items-center">
            @if ($canViewAllowanceManagement)
                <div class="d-flex align-items-center mb-3">
                    {{-- 画面で選択中の月・案件の条件をそのままExcelに出力する --}}
                    <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#skillExportModal">
                        <i class="bi bi-file-earmark-arrow-down-fill"></i> エクセル出力
                    </button>
                </div>
            @endif
        </div>

        <div class="d-flex justify-content-between align-items-center pb-2 mb-0">
            <h5 class="mb-0 fs-80">スキル手当の支給条件</h5>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-bordered text-center align-middle allowance_table_month fs-70">
                    <thead class="table-light">
                        <tr>
                            <th>区分</th>
                            <th>
                                受注金額
                                <a class="text-secondary ps-2 pt-2" data-bs-toggle="tooltip" title="受注金額の下限と上限です。"><i class="bi bi-question-circle"></i></a>
                            </th>
                            <th>
                                達成率
                                <a class="text-secondary ps-2 pt-2" data-bs-toggle="tooltip" title="達成率は、担当者の実績工数を予定工数で割った値です。"><i class="bi bi-question-circle"></i></a>
                            </th>
                            <th>評価</th>
                            <th>支給額</th>
                        </tr>
                    </thead>
                    @php
                        $allowanceSkillRows = $allowance_skills
                            ->reject(fn ($row) => (int) $row->id === 5)
                            ->values()
                            ->map(function ($row) {
                                $amountText = '';

                                if (!is_null($row->amount_min)) {
                                    $amountText .= number_format($row->amount_min) . '万円以上';
                                }

                                if (!is_null($row->amount_max)) {
                                    $amountText .= number_format($row->amount_max) . '万円未満';
                                }

                                return [
                                    [
                                        'column' => 0,
                                        'value' => (string) $row->kubun,
                                        'display' => $row->kubun,
                                        'rowspan' => 1,
                                        'hidden' => false,
                                    ],
                                    [
                                        'column' => 1,
                                        'value' => $amountText,
                                        'display' => $amountText,
                                        'rowspan' => 1,
                                        'hidden' => false,
                                    ],
                                    [
                                        'column' => 2,
                                        'value' => $row->achievement_rate . '%以内',
                                        'display' => $row->achievement_rate . '%以内',
                                        'rowspan' => 1,
                                        'hidden' => false,
                                    ],
                                    [
                                        'column' => 3,
                                        'value' => (string) $row->assessment,
                                        'display' => $row->assessment,
                                        'rowspan' => 1,
                                        'hidden' => false,
                                    ],
                                    [
                                        'column' => 4,
                                        'value' => number_format($row->payment) . '円',
                                        'display' => number_format($row->payment) . '円',
                                        'rowspan' => 1,
                                        'hidden' => false,
                                    ],
                                ];
                            })
                            ->all();

                        foreach ($allowanceSkillRows as $rowIndex => &$cells) {
                            foreach ($cells as $cellIndex => &$cell) {
                                if ($cell['hidden']) {
                                    continue;
                                }

                                $rowspan = 1;

                                for ($nextRowIndex = $rowIndex + 1; $nextRowIndex < count($allowanceSkillRows); $nextRowIndex++) {
                                    $nextCell = $allowanceSkillRows[$nextRowIndex][$cellIndex] ?? null;

                                    if (!$nextCell || $nextCell['hidden'] || $nextCell['value'] !== $cell['value']) {
                                        break;
                                    }

                                    $allowanceSkillRows[$nextRowIndex][$cellIndex]['hidden'] = true;
                                    $rowspan++;
                                }

                                $cell['rowspan'] = $rowspan;
                            }
                            unset($cell);
                        }
                        unset($cells);
                    @endphp
                    <tbody>
                        @foreach ($allowanceSkillRows as $allowanceSkillCells)
                            <tr>
                                @foreach ($allowanceSkillCells as $cell)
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
    <div class="d-flex flex-wrap justify-content-between align-items-start pb-2 gap-2">
        <div class="flex-grow-1" style="min-width: 250px;">
            <div class="d-flex align-items-center mb-1">
                <div>
                    <h6 class="me-2 mb-0">
                        対象期間: {{ $periodStart->format('Y-m-d') }} ～ {{ $periodEnd->format('Y-m-d') }}
                    </h6>
                    {{-- 表示中の月・案件と同じ条件で案件一覧に遷移する --}}
                    <h6 class="me-2 mb-0">給与締切期間: {{ $salaryStart->format('Y-m-d') }} ～ {{ $salaryEnd->format('Y-m-d') }}</h6>
                </div>
                <a class="text-secondary px-3" data-bs-toggle="tooltip" title="対象案件は成約済み＆完了案件のみ、納期の日付で集計しています。"><i class="bi bi-question-circle"></i></a>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('order.project_list', $projectListQuery) }}">
                    対象案件一覧へ
                </a>
            </div>
            @if($selectedProjectId)
                <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                    <div class="text-muted small">
                        <span class="fw-bold">選択中の案件:</span> {{ $selectedProject?->project_name ?? '案件を選択してください' }} / {{ $selectedProject?->customer_name ?? '案件を選択してください' }} 
                    </div>

                    @if($selectedProjectId)
                        <a class="btn btn-outline-primary btn-sm" href="{{ route('order.project_detail', ['project' => $selectedProjectId]) }}">
                            詳細表示
                        </a>
                    @else
                        <button class="btn btn-outline-primary btn-sm" type="button" disabled>
                            詳細表示
                        </button>
                    @endif
                </div>
            @endif
        </div>
        <form method="GET" id="filterForm" class="d-flex flex-column align-items-start gap-2">
            <input type="hidden" name="active_tab" value="skill">
            <div style="width: 180px;">
                <input
                    name="month"
                    id="month"
                    class="f-month-target form-control form-control-sm"
                    value="{{ $month }}"
                    onchange="const projectSelect = document.getElementById('project_id'); if (projectSelect) { projectSelect.value = ''; } document.getElementById('filterForm').submit()"
                >
            </div>
            @if($selectedProjectId)
                <div style="width: 180px;">
                    <select
                        name="project_id"
                        id="project_id"
                        class="form-select form-select-sm"
                        onchange="document.getElementById('filterForm').submit()"
                    >
                        <option value="">一覧表示に戻る</option>
                        @foreach($projects as $project)
                            @php
                                $profit = $project->estimate_money;
                            @endphp
                            <option value="{{ $project->id }}" @selected((string) $selectedProjectId === (string) $project->id)>
                                {{ $project->project_name }} /
                                {{ $project->customer_name }}
                                @if($profit >= 500000)
                                    [￥{{ number_format($project->estimate_money) }}]
                                @endif
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif
        </form>
    </div>
    @if(!$selectedProjectId)
        <div class="table-responsive">
            <table class="table table-bordered text-center align-middle table-hover">
                <thead class="table-light">
                    <tr>
                        <th>案件名</th>
                        <th>顧客名</th>
                        <th>技術担当者</th>
                        <th>受注金額</th>
                        <th>全体達成率</th>
                        <th>区分</th>
                        @if ($canViewAllowanceManagement)
                        <th>合計支給額</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($projects as $project)
                        @php
                            $avgRate = $project->avg_achievement_rate ?? 0;
                            $kubun = $project->kubun ?? '-';
                            $payment = $project->payment ?? null;
                            $showTrialTooltip = (bool) ($project->has_trial_period_staff ?? false)
                                && !(bool) ($project->has_allowance_eligible_staff ?? true);
                            $detailUrl = route('admin.allowance_skill', ['active_tab' => 'skill', 'month' => $month, 'project_id' => $project->id]);
                        @endphp

                        <tr style="cursor:pointer;" onclick="location.href='{{ $detailUrl }}';">

                            <td>{{ $project->project_name }}</td>
                            <td>{{ $project->customer_name }}</td>
                            <td>{{ $project->tech_staff_names ?? '-' }}</td>
                            <td>{{ number_format($project->estimate_money) }}円</td>
                            <td>{{ number_format($avgRate,1) }}%</td>
                            <td @if($showTrialTooltip) title="試用期間中です" data-bs-toggle="tooltip" @endif>
                                {{ $kubun }}
                            </td>
                            @if ($canViewAllowanceManagement)
                                <td @if($showTrialTooltip) title="試用期間中です" data-bs-toggle="tooltip" @endif>
                                    {{ $payment === null ? '-' : number_format($payment) . '円' }}
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-muted py-3">指定月の案件がありません。</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @else
        <div class="mb-4">
            <div class="row text-center border rounded m-2 mb-3">
                <div class="col my-2">
                    <h6 class="fw-bold">受注金額</h6>
                    <span class="fw-medium">{{ $selectedProject ? number_format($selectedProject->estimate_money ?? 0) . '円' : '-' }}</span>
                </div>
                <div class="vr d-none d-md-block p-0"></div>
                <div class="col my-2">
                    <h6 class="fw-bold">全体達成率</h6>
                    {{-- 選択中の案件のスタッフ全体達成率を表示する --}}
                    <span class="fw-medium">{{ number_format($avgAchievementRate, 1) }}%</span>
                </div>
                <div class="vr d-none d-md-block p-0"></div>
                <div class="col my-2">
                    <h6 class="fw-bold">区分</h6>
                    <span class="fw-medium" @if($showTrialTooltipForSelectedProject) title="試用期間中です" data-bs-toggle="tooltip" @endif>
                        {{ $matchedRule->kubun ?? '-' }}
                    </span>
                </div>
                @if ($canViewAllowanceManagement)
                    <div class="vr d-none d-md-block p-0"></div>
                    <div class="col my-2">
                        <h6 class="fw-bold">合計支給額</h6>
                        <span class="fw-medium" @if($showTrialTooltipForSelectedProject) title="試用期間中です" data-bs-toggle="tooltip" @endif>
                            {{ isset($matchedRule->payment) ? number_format($matchedRule->payment) . '円' : '-' }}
                        </span>
                    </div>
                @endif
            </div>

            <div style="height: 400px; overflow-y: auto;">
                <table class="table table-bordered table-hover text-center align-middle fs-90">
                    <thead class="table-light">
                        <tr>
                            <th>担当者</th>
                            <th>予定工数</th>
                            <th>実績工数</th>
                            <th>各担当者達成率</th>
                            <th>支給割合</th>
                            @if ($canViewAllowanceManagement)
                            <th>支給額</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($projectTechStaffs as $staff)
                            @php
                                $isTrialPeriod = (bool) ($staff->is_trial_period ?? false);
                            @endphp
                            <tr>
                                <td>{{ $staff->user_name }}</td>
                                <td>{{ $staff->planned_hours }}</td>
                                <td>{{ $staff->actual_hours }}</td>
                                <td>{{ number_format($staff->achievement_rate ?? 0, 1) }}%</td>
                                <td @if($isTrialPeriod) title="試用期間中です" data-bs-toggle="tooltip" @endif>
                                    @php
                                        $total = $matchedRule->payment ?? 0;
                                        $payment = $staff->distributed_payment ?? 0;

                                        $ratio = $total > 0 ? ($payment / $total) * 100 : 0;
                                    @endphp

                                    {{ $isTrialPeriod ? '-' : number_format($ratio, 2) . '%' }}
                                </td>
                                @if ($canViewAllowanceManagement)
                                    <td @if($isTrialPeriod) title="試用期間中です" data-bs-toggle="tooltip" @endif>
                                        {{ $isTrialPeriod ? '-' : number_format($staff->distributed_payment ?? 0) . '円' }}
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                {{-- 技術担当や作業実績がない案件は、空欄ではなく理由が分かるようにしています。 --}}
                                <td colspan="6" class="text-muted">選択した案件の技術担当者または作業実績がありません。</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

@include('modals.allowance_skill_export_modal')
