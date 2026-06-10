
@switch($work->work_class)
    @case(0)<!-- 受注案件 -->
            <div class="card border mb-2 card-body vstack gap-2 position-relative work_card {{ isset($today_works) && count($today_works) > 0 ? 'regular_work' : null }}">
                <div class="hstack gap-3">
                    <div><span class="badge text-bg-info px-3 py-2">受注案件</span></div>
                    @if(isset($today_works) && count($today_works) > 0)
                        <div class="hstack gap-1">
                            <input type="text" name="work_card{{ $key }}[start]" class="form-control form-control-sm f-time work_card_start" value="{{ $work->regular_work['start'] ?? '' }}">
                            ～
                            <input type="text" name="work_card{{ $key }}[end]" class="form-control form-control-sm f-time work_card_end" value="{{ $work->regular_work['end'] ?? '' }}">

                        </div>
                        <span class="fw-bold">業務時間</span>
                        <span class="work_card_time">
                            @if(isset($today_works) && count($today_works) > 0)
                                {{ $work->regular_work['time'] ?? '0時間0分' }}
                            @else
                                0時間0分
                            @endif
                        </span>
                        <input type="hidden" name="work_card{{ $key }}[time]" class="work_card_time" value="{{ $work->work_total ?? '' }}">
                            
                    @else
                        <div class="hstack gap-1">
                            <input type="text" name="work_card{{ $key }}[start]" class="form-control form-control-sm f-time work_card_start" value="{{ $form_type == 'edit' ? $work->workData['start'] : '' }}">
                            ～
                            <input type="text" name="work_card{{ $key }}[end]" class="form-control form-control-sm f-time work_card_end" value="{{ $form_type == 'edit' ? $work->workData['end'] : '' }}">
                        </div>
                        <span class="fw-bold">業務時間</span>
                        <span class="work_card_time">
                            @if($form_type == 'edit')
                                {{ $work->workData['work_total'] ?? '0時間0分' }}
                            @else
                                0時間0分
                            @endif
                        </span>
                        <input type="hidden" name="work_card{{ $key }}[time]" class="work_card_time" value="{{ $form_type == 'edit' ? $work->work_total : '' }}">
                    @endif
                </div>
                <div class="row me-2">
                    <div class="col-auto"><span class="fw-bold">受注案件</span></div>
                    <div class="col">
                        <select name="work_card{{ $key }}[project]" class="form-select form-select-sm work_card_project">
                            <option value="" class="text-secondary">受注案件を選択</option>
                            @if(count($projects) > 0)
                                @foreach($projects as $project)
                                <option value="{{ $project->id }}" {{ $work->project_id == $project->id ? 'selected' : '' }}>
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
                        <select name="work_card{{ $key }}[content]" class="form-select form-select-sm work_card_content">
                            <option value="" class="text-secondary">業務内容を選択</option>
                            @if(count($daily_work_contents) > 0)
                                @foreach($daily_work_contents as $content)
                                <option value="{{ $content->id }}" {{ $work->daily_work_content_id == $content->id ? 'selected' : '' }}
                                    @class([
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
                        <textarea name="work_card{{ $key }}[detail]" class="form-control work_card_detail">{{ $work->work_detail ?? null }}</textarea>
                    </div>
                </div>
                @if($form_type == 'edit')
                <input type="hidden" name="work_card{{ $key }}[id]" value="{{ $work->id }}">
                @endif
                <input type="hidden" name="work_card{{ $key }}[type]" value="0" class="work_card_type">
                <button type="button" class="position-absolute top-2 end-1 d_close_btn"><i class="bi bi-x-circle-fill fs-5"></i></button>
            </div>
        @break

    @case(1)<!-- 社内業務 -->
        <div class="card border mb-2 card-body vstack gap-2 position-relative work_card">
            <div class="hstack gap-3">
                <div><span class="badge text-bg-info px-3 py-2">社内業務</span></div>
                @if(isset($today_works) && count($today_works) > 0)
                    <div class="hstack gap-1">
                        <input type="text" name="work_card{{ $key }}[start]" class="form-control form-control-sm f-time work_card_start" value="{{ $work->regular_work['start'] ?? '' }}">
                        ～
                        <input type="text" name="work_card{{ $key }}[end]" class="form-control form-control-sm f-time work_card_end" value="{{ $work->regular_work['end'] ?? '' }}">
                        </div>
                    <span class="fw-bold">業務時間</span>
                    <span class="work_card_time">
                        @if(isset($today_works) && count($today_works) > 0)
                            {{ $work->regular_work['time'] ?? '0時間0分' }}
                        @else
                            0時間0分
                        @endif
                    </span>
                    <input type="hidden" name="work_card{{ $key }}[time]" class="work_card_time" value="{{ $work->work_total ?? '' }}">
                @else
                    <div class="hstack gap-1">
                        <input type="text" name="work_card{{ $key }}[start]" class="form-control form-control-sm f-time work_card_start" value="{{  $form_type == 'edit' ? $work->workData['start'] : '' }}">
                        ～
                        <input type="text" name="work_card{{ $key }}[end]" class="form-control form-control-sm f-time work_card_end" value="{{  $form_type == 'edit' ? $work->workData['end'] : '' }}">
                        </div>
                    <span class="fw-bold">業務時間</span>
                    <span class="work_card_time">
                        @if($form_type == 'edit')
                            {{ $work->workData['work_total'] ?? '0時間0分' }}
                        @else
                            0時間0分
                        @endif
                    </span>
                    <input type="hidden" name="work_card{{ $key }}[time]" class="work_card_time" value="{{ $form_type == 'edit' ? $work->work_total : '' }}">
                @endif
                
            </div>
            <div class="row me-2">
                <div class="col-auto"><span class="fw-bold">業務内容</span></div>
                <div class="col">
                    <select name="work_card{{ $key }}[content]" class="form-select form-select-sm work_card_content">
                        <option value="" class="text-secondary">業務内容を選択</option>
                        @if(count($daily_work_contents) > 0)
                            @foreach($daily_work_contents as $content)
                            <option value="{{ $content->id }}" {{ $work->daily_work_content_id == $content->id ? 'selected' : '' }}
                                @class([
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
                    <textarea name="work_card{{ $key }}[detail]" class="form-control work_card_detail">{{ $work->work_detail ?? null }}</textarea>
                </div>
            </div>
            @if($form_type == 'edit')
                <input type="hidden" name="work_card{{ $key }}[id]" value="{{ $work->id }}">
            @endif
            <input type="hidden" name="work_card{{ $key }}[type]" value="1" class="work_card_type">
            <button type="button" class="position-absolute top-2 end-1 d_close_btn"><i class="bi bi-x-circle-fill fs-5"></i></button>
        </div>
        @break

    @case(2)<!-- 顧客業務 -->
        <div class="card border mb-2 card-body vstack gap-2 position-relative work_card">
            <div class="hstack gap-3">
                <div><span class="badge text-bg-info px-3 py-2">顧客業務</span></div>
                @if(isset($today_works) && count($today_works) > 0)
                    <div class="hstack gap-1">
                        <input type="text" name="work_card{{ $key }}[start]" class="form-control form-control-sm f-time work_card_start" value="{{ $work->regular_work['start'] ?? '' }}">
                        ～
                        <input type="text" name="work_card{{ $key }}[end]" class="form-control form-control-sm f-time work_card_end" value="{{ $work->regular_work['end'] ?? '' }}">
                        </div>
                    <span class="fw-bold">業務時間</span>
                    <span class="work_card_time">
                        @if(isset($today_works) && count($today_works) > 0)
                            {{ $work->regular_work['time'] ?? '0時間0分' }}
                        @else
                            0時間0分
                        @endif
                    </span>
                    <input type="hidden" name="work_card{{ $key }}[time]" class="work_card_time" value="{{ $work->work_total ?? '' }}">
                @else
                    <div class="hstack gap-1">
                        <input type="text" name="work_card{{ $key }}[start]" class="form-control form-control-sm f-time work_card_start" value="{{ $form_type == 'edit' ? $work->workData['start'] : '' }}">
                        ～
                        <input type="text" name="work_card{{ $key }}[end]" class="form-control form-control-sm f-time work_card_end" value="{{ $form_type == 'edit' ? $work->workData['end'] : '' }}">
                        </div>
                    <span class="fw-bold">業務時間</span>
                    <span class="work_card_time">
                        @if($form_type == 'edit')
                            {{ $work->workData['work_total'] ?? '0時間0分' }}
                        @else
                            0時間0分
                        @endif
                    </span>
                    <input type="hidden" name="work_card{{ $key }}[time]" class="work_card_time" value="{{ $form_type == 'edit' ? $work->work_total : '' }}">
                @endif
            </div>
            <div class="row me-2">
                <div class="col-auto"><span class="fw-bold">業務内容</span></div>
                <div class="col">
                    <select name="work_card{{ $key }}[content]" class="form-select form-select-sm work_card_content">
                        <option value="" class="text-secondary">業務内容を選択</option>
                        @if(count($daily_work_contents) > 0)
                            @foreach($daily_work_contents as $content)
                            <option value="{{ $content->id }}" {{ $work->daily_work_content_id == $content->id ? 'selected' : '' }}
                                @class([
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
                    <input type="text" name="work_card{{ $key }}[customer]" class="form-control form-control-sm work_card_customer" value="{{ $work->customer_name }}">
                </div>
            </div>
            <div class="row me-2">
                <div class="col-auto">
                    <span class="fw-bold">業務詳細</span>
                </div>
                <div class="col">
                    <textarea name="work_card{{ $key }}[detail]" class="form-control work_card_detail">{{ $work->work_detail ?? null }}</textarea>
                </div>
            </div>
            @if($form_type == 'edit')
                <input type="hidden" name="work_card{{ $key }}[id]" value="{{ $work->id }}">
            @endif
            <input type="hidden" name="work_card{{ $key }}[type]" value="2" class="work_card_type">
            <button type="button" class="position-absolute top-2 end-1 d_close_btn"><i class="bi bi-x-circle-fill fs-5"></i></button>
        </div>
        @break
@endswitch