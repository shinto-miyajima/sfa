@php
    $allowances = $allowances ?? collect();
    $projects = $projects ?? collect();
    $outsourcingProjects = $outsourcingProjects ?? collect();
    $month = $month ?? now()->format('Y-m');
    $totalBillingAmount = $totalBillingAmount ?? 0;
    $totalCostAmount = $totalCostAmount ?? 0;
    $avgAchievementRate = $avgAchievementRate ?? 0;
    $matchedRule = $matchedRule ?? (object) ['kubun' => '-', 'payment' => null];
    $periodStart = $periodStart ?? now();
    $periodEnd = $periodEnd ?? now();
    $salaryStart = $salaryStart ?? $periodStart->copy()->addDays(15);
    $salaryEnd = $salaryEnd ?? $salaryStart->copy()->addMonth()->subDay();
    $selectedInvoiceCompanyCode = $selectedInvoiceCompanyCode ?? null;
    $selectedInvoiceCompany = $selectedInvoiceCompany ?? null;
    $invoiceCompanies = $invoiceCompanies ?? collect();
    $invoiceCompaniesTotal = $invoiceCompaniesTotal ?? 0;
    $invoiceCompaniesInitialTotal = $invoiceCompaniesInitialTotal ?? 0;
    $invoiceCompaniesRunningTotal = $invoiceCompaniesRunningTotal ?? 0;
    $invoiceCompaniesOtherTotal = $invoiceCompaniesOtherTotal ?? 0;
    $invoiceCompaniesTaxTotal = $invoiceCompaniesTaxTotal ?? 0;
    $invoiceCompaniesError = $invoiceCompaniesError ?? null;
    $invoiceDetails = $invoiceDetails ?? collect();
    $invoiceDetailsTotal = $invoiceDetailsTotal ?? 0;
    $invoiceInitialTotal = $invoiceInitialTotal ?? 0;
    $invoiceRunningTotal = $invoiceRunningTotal ?? 0;
    $invoiceOtherTotal = $invoiceOtherTotal ?? 0;
    $invoiceTaxTotal = $invoiceTaxTotal ?? 0;
    $totalBillingAmountExcludingTax = $totalBillingAmountExcludingTax ?? ($invoiceCompaniesInitialTotal + $invoiceCompaniesRunningTotal + $invoiceCompaniesOtherTotal);
    $invoiceDetailsAmountExcludingTax = $invoiceDetailsAmountExcludingTax ?? ($invoiceInitialTotal + $invoiceRunningTotal + $invoiceOtherTotal);
    $invoiceDetailsError = $invoiceDetailsError ?? null;
    $projectListQuery = [
        'active_tab' => '#tab-1',
        'skill_mode' => 1,
        'billing_date' => $periodStart->format('Y-m-d') . ' から ' . $periodEnd->format('Y-m-d'),
    ];
@endphp

<div class="container-fluid">
    <div class="mb-4">
        <div class="d-flex justify-content-between align-items-center pb-2 mb-0">
            <h5 class="mb-0 fs-80">
                月商達成手当管理表
                <a
                    class="text-secondary ps-2 pt-2"
                    data-bs-toggle="tooltip"
                    title="月次請求売上をもとに月商達成手当の支給額と案件一覧を表示します。"
                >
                    <i class="bi bi-question-circle"></i>
                </a>
            </h5>
            @if ($canViewAllowanceManagement)
                <div class="d-flex align-items-center mb-3">
                    <a
                        class="btn btn-success btn-sm"
                        href="{{ route('admin.allowance_monthly_sales.export', array_filter(['month' => $month, 'company_code' => $selectedInvoiceCompanyCode], fn ($value) => filled($value))) }}"
                    >
                        <i class="bi bi-file-earmark-arrow-down-fill"></i> エクセル出力
                    </a>
                </div>
            @endif
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-bordered text-center align-middle allowance_table_month fs-90">
                    <thead class="table-light">
                        <tr>
                            <th>区分</th>
                            <th>請求売上金額</th>
                            <th>達成率</th>
                            <th>支給額</th>
                        </tr>
                    </thead>
                    @php
                        $allowanceMonthlySalesRows = collect($allowances)
                            ->values()
                            ->map(function ($row) {
                                $amountText = is_null($row->amount_min)
                                    ? ''
                                    : number_format($row->amount_min) . '万円以上';
                                $achievementRateText = is_null($row->achievement_rate)
                                    ? '-'
                                    : $row->achievement_rate . '%';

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
                                        'value' => $achievementRateText,
                                        'display' => $achievementRateText,
                                        'rowspan' => 1,
                                        'hidden' => false,
                                    ],
                                    [
                                        'column' => 3,
                                        'value' => number_format($row->payment) . '円',
                                        'display' => number_format($row->payment) . '円',
                                        'rowspan' => 1,
                                        'hidden' => false,
                                    ],
                                ];
                            })
                            ->all();

                        foreach ($allowanceMonthlySalesRows as $rowIndex => &$cells) {
                            foreach ($cells as $cellIndex => &$cell) {
                                if ($cell['hidden']) {
                                    continue;
                                }

                                $rowspan = 1;

                                for ($nextRowIndex = $rowIndex + 1; $nextRowIndex < count($allowanceMonthlySalesRows); $nextRowIndex++) {
                                    $nextCell = $allowanceMonthlySalesRows[$nextRowIndex][$cellIndex] ?? null;

                                    if (!$nextCell || $nextCell['hidden'] || $nextCell['value'] !== $cell['value']) {
                                        break;
                                    }

                                    $allowanceMonthlySalesRows[$nextRowIndex][$cellIndex]['hidden'] = true;
                                    $rowspan++;
                                }

                                $cell['rowspan'] = $rowspan;
                            }
                            unset($cell);
                        }
                        unset($cells);
                    @endphp
                    <tbody>
                        @forelse ($allowanceMonthlySalesRows as $allowanceMonthlySalesCells)
                            <tr>
                                @foreach ($allowanceMonthlySalesCells as $cell)
                                    @continue($cell['hidden'])
                                    <td @if($cell['rowspan'] > 1) rowspan="{{ $cell['rowspan'] }}" @endif>
                                        {{ $cell['display'] }}
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-muted py-3">支給ルールがありません。</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start pb-2 gap-2">
                    <div>
                        <h6 class="mb-0">評価対象期間: {{ $periodStart->format('Y-m-d') }} ～ {{ $periodEnd->format('Y-m-d') }}</h6>
                        <h6 class="mb-0">給与締切期間: {{ $salaryStart->format('Y-m-d') }} ～ {{ $salaryEnd->format('Y-m-d') }}</h6>                    </div>
                    <form method="GET" id="filterForm" class="d-flex align-items-center gap-2 me-2">
                        <input type="hidden" name="active_tab" value="monthly_sales">
                        @if (filled($selectedInvoiceCompanyCode))
                            <input type="hidden" name="company_code" value="{{ $selectedInvoiceCompanyCode }}">
                        @endif
                        <input
                            name="month"
                            id="month"
                            class="f-month-target form-control form-control-sm"
                            value="{{ $month }}"
                            onchange="document.getElementById('filterForm').submit()"
                            style="width: 100px;"
                        >
                    </form>
                </div>

                <div class="row text-center border rounded m-2 mb-3">
                    <div class="col my-2">
                        <h6 class="fw-bold">請求イニシャル合計</h6>
                        <span class="fw-medium">{{ number_format($invoiceCompaniesInitialTotal) }}円</span>
                    </div>
                    <div class="vr d-none d-md-block p-0"></div>
                    <div class="col my-2">
                        <h6 class="fw-bold">請求ランニング合計</h6>
                        <span class="fw-medium">{{ number_format($invoiceCompaniesRunningTotal) }}円</span>
                    </div>
                    <div class="vr d-none d-md-block p-0"></div>
                    <div class="col my-2">
                        <h6 class="fw-bold">請求売上金額</h6>
                        <span class="fw-medium">{{ number_format($totalBillingAmount ?? 0) }}円</span>
                    </div>
                    <div class="vr d-none d-md-block p-0"></div>
                    <div class="col my-2">
                        <h6 class="fw-bold">外注費+その他経費合計</h6>
                        <span class="fw-medium">{{ number_format($totalCostAmount) }}円</span>
                    </div>
                    <div class="vr d-none d-md-block p-0"></div>
                    <div class="col my-2">
                        <h6 class="fw-bold">
                            達成率
                            <a class="text-secondary ps-2 pt-2" data-bs-toggle="tooltip" title="達成率 = （請求売上金額（税込） - 外注費 - その他経費） ÷ 請求売上金額（税込） × 100">
                                <i class="bi bi-question-circle"></i>
                            </a>
                        </h6>
                        <span class="fw-medium">{{ number_format($avgAchievementRate, 1) }}%</span>
                    </div>
                    <div class="vr d-none d-md-block p-0"></div>
                    <div class="col my-2">
                        <h6 class="fw-bold">区分</h6>
                        <span class="fw-medium">{{ $matchedRule->kubun ?? '-' }}</span>
                    </div>
                    @if ($canViewAllowanceManagement)
                        <div class="vr d-none d-md-block p-0"></div>
                        <div class="col my-2">
                            <h6 class="fw-bold">支給額</h6>
                            <span class="fw-medium">
                                {{ isset($matchedRule->payment) && $matchedRule->payment !== null ? number_format($matchedRule->payment) . '円' : '-' }}
                            </span>
                        </div>
                    @endif
                </div>

                <div style="height:200px; overflow-y: auto;">
                    <div class="pb-2 d-flex  align-items-center gap-2 flex-wrap">
                        <div>
                            <h6 class="mb-0">外注案件一覧</h6>
                            <small class="text-muted">外注費またはその他経費を含む請求を表示しています。</small>
                        </div>
                        <a class="btn btn-outline-primary btn-sm" href="{{ route('order.project_list', $projectListQuery) }}">
                            対象案件一覧へ
                        </a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover text-center align-middle fs-90">
                            <thead class="table-light">
                                <tr>
                                    <th class="w-20">案件名</th>
                                    <th class="w-20">顧客名</th>
                                    <th class="w-15">請求月</th>
                                    <th class="w-15">外注費</th>
                                    <th class="w-15">その他経費</th>
                                    <th class="w-15">外注費+その他経費</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($outsourcingProjects as $project)
                                    <tr
                                        onclick="window.location='{{ route('order.project_detail', ['project' => $project->id]) }}'"
                                        style="cursor: pointer;"
                                        onmouseover="this.style.backgroundColor='#f5f5f5'"
                                        onmouseout="this.style.backgroundColor=''"
                                        title="クリックすると案件詳細を表示します"
                                    >
                                        <td class="text-start w-20">{{ \Illuminate\Support\Str::limit($project->project_name, 40, '...') }}</td>
                                        <td class="w-20">{{ $project->customer_name ?? '-' }}</td>
                                        <td class="w-15">{{ $project->billing_date ?? '-' }}</td>
                                        <td class="w-15">{{ number_format($project->outsourcing_cost ?? 0) }}円</td>
                                        <td class="w-15">{{ number_format($project->other_expenses ?? 0) }}円</td>
                                        <td class="w-15">{{ number_format(($project->outsourcing_cost ?? 0) + ($project->other_expenses ?? 0)) }}円</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-muted">対象の案件がありません。</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if (filled($selectedInvoiceCompanyCode))
                    <div class="mt-4">
                        <div class="d-flex justify-content-between align-items-center pb-2">
                            <div>
                                <h6 class="mb-0">請求内容</h6>
                                <small class="text-muted">選択した取引先の評価対象期間内の全請求明細です。</small>
                            </div>
                            <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.allowance_monthly_sales', ['month' => $month]) }}">
                                請求一覧に戻る
                            </a>
                        </div>

                        @if ($invoiceDetailsError)
                            <div class="alert alert-warning mb-0" role="alert">
                                {{ $invoiceDetailsError }}
                            </div>
                        @else
                            <div class="row text-center border rounded m-2 mb-3">
                                <div class="col my-2">
                                    <h6 class="fw-bold">取引先コード</h6>
                                    <span class="fw-medium">{{ $selectedInvoiceCompany?->company_code ?? $selectedInvoiceCompanyCode }}</span>
                                </div>
                                <div class="vr d-none d-md-block p-0"></div>
                                <div class="col my-2">
                                    <h6 class="fw-bold">取引先名</h6>
                                    <span class="fw-medium">{{ $selectedInvoiceCompany?->company_name ?? '取引先未登録' }}</span>
                                </div>
                                
                                <div class="vr d-none d-md-block p-0"></div>
                                <div class="col my-2">
                                    <h6 class="fw-bold">請求イニシャル金額</h6>
                                    <span class="fw-medium">{{ number_format($invoiceInitialTotal) }}円</span>
                                </div>
                                <div class="vr d-none d-md-block p-0"></div>
                                <div class="col my-2">
                                    <h6 class="fw-bold">請求ランニング金額</h6>
                                    <span class="fw-medium">{{ number_format($invoiceRunningTotal) }}円</span>
                                </div>
                                <div class="vr d-none d-md-block p-0"></div>
                                <div class="col my-2">
                                    <h6 class="fw-bold">請求売上金額（税込）</h6>
                                    <span class="fw-medium">{{ number_format($invoiceDetailsTotal) }}円</span>
                                </div>
                            </div>

                            <div style="height: 400px; overflow-y: auto;">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover text-center align-middle fs-90">
                                        <thead class="table-light">
                                            <tr>
                                                <th>請求日</th>
                                                <th>伝票番号</th>
                                                <th>請求種別</th>
                                                <th>商品コード</th>
                                                <th>商品名</th>
                                                <th>数量</th>
                                                <th>単価</th>
                                                <th>金額</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($invoiceDetails as $invoiceDetail)
                                                <tr>
                                                    <td>{{ $invoiceDetail->billing_date ?? '-' }}</td>
                                                    <td>{{ $invoiceDetail->document_number ?? '-' }}</td>
                                                    <td>{{ $invoiceDetail->billing_type_label ?? '-' }}</td>
                                                    <td>{{ $invoiceDetail->merchandise_code ?? '-' }}</td>
                                                    <td class="text-start">{{ $invoiceDetail->merchandise_name ?? '-' }}</td>
                                                    <td>{{ is_null($invoiceDetail->quantity) ? '-' : number_format($invoiceDetail->quantity) }}</td>
                                                    <td>{{ is_null($invoiceDetail->unit_price) ? '-' : number_format($invoiceDetail->unit_price) . '円' }}</td>
                                                    <td>{{ is_null($invoiceDetail->amount) ? '-' : number_format($invoiceDetail->amount) . '円' }}</td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="8" class="text-muted">この取引先の請求データがありません。</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="mt-4">
                        <div class="d-flex justify-content-between align-items-center pb-2">
                            <div>
                                <h6 class="mb-0">請求一覧</h6>
                                <small class="text-muted">評価対象期間の全請求を取引先ごとに集計しています。</small>
                            </div>
                        </div>

                        @if ($invoiceCompaniesError)
                            <div class="alert alert-warning mb-0" role="alert">
                                {{ $invoiceCompaniesError }}
                            </div>
                        @else
                            <div style="height: 400px; overflow-y: auto;">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover text-center align-middle fs-90">
                                        <thead class="table-light">
                                            <tr>
                                                <th class="w-15">取引先コード</th>
                                                <th class="w-30">取引先名</th>
                                                <th class="w-15">イニシャル合計</th>
                                                <th class="w-15">ランニング合計</th>
                                                <th class="w-15">請求合計</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($invoiceCompanies as $invoiceCompany)
                                                <tr
                                                    onclick="window.location='{{ route('admin.allowance_monthly_sales', ['month' => $month, 'company_code' => $invoiceCompany->company_code]) }}'"
                                                    style="cursor: pointer;"
                                                    title="クリックするとこの取引先の請求内容を表示します"
                                                >
                                                    <td>{{ $invoiceCompany->company_code ?? '-' }}</td>
                                                    <td class="text-start">{{ $invoiceCompany->company_name ?? '取引先未登録' }}</td>
                                                    <td>{{ number_format($invoiceCompany->initial_total ?? 0) }}円</td>
                                                    <td>{{ number_format($invoiceCompany->running_total ?? 0) }}円</td>
                                                    <td>{{ number_format($invoiceCompany->total_amount ?? 0) }}円</td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="8" class="text-muted">評価対象期間の請求データがありません。</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
