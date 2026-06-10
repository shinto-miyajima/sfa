<!-- 受注案件 -->
<template id="d-order-card-template">
    <div class="card border mb-2 card-body vstack gap-2 position-relative work_card">
        <div class="hstack gap-3">
            <div><span class="badge text-bg-info px-3 py-2">受注案件</span></div>
            <div class="hstack gap-1">
                <input type="text" name="" class="form-control form-control-sm f-time work_card_start">
                ～
                <input type="text" name="" class="form-control form-control-sm f-time work_card_end">
            </div>
            <span class="fw-bold">業務時間</span><span class="work_card_time">0時間0分</span>
            <input type="hidden" name="" class="work_card_time" value="">
        </div>
        <div class="row me-2">
            <div class="col-auto"><span class="fw-bold">受注案件</span></div>
            <div class="col">
                <select name="" class="form-select form-select-sm work_card_project">
                    <option value="" class="text-secondary">受注案件を選択</option>
                    @if(count($projects) > 0)
                        @foreach($projects as $project)
                        <option value="{{ $project->id }}">
                        {{ $project->customer_name }} / {{ $project->project_name }}
                        </option>
                        @endforeach
                    @endif
                </select>
            </div>
        </div>
        <div class="row me-2">
            <div class="col-auto"><span class="fw-bold">業務内容</span></div>
            <div class="col">
                <select name="" class="form-select form-select-sm work_card_content">
                    <option value="" class="text-secondary">業務内容を選択</option>
                    @if(count($daily_work_contents) > 0)
                        @foreach($daily_work_contents as $content)
                        <option value="{{ $content->id }}" @class([
                            'outside' => $content->is_outside == 1,
                            'inside' => $content->is_outside == 0,
                            ])>
                            {{ $content->daily_work_content }}
                        </option>
                        @endforeach
                    @endif;
                </select>
            </div>
        </div>
        <div class="row me-2">
            <div class="col-auto"><span class="fw-bold">業務詳細</span></div>
            <div class="col">
                <textarea name="" class="form-control work_card_detail"></textarea>
            </div>
        </div>
        <input type="hidden" name="" value="0" class="work_card_type">
        <button type="button" class="position-absolute top-2 end-1 d_close_btn"><i class="bi bi-x-circle-fill fs-5"></i></button>
    </div>
</template>

<!-- 顧客業務 -->
<template id="d-customer-card-template">
    <div class="card border mb-2 card-body vstack gap-2 position-relative work_card">
        <div class="hstack gap-3">
            <div><span class="badge text-bg-info px-3 py-2">顧客業務</span></div>
            <div class="hstack gap-1">
                <input type="text" name="" class="form-control form-control-sm f-time work_card_start">
                ～
                <input type="text" name="" class="form-control form-control-sm f-time work_card_end">
            </div>
            <span class="fw-bold">業務時間</span><span class="work_card_time">0時間0分</span>
            <input type="hidden" name="" class="work_card_time" value="">
        </div>
        <div class="row me-2">
            <div class="col-auto"><span class="fw-bold">業務内容</span></div>
            <div class="col">
                <select name="" class="form-select  form-select-sm work_card_content">
                    <option value="" class="text-secondary">業務内容を選択</option>
                    @if(count($daily_work_contents) > 0)
                        @foreach($daily_work_contents as $content)
                        <option value="{{ $content->id }}" @class([
                            'outside' => $content->is_outside == 1,
                            'inside' => $content->is_outside == 0
                            ])>
                            {{ $content->daily_work_content }}
                        </option>
                        @endforeach
                    @endif;
                </select>
            </div>
            <div class="col-auto"><span class="fw-bold">顧客名</span></div>
            <div class="col">
                <input type="text" name="" class="form-control form-control-sm work_card_customer">
            </div>
        </div>
        <div class="row me-2">
            <div class="col-auto">
                <span class="fw-bold">業務詳細</span>
            </div>
            <div class="col">
                <textarea name="" class="form-control work_card_detail"></textarea>
            </div>
        </div>
        <input type="hidden" name="" value="2" class="work_card_type">
        <button type="button" class="position-absolute top-2 end-1 d_close_btn"><i class="bi bi-x-circle-fill fs-5"></i></button>
    </div>
</template>

<!-- 社内業務 -->
<template id="d-internal-card-template">
    <div class="card border mb-2 card-body vstack gap-2 position-relative work_card">
        <div class="hstack gap-3">
            <div><span class="badge text-bg-info px-3 py-2">社内業務</span></div>
            <div class="hstack gap-1">
                <input type="text" name="" class="form-control form-control-sm f-time work_card_start">
                ～
                <input type="text" name="" class="form-control form-control-sm f-time work_card_end">
            </div>
            <span class="fw-bold">業務時間</span><span class="work_card_time">0時間0分</span>
            <input type="hidden" name="" class="work_card_time" value="">
        </div>
        <div class="row me-2">
            <div class="col-auto"><span class="fw-bold">業務内容</span></div>
            <div class="col">
                <select name="" class="form-select  form-select-sm work_card_content">
                    <option value="" class="text-secondary">業務内容を選択</option>
                    @if(count($daily_work_contents) > 0)
                        @foreach($daily_work_contents as $content)
                        <option value="{{ $content->id }}" @class([
                            'outside' => $content->is_outside == 1,
                            'inside' => $content->is_outside == 0
                            ])>
                            {{ $content->daily_work_content }}
                        </option>
                        @endforeach
                    @endif;
                </select>
            </div>
        </div>
        <div class="row me-2">
            <div class="col-auto">
                <span class="fw-bold">業務詳細</span>
            </div>
            <div class="col">
                <textarea name="" class="form-control work_card_detail"></textarea>
            </div>
        </div>
        <input type="hidden" name="" value="1" class="work_card_type">
        <button type="button" class="position-absolute top-2 end-1 d_close_btn"><i class="bi bi-x-circle-fill fs-5"></i></button>
    </div>
</template>

<!-- 懸念案件 -->
<template id="d-worry-card-template">
    <div class="card border mb-2 position-relative worry_project_card">
        <div class="card-body position-relative vstack gap-3">
            <div class="row me-2">
                <div class="col-auto">
                    <span class="fw-bold">受注案件</span>
                </div>
                <div class="col">
                    <select name="" class="form-select form-select-sm worry_project_id">
                        <option value="" class="text-secondary">受注案件を選択</option>
                        @if(!isset($daily) || $daily->state == 0)
                            @foreach($my_projects as $project)
                            <option value="{{ $project->id }}">
                                {{ $project->customer_name }} / {{ $project->project_name }}
                            </option>
                            @endforeach
                        @else
                            @foreach($my_projects as $project)
                            <option value="{{ $project['id'] }}">
                                {{ $project['customer'] }} / {{ $project['project'] }}
                            </option>
                            @endforeach
                        @endif
                    </select>
                </div>
                <input type="hidden" name="" value="" class="worry_project_customer">
                <input type="hidden" name="" value="" class="worry_project_name">
            </div>
            <div class="row me-2">
                <div class="col-auto"><span class="fw-bold">備考　　</span></div>
                <div class="col">
                    <textarea name="" class="form-control worry_project_note"></textarea>
                </div>
            </div>
        </div>
        <button type="button" class="position-absolute top-2 end-1 d_close_btn"><i class="bi bi-x-circle-fill fs-5"></i></button>
    </div>
</template>