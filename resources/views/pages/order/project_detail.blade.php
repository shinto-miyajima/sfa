@extends('layouts.base')
@section('title', '受注案件詳細')

@section('main_button')
        <a href="{{ route('order.project_edit',['project' => $project->id]) }}" class="btn btn-primary">案件情報の編集</a>
@endsection

@section('content')

<style>
.table-custom {
    border-collapse: separate;
    border-spacing: 0 0.5rem;
}

.table-custom,
.table-custom thead,
.table-custom tbody,
.table-custom th,
.table-custom tr,
.table-custom td {
    background-color: white !important;
}
</style>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        const userYears = {};

        // 各ユーザーの年を取得
        document.querySelectorAll(".currentYear").forEach(el => {
            const userId = el.dataset.userId;
            userYears[userId] = parseInt(el.textContent, 10);
            if (isNaN(currentYear)) {
            currentYear = new Date().getFullYear();
        }
            updateUserData(userId, currentYear);
        });

        // prevYearボタンの処理
        document.querySelectorAll(".prevYear").forEach(button => {
            button.addEventListener("click", function () {
                const userId = this.dataset.userId;
                userYears[userId]--;
                updateYearDisplay(userId);
                updateUserData(userId, userYears[userId]);
            });
        });

        // nextYearボタンの処理
        document.querySelectorAll(".nextYear").forEach(button => {
            button.addEventListener("click", function () {
                const userId = this.dataset.userId;
                userYears[userId]++;
                updateYearDisplay(userId);
                updateUserData(userId, userYears[userId]);
            });
        });

        // 年を表示
        function updateYearDisplay(userId) {
            document.querySelector(`.currentYear[data-user-id="${userId}"]`).textContent = userYears[userId];
        }

        // ユーザーデータを更新
        function updateUserData(userId, year) {
            const projectId = {{ $project->id }};
            fetch(`/order/project/detail/${projectId}/work-data?user_id=${userId}&year=${year}`)
                .then(response => response.json())
                .then(data => {
                    // console.log(data);

                    //営業
                    // 累計作業時間を更新
                    document.querySelector(`.totalWorkHours[data-user-id="${userId}"]`).textContent = `${data.totalWorkHours}`;

                    // 月別作業時間を更新
                    document.querySelectorAll(`.monthlyHours[data-user-id="${userId}"]`).forEach(td => {
                        const month = td.dataset.month;
                        td.textContent = `${data.monthlyWorkHours[month] || '-'}`;
                    });
                })
                .catch(error => console.error("データ取得エラー:", error));
        }
    });

    document.addEventListener("DOMContentLoaded", function () {
        const userYears = {};

        // 各ユーザーの年を取得
        document.querySelectorAll(".currentYear").forEach(el => {
            const userId = el.dataset.userId;
            userYears[userId] = parseInt(el.textContent, 10);
            if (isNaN(currentYear)) {
            currentYear = new Date().getFullYear();
        }
            updateUserData(userId, currentYear);
        });

        // prevYearボタンの処理
        document.querySelectorAll(".prevYear").forEach(button => {
            button.addEventListener("click", function () {
                const userId = this.dataset.userId;
                userYears[userId]--;
                updateYearDisplay(userId);
                updateUserData(userId, userYears[userId]);
            });
        });

        // nextYearボタンの処理
        document.querySelectorAll(".nextYear").forEach(button => {
            button.addEventListener("click", function () {
                const userId = this.dataset.userId;
                userYears[userId]++;
                updateYearDisplay(userId);
                updateUserData(userId, userYears[userId]);
            });
        });

        // 年を表示
        function updateYearDisplay(userId) {
            document.querySelector(`.currentYear[data-user-id="${userId}"]`).textContent = userYears[userId];
        }

        // ユーザーデータを更新
        function updateUserData(userId, year) {
            const projectId = {{ $project->id }};
            fetch(`/order/project/detail/${projectId}/work-data?user_id=${userId}&year=${year}`)
                .then(response => response.json())
                .then(data => {
                    console.log(data);
                    //ここから技術
                    // 累計作業時間を更新技術
                    if (data.totalWorkHours_t && data.totalWorkHours_t[userId]) {
                        const totalTime = data.totalWorkHours_t[userId];
                        document.querySelector(`.totalWorkHours_t[data-user-id="${userId}"]`).textContent = totalTime;
                    } else {
                        document.querySelector(`.totalWorkHours_t[data-user-id="${userId}"]`).textContent = '--';
                    }

                    // 月別作業時間を更新技術
                    if (data.monthlyWorkHours_t && data.monthlyWorkHours_t[userId]) {
                        const monthlyData = data.monthlyWorkHours_t[userId];

                        document.querySelectorAll(`.monthlyHours_t[data-user-id="${userId}"]`).forEach(td => {
                            const month = Number(td.dataset.month); // 月を数値として取得
                            const time = monthlyData[month] ?? '00:00'; // 月別作業時間を取得（ない場合は '0時間0分'）
                            td.textContent = time; // 作業時間を表示
                        });
                    } else {
                        document.querySelectorAll(`.monthlyHours_t[data-user-id="${userId}"]`).forEach(td => {
                            td.textContent = '00:00'; // 月別作業時間がない場合は0で表示
                        });
                    }
                })
                .catch(error => console.error("データ取得エラー:", error));
        }
    });

    //DB操作後ページバックした時にactiveにするタブを判別する
    document.addEventListener('DOMContentLoaded', function () {
        var activeTabId = '{{ session("active_tab") }}';
        if (activeTabId) {
            var activeButton = document.querySelector(`button[data-bs-target="#${activeTabId}"]`);
            var activePane = document.getElementById(activeTabId);
            var navButtons = document.querySelectorAll('.nav-link');

            if (activeButton && activePane) {
                //タブとボタンからクラス:activeを削除する
                document.querySelectorAll('.tab-pane').forEach(pane => pane.classList.remove('active', 'show'));
                navButtons.forEach(nav => nav.classList.remove('active'));

                //選択されたタブとボタンにクラス:activeを追加する
                activeButton.classList.add('active');
                activePane.classList.add('active', 'show');
            }
        }
    });

</script>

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

<nav class="rounded-top bg-secondary-subtle w-100 mt-3">
    <div class="nav nav-underline gap-0">
        <button class="nav-link main_nav rounded-top-1 fw-bold w-15 text-secondary active" data-bs-toggle="tab" data-bs-target="#tab-1" role="tab" aria-selected="true">案件詳細</button>
        <button class="nav-link main_nav rounded-top-1 fw-bold w-15 text-secondary" data-bs-toggle="tab" data-bs-target="#tab-2" role="tab" aria-selected="false">進行状況・懸念設定</button>
        <button class="nav-link main_nav rounded-top-1 fw-bold w-15 text-secondary" data-bs-toggle="tab" data-bs-target="#tab-3" role="tab" aria-selected="false">作業記録</button>
        <button class="nav-link main_nav rounded-top-1 fw-bold w-15 text-secondary" data-bs-toggle="tab" data-bs-target="#tab-4" role="tab" aria-selected="false">見積書PDF</button>
        <button class="nav-link main_nav rounded-top-1 fw-bold w-15 text-secondary" data-bs-toggle="tab" data-bs-target="#tab-5" role="tab" aria-selected="false">請求書PDF</button>
        <button class="nav-link main_nav rounded-top-1 fw-bold w-15 text-secondary" data-bs-toggle="tab" data-bs-target="#tab-6" role="tab" aria-selected="false">ログ</button>
    </div>
</nav>

<div class="card shadow h-auto p-0 mb-3 tab-content">

    <div class="card card-body tab-pane fade show active" id="tab-1">
        <!-- 進行・懸念案件情報 -->
        <div class="fw-bold text-muted">
            <h5 class="fw-bold border-bottom">進行・懸念案件<span class="text-secondary">&nbsp;-状況</span></h5>
            <div class="container mt-4">
                <div class="row mb-3">
                    <div class="col-2">
                        <label for="datail_state">進行状況</label>
                        @php
                            $detail_state = [0=>'開始前', 1=>'進行中', 2=>'停滞中', 3=>'完了']
                        @endphp
                        <input id="datail_state" class="form-control" value="{{ $detail ? $detail_state[$detail->state] : '' }}" disabled>
                    </div>
                    <div class="col-1 d-flex flex-column">
                        <label>懸念案件</label>
                        <input type="checkbox" class="form-check-input project_edit_checkbox mt-2" {{ $detail && $detail->is_worry == 1 ? 'checked' : '' }} disabled>
                    </div>
                    <div class="col-6">
                        <label>懸念案件理由</label>
                        <textarea rows="3" class="form-control" disabled>{{ $detail ? $detail->worry_note : '' }}</textarea>
                    </div>
                    <div class="col-3"></div>
                </div>
            </div>
        </div>

        <!-- 案件情報 -->
        <fieldset class="mt-4 mb-4 fw-bold text-muted">
            <h5 class="fw-bold border-bottom mt-2">案件情報</h5>
            <div class="container mt-4">
                <div class="row">
                    <div class="col-3">
                        <label for="clientNo">顧客No</label>
                        <input id="clientNo" class="form-control" value="{{ $detail ? $detail->customer_no : '' }}" disabled>
                    </div>
                    <div class="col-6">
                        <label for="clientName">顧客名</label>
                        <input id="clientName" class="form-control" value="{{ $detail ? $detail->customer_name : '' }}" disabled>
                    </div>
                    <div class="col-3"></div>
                </div>
                <div class="row mt-4">
                    <div class="col-3">
                        <label for="estimateNo">見積No</label>
                        <input id="estimateNo" class="form-control" value="{{ $detail ? $detail->estimate_no : '' }}" disabled>
                    </div>
                    <div class="col-3">
                        <label for="estimateAmount_id">見積金額</label>
                        <input id="estimateAmount_id" class="form-control" value="{{ $detail ? number_format($detail->estimate_money) : '' }}&nbsp;円" disabled>
                    </div>
                    <div class="col-3">
                        <label for="estimate_create_date">見積作成日</label>
                        <input id="estimate_create_date" class="form-control" value="{{ $detail ? $detail->estimate_create_date : '' }}" disabled>
                    </div>
                    <div class="col-3"></div>
                </div>
                <div class="row mt-4">
                    <div class="col-9">
                        <label for="projectName">案件名</label>
                        <input id="projectName" class="form-control" value="{{ $detail ? $detail->project_name : '' }}" disabled>
                    </div>
                    <div class="col-3"></div>
                </div>
                <div class="row mt-4">
                    <div class="col-3">
                        <label for="sales_charge">担当</label>
                        <input id="sales_charge" class="form-control" value="{{ $assignee->last_name?? '' }} {{ $assignee->first_name ?? ''}}" disabled>
                    </div>
                    <div class="col-3">
                        <label for="contract">成約状況</label>
                        @php
                            $accept = [NULL => '未確認', 0=>'継続', 1=>'成約', 2=>'失注', 3=>'予算']
                        @endphp
                        <input id="contract" class="form-control" value="{{ $detail ? ($accept[$detail->accept] ?? '') : '' }}" disabled>
                    </div>
                    <div class="col-3">
                        <label for="first_or_reissue">見積書区分</label>
                            @php
                                $first_or_reissue = [NULL => '未確認', 1=>'初回', 2=>'再発行']
                            @endphp
                        <input id="first_or_reissue" class="form-control" value="{{ $detail ? ($first_or_reissue[$detail->first_or_reissue] ?? '') : '' }}" disabled>
                    </div>
                    <div class="col-3"></div>
                </div>
                <div class="row mt-4">
                    <div class="col-3">
                        @php
                            // 見積書
                            $pdfPath_1 = 'upload/quotation_' . $project->id . '.pdf';
                            $pdfPath_2 = 'upload/見積書_' . $project->estimate_no . '.pdf';
                            $pdfPath = null;

                            if (Storage::disk('public')->exists($pdfPath_1)) {
                                $pdfPath = $pdfPath_1;
                            } elseif (Storage::disk('public')->exists($pdfPath_2)) {
                                $pdfPath = $pdfPath_2;
                            }

                            // 請求書
                            $invoicePath = 'upload/請求書_' . $project->estimate_no . '.pdf';
                        @endphp

                        @if ($pdfPath && Storage::disk('public')->exists($pdfPath))
                            <div class="mb-3">
                                <a href="{{ asset('/secure-download/' . $pdfPath) }}" target="_blank" class="btn btn-link">
                                    <i class="bi bi-file-earmark-pdf"></i> 現在の見積書を確認
                                </a>
                            </div>
                        @endif

                        @if ($invoicePath && Storage::disk('public')->exists($invoicePath))
                            <div class="mb-3">
                                <a href="{{ asset('/secure-download/' . $invoicePath) }}" target="_blank" class="btn btn-link">
                                    <i class="bi bi-file-earmark-pdf"></i> 現在の請求書を確認
                                </a>
                            </div>
                        @endif
                    </div>
                    <div class="col-3"></div>
                    <div class="col-6"></div>
                </div>
            </div>
        </fieldset>

        <!-- 営業部-受注登録 -->
        <fieldset class="mt-4 fw-bold text-muted">
            <h5 class="fw-bold border-bottom mt-4">営業部<span class="text-secondary">&nbsp;-受注登録</span></h5>
            <div class="container mt-4">
                <div class="row">
                    <div class="col-3">
                        <label for="contractDay">受注日</label>
                        <input id="contractDay" class="form-control" value="{{ $detail ? $detail->order_date : '' }}" disabled>
                    </div>
                    <div class="col-3">
                        <label for="order_entry_date">受注表登録日</label>
                        <input id="order_entry_date" class="form-control" value="{{ $detail ? $detail->order_entry_date : '' }}" disabled>
                    </div>
                    <div class="col-6"></div>
                </div>
                <div class="row mt-3">
                    <div class="col-3">
                        <label for="">外注費</label>
                        <input id="outsourcing_cost" class="form-control text-end" value="{{ $detail ? number_format($detail->outsourcing_cost) : '' }}&nbsp;円" disabled>
                    </div>
                    <div class="col-3">
                        <label for="">その他経費</label>
                        <input id="other_expenses" class="form-control text-end" value="{{ $detail ? number_format($detail->other_expenses) : '' }}&nbsp;円" disabled>
                    </div>
                    <div class="col-3">
                        <label for="">見積利益</label>
                        {{-- 見積利益はDB保存せず、見積金額から差し引いて表示する --}}
                        <input id="profit" class="form-control text-end" value="{{ $detail ? number_format($detail->profit) : '' }}&nbsp;円" disabled>
                    </div>
                    <div class="col-3"></div>
                </div>
                <div class="row mt-4">
                    <div class="col-3">
                        <label>作業割合</label>
                    </div>
                    <div class="col-9"></div>
                </div>
                <div class="row">
                    <div class="col-9 d-flex align-items-center">
                        <span>【営業部】：</span>
                        <input class="form-control w-15 text-end" id="salse_id" value="{{ $detail ? number_format($detail->sales_money) : '' }}&nbsp;円" disabled>
                        <input class="form-control w-15 text-end mx-3" id="salsePercent_id" value="{{ $detail ? $detail->sales_ratio : '' }}&nbsp;％" disabled>
                        <span>【技術部】：</span>
                        <input class="form-control w-15 text-end" id="technology_id" value="{{ $detail ? number_format($detail->tech_money) : '' }}&nbsp;円" disabled>
                        <input class="form-control w-15 text-end mx-3" id="technologyPercent_id" value="{{ $detail ? $detail->tech_ratio : '' }}&nbsp;％" disabled>
                    </div>
                </div>
                <div class="row mt-4">
                    <div class="col-3">
                        <label for="deadline">納期（納品予定日）</label>
                        <input id="deadline" class="form-control" value="{{ $detail ? $detail->scheduled_delivery : '' }}" disabled>
                    </div>
                    <div class="col-3">
                        <label for="scheduled_billing">請求予定月</label>
                        <input id="scheduled_billing" class="form-control" value="{{ $detail ? $detail->scheduled_billing : '' }}" disabled>
                    </div>
                    <div class="col-6"></div>
                </div>
            </div>
        </fieldset>

        <!-- 技術部-受注後に入力 -->
        <fieldset class="mt-4 fw-bold text-muted">
            <h5 class="fw-bold border-bottom mt-4">技術部<span class="text-secondary">&nbsp;-受注後に入力</span></h5>
            <div class="container mt-4">
                <div class="row">
                    <div class="col-3">
                        <label for="own_deadline">社内納期</label>
                        <input id="own_deadline" class="form-control" value="{{ $detail ? $detail->own_deadline : '' }}" disabled>
                    </div>
                    <div class="col-3">
                        <label for="order_sheet_received">受注管理表受理日</label>
                        <input id="order_sheet_received" class="form-control" value="{{ $detail ? $detail->order_sheet_received : '' }}" disabled>
                    </div>
                    <div class="col-3">
                        <label for="targerTime_id">目標作業時間</label>
                        <input id="targerTime_id" class="form-control" value="{{ $detail ? sprintf('%02d:%02d', floor($detail->target_work_time / 60), $detail->target_work_time % 60) : '' }}" disabled>
                    </div>
                    <div class="col-3"></div>
                </div>
                <div class="row mt-4">
                    <div class="col-2"><label for="technology_charge">技術担当者</label></div>
                    <div class="col-2"><label for="ratio">作業割合（％）</label></div>
                    <div class="col-2"><label for="money">金額（円）</label></div>
                    <div class="col-2"><label for="plan_time">予定工数</label></div>
                    <div class="col-2"><label for="actual_time">実績工数</label></div>
                </div>
                @foreach($detail_tech as $val)
                <div class="row">
                    <div class="col-2 mb-3">
                        <input id="technology_charge" class="form-control" value="{{ $val->last_name }}{{ $val->first_name }}" disabled>
                    </div>
                    <div class="col-2">
                        <input id="ratio" class="form-control text-end" value="{{ $val->ratio }}&nbsp;％" disabled>
                    </div>
                    <div class="col-2">
                        <input id="money" class="form-control text-end" value="{{ number_format($val->money) }}&nbsp;円" disabled>
                    </div>
                    <div class="col-2">
                        <input id="plan_time" class="form-control text-end" value="{{ sprintf('%02d:%02d', floor($val->target_work_time / 60), $val->target_work_time % 60) }}" disabled>
                    </div>
                    <div class="col-2">
                        <input id="actual_time" class="form-control text-end" value="{{ $totalWorkHours_t[$val->user_id] ?? '00:00' }}" disabled>
                    </div>
                </div>
                @endforeach
                <div class="row mt-2">
                    <div class="col-3">
                        <label for="own_reporter">社内納期ホウレンソウ担当者</label>
                        <input id="own_reporter" class="form-control" value="{{ $detail ? trim(($detail->own_last_name ?? '') . ' ' . ($detail->own_first_name ?? '')) : '' }}" disabled>
                    </div>
                    <div class="col-3">
                        <label for="customer_reporter">客先納期ホウレンソウ担当者</label>
                        <input id="customer_reporter" class="form-control" value="{{ $detail ? trim(($detail->customer_last_name ?? '') . ' ' . ($detail->customer_first_name ?? '')) : '' }}" disabled>
                    </div>
                    <div class="col-3"></div>
                    <div class="col-3"></div>
                </div>
                <div class="row mt-4">
                    <div class="col-3">
                        <label>案件区分</label>
                    </div>
                    <div class="col-3"></div>
                    <div class="col-3"></div>
                    <div class="col-3"></div>
                </div>
                <div class="row mt-1">
                    <div class="col-12">
                        @php
                            $categories = $detail_category->pluck('category_id')->toArray();
                        @endphp
                        <input type="checkbox" class="form-check-input project_edit_checkbox mx-1" {{ in_array(1, $categories) ? 'checked' : '' }} disabled><label>制作</label>
                        <input type="checkbox" class="form-check-input project_edit_checkbox ms-4 mx-1" {{ in_array(2, $categories) ? 'checked' : '' }} disabled><label>開発</label>
                        <input type="checkbox" class="form-check-input project_edit_checkbox ms-4 mx-1" {{ in_array(3, $categories) ? 'checked' : '' }} disabled><label>作業</label>
                        <input type="checkbox" class="form-check-input project_edit_checkbox ms-4 mx-1" {{ in_array(4, $categories) ? 'checked' : '' }} disabled><label>ランニング</label>
                        <input type="checkbox" class="form-check-input project_edit_checkbox ms-4 mx-1" {{ in_array(5, $categories) ? 'checked' : '' }} disabled><label>その他</label>
                    </div>
                </div>
            </div>
        </fieldset>

        <!-- 技術部-作業入力 -->
        <fieldset class="mt-4 fw-bold text-muted">
            <h5 class="fw-bold border-bottom mt-4">技術部<span class="text-secondary">&nbsp;-作業入力</span></h5>
            <div class="container mt-4">
                <div class="row mb-3">
                    <div class="col-3">
                        <label>技術部作業なし</label>
                        <input type="checkbox" class="form-check-input project_edit_checkbox ms-2" {{ $detail->tech_start === '1000-01-01' ? 'checked' : '' }} disabled>
                    </div>
                    <div class="col-3"></div>
                    <div class="col-3"></div>
                    <div class="col-3"></div>
                </div>
                <div class="row mb-3">
                    <div class="col-3">
                        <label for="tech_start">作業開始日</label>
                        <input id="tech_start" class="form-control" value="{{ $detail && $detail->tech_start !== '1000-01-01' ? $detail->tech_start : '' }}" disabled>
                    </div>
                    <div class="col-3">
                        <label for="tech_end">作業終了日</label>
                        <input id="tech_end" class="form-control" value="{{ $detail ? $detail->tech_end : '' }}" disabled>
                    </div>
                    <div class="col-3">
                        <label for="tech_check_date">最終品質管理日（完成日）</label>
                        <input id="tech_check_date" class="form-control" value="{{ $detail ? $detail->tech_check_date : '' }}" disabled>
                    </div>
                    <div class="col-3"></div>
                </div>
            </div>
        </fieldset>

        <!-- 営業部-最終確認 -->
        <fieldset class="mt-3 mb-5 fw-bold text-muted">
            <h5 class="fw-bold border-bottom mt-4">営業部<span class="text-secondary">&nbsp;-最終確認</span></h5>
            <div class="container mt-4">

                @if ($projectWithBilling  && $projectWithBilling ->runningBillings && $projectWithBilling ->runningBillings->count() > 0)
                    {{-- ランニング請求情報を表示 --}}
                    @foreach ($projectWithBilling ->runningBillings as $running)
                        <div class="row mb-3">
                            <div class="col-3">
                                <label>ランニング金額</label>
                                <input class="form-control" value="{{ number_format($running->amount) }} 円" disabled>
                            </div>
                            <div class="col-3">
                                <label>請求月</label>
                                <input class="form-control" value="{{ \Carbon\Carbon::parse($running->billing_month)->format('Y年m月') }}" disabled>
                            </div>
                            <div class="col-6"></div>
                        </div>
                    @endforeach
                @else
                    <div class="row mb-3">
                        <div class="col-3">
                            <label for="slaesCheck">品質確認日（営業担当者）</label>
                            <input id="slaesCheck" class="form-control" value="{{ $detail ? $detail->sales_check_date : '' }}" disabled>
                        </div>
                        <div class="col-3">
                            <label for="deliveryDay">納品日</label>
                            <input id="deliveryDay" class="form-control" value="{{ $detail ? $detail->delivery_date : '' }}" disabled>
                        </div>
                        <div class="col-3">
                            <label for="billing_amount">請求金額</label>
                            <input id="billing_amount" class="form-control" value="{{ $detail ? $detail->billing_amount : '' }}" disabled>
                        </div>
                        <div class="col-3">
                            <label for="billing_date">請求月</label>
                            <input id="billing_date" class="form-control" value="{{ $detail ? $detail->billing_date : '' }}" disabled>
                        </div>
                        <div class="col-3"></div>
                    </div>
                @endif
            </div>
        </fieldset>

        <fieldset class="mt-4 mb-5 fw-bold text-muted">
            <h5 class="fw-bold border-bottom">備考</h5>
            <div class="container mt-4">
                <div class="row mb-3">
                    <div class="col-2"></div>
                    <div class="col-8">
                        <textarea rows="8" class="mt-2 mb-5 form-control" disabled>{{ $detail ? $detail->note : '' }}</textarea>
                    </div>
                    <div class="col-2"></div>
                </div>
            </div>
        </fieldset>
    </div>

    <div class="tab-pane fade" id="tab-2">
    <form method="POST" action="{{ route('order.project_detail_update', $project->id) }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="tab_id" value="tab-2">
            <table class="table table-borderless table-custom mt-3">
                <tr>
                    <th class="text-end align-middle">
                        <label for="project_state">進行状況</label>
                    </th>
                    <td class="align-middle">
                        <div class="col-12 col-sm-5">
                            <select name="state" size="1" id="project_state" class="form-select">
                                <option value="0" @if($state === 0) selected @endif>開始前</option>
                                <option value="1" @if($state === 1) selected @endif>進行中</option>
                                <option value="2" @if($state === 2) selected @endif>停滞中</option>
                                <!-- <option value="3" @if($state === 3) selected @endif>完了</option> -->
                            </select>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th class="text-end align-middle">
                        <label for="project_worry">懸念案件設定</label>
                    </th>
                    <td class="align-middle">
                        <div class="col-12 col-sm-5">
                            <input type="hidden" name="is_worry" value="0">
                            <input type="checkbox" name="is_worry" value="1" id="project_worry" class="form-check-input worry_checkbox ms-1" {{ $project->is_worry == 1 ? 'checked' : '' }}><br>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th class="text-end align-middle">
                        <label for="project_worry_note">懸念案件理由</label>
                    </th>
                    <td class="align-middle">
                        <div class="col-12 col-sm-5">
                            <textarea name="worry_note" rows="5" id="project_worry_note" class="form-control">{{ $project->worry_note}}</textarea>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th class="text-end align-middle">
                        <label for="project_note">備考</label>
                    </th>
                    <td class="align-middle">
                        <div class="col-12 col-sm-5">
                            <textarea name="note" rows="5" id="project_note" class="form-control">{{ $project->note}}</textarea>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th></th>
                    <td>
                        <div class="col-12 col-sm-5 text-end">
                            <button type="submit" name="worry_btn" value="worry_btn" class="btn btn-primary mx-2">保存</button>
                        </div>
                    </td>
                </tr>
            </table>
        </form>
    </div>

    <div class="tab-pane fade" id="tab-3">
        <!-- 営業部 -->
        @foreach ($sales_user as $sales)
            @php
                $userId = $sales->user ? $sales->user->id : 'none'; // userがnullの場合は 'none' を設定
            @endphp
            <div class="mt-2 mb-4 px-5 pt-3">
                <div class="d-flex justify-content-center mt-2 position-relative">
                    <div class="text-start">
                        <h5 class="fw-bold">
                            {{ $sales->user ? $sales->user->last_name : '未登録' }}
                            {{ $sales->user ? $sales->user->first_name : 'ユーザー' }}
                            <span class="text-muted fs-6 ms-2">営業担当</span>
                        </h5>
                    </div>
                    <div class="position-absolute start-50 translate-middle-x d-flex">
                        <button id="prevYear" class="btn btn-outline-primary btn-sm prevYear" data-user-id="{{ $userId }}">
                            <i class="bi bi-caret-left-fill"></i>
                        </button>
                        <h5 id="currentYear" class="mx-3 mb-0 fw-bold currentYear" data-user-id="{{ $userId }}">
                            {{ date('Y') }}
                        </h5>
                        <button id="nextYear" class="btn btn-outline-primary btn-sm nextYear" data-user-id="{{ $userId }}">
                            <i class="bi bi-caret-right-fill"></i>
                        </button>
                    </div>
                    <div class="ms-auto text-end">
                        <h5 class="fw-bold totalWorkHours" data-user-id="{{ $userId }}">
                            <span class="text-muted fs-6">累計作業時間：</span>{{ $sales->user && $sales->user->id ? $totalWorkHours : '-' }}時間
                        </h5>
                    </div>
                </div>
                <div class="d-flex justify-content-center mt-2">
                    <table class="table table-sm table-bordered text-center w-100 mt-1">
                        <thead class="table-primary">
                            <tr>
                                <th>1月</th><th>2月</th><th>3月</th><th>4月</th><th>5月</th><th>6月</th><th>7月</th><th>8月</th><th>9月</th><th>10月</th><th>11月</th><th>12月</th>
                            </tr>
                        </thead>
                        <tbody class="table-custom">
                            <tr id="dataRow-{{ $userId }}">
                                @foreach ($monthlyWorkHours as $month => $hours)
                                    <td class="monthlyHours" data-user-id="{{ $userId }}" data-month="{{ $month }}">
                                        {{ $sales->user && $sales->user->id ? $hours : '-' }}時間
                                    </td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>
                <hr style="border-top: 2px solid #000;">
            </div>
        @endforeach
        <!-- 技術部 -->
        @foreach ($technology_user as $tech)
            @php
                // userがnullの場合は'userId'を'none'に設定
                $userId = $tech->user ? $tech->user->id : 'none';
            @endphp
            <div class="mt-2 mb-4 px-5 pt-3">
                <div class="d-flex justify-content-center mt-2 position-relative">
                    <div class="text-start">
                        <h5 class="fw-bold">
                            {{ $tech->user ? $tech->user->last_name : '未登録' }}
                            {{ $tech->user ? $tech->user->first_name : 'ユーザー' }}
                            <span class="text-muted fs-6 ms-2">技術担当</span>
                        </h5>
                    </div>
                    <div class="position-absolute start-50 translate-middle-x d-flex">
                        <button id="prevYear" class="btn btn-outline-primary btn-sm prevYear" data-user-id="{{ $userId }}">
                            <i class="bi bi-caret-left-fill"></i>
                        </button>
                        <h5 id="currentYear" class="mx-3 mb-0 fw-bold currentYear" data-user-id="{{ $userId }}">
                            {{ date('Y') }}
                        </h5>
                        <button id="nextYear" class="btn btn-outline-primary btn-sm nextYear" data-user-id="{{ $userId }}">
                            <i class="bi bi-caret-right-fill"></i>
                        </button>
                    </div>
                    <div class="ms-auto text-end">
                        <h5 class="fw-bold totalWorkHours_t" id="totalWorkHours_t_{{ $userId }}" data-user-id="{{ $userId }}">
                            <span class="text-muted fs-6">累計作業時間：</span>
                            @php
                                $userId = $tech->user ? $tech->user->id : 'none';
                            @endphp
                            <span class="totalWorkHours_t" id="totalWorkHours_t_{{ $userId }}" data-user-id="{{ $userId }}">
                                {{ $tech->user ? ($totalWorkHours_t[$userId] ?? '-') : '-' }}
                            </span>
                        </h5>
                    </div>
                </div>
                <div class="d-flex justify-content-center mt-2">
                    <table class="table table-sm table-bordered text-center w-100 mt-1">
                        <thead class="table-success">
                            <tr>
                                <th>1月</th><th>2月</th><th>3月</th><th>4月</th><th>5月</th><th>6月</th><th>7月</th><th>8月</th><th>9月</th><th>10月</th><th>11月</th><th>12月</th>
                            </tr>
                        </thead>
                        <tbody class="table-custom">
                            <tr id="dataRow-{{ $userId }}">
                                @foreach (range(1, 12) as $month)
                                    @php
                                        // 月ごとの作業時間を取得。担当者がいない場合や作業時間がない場合は '-時間-分' を表示
                                        $monthlyWorkHours = $monthlyWorkHours_t[$userId][$month] ?? '--:--';
                                    @endphp
                                    <td class="monthlyHours_t" data-user-id="{{ $userId }}" data-month="{{ $month }}">
                                        {{ $monthlyWorkHours }} <!-- 月ごとの作業時間を表示 -->
                                    </td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach

    </div>

    <div class="tab-pane fade w-100" id="tab-4">
        @php
            $pdfPath_1 = 'upload/quotation_' . $project->id . '.pdf';
            $pdfPath_2 = 'upload/見積書_' . $project->estimate_no . '.pdf';
            $pdfPath = null;

            if (Storage::disk('public')->exists($pdfPath_1)) {
                $pdfPath = $pdfPath_1;
            } elseif (Storage::disk('public')->exists($pdfPath_2)) {
                $pdfPath = $pdfPath_2;
            }
        @endphp

        @if ($pdfPath && Storage::disk('public')->exists($pdfPath))
            <div class="mb-3">
                <iframe src="{{ asset('/secure-download/' . $pdfPath) }}" width="100%" height="700px" style="border:1px solid #ccc;"></iframe>
            </div>
        @else
            <p class="text-center pt-3 ps-4">見積書PDFがありません</p>
        @endif
    </div>

    <div class="tab-pane fade w-100" id="tab-5">
    @php
        $pdfPath_3 = 'upload/請求書_' . $project->estimate_no . '.pdf';
        $invoicePdfPath = null;

        if (Storage::disk('public')->exists($pdfPath_3)) {
            $invoicePdfPath = $pdfPath_3;
        }
    @endphp

    @if ($invoicePdfPath && Storage::disk('public')->exists($invoicePdfPath))
        <div class="mb-3">
            <iframe src="{{ asset('/secure-download/' . $invoicePdfPath) }}" width="100%" height="700px" style="border:1px solid #ccc;"></iframe>
        </div>
    @else
        <p class="text-center pt-3 ps-4">請求書PDFがありません</p>
    @endif
</div>



    <div class="tab-pane fade w-100" id="tab-6">
        @php
            $logs = \App\Models\ProjectDeliveryLog::where('project_id', $project->id)->orderBy('changed_at', 'desc')->get();
        @endphp


        @if($logs->isEmpty() && (empty($uploadedUserName) && empty($uploadedAt)))
            <p class="pt-3">変更はまだありません</p>

        @else
            <table class="table table-bordered m-3" style="width: 98%">
                <thead class="table-light">
                    <tr>
                        <th>日付</th>
                        <th>ユーザー</th>
                        <th>ログ内容</th>
                    </tr>
                </thead>
                <tbody>

                    @foreach($logs as $log)
                        @php
                            $logDetail = null;

                            if ($log->old_scheduled_delivery != $log->new_scheduled_delivery) {
                                $logDetail = "納期（納品予定日）が " . ($log->old_scheduled_delivery ?? '未設定') . " から " . ($log->new_scheduled_delivery ?? '未設定') . " に変更されました";
                            } elseif ($log->old_project_name != $log->new_project_name) {
                                $logDetail = "案件名が " . $log->old_project_name . " から " . $log->new_project_name . " に変更されました";
                            } elseif ($log->old_estimate_money != $log->new_estimate_money) {
                                $logDetail = "見積金額が " . number_format($log->old_estimate_money) . "円 から " . number_format($log->new_estimate_money) . "円 に変更されました";
                            } elseif ($log->old_own_deadline != $log->new_own_deadline) {
                                $logDetail = "社内納期が " . ($log->old_own_deadline ?? '未設定') . " から " . ($log->new_own_deadline ?? '未設定') . " に変更されました";
                            } elseif ($log->old_assignee != $log->new_assignee) {
                                $oldAssignee = \App\Models\User::find($log->old_assignee);
                                $newAssignee = \App\Models\User::find($log->new_assignee);
                                $logDetail = "営業担当が " . ($oldAssignee ? $oldAssignee->last_name . " " . $oldAssignee->first_name : '未設定') . " から " . ($newAssignee ? $newAssignee->last_name . " " . $newAssignee->first_name : '未設定') . " に変更されました";
                            } elseif ($log->old_accept != $log->new_accept) {
                                $acceptLabels = [ null => '未確認', 0 => '継続', 1 => '成約', 2 => '失注', 3 => '予算' ];
                                $logDetail = "成約状況が " . ($acceptLabels[$log->old_accept] ?? '不明') . " から " . ($acceptLabels[$log->new_accept] ?? '不明') . " に変更されました";
                            } elseif ($log->old_is_worry != $log->new_is_worry) {
                                $is_worryLabels = [ 0 => '非懸念案件', 1 => '懸念案件' ];
                                $logDetail = "懸念状況が " . ($is_worryLabels[$log->old_is_worry] ?? '不明') . " から " . ($is_worryLabels[$log->new_is_worry] ?? '不明') . " に変更されました";
                            }
                        @endphp
                        @if ($logDetail != null)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($log->changed_at)->format('Y-m-d H:i') }}</td>
                                <td>{{ $log->user->last_name }}{{ $log->user->first_name }}</td>
                                <td>{{ $logDetail }}</td>
                            </tr>
                        @endif
                    @endforeach
                    {{-- 最初のCSVアップロードログ行を追加 --}}
                    @if (!empty($uploadedUserName) && !empty($uploadedAt))

                        <tr>
                            <td>{{ \Carbon\Carbon::parse($uploadedAt)->format('Y-m-d H:i') }}</td>
                            <td>{{ $uploadedUserName}}</td>
                            <td>CSVファイルをアップロードしました</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        @endif
    </div>
</div>
@endsection

<!-- {{ $detail ? $detail->last_name : '' }}{{ $detail ? $detail->first_name : '' }} -->
<!---->
