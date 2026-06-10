@extends('layouts.base')
@section('title', '受注案件編集')

@section('main_button')
    <div class="text-end">
        <h6 class="fw-bold text-muted">CSVアップロード：{{ optional($project->uploadedUser)->last_name }} {{ optional($project->uploadedUser)->first_name }}</h6>
        <h6 class="fw-bold text-muted">登録日：{{ $project->created_at ? $project->created_at->format('Y年m月d日') : '-' }}</h6>
        <h6 class="fw-bold text-muted">最終更新日：{{ $project->updated_at ? $project->updated_at->format('Y年m月d日') : '-' }}</h6>
    </div>
@endsection

@section('content')
@include('templates.project_create_template')

<style>
.table-custom {
    border-collapse: separate;
    border-spacing: 0 0.5rem;
}

.table-custom, .table-custom thead, .table-custom tbody, .table-custom th, .table-custom tr, .table-custom td {
    background-color: white !important;
}

.readonly {
    pointer-events: none;
    background-color: #e9ecef;
}
</style>

<script>
    function calculate() {
    const estimateAmount_id = parseFloat(document.getElementById('estimateAmount_id').value) || 0; // 見積金額
    let salsePercent_id = parseFloat(document.getElementById('salsePercent_id').value) || 0; // 営業部の割合
    let technologyPercent_id = parseFloat(document.getElementById('technologyPercent_id').value) || 0; // 技術部の割合

    // 営業部の割合が100%なら技術部を0%、技術部の割合が100%なら営業部を0%
    if (salsePercent_id === 100) {
        technologyPercent_id = 0;
        document.getElementById('technologyPercent_id').value = 0;
    } else if (technologyPercent_id === 100) {
        salsePercent_id = 0;
        document.getElementById('salsePercent_id').value = 0;
    }

    const salse_id = estimateAmount_id * (salsePercent_id / 100); // 営業部の金額
    const technology_id = estimateAmount_id * (technologyPercent_id / 100); // 技術部の金額

    document.getElementById('salse_id').value = salse_id.toFixed(0);
    document.getElementById('technology_id').value = technology_id.toFixed(0);

    // 営業部と技術部の合計が見積金額を超える場合エラーメッセージを表示
    if (salse_id + technology_id > estimateAmount_id) {
        alert('営業部と技術部の合計が見積金額を超えています。');
        return;
    }
}

function timeToMinutes(timeString) {
    const [hours, minutes] = timeString.split(':').map(Number);
    return (hours * 60) + (minutes || 0);
}

function minutesToTime(minutes) {
    const hours = Math.floor(minutes / 60);
    const mins = minutes % 60;
    return `${String(hours).padStart(2, '0')}:${String(mins).padStart(2, '0')}`;
}

        function calculate2() {
            const technicalOfficers = document.querySelectorAll('.technicalOfficer');
            // const target_work_time = parseFloat(document.getElementById('targerTime_id').value) || 0;
            const targetTimeElement = document.getElementById('targerTime_id');

            if(!targetTimeElement || !targetTimeElement.value){
                console.error("Target work time input not found or empty.");
                return;
            }

            const target_work_time = timeToMinutes(targetTimeElement.value);

            technicalOfficers.forEach((officer) =>{
                const technology_id = parseFloat(document.getElementById('technology_id').value) || 0;
                const ratio = parseFloat(officer.querySelector('.ratio').value) || 0;
                const money = technology_id * (ratio / 100);

                officer.querySelector('.money').value = money.toFixed(0);

                // const time = target_work_time * (ratio / 100);
                // officer.querySelector('.time').value = time.toFixed(0);

                const time = target_work_time * (ratio / 100);
                officer.querySelector('.time').value = minutesToTime(Math.round(time));
            });
        }
</script>

<!-- 技術担当者の選択（新しい行の追加・オプションの重複選択回避・追加した行の削除） -->
<script>
    function updateOptions() {
        let selectedValues = Array.from(document.querySelectorAll('.technology_charge'))
            .map(select => select.value)
            .filter(value => value !== "");

        document.querySelectorAll('.technology_charge').forEach(select => {
            select.querySelectorAll('option').forEach(option => {
                if (selectedValues.includes(option.value) && option.value !== select.value) {
                    option.hidden = true; //選択済みのオプションを非表示にする
                } else {
                    option.hidden = false; //選択しているオプションに変更があれば非表示を解除する
                }
            });
        });
    }

    //新しい行追加
    function addFields() {
        const techStaffTemplate = document.getElementById('projectEdit_addStaff');
        const newFields = techStaffTemplate.content.cloneNode(true);
        document.getElementById("edit_container").appendChild(newFields);
        updateOptions(); // 追加時にも選択肢を更新
    }

    //行を削除した時にオプションを復元する
    document.addEventListener("click", function (event) {
        if (event.target.classList.contains("remove_staff")) {
            let row = event.target.closest(".technicalOfficer");
            if (row) {
                let select = row.querySelector('.technology_charge');
                let selectedValue = select ? select.value : null;
                // 行を削除する前に選択肢をリセット
                if (select) {
                    select.value = ""; // 削除前に選択された値を空白にする
                }
                row.remove();

                if (selectedValue) {
                    // 削除したセレクトの値を復元する
                    document.querySelectorAll('.technology_charge').forEach(select => {
                        select.querySelectorAll('option').forEach(option => {
                            if (option.value === selectedValue) {
                                option.hidden = false; //再表示させる
                            }
                        });
                    });
                }
            }
        }
    });

    //ページを読み込んだ時にオプションの選択を更新
    document.addEventListener('DOMContentLoaded', updateOptions);

    //それぞれのセレクトボックスの選択項目を変更した時に更新
    document.addEventListener('change', (event) => {
        if (event.target.classList.contains('technology_charge')) {
            updateOptions();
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


<div class="card shadow card-body mb-3">
    <form method="POST" id="projectForm" action="{{ route('order.project_edit_update', $project->id) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <!-- 案件情報 -->
        <div id="field1" class="fw-bold text-muted">
            <h5 class="fw-bold mt-4" style="border-bottom: 1px solid #d3d3d3;">案件情報</h5>
            <div class="container mt-4">
                <div class="row">
                    <div class="col-3">
                        <label>顧客No</label>
                        <input type="text" name="clientNo" id="clientNo" class="form-control readonly" value="{{ $project->customer_no }}" readonly>
                    </div>
                    <div class="col-6">
                        <label>顧客名</label>
                        <input type="text" name="clientName" id="clientName" class="form-control readonly" value="{{ $project->customer_name }}" readonly>
                    </div>
                    <div class="col-3"></div>
                </div>
                <div class="row mt-4">
                    <div class="col-3">
                        <label>見積No</label>
                        <input type="text" name="estimateNo" id="estimateNo" class="form-control readonly" value="{{ $project->estimate_no }}" min="0" readonly>
                    </div>
                    <div class="col-3">
                        <label>見積金額</label>
                        <input type="hidden" name="estimateAmount" id="estimateAmount_id" value="{{ $project->estimate_money }}">
                        <input class="form-control readonly" value="{{ number_format($project->estimate_money) }} 円" readonly>
                    </div>
                    <div class="col-3">
                        <label>見積作成日</label>
                        <input type="text" name="estimate_create_date" id="estimate_create_date" class="form-control readonly" value="{{ $project->estimate_create_date }}" readonly>
                    </div>
                    <div class="col-3"></div>
                </div>
                <div class="row mt-4">
                    <div class="col-9">
                        <label>案件名</label>
                        <input type="text" name="projectName" id="projectName" class="form-control readonly" value="{{ $project->project_name }}" readonly>
                    </div>
                    <div class="col-3"></div>
                </div>
                <div class="row mt-4">
                    <div class="col-3">
                        <label for="sales_charge"><span class="text-danger">*</span>担当者</label>
                        <select name="sales_charge" id="sales_charge" class="form-select @error('sales_charge') is-invalid @enderror">
                            @if ($assignee)
                                <option value="{{ $assignee->id }}" selected>{{ $assignee->last_name }} {{ $assignee->first_name }}</option>
                            @endif
                            @foreach($select_assignee as $val)
                                @if (!$assignee || $val->id != $assignee->id)
                                    <option value="{{ $val->id }}">{{ $val->last_name }} {{ $val->first_name }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="col-3">
                        <label for="contract"><span class="text-danger">*</span>成約状況</label>
                        @if ($accept === null)
                            <i class="bi bi-exclamation-triangle-fill text-warning fs-5" data-bs-toggle="tooltip" title="未確認案件"></i>
                        @endif
                        <input type="hidden" id="hidden_contract" value="{{ $project->accept === null ? 'NULL' : $project->accept }}">
                        <select name="contract" id="contract" class="form-select @error('contract') is-invalid @enderror">
                            <option  @if($accept === null) selected @endif disabled>未確認</option>
                            <option value="0" @if($accept === 0 ) selected @endif>継続</option>
                            <option value="1" @if($accept === 1) selected @endif>成約</option>
                            <option value="2" @if($accept === 2) selected @endif>失注</option>
                            <option value="3" @if($accept === 3) selected @endif>予算</option>
                        </select>
                    </div>
                    <div class="col-3">
                        <label for="first_or_reissue">見積書区分<a class="text-secondary ps-2 pt-2" data-bs-toggle="tooltip" title="再発行とは同一顧客に対する同一案件に対しての見積には再発行を選択してください。"><i class="bi bi-question-circle"></i></a></label>
                        <select name="first_or_reissue" class="form-select" id="first_or_reissue" >
                            <option value="1" @selected(old('first_or_reissue', $project->first_or_reissue) == 1)>初回</option>
                            <option value="2" @selected(old('first_or_reissue', $project->first_or_reissue) == 2)>再発行</option>
                        </select>
                    </div>
                    <div class="col-3"></div>
                </div>
                <div class="row mt-4">
                    <div class="col-6">
                        <label for="quotation_pdf">見積書PDF アップロード</label>
                        {{-- 既存のPDFがある場合、表示リンクを出す --}}
                        @if ($quotation)
                            <div class="d-flex">
                                <div>
                                    <a href="{{ asset('/secure-download/' . $quotation->file_path) }}" target="_blank" class="btn btn-link fw-bold">
                                        <i class="bi bi-file-earmark-pdf"></i> 現在の見積書を確認
                                    </a>
                                </div>
                                <div class="ms-3 pt-2">
                                    <input type="checkbox" name="delete_quotation_pdf" id="delete_quotation_pdf" class="form-check-input project_edit_checkbox mx-1" value="1">
                                    <label for="delete_quotation_pdf" class="form-check-label text-danger">削除</label>
                                </div>
                            </div>
                        @else
                            {{-- 新しくアップロードするフィールド --}}
                            <input type="file" name="quotation_pdf" accept="application/pdf" id="pdfFile" class="form-control d-inline-block w-75">
                            <button id="uploadDelete" class="fs-5 ms-1"><i class="bi bi-x-circle"></i></button>
                        @endif
                    </div>
                    <div class="col-6"></div>
                </div>
                <div class="row mt-4">
                    <div class="col-6">
                        <label for="quotation_pdf">請求書PDF アップロード</label>
                        {{-- 既存のPDFがある場合、表示リンクを出す --}}
                        @if ($invoice)
                            <div class="d-flex">
                                <div>
                                    <a href="{{ asset('/secure-download/' .  $invoice->file_path) }}" target="_blank" class="btn btn-link fw-bold">
                                        <i class="bi bi-file-earmark-pdf"></i> 現在の請求書を確認
                                    </a>
                                </div>
                                <div class="ms-3 pt-2">
                                    <input type="checkbox" name="delete_invoice_pdf" id="delete_invoice_pdf" class="form-check-input project_edit_checkbox mx-1" value="1">
                                    <label for="delete_quotation_pdf" class="form-check-label text-danger">削除</label>
                                </div>
                            </div>
                        @else
                            {{-- 新しくアップロードするフィールド --}}
                            <input type="file" name="invoice_pdf" accept="application/pdf" id="invoicePdf" class="form-control d-inline-block w-75">
                            <button id="uploadDelete" class="fs-5 ms-1"><i class="bi bi-x-circle"></i></button>
                        @endif
                    </div>
                    <div class="col-6"></div>
                </div>
                <div class="d-flex justify-content-center mt-4">
                    <button type="submit" name="field1_btn" class="btn btn-outline-primary mt-3" id="field1_btn"><i class="bi bi-pencil-square"></i>&nbsp;更新</button>
                </div>
            </div>
        </div>

        <!-- 営業部-受注登録 -->
        <fieldset class="collapse mt-3 fw-bold text-muted" id="field2" disabled>
            <h5 class="fw-bold mt-4" style="border-bottom: 1px solid #d3d3d3;">営業部<span class="text-secondary">&nbsp;-受注登録</span></h5>
            <div class="container mt-4">
                <div class="row">
                    <div class="col-3">
                        <label for="contractDay">受注日</label>
                        <input type="date" name="contractDay"  autocomplete="off" id="contractDay" class="form-control f-date" value="{{ old('contractDay', $project->order_date)}}">
                    </div>
                    <div class="col-3">
                        <label for="order_entry_date">受注表登録日</label>
                        <input type="date" name="order_entry_date" autocomplete="off" id="order_entry_date" class="form-control f-date" value="{{ old('order_entry_date', $project->order_entry_date) ?: date('Y-m-d') }}">
                    </div>
                    <div class="col-6"></div>
                </div>
                {{-- 見積利益は保存せず、外注費とその他経費から表示時に計算する --}}
                <div class="row mt-4">
                    <div class="col-3">
                        <label for="outsourcing_cost">外注費</label>
                        <input type="number" name="outsourcing_cost" autocomplete="off" id="outsourcing_cost" class="form-control text-end @error('outsourcing_cost') is-invalid @enderror" value="{{ old('outsourcing_cost', $project->outsourcing_cost) }}" min="0">&nbsp;円
                    </div>
                    <div class="col-3">
                        <label for="other_expenses">その他経費</label>
                        <input type="number" name="other_expenses" autocomplete="off" id="other_expenses" class="form-control text-end @error('other_expenses') is-invalid @enderror" value="{{ old('other_expenses', $project->other_expenses) }}" min="0">&nbsp;円
                    </div>
                    @php
                        $estimateProfit = (int) ($project->estimate_money ?? 0)
                            - (int) ($project->outsourcing_cost ?? 0)
                            - (int) ($project->other_expenses ?? 0);
                    @endphp
                    <div class="col-3">
                        <label for="profit">見積利益</label>
                        <input id="profit" class="form-control text-end" value="{{ number_format($estimateProfit) }}&nbsp;円" disabled>
                    </div>
                    <div class="col-3"></div>
                </div>
                <div class="row mt-4">
                    <div class="col-3">
                        <label><span class="text-danger">*</span>作業割合</label>
                    </div>
                    <div class="col-9"></div>
                </div>
                <div class="row">
                    <div class="col-9 d-flex align-items-center">
                        <span>【営業部】：</span>
                        <input class="form-control w-15 text-end @error('salesAmount') is-invalid @enderror" type="number" name="salesAmount" id="salse_id" value="{{ $project->sales_money }}" min="0">&nbsp;円&emsp;&emsp;
                        <input class="form-control w-15 text-end @error('salesPercent') is-invalid @enderror" type="number" name="salesPercent" id="salsePercent_id" value="{{ $project->sales_ratio }}" min="0" max="100">&nbsp;％&emsp;&emsp;
                        <span>【技術部】：</span>
                        <input class="form-control w-15 text-end @error('technologyAmount') is-invalid @enderror" type="number" name="technologyAmount" id="technology_id" value="{{ $project->tech_money }}" min="0">&nbsp;円&emsp;&emsp;
                        <input class="form-control w-15 text-end @error('technologyPercent') is-invalid @enderror" type="number" name="technologyPercent" id="technologyPercent_id" value="{{ $project->tech_ratio }}" min="0" max="100">&nbsp;％
                    </div>
                    <div class="col-3">
                        <button class="btn btn-success" type="button" onclick="calculate()">&nbsp;計算&nbsp;</button>
                    </div>
                </div>
                <div class="row mt-2">
                    <div class="col-12 d-flex align-items-center">
                        <span style="font-size: 0.80rem !important">
                            ※各部の割合を入力した状態で「計算」をクリックすることで金額を求めることができます。金額から割合を求めることはできません。
                        </span>
                    </div>
                </div>
                <div class="row mt-4">
                    <div class="col-3">
                        <label for="deadline"><span class="text-danger">*</span>納期（納品予定日）</label>
                        <input type="date" name="deadline" id="deadline" class="form-control f-date" value="{{ old('deadline', $project->scheduled_delivery)}}">
                    </div>
                    <div class="col-3">
                        <label for="scheduled_billing">請求予定月</label>
                        <input type="date" name="scheduled_billing" autocomplete="off" id="scheduled_billing" class="form-control f-date" value="{{ old('scheduled_billing', $project->scheduled_billing)}}">
                    </div>
                    <div class="col-6"></div>
                </div>
                <div class="d-flex justify-content-center mt-5">
                    <button type="submit" name="field2_btn" class="btn btn-outline-primary" id="field2_btn"><i class="bi bi-pencil-square"></i>&nbsp;更新</button>
                </div>
            </div>
        </fieldset>

        <!-- 技術部-受注後に入力 -->
        <fieldset class="collapse mt-3 fw-bold text-muted" id="field3" disabled>
            <h5 class="fw-bold mt-4" style="border-bottom: 1px solid #d3d3d3;">技術部<span class="text-secondary">&nbsp;-受注後に入力</span></h5>
            <div class="container mt-4">
                <div class="row mt-2 mb-4">
                    <div class="col-3">
                        <label>技術部作業なし</label>
                        <input type="checkbox" name="tech_area_checkbox" value="999998" id="tech_area_checkbox" class="form-check-input project_edit_checkbox ms-2" {{ $select_technology_users->contains('user_id', 999998) ? 'checked' : '' }}>
                    </div>
                    <div class="col-3"></div>
                    <div class="col-3"></div>
                    <div class="col-3"></div>
                </div>
                <div id="tech_area">
                    <div class="row mb-3">
                        <div class="col-3">
                            <label for="own_deadline">社内納期</label>
                            <input type="date" name="own_deadline" autocomplete="off" id="own_deadline" class="form-control f-date" value="{{ old('own_deadline', $project->own_deadline)}}" >
                        </div>
                        <div class="col-3">
                            <label for="order_sheet_received">受注管理表受理日</label>
                            <input type="date" name="order_sheet_received" autocomplete="off" id="order_sheet_received" class="form-control f-date" value="{{ old('order_sheet_received', $project->order_sheet_received) ?: date('Y-m-d') }}">
                        </div>
                        <div class="col-3">
                            <label for="targerTime_id">目標作業時間</label>
                            @php
                                $totalMinutes = $project->target_work_time; // 分単位で保存されている値
                                $hours = floor($totalMinutes / 60);  // 時間に変換
                                $minutes = $totalMinutes % 60;      // 分に変換
                                $formattedTime = sprintf('%02d:%02d', $hours, $minutes); // 00:00形式にフォーマット
                            @endphp
                            <input type="text" name="target_work_time" autocomplete="off" id="targerTime_id" class="form-control" value="{{ old('target_work_time', $formattedTime) }}" min="0" pattern="^[0-9:]*$"  placeholder="※半角入力　例）00:00">
                        </div>
                        <div class="col-3"></div>
                    </div>
                    <div class="row mt-4 mb-1">
                        <div class="col-3">
                            ■ 技術担当者を選択してください
                        </div>
                        <div class="col-9"></div>
                    </div>
                    <div class="row">
                        <div class="col-3">技術担当者</div>
                        <div class="col-3">作業割合（％）</div>
                        <div class="col-3">金額（円）</div>
                        <div class="col-3">予定工数</div>
                    </div>
                    <div class="row">
                        @if(count($select_technology_users) > 0)
                            <!-- 技術担当者が登録されている場合 -->
                            @foreach($select_technology_users as $index => $staff)
                                <div class="technicalOfficer row mb-3">
                                    <div class="col-3">
                                        <select name="technology_charge[]" class="form-select technology_charge" id="technology_chargeid">
                                            <option value="999997" @if($staff->user_id == 999997) selected @endif></option>
                                            <option value="999999" @if($staff->user_id == 999999) selected @endif>担当者未定</option>
                                            @foreach($technology_users as $technology_user)
                                                <option name="technologyname" value="{{ old('technology_charge[]', $technology_user->id) }}" @if($technology_user->id == $staff->user_id) selected @endif>{{ $technology_user->full_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-3">
                                        <input type="number" name="ratio[]" id="technology_ratio" class="form-control text-end ratio" value="{{ old('ratio[]', $staff->ratio) }}" min="0">
                                    </div>
                                    <div class="col-3">
                                        <input type="number" name="money[]" id="technology_money" class="form-control text-end money" value="{{ old('money[]', $staff->money) }}" min="0">
                                    </div>
                                    <div class="col-3 position-relative">
                                        @php
                                            $totalMinutes = $staff->target_work_time; // 分単位で保存されている値
                                            $hours = floor($totalMinutes / 60);  // 時間に変換
                                            $minutes = $totalMinutes % 60;      // 分に変換
                                            $formattedTime = sprintf('%02d:%02d', $hours, $minutes); // 00:00形式にフォーマット
                                        @endphp
                                        <input type="text" name="time[]" id="technology_time" class="form-control text-end time" value="{{ old('time[]', $formattedTime) }}" min="0" pattern="^[0-9:]*$">
                                        @if ($index > 0)
                                            <i class="bi bi-x-circle fs-5 position-absolute remove_staff" style="right: -15px; top: 50%; transform: translateY(-50%); cursor: pointer;" data-id=""></i>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        @else
                            <!-- 技術担当者が登録されていない場合 -->
                            <div class="technicalOfficer row mb-3">
                                <div class="col-3">
                                    <select name="technology_charge[]" class="form-select technology_charge" id="technology_chargeid">
                                        <option value="999997"></option>
                                        <option value="999999">担当者未定</option>
                                        @foreach($technology_users as $technology_user)
                                            <option name="technologyname" value="{{ $technology_user->id }}">{{ $technology_user->full_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-3">
                                    <input type="number" name="ratio[]" id="technology_ratio" class="form-control text-end ratio" min="0">
                                </div>
                                <div class="col-3">
                                    <input type="number" name="money[]" id="technology_money" class="form-control text-end money" min="0">
                                </div>
                                <div class="col-3">
                                    <input type="text" name="time[]" id="technology_time" class="form-control text-end time" min="0">
                                </div>
                            </div>
                        @endif
                    </div>
                    <div id="edit_container"></div>
                    <div class="row mt-2">
                        <div class="col-12 d-flex align-items-center">
                            <span style="font-size: 0.80rem !important">
                                ※作業割合を入力した状態で「割合から計算」をクリックすることで金額と時間を求めることができます。金額から割合と時間を求めることはできません。
                            </span>
                        </div>
                    </div>
                    <div class="row mt-4 mb-4">
                        <div class="d-flex justify-content-center mb-3">
                            <button class="btn btn-success btn-sm mx-3 fw-bold" type="button" id="tech_add_btn" onclick="addFields()">担当者追加</button>
                            <button class="btn btn-outline-success" type="button" id="tech_calc_btn" onclick="calculate2()">割合から計算</button>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-3">
                            <label for="own_reporter">社内納期ホウレンソウ担当者</label>
                            <select name="own_reporter" id="own_reporter" class="form-select">
                                <option value=""></option>
                                @foreach($users as $user)
                                    <option name="username" value="{{ old('own_reporter', $user->id) }}" @if($user->id == $own_reporter) selected @endif>{{ $user->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-3">
                            <label for="customer_reporter">客先納期ホウレンソウ担当者</label>
                            <select name="customer_reporter" id="customer_reporter" class="form-select">
                                <option value=""></option>
                                @foreach($users as $user)
                                    <option name="username" value="{{ old('customer_reporter', $user->id) }}" @if($user->id == $customer_reporter) selected @endif>{{ $user->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="row mt-4">
                    <div class="col-6"></div>
                    <div class="row mt-4 mb-1">
                        <div class="col-6">
                            <label>案件区分</label>
                            <div class="d-flex mt-1">
                                @foreach($categories as $category)
                                    <div class="form-check me-3 ms-3">
                                        <input type="checkbox" name="categories[]" value="{{ $category->id }}" class="form-check-input project_edit_checkbox" id="category_{{ $category->id }}"
                                        @if(is_array(old('categories', $select_categories ?? [])) && in_array($category->id, old('categories', $select_categories ?? [])))
                                            checked
                                        @endif>
                                        <label for="category_{{ $category->id }}" class="form-check-label me-3">{{ $category->category }}</label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    <div class="col-6"></div>
                </div>
                </div>

                <div class="d-flex justify-content-center mt-4">
                    <button type="submit" name="field3_btn" class="btn btn-outline-primary" id="field3_btn"><i class="bi bi-pencil-square"></i>&nbsp;更新</button>
                </div>
            </div>
        </fieldset>

        <!-- 技術部-作業入力 -->
        <fieldset class="collapse mt-3 fw-bold text-muted" id="field4" disabled>
            <h5 class="fw-bold mt-4" style="border-bottom: 1px solid #d3d3d3;">技術部<span class="text-secondary">&nbsp;-作業入力</span></h5>
            <div class="container mt-4">
                <div class="row mt-2">
                    <div class="col-3">
                        <label>技術部作業なし</label>
                        <input type="checkbox" name="tech_start_checkbox" value="1000-01-01" id="tech_start_checkbox" class="form-check-input project_edit_checkbox mt-1 ms-2" {{ $project->tech_start === '1000-01-01' ? 'checked' : '' }}>
                    </div>
                    <div class="col-3"></div>
                    <div class="col-3"></div>
                    <div class="col-3"></div>
                </div>
                <div class="row mt-4 mb-3">
                    <div class="col-3">
                        <label for="tech_start">作業開始日</label>
                        <input type="date" name="tech_start_input" autocomplete="off" id="tech_start_input" class="form-control f-date" value="{{ $project->tech_start === '1000-01-01' ? '' : $project->tech_start }}">
                    </div>
                    <div class="col-3">
                        <label for="tech_end">作業終了日</label>
                        <input type="date" name="tech_end" autocomplete="off" id="tech_end" class="form-control f-date" value="{{ old('tech_end', $project->tech_end)}}">
                    </div>
                    <div class="col-3">
                        <label for="tech_check_date">最終品質管理日（完成日）</label>
                        <input type="date" name="tech_check_date" autocomplete="off" id="tech_check_date" class="form-control f-date" value="{{ old('tech_check_date', $project->tech_check_date)}}">
                    </div>
                    <div class="col-3"></div>
                </div>
                <div class="d-flex justify-content-center mt-5">
                    <button type="submit" name="field4_btn" class="btn btn-outline-primary js-btn" id="field4_btn">
                        <i class="bi bi-pencil-square"></i>&nbsp;更新
                    </button>
                </div>
            </div>
        </fieldset>

        <!-- 営業部-最終確認 -->
        <fieldset class="collapse mt-3 mb-4 fw-bold text-muted" id="field5" disabled>
            <h5 class="fw-bold mt-4" style="border-bottom: 1px solid #d3d3d3;">営業部<span class="text-secondary">&nbsp;-最終確認</span></h5>
            <div class="container mt-4">
                @php
                    // ① まず、フォームの old() 値または DB の値を取得しておく
                    $date1 = old('slaesCheck', $project->sales_check_date);
                    $date2 = old('deliveryDay', $project->delivery_date);
                    $date3 = old('billing_date', $project->billing_date);
                    $data4 = old('billing_amount', $project->billing_amount);

                    // ② いずれかが空でない（＝入力済）のときは true
                    $hasAnyDate = ! empty($date1) || ! empty($date2) || ! empty($date3) || ! empty($data4);

                    // ③ すでに DB から保存済のランニング請求データがあるか（最終的に切り替え不可にするためのフラグ）
                    $hasRunningData = isset($project->runningBillings) && $project->runningBillings->isNotEmpty();
                @endphp

                <div class="row mb-2">
                    <div class="col-6">
                        <label for="running_btn">ランニング請求オン</label>
                            {{-- hidden は常に定義 --}}
                            @if($hasRunningData)
                                {{-- すでにランニング請求データがあるなら、必ずオン (=1) & disabled --}}
                                <input type="hidden" name="running_enabled" value="1">
                                <input type="checkbox" class="form-check-input project_edit_checkbox ms-2" id="running_btn" checked disabled>
                            @else
                                {{-- ランニング請求データがまだ無いときだけ、日付入力の有無で enabled/disabled を制御 --}}
                                <input type="hidden" name="running_enabled" value="0">
                                <input type="checkbox" name="running_enabled" class="form-check-input project_edit_checkbox ms-2" id="running_btn" value="1" {{ old('running_enabled', $runningEnabled) ? 'checked' : '' }} @if($hasAnyDate) disabled @endif>
                            @endif
                    </div>
                    <div class="col-6"></div>
                </div>
                <div class="row">
                    <div class="col-12 mb-4">
                        <span style="font-size: 0.80rem !important">
                            ※ランニング請求をオンに切り替えたい場合は「営業部-最終確認」の入力内容を [ 削除＞更新 ] してからランニング請求オンにチェックを入れてください。
                        </span>
                    </div>
                </div>
                <div id="normalBillingGroup" class="row mb-3">
                    <div class="col-3">
                        <label for="slaesCheck">品質確認日（営業担当者）</label>
                        <input type="date" name="slaesCheck"  autocomplete="off" id="slaesCheck" class="form-control f-date" value="{{ old('slaesCheck', $project->sales_check_date) }}">
                    </div>
                    <div class="col-3">
                        <label for="deliveryDay">納品日</label>
                        <input type="date" name="deliveryDay" autocomplete="off" id="deliveryDay" class="form-control f-date" value="{{ old('deliveryDay', $project->delivery_date) }}">
                    </div>
                    <div class="col-3">
                        <label for="billing_date">請求金額</label>
                        <input type="number" name="billing_amount" id="billing_amount" class="form-control" value="{{ old('billing_amount', $project->billing_amount) }}">
                    </div>
                    <div class="col-3">
                        <label for="billing_date">請求月</label>
                        <input type="date" name="billing_date" autocomplete="off" id="billing_date" class="form-control f-date" value="{{ old('billing_date', $project->billing_date) }}">
                    </div>

                </div>

                <div id="runningBillingGroup" style="display: none;">
                    <!-- ランニング費用の追加エリア -->
                    <div id="runningContainer">
                        <!-- 追加ボタン -->
                        <div class="text-center mb-4">
                            <button type="button" class="btn btn-outline-success" id="addRunning">
                                <i class="bi bi-plus-circle"></i> ランニングを追加
                            </button>
                        </div>

                        <!-- 最初の1つ目の入力グループ -->
                        @php
                            $runningBillings = $project->runningBillings ?? collect();
                            $runningAmounts = old('running_amounts', $runningBillings->pluck('amount')->toArray());
                            $runningMonths  = old('running_months', $runningBillings
                                ->pluck('billing_month')
                                ->map(function ($billingMonth) {
                                    return $billingMonth
                                        ? \Carbon\Carbon::parse($billingMonth)->format('Y年m月')
                                        : '';
                                })
                                ->toArray());
                            $count = max(count($runningAmounts), 1); // 最低1つは出す
                        @endphp

                        @for ($i = 0; $i < $count; $i++)
                            <div class="row mb-3 running-group">
                                <div class="col-4">
                                    <label for="running_amount">ランニング金額</label>
                                    <input id="running_amount" type="number" name="running_amounts[]" class="form-control" value="{{ $runningAmounts[$i] ?? '' }}">
                                </div>
                                <div class="col-4">
                                    <label for="running_month">請求月</label>
                                    <input id="running_month" type="text" name="running_months[]" class="form-control f-month"
                                        value="{{ old('running_months.' . $i, $runningMonths[$i] ?? '') }}">
                                </div>
                                <div class="col-4 d-flex align-items-end">
                                    <button type="button" class="removeRunning mb-2"><i class=" fs-5 bi bi-x-circle"></i></button>
                                </div>
                            </div>
                            <!-- ランニング入力のテンプレート（非表示） -->
                            <div id="runningTemplate" style="display: none;">
                                <div class="row mb-3 running-group">
                                    <div class="col-4">
                                        <label for="running_amount">ランニング金額</label>
                                        <input id="running_amount"  type="number" name="running_amounts[]" class="form-control">
                                    </div>
                                    <div class="col-4">
                                        <label for="running_month">請求月</label>
                                        <input id="running_month" type="text" name="running_months[]" class="form-control f-month">
                                    </div>
                                    <div class="col-4 d-flex align-items-end">
                                        <button type="button" class="removeRunning mb-2">
                                            <i class="fs-5 bi bi-x-circle"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endfor
                    </div>
                </div>

                <div class="d-flex justify-content-center mt-5">
                    @if(!empty($project->delivery_date))
                        <button type="submit" name="field5_btn" class="btn btn-outline-primary js-btn"><i class="bi bi-pencil-square"></i>&nbsp;更新</button>
                    @elseif(empty($project->delivery_date))
                        <button type="submit" name="field5_btn" class="btn btn-outline-primary js-btn" id="field5_btn"><i class="bi bi-pencil-square"></i>&nbsp;更新</button>
                    @endif
                </div>
            </div>
                @if(old('running_enabled', $runningEnabled) || (!empty($project->sales_check_date) && !empty($project->delivery_date) && !empty($project->billing_amount) && !empty($project->billing_date)))
                    <h5 class="fw-bold mt-4" style="border-bottom: 1px solid #d3d3d3;">案件完了ボタン</h5>
                    <div class="container mt-4">
                        <div class="row mt-2">
                            <div class="col-12 d-flex align-items-center">
                                <span style="font-size: 0.80rem !important">
                                    ※案件の工程の完了を確認してから「完了」を押してください。このボタンを押すと進行状況が「完了」になり、案件一覧に表示されなくなります。
                                </span>
                            </div>
                        </div>
                        <div class="d-flex justify-content-center mt-3">
                            <button type="submit" name="field5_complete" id="field5_complete" class="btn btn-outline-success mt-2 px-5">
                                <i class="bi bi-check-circle"></i><span>&nbsp;完了</span>
                            </button>
                            
                        </div>
                        @if(!empty($project->completed_at))
                            <div class="d-flex justify-content-center mt-3">
                                {{ \Carbon\Carbon::parse($project->completed_at)->format('Y-m-d') }} 完了済
                            </div>
                        @endif

                    </div>
                @endif
        </fieldset>

        <fieldset class="mt-3 mb-3 fw-bold text-muted" id="field6">
            <h5 class="fw-bold mt-4" style="border-bottom: 1px solid #d3d3d3;">備考</h5>
            <div class="container mt-5">
                <div class="row">
                    <div class="col-2"></div>
                    <div class="col-8">
                        <textarea name="note" rows="8" class="form-control">{{ old('note', $project->note) }}</textarea>
                    </div>
                    <div class="col-2"></div>
                </div>
                <div class="row mt-5">
                    <div class="col-4"></div>
                    <div class="col-4">
                        <div class="d-flex justify-content-center">
                            <button type="submit" name="field6_btn" class="btn btn-outline-primary"><i class="bi bi-pencil-square"></i>&nbsp;更新</button>
                        </div>
                    </div>
                    <div class="col-4"></div>
                </div>
            </div>
        </fieldset>
    </form>
</div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
//技術担当者なしにチェックを入れた時の各入力フォームのdisabledの切り替え
document.addEventListener('DOMContentLoaded', function() {
    var tech_area_checkbox = document.getElementById('tech_area_checkbox');
    var own_deadline = document.getElementById('own_deadline');
    var order_sheet_received = document.getElementById('order_sheet_received');
    var targerTime_id = document.getElementById('targerTime_id');
    var tech_add_btn = document.getElementById('tech_add_btn');
    var tech_calc_btn = document.getElementById('tech_calc_btn');
    var own_reporter = document.getElementById('own_reporter');
    var customer_reporter = document.getElementById('customer_reporter');

    //技術部作業なしのチェックの有無で入力フィールドのdisabledを切り替える
    toggleFields();
    tech_area_checkbox.addEventListener('change', function() {
        toggleFields();
    });

    function toggleFields() {
        var isDisabled = tech_area_checkbox.checked;

        //技術担当者以外の入力フィールド
        [own_deadline, order_sheet_received, targerTime_id, tech_add_btn, tech_calc_btn, own_reporter, customer_reporter].forEach(el => {
            if (el) el.disabled = isDisabled;
        });

        //技術担当者の入力フィールド
        document.querySelectorAll('.technicalOfficer select, .technicalOfficer input').forEach(el => {
            el.disabled = isDisabled;
        });
    }

    //担当者追加ボタンの処理
    tech_add_btn.addEventListener('click', function() {
        setTimeout(() => {
            toggleFields();
        }, 0);
    });
});
</script>

<script>
//技術部作業なしにチェックがある間は作業開始日、作業終了日、最終品質管理日をdisabled。作業開始日に入力がある間は技術部作業なしをdisabled。
    document.addEventListener('DOMContentLoaded', function() {
        var techStartCheckbox = document.getElementById('tech_start_checkbox');
        var techStartInput = document.getElementById('tech_start_input');
        var techEnd = document.getElementById('tech_end');
        var techCheckDate = document.getElementById('tech_check_date');

        toggleFields();

        techStartCheckbox.addEventListener('change', function() {
            toggleFields();
        });

        function toggleFields() {
            if (techStartCheckbox.checked) {
                techStartInput.disabled = true;
                techEnd.disabled = true;
                techCheckDate.disabled = true;
            } else {
                techStartInput.disabled = false;
                techEnd.disabled = false;
                techCheckDate.disabled = false;
            }
        }
    });
</script>
<script>
document.querySelectorAll('.js-btn').forEach(function(button) {
    button.addEventListener('click', function(event) {

        const btn = event.target.closest('button');
        const clickBtn = btn?.name;
        //console.log(clickBtn);

        if (clickBtn == 'field4_btn'){
            const techStartInput = document.getElementById('tech_start_input').value;
            const techStartCheckbox = document.getElementById('tech_start_checkbox').checked;
            const techStartDatabase = "{{ $project->tech_start ?? '' }}";

            const alert = (!techStartDatabase && techStartInput) || (!techStartDatabase && techStartCheckbox);

            if (alert) {
                event.preventDefault();
                Swal.fire({
                    title: '更新の確認',
                    html: '技術部作業なしにチェックもしくは、<br>作業開始日を入力して更新を行うと進行状況が<br>「進行中」に変更されます。',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: '決定',
                    cancelButtonText: 'キャンセル',
                    reverseButtons: true,
                }).then((result) => {
                    if (result.isConfirmed) {
                        const form = document.getElementById('projectForm');

                        const hidden = document.createElement('input');
                        hidden.type = 'hidden';
                        hidden.name = 'field4_btn';
                        hidden.value = '1';
                        form.appendChild(hidden);

                        form.submit();
                    }
                });
            }
        }
        else if (clickBtn == 'field5_btn'){
            const slaesCheck_input = document.getElementById('slaesCheck').value;
            const deliveryDay_input = document.getElementById('deliveryDay').value;
            const billing_amount_input = document.getElementById('billing_amount').value;
            const billing_date_input = document.getElementById('billing_date').value;

            const alert = (deliveryDay_input && slaesCheck_input && billing_amount_input && billing_date_input);
            const field5_complete = document.getElementById('field5_complete');

            if (alert && !field5_complete) {
                event.preventDefault();
                Swal.fire({
                    title: '更新の確認',
                    html: 'このブロックをすべて入力してから更新を<br>行うと「完了」ボタンが表示されます。',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: '決定',
                    cancelButtonText: 'キャンセル',
                    reverseButtons: true,
                }).then((result) => {
                    if (result.isConfirmed) {
                        const form = document.getElementById('projectForm');

                        const hidden = document.createElement('input');
                        hidden.type = 'hidden';
                        hidden.name = 'field5_btn';
                        hidden.value = '1';
                        form.appendChild(hidden);

                        form.submit();
                    }
                });
            }
        }
    })
})
</script>
<script>
    $(document).ready(function() {
		$('#field5_complete').on('click', function(event) {
			event.preventDefault();

			Swal.fire({
                title: '更新の確認',
                html:'案件状況を完了に更新しますか？',
				icon: 'warning',
				showCancelButton: true,
                confirmButtonText: 'はい',
                cancelButtonText: 'いいえ',
			}).then((result) => {
                    if (result.isConfirmed) {
                        const form = document.getElementById('projectForm');

                        const hidden = document.createElement('input');
                        hidden.type = 'hidden';
                        hidden.name = 'field5_complete';
                        hidden.value = '1';
                        form.appendChild(hidden);

                        form.submit();
                    }
                });
		});
	});
</script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    //field1の必須項目値
    var clientNo = document.getElementById('clientNo').value; //顧客No
    var clientName = document.getElementById('clientName').value; //顧客名
    var estimateNo = document.getElementById('estimateNo').value; //見積りNo
    var estimateAmount_id = document.getElementById('estimateAmount_id').value; //見積金額
    var projectName = document.getElementById('projectName').value; //案件名
    var sales_charge = document.getElementById('sales_charge').value; //営業担当
    var hidden_contract = document.getElementById('hidden_contract'); //案件状況
    var field2 = document.getElementById('field2');

        //field1の必須項目値がすべて入力済み
        if(clientNo && clientName && estimateNo && estimateAmount_id && projectName && sales_charge && hidden_contract.value != "NULL"){
            field2.classList.remove('collapse');
            field2.removeAttribute('disabled');
        }

    //field2の必須項目値
    var salse_id = document.getElementById('salse_id').value; //営業部：割合金額
    var salsePercent_id = document.getElementById('salsePercent_id').value; //営業部：割合％
    var technology_id = document.getElementById('technology_id').value; //技術部：割合金額
    var technologyPercent_id = document.getElementById('technologyPercent_id').value; //技術部：割合％

        //field2の必須項目値があれば、field3のcollapseとdisabledを削除
        if (salse_id && salsePercent_id && technology_id && technologyPercent_id) {
            var field3 = document.getElementById('field3');
            field3.classList.remove('collapse');
            field3.removeAttribute('disabled');
        }

     // field4の必須項目（DBに技術部スタッフがいるか）
    var selectTechnologyUsers = @json($select_technology_users);

    if (selectTechnologyUsers.length > 0) {
        var field4 = document.getElementById('field4');
        if (field4) {
            field4.classList.remove('collapse');
            field4.removeAttribute('disabled');
        }
    }

    // 作業日情報
    var techStart = document.getElementById('tech_start_input').value;
    var techEnd = document.getElementById('tech_end').value;
    var techCheck = document.getElementById('tech_check_date').value;
    var techStartCheckbox = document.getElementById('tech_start_checkbox').checked;

    // 技術部の作業なしチェックが入っている もしくは 全項目が入力されている場合、field5を表示
    if (techStartCheckbox || (techStart && techEnd && techCheck)) {
        var field5 = document.getElementById('field5');
        if (field5) {
            field5.classList.remove('collapse');
            field5.removeAttribute('disabled');
        }
    }

});
</script>

<!-- フォーム入力中のEnterキーを無効 -->
<script>
    document.addEventListener("keydown", function(event) {
        if (event.key === "Enter" && event.target.tagName === "INPUT") {
            event.preventDefault(); // エンターキーの動作を無効化
        }
    });
</script>

@if ($errors->any())
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            setTimeout(function() {
                var errorField = document.querySelector('.is-invalid');
                // console.log(errorField);
                if (errorField) {
                    errorField.scrollIntoView({ behavior: 'smooth' });
                }
            }, 100);
        });
    </script>
@endif
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const pdfFile = document.getElementById('pdfFile');
        const uploadDelete = document.getElementById('uploadDelete');

        if(uploadDelete && pdfFile){
            uploadDelete.addEventListener('click', function(e){
                e.preventDefault();
                pdfFile.value = '';
            });
        }
    });
</script>
@endsection
