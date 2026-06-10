@extends('layouts.base')

@section('title', '全体売上集計')
@section('main_button')
        <a class="btn btn-primary me-3" href="{{ route('order.sale_tally_running') }}">ランニング表示に切替え</a>
@endsection

@php
    use Carbon\Carbon;
@endphp

@section('content')
    <div class="py-3 container-fluid">
        <div class="row">
            <!-- 左側：カード -->
            <div class="col-2">
                @php
                    $cards = [
                        ['title' => '先月の売上', 'value' => $lastMonthSales, 'tooltip' => '先月の完了案件'],
                        ['title' => '今月の売上見込み', 'value' => $thisMonthSalesForecast, 'tooltip' => '今月の未完了案件'],
                        ['title' => '来月の売上見込み', 'value' => $nextMonthSalesForecast, 'tooltip' => '来月の請求予定案件'],
                        ['title' => '今期の累計売上', 'value' => $currentYearOrderAmount, 'tooltip' => '今期完了案件の請求金額'],
                    ];
                @endphp

                @foreach ($cards as $card)
                    <div class="mb-4">
                        <div class="card h-100 shadow-sm border rounded bg-white">
                            <div class="card-header fw-bold" style="background-color:rgb(231, 240, 250);">
                                {{ $card['title'] }}
                                <a class="text-muted ms-1" data-bs-toggle="tooltip" title="{{ $card['tooltip'] }}">
                                    <i class="bi bi-question-circle"></i>
                                </a>
                            </div>
                            <div class="card-body py-4">
                                <div class="text-center">
                                    <p class="fs-4 fw-bold mb-0">{{ number_format($card['value']) }} 円</p>
                                    <!-- 今後実装したい
                                    <p class="fs-6 text-muted text-end mt-2 mb-0">
                                        前年比 +12.5% <i class="bi bi-arrow-up text-success"></i>
                                    </p> -->
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="col-10">
                <!-- 右上：グラフ -->
                <div class="card shadow">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="ms-3 mt-3">月別売上 【{{ Carbon::parse($report_start)->format('Y年m月d日') }} ～ {{ Carbon::parse($report_end)->format('Y年m月d日') }}】</h5>
                        <form method="GET" class="d-flex align-items-center mt-3" action="{{ route('order.sale_tally_all') }}">
                            @php
                                $start_year = 2023;
                                $now = now();
                                $now_year = $now->year;
                                $now_month = $now->month;
                                $base_year = ($now_month >= 9) ? $now_year : $now_year -1;
                            @endphp

                            <select name="select_year" id="year" class="form-select form-select-sm mx-3" onchange="this.form.submit()">
                                <option value="{{ $base_year }}">年度選択</option>
                                @for ($year = $start_year; $year <= $base_year; $year++)
                                    <option value="{{ $year }}" @selected(request('select_year') == $year)>{{ $year }}年度</option>
                                @endfor
                            </select>
                        </form>
                    </div>
                    <div class="d-flex justify-content-center align-items-center mb-3">
                        <canvas id="graph_chart" class="w-50 h-50"></canvas>
                    </div>
                </div>
                <!-- 右下：テーブル -->
                <div class="card shadow mt-4">
                    <div class='d-flex justify-content-between align-items-center'>
                        <h5 class="ms-3 mt-3"><span class="px-1">{{ $select_month }}</span>請求予定案件</h5>
                        <form method="GET" action="{{ route('order.sale_tally_all') }}" class="d-flex align-items-center mt-3 mx-3">
                            @php
                                // select_month で選択した年月を value に出力
                                $value_month = request('select_month', \Carbon\Carbon::now()->format('Y-m'));
                            @endphp
                            <input type="text" name="select_month" value="{{ $value_month }}" class="form-control form-control-sm me-2 f-month w-75" onchange="this.form.submit()">
                        </form>
                    </div>
                    <div class="table-responsive pt-3 pe-3 ps-3 pb-1">
                        <table class="table text-center table-sm fs-7 table-bordered text-nowrap w-100">
                            <thead class="table-success lh-lg">
                                <tr>
                                    <th style="width: 20%;">顧客名</th>
                                    <th style="width: 20%;">案件名</th>
                                    <th style="width: 10%;">担当</th>
                                    <th style="width: 10%;">受注日</th>
                                    <th style="width: 10%;">受注金額</th>
                                    <th style="width: 10%;">営業割合</th>
                                    <th style="width: 10%;">技術割合</th>
                                    <th style="width: 10%;">請求予定日</th>
                                    <th style="width: 10%;">編集</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($projects as $project)
                                    <tr>
                                        <td>{{ $project->customer_name }}</td>
                                        <td>{{ $project->project_name }}</td>
                                        <td>{{ $project->last_name ?? '未登録' }}</td>
                                        <td>{{ $project->order_date }}</td>
                                        <td>{{ number_format($project->estimate_money) }}</td>
                                        <td>{{ is_null($project->sales_ratio) ? '' : $project->sales_ratio . '%' }}</td>
                                        <td>{{ is_null($project->tech_ratio) ? '' : $project->tech_ratio . '%' }}</td>
                                        <td>{{ $project->scheduled_billing }}</td>
                                        <td><a href="{{ route('order.project_edit', ['project' => $project->project_id]) }}" target="_blank"><i class="bi bi-pencil-square fs-6 project_cursor_change"></i></a></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center text-muted">今月は請求予定の案件がありません</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-center">
                        {{ $projects->appends(request()->query())->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const ctx = document.getElementById('graph_chart').getContext('2d');
            const graph_estimate =@json($graph_estimate);
            const graph_billing =@json($graph_billing);

            const labels = ['9月','10月','11月','12月','1月','2月','3月','4月','5月','6月','7月','8月'];

            const data = {
                labels: labels,
                datasets: [{
                    label: '見積金額(未完了案件)',
                    data: graph_estimate,
                    backgroundColor: 'rgba(75, 192, 192, 0.3)',
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 1
                },
                {
                    label: '請求金額(完了案件)',
                    data: graph_billing,
                    backgroundColor: 'rgba(255, 99, 132, 0.3)',
                    borderColor: 'rgba(255, 99, 132, 1)',
                    borderWidth: 1
                }]
            };

            const config = {
                type: 'bar',
                data: data,
                options: {
                    responsive: true,
                    interaction: {
                        mode: 'index',
                        intersect: false
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value){
                                    return value.toLocaleString();
                                }
                            }
                        }
                    }
                }
            };
            const graph_chart = new Chart(ctx, config);
        });
    </script>
@endsection
