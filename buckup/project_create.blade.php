@extends('layouts.base')
@section('title', '受注案件登録')
@section('content')
@include('templates.project_create_template')
<script>
    function calculate() {
            const estimateAmount_id = parseFloat(document.getElementById('estimateAmount_id').value)||0;//見積金額
            const salsePercent_id = parseFloat(document.getElementById('salsePercent_id').value)||0;//営業部の割合
            const salse_id = estimateAmount_id * (salsePercent_id/100);//営業部の金額
            const technologyPercent_id = parseFloat(document.getElementById('technologyPercent_id').value)||0;//技術部の割合
            const technology_id = estimateAmount_id * (technologyPercent_id/100);//技術部の金額
            document.getElementById('salse_id').value = salse_id.toFixed(0);
            document.getElementById('technology_id').value = technology_id.toFixed(0);
        }

        function calculate2() {
            const technicalOfficers = document.querySelectorAll('.technicalOfficer');
            const target_work_time = parseFloat(document.getElementById('targerTime_id').value) || 0;

            technicalOfficers.forEach((officer) =>{
                const technology_id = parseFloat(document.getElementById('technology_id').value) || 0;
                const ratio = parseFloat(officer.querySelector('.ratio').value) || 0;

                const money = technology_id * (ratio / 100);
                officer.querySelector('.money').value = money.toFixed(0);

                const time = target_work_time * (ratio / 100);
                officer.querySelector('.time').value = time.toFixed(0);
            });
        }

        function addFields(){
            const techStaffTemplate = document.getElementById('tech-staff-template');
            const newFields = techStaffTemplate.content.cloneNode(true);
            document.getElementById("container").appendChild(newFields);;
        }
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

<div class="row my-3">
    <!--<div class="col-12 col-md-9">-->
    <div class="col-12"><!--見積情報検索を実装すれば上のdivを使う-->
        <div class="card shadow card-body mb-3">
            <form method="POST" action="{{ route('order.save.data') }}">
                @csrf
                <div class="row my-3">
                    <div class="col-4"><!--全体的にstyleで設定している幅をbootstrapクラス名に変えるcol-6やレスポンシブ用のcolなどレスポンシブで縦にするなど-->
                        <h6 class="fw-bold"><span class="text-danger">*</span>営業担当</h6>
                        <select name="sales_charge" size="1" class="refine_search form-select" style="width: 100%; height: 40px;">
                            <option value=""></option>
                            @foreach($sales_users as $sales_user)
                            <option name="salesname" value="{{ $sales_user->id }}">{{ $sales_user->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-4">
                        <h6 class="fw-bold"><span class="text-danger">*</span>成約</h6>
                        <select name="contract" size="1" class="refine_search form-select" style="width: 100%; height: 40px;">
                            <option value=""></option>
                            <option value="0">継続</option>
                            <option value="1">成約</option>
                            <option value="2">失注</option>
                            <option value="3">予算</option>
                        </select>
                    </div>
                </div>

                <h5 class="fw-bold border-bottom mt-4">営業部</h5>
                <div class="my-3 px-3">
                    <div class="row my-3">
                        <div class="col-2">
                            <h6 class="fw-bold"><span class="text-danger">*</span>顧客No</h6>
                            <input class="form-control" type="text" value="{{ old('clientNo')}}" name="clientNo" style="width: 100%; height: 40px;">
                        </div>
                        <div class="col-5">
                            <h6 class="fw-bold"><span class="text-danger">*</span>顧客名</h6>
                            <div class="row align-items-center">
                                <div class="col">
                                    <input class="form-control" value="{{ old('clientName')}}" type="text" name="clientName">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row my-3">
                        <div class="col-2">
                            <h6 class="fw-bold"><span class="text-danger">*</span>見積No</h6>
                            <input class="form-control" value="{{ old('estimateNo')}}" type="text" name="estimateNo">
                        </div>

                        <div class="col-3">
                            <h6 class="fw-bold"><span class="text-danger">*</span>見積金額</h6>
                            <input class="form-control" value="{{ old('estimateAmount')}}" type="text" name="estimateAmount" id="estimateAmount_id">
                        </div>

                        <div class="col">
                            <h6 class="fw-bold">作業割合</h6>
                            <div class="row"><!--営業、技術でd-flex-->
                                <div class="col-5"><!--"営業部"と営業部系インプットフィールドでd-flex-->
                                    <div class="row">
                                        <div class="col-auto">
                                            <h6 class="me-2 pt-2">営業部</h6>
                                        </div>
                                        <div class="col"><!--金額のインプットフィールドと割合のインプットフィールドをd-flexさせない-->
                                            <input class="form-control" value="{{ old('salesAmount')}}" type="text" name="salesAmount" id="salse_id">
                                            <div class="d-flex my-3 align-items-center"><!--割合のインプットフィールドと"%"でd-flex-->
                                                <input class="form-control" type="text" value="{{ old('salesPercent')}}" name="salesPercent" id="salsePercent_id" placeholder="割合を入力">
                                                <div class="fs-5">%</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-5"><!--"技術部"と技術部系インプットフィールドでd-flex-->
                                    <div class="row">
                                        <div class="col-auto">
                                            <h6 class="me-2 pt-2">技術部</h6>
                                        </div>
                                        <div class="col"><!--金額のインプットフィールドと割合のインプットフィールドをd-flexさせない-->
                                            <input class="form-control" type="text" value="{{ old('technologyAmount')}}" name="technologyAmount" id="technology_id">
                                            <div class="d-flex">
                                                <div class="d-flex my-3 align-items-center"><!--割合のインプットフィールドと"%"でd-flex-->
                                                    <input class="form-control" type="text" value="{{ old('technologyPercent')}}" name="technologyPercent" id="technologyPercent_id" placeholder="割合を入力">
                                                    <div class="fs-5">%</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-2 d-flex align-items-end pb-3">
                                    <button class="btn btn-primary" type="button" onclick="calculate()">計算</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row my-3">
                        <div class="col">
                            <h6 class="fw-bold"><span class="text-danger">*</span>案件名</h6>
                            <input class="form-control" type="text" value="{{ old('projectName')}}" name="projectName">
                        </div>
                    </div>

                    <div class="row my-3">
                        <div class="col">
                            <h6 class="fw-bold">契約日（受付日）</h6>
                            <input class="form-control f-date" value="{{ old('contractDay')}}" type="date" name="contractDay">
                        </div>
                        <div class="col">
                            <h6 class="fw-bold">納期（納品予定日）</h6>
                            <input class="form-control f-date" value="{{ old('deadline')}}" type="date" name="deadline">
                        </div>
                        <div class="col">
                            <h6 class="fw-bold">請求予定月</h6>
                            <input class="form-control f-date" value="{{ old('scheduled_billing')}}" type="date" name="scheduled_billing">
                        </div>
                    </div>
                    <div class="my-5 card card-body border">
                        <h5 class="fw-bold">技術部作業完了後</h5>
                        <div class="row my-3">
                            <div class="col-4">
                                <h6 class="fw-bold">品質確認日（営業担当者）</h6>
                                <input class="form-control f-date" value="{{ old('salesCheck')}}" type="date" name="salesCheck">
                            </div>
                        </div>
                        <div class="row my-3">
                            <div class="col-4">
                                <h6 class="fw-bold">納品日</h6>
                                <input class="form-control f-date" value="{{ old('deliveryDay')}}" type="date" name="deliveryDay">
                            </div>
                            <div class="col-4">
                                <h6 class="fw-bold">請求月</h6>
                                <input class="form-control f-date" value="{{ old('billing_date')}}" type="date" name="billing_date">
                            </div>
                        </div>
                    </div>
                </div>
                <h5 class="fw-bold border-bottom mt-4">技術部</h5>
                <div class="my-3 px-3">
                    <div class="row my-3">
                        <div class="col-4">
                            <h6 class="fw-bold">社内納期</h6>
                            <input class="form-control f-date" value="{{ old('own_deadline')}}" type="date" name="own_deadline">
                        </div>
                        <div class="col-4">
                            <h6 class="fw-bold">受注管理表受理日</h6>
                            <input class="form-control f-date" value="{{ old('order_sheet_received')}}" type="date" name="order_sheet_received">
                        </div>
                    </div>

                    <div class="row my-3">
                        <div class="col-4">
                            <h6 class="fw-bold">目標作業時間</h6>
                            <input class="form-control target_work_time" value="{{ old('target_work_time')}}" type="text" name="target_work_time" id="targerTime_id">
                        </div>
                    </div>

                    <div class="row mt-3 mb-2">
                        <div class="col-4 w-100">
                            <div class="d-flex align-items-center">
                                <h6 class="fw-bold">技術担当者</h6>
                            </div>
                            <div class="my-5">
                                <div class="row mb-2 technicalOfficer" style="width: 100%;">
                                    <select name="technology_charge[]" size="1" class="form-control" id="technology_chargeid" style="width: 35%; height: 40px;">
                                        <option value=""></option>
                                        @foreach($technology_users as $technology_user)
                                            <option name="technologyname" value="{{ $technology_user->id }}">{{ $technology_user->full_name }}</option>
                                        @endforeach
                                    </select>
                                    <div class="col ms-2">
                                        <div class="row align-items-center">
                                            <div class="col-auto">
                                                <h6 class="mb-0">作業割合</h6>
                                            </div>
                                            <div class="col d-flex align-items-center">
                                                <input class="form-control ratio" value="{{ old('ratio[]')}}" type="text" name="ratio[]">
                                                <h5 class="mb-0">%</h5>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col ms-2">
                                        <div class="row align-items-center">
                                            <div class="col-auto">
                                                <h6 class="mb-0">金額</h6>
                                            </div>
                                            <div class="col">
                                                <input class="form-control money" value="{{ old('money[]')}}" type="text" name="money[]">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col ms-2">
                                        <div class="row align-items-center">
                                            <div class="col-auto">
                                                <h6 class="mb-0">時間</h6>
                                            </div>
                                            <div class="col">
                                                <input class="form-control time" value="{{ old('time[]')}}" type="text" name="time[]">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div id="container"></div>
                                <div class="row mb-4">
                                    <div class="d-flex justify-content-center">
                                        <button class="btn btn-primary btn-sm mx-3 fw-bold" type="button" onclick="addFields()"><i class="bi bi-plus-lg"></i>担当者を追加</button>
                                        <button class="btn btn-outline-primary btn-sm mx-3" type="button" onclick="calculate2()">割合から計算</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                        <div class="d-flex mb-5">
                            <div style="width: 30%;">
                                <h5 class="mx-5">作業開始日</h5>
                                <input class="form-control mx-5 f-date" type="date" value="{{ old('tech_start')}}" name="tech_start" style="width: 90%;">
                            </div>
                            <div style="width: 30%;">
                                <h5 class="mx-5">作業終了日</h5>
                                <input class="form-control mx-5 f-date" type="date" value="{{ old('tech_end')}}" name="tech_end" style="width: 90%;">
                            </div>
                            <div style="width: 30%;">
                                <h5 class="mx-5">最終品質管理日（完成日）</h5>
                                <input class="form-control mx-5 f-date" type="date" value="{{ old('tech_check_date')}}" name="tech_check_date" style="width: 90%;">
                            </div>
                        </div>

                        <h5 class="mx-5">社内納期ホウレンソウ担当者</h5>
                        <select name="own_reporter" size="1" class="refine_search form-select mx-5 mb-5" style="width: 30%; height: 40px;">
                            <option value=""></option>
                            @foreach($users as $user)
                                <option name="username" value="{{ $user->id }}">{{ $user->full_name }}</option>
                            @endforeach
                        </select>

                        <h5 class="mx-5">客先納期ホウレンソウ担当者</h5>
                        <select name="customer_reporter" size="1" class="refine_search form-select mx-5 mb-5" style="width: 30%; height: 40px;">
                            <option value=""></option>
                            @foreach($users as $user)
                                <option name="username" value="{{ $user->id }}">{{ $user->full_name }}</option>
                            @endforeach
                        </select>
                        <h5 class="mx-5">案件区分</h5>
                        <div class="mx-3 mb-5 d-flex" style="width: 100%;">
                            @foreach($categories as $category)
                                <div class="form-check mx-3">
                                    <input type="checkbox" name="categories[]" value="{{ $category->id }}" class="form-check-input" id="category_{{ $category->id }}">
                                    <label for="category_{{ $category->id }}" class="form-check-label">{{ $category->category }}</label>
                                </div>
                            @endforeach
                        </div>
                        <h5>備考</h5>
                        <textarea cols="170" rows="15" name="note" class="little_letter mb-5 w-100" maxlength="100"></textarea>
                        <div class="d-flex justify-content-center">
                            <button type="submit" class="btn btn-outline-primary mb-5" style="width: 100px">登録</button>
                        </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection