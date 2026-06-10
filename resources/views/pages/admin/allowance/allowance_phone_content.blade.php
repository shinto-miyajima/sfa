<div class="container-fluid">
    <div class="d-flex justify-content-end align-items-center ">
        @if ($canViewAllowanceManagement)
            <div class="d-flex align-items-center mb-3">
                <a class="btn btn-success btn-sm" href="{{ route('admin.allowance.export', ['month' => request('month', now()->format('Y-m'))]) }}">
                    <i class="bi bi-file-earmark-arrow-down-fill"></i> エクセル出力
                </a>
            </div>
        @endif
    </div>
    <div class="mb-4">
        <div class="d-flex justify-content-between align-items-center pb-2 mb-0">
            <h5 class="mb-0 fs-80">携帯電話補助手当の支給対象一覧<a class="text-secondary ps-2 pt-2" data-bs-toggle="tooltip" title="※勤務6ヵ月以上の社員を支給対象とする手当とする。
            ※個人目標設定値、見積書提出実績および見積書金額実績は、日報システム「案件」内の「月次集計表」に基づき評価する。"><i class="bi bi-question-circle"></i></a></h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-bordered text-center align-middle allowance_table_month fs-90">
                    <thead class="table-light">
                        <tr>
                            <th>区分</th>
                            <th>実績：見積書作成数達成率</th>
                            <th>実績：見積書金額達成率</th>
                            <th>支給額（月額）</th>
                        </tr>
                    </thead>
                    @php
                        $allowanceRows = collect($allowances)->values()->map(function ($row) {
                            $paymentText = number_format($row->payment) . '円';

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
                                    'value' => (string) $row->estimate_count_text,
                                    'display' => $row->estimate_count_text,
                                    'rowspan' => 1,
                                    'hidden' => false,
                                ],
                                [
                                    'column' => 2,
                                    'value' => (string) $row->estimate_amount_text,
                                    'display' => $row->estimate_amount_text,
                                    'rowspan' => 1,
                                    'hidden' => false,
                                ],
                                [
                                    'column' => 3,
                                    'value' => $paymentText,
                                    'display' => $paymentText,
                                    'rowspan' => 1,
                                    'hidden' => false,
                                ],
                            ];
                        })->all();

                        foreach ($allowanceRows as $rowIndex => &$cells) {
                            foreach ($cells as $cellIndex => &$cell) {
                                if ($cell['hidden']) {
                                    continue;
                                }

                                $rowspan = 1;

                                for ($nextRowIndex = $rowIndex + 1; $nextRowIndex < count($allowanceRows); $nextRowIndex++) {
                                    $nextCellIndex = null;

                                    foreach ($allowanceRows[$nextRowIndex] as $candidateIndex => $candidate) {
                                        if ($candidate['column'] === $cell['column']) {
                                            $nextCellIndex = $candidateIndex;
                                            break;
                                        }
                                    }

                                    if ($nextCellIndex === null) {
                                        break;
                                    }

                                    $nextCell = $allowanceRows[$nextRowIndex][$nextCellIndex];

                                    if (
                                        $nextCell['hidden'] ||
                                        $nextCell['value'] !== $cell['value']
                                    ) {
                                        break;
                                    }

                                    $allowanceRows[$nextRowIndex][$nextCellIndex]['hidden'] = true;
                                    $rowspan++;
                                }

                                $cell['rowspan'] = $rowspan;
                            }
                            unset($cell);
                        }
                        unset($cells);
                    @endphp
                    <tbody>
                        @foreach($allowanceRows as $allowanceCells)
                        <tr>
                            @foreach($allowanceCells as $cell)
                                @continue($cell['hidden'])
                                <td
                                    @if($cell['rowspan'] > 1) rowspan="{{ $cell['rowspan'] }}" @endif
                                >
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
            <div>
                <h6 class="mb-0">評価対象期間: {{ $start->format('Y-m-d') }} ～ {{ $end->format('Y-m-d') }}</h6>
                <h6 class="mb-0">給与締切期間: {{ $salaryStart->format('Y-m-d') }} ～ {{ $salaryEnd->format('Y-m-d') }}</h6>
            </div>
            <form method="GET" id="monthForm" class="d-flex align-items-center me-2 ">
                <input 
                    name="month"
                    id="month"
                    class="f-month-target form-control form-control-sm"
                    value="{{ request('month', now()->format('Y-m')) }}"
                    onchange="document.getElementById('monthForm').submit()"
                    style="width: 100px;"
                >
            </form>
        </div>
        <div style="height: 400px; overflow-y: auto;">
            <div class="table-responsive">
                <table class="table table-bordered table-hover text-center align-middle fs-90">
                    <thead class="table-light">
                        <tr class="">
                            <th>見積作成</th>
                            <th colspan="2">全体目標</th>
                            <th colspan="2">個人目標</th>
                            <th colspan="4">
                                実績
                                <a class="text-secondary ps-2 pt-3" data-bs-toggle="tooltip" title="再発行の案件以外期間内すべての案件が対象です。"><i class="bi bi-question-circle"></i></a>
                            </th>
                            <th rowspan="2">
                                区分
                                <a class="text-secondary ps-2 pt-3" data-bs-toggle="tooltip" title="全体目標と個人目標が同じ場合はB評価が上限です。個人目標が全体目標より大きい場合は上限をはありません。個人目標が全体目標より小さい場合はC評価が上限です。"><i class="bi bi-question-circle"></i></a>
                            </th>
                            @if ($canViewAllowanceManagement)
                                <th rowspan="2">
                                    支給額
                                </th>
                            @endif
                        </tr>
                        <tr>
                            <th>名前</th>
                            <th>作成数</th>
                            <th>金額</th>
                            <th>作成数</th>
                            <th>金額</th>
                            <th>作成数</th>
                            <th>
                                作成数達成率
                                <a class="text-secondary ps-2 pt-2" data-bs-toggle="tooltip" title="(実績作成数 ÷ 個人目標作成数) × 100"><i class="bi bi-question-circle"></i></a>
                            </th>
                            <th>金額</th>
                            <th>
                                金額達成率
                                <a class="text-secondary ps-2 pt-2" data-bs-toggle="tooltip" title="(実績金額 ÷ 個人目標金額) × 100"><i class="bi bi-question-circle"></i></a>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($results as $row)
                        {{-- 実績として数えた案件を、同じ条件の案件一覧へすぐ確認できるように行全体をクリック可能にする --}}
                        <tr
                            onclick="window.location='{{ $row->project_list_url }}'"
                            style="cursor: pointer;"
                            title="クリックすると案件一覧を表示します"
                        >
                            <td>{{ $row->user_name }}</td>
                            <td>{{ $row->global_target_count }}</td>
                            <td>{{ number_format($row->global_target_amount) }}</td>
                            <td>{{ $row->personal_target_count }}</td>
                            <td>{{ number_format($row->personal_target_amount) }}</td>
                            
                            <td>{{ $row->result_count }}</td>
                            <td>{{ $row->result_count_achievement_rate }}</td>
                            <td>{{ number_format($row->result_amount) }}</td>
                            <td>{{ $row->result_amount_achievement_rate }}</td>
                            <td @if($row->is_trial_period ?? false) title="試用期間中です" data-bs-toggle="tooltip" @endif>
                                {{ $row->category }}
                            </td>
                            @if ($canViewAllowanceManagement)
                                <td @if($row->is_trial_period ?? false) title="試用期間中です" data-bs-toggle="tooltip" @endif>
                                    {{ ($row->is_trial_period ?? false) || $row->reward === null ? '-' : number_format($row->reward) . '円' }}
                                </td>
                            @endif
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
