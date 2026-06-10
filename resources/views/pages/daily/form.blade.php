@extends('layouts.base')

@section('title', $form_title)

@section('content')
@include('templates.daily_work_card')
@include('templates.daily_work_message')
@include('modals.daily_submit_modal')

<div class="row mb-3">
    <div class="col-12 col-xxl-9">
        <form method="POST" action="{{ $form_type == 'create' ? route('daily.store') : route('daily.update', $daily->id ) }}" id="d_form">
        @csrf
            <div class="card shadow my-3 p-4 w-100">
                <div class="daily_time_form poision-relative">
                    @if($form_type == 'create')
                    <div class="text-end position-absolute top-15px end-2">
                        @if($last_daily == null)
                        <a href="{{ route('daily.copy') }}" class="btn btn-primary">前日の内容をコピー</a>
                        @else
                        <button class="btn btn-primary" disabled>前日の内容をコピー</button>
                        @endif
                    </div>
                    @endif
                    @if(isset($copy_error) && $copy_error)
                    <div class="fw-bold text-danger mb-2">コピーする日報がありません</div>
                    @endif
                    <div class="row mb-3">
                        <div class="col-12 col-md-6">
                            <div class="fw-bold">勤務日</div>
                            <div class="position-relative">
                                <input type="text" name="d_work_date" class="form-control form-control-sm f-workdate d_work_date" value="{{ $timecard->work_date ?? date('Y-m-d') }}" data-get-url="{{ route('daily.get_data') }}" {{ $form_type == 'edit' ? 'disabled' : null }}>
                                @if($form_type == 'edit')
                                <input type="hidden" name="d_work_date" value="{{ $timecard->work_date ?? date('Y-m-d') }}">
                                @endif
                                <div class="d-none position-absolute top-25 end-2 spinner-border text-secondary spinner-border-sm date_change_spinner">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                            </div>
                            {{-- editing flag for javascript ajax --}}
                            @if($form_type == 'edit')
                                <input type="hidden" name="current_daily_id" value="{{ $daily->id }}">
                            @endif
                            <div class="daily_error mt-1 text-danger">
                                {{ $daily_check ? '※この日付の日報データはすでに作成されています。提出済みまたは下書きのデータを編集するか、削除してから新しく作成してください。' : null }}
                            </div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-12 col-md-6 mb-2 mb-md-0">
                            <div class="fw-bold">勤務時間</div>
                        @php
                            $defaultStart = '';
                            $defaultEnd = '';

                            if (isset($user) && $user->working_system === 0) {
                                $defaultStart = '9:00';
                                $defaultEnd = '18:00';
                            } elseif (isset($timecard) && isset($timecard->timecard_format)) {
                                $defaultStart = $timecard->timecard_format['start_at'] ?? '';
                                $defaultEnd = $timecard->timecard_format['end_at'] ?? '';
                            }
                        @endphp

                            <div>
                                <div class="hstack gap-1">
                                    <input type="text" name="d_work_start" class="form-control form-control-sm f-time d_work_start" value="{{  $defaultStart }}">
                                    ～
                                    <input type="text" name="d_work_end" class="form-control form-control-sm f-time d_work_end" value="{{ $defaultEnd  }}" >
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="d-flex align-items-center">
                                <span class="fw-bold">休憩時間</span>
                                <div class="form-check p-0 ms-3">
                                    <input class="form-check-input mx-2" type="checkbox" id="d_rest_check" {{ isset($timecard) && $timecard->rest_time == 0 ? 'checked' : null}}>
                                    <label class="form-cehck-label" for="d_rest_check">休憩なし
                                </div>
                            </div>
                            <div>
                                <div class="hstack gap-1">
                                    <input type="text" name="d_rest_start" class="form-control form-control-sm f-time d_rest_start" value="{{ $form_type == 'edit' ? $timecard->timecard_format['rest_start_at'] : '12:00' }}">
                                    ～
                                    <input type="text" name="d_rest_end" class="form-control form-control-sm f-time d_rest_end" value="{{ $form_type == 'edit' ? $timecard->timecard_format['rest_end_at'] : '13:00' }}">
                                    <input type="hidden" name="d_rest_time" class="d_rest_time" value="{{ $timecard->rest_time ?? 0 }}">
                                    <input type="hidden" name="d_rest_start_hidden" class="d_rest_start_hidden" value="{{ $timecard->timecard_format['rest_start_at'] ?? null }}">
                                    <input type="hidden" name="d_rest_end_hidden" class="d_rest_end_hidden" value="{{ $timecard->timecard_format['rest_end_at'] ?? null }}">

                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card card-body bg-light">
                        @if(!isset($daily) || $daily->state == 0)
                        <span class="text-secondary" style="font-size: small;">
                            <i class="bi bi-exclamation-circle me-1"></i>申請内容の変更はこちらではできません。変更がある場合は現在の申請を削除して新しく申請してください。
                        </span>
                        @endif

                        <div class="mt-1">
                            <span class="fw-bold me-2">時間休暇</span>
                            <span class="leave_none">
                                @if($is_today_leave == false)
                                    申請なし
                                @endif
                            </span>

                            <span class="leave1">
                                @if(isset($today_leave[0]))
                                    {{ $today_leave[0]['type_name'] }}：{{ $today_leave[0]['start'] }}～{{ $today_leave[0]['end'] }}({{ $today_leave[0]['time'] }})
                                @endif
                            </span>
                            <input type="hidden" name="d_leave1_start" class="d_leave1_start" value="{{ $today_leave[0]['start'] ?? null }}">
                            <input type="hidden" name="d_leave1_end" class="d_leave1_end" value="{{ $today_leave[0]['end'] ?? null }}">
                            <input type="hidden" name="d_leave1_time" class="d_leave1_time" value="{{ $today_leave[0]['minutes'] ?? null }}">
                            <input type="hidden" name="d_leave1_type" class="d_leave1_type" value="{{ $today_leave[0]['type'] ?? null }}">

                            <span class="leave2">
                                @if(isset($today_leave[1]))
                                    、{{ $today_leave[1]['type_name'] }}：{{ $today_leave[1]['start'] }}～{{ $today_leave[1]['end'] }}({{ $today_leave[1]['time'] }})
                                @endif
                            </span>
                            <input type="hidden" name="d_leave2_start" class="d_leave2_start" value="{{ $today_leave[1]['start'] ?? null }}">
                            <input type="hidden" name="d_leave2_end" class="d_leave2_end" value="{{ $today_leave[1]['end'] ?? null }}">
                            <input type="hidden" name="d_leave2_time" class="d_leave2_time" value="{{ $today_leave[1]['minutes'] ?? null }}">
                            <input type="hidden" name="d_leave2_type" class="d_leave2_type" value="{{ $today_leave[1]['type'] ?? null }}">
                        </div>

                        <div class="mt-2">
                            <span class="fw-bold me-2">残業時間</span>
                            <span class="overtime_none">
                                @if($is_today_overtime == false)
                                    申請なし
                                @endif
                            </span>
                            <span class="overtime1">
                                @if(isset($today_overtime[0]))
                                    {{ $today_overtime[0]['start'] }}～{{ $today_overtime[0]['end'] }}({{ $today_overtime[0]['time'] }})
                                @endif
                            </span>
                            <input type="hidden" name="d_overtime1_start" class="d_overtime1_start" value="{{ $today_overtime[0]['start'] ?? null }}">
                            <input type="hidden" name="d_overtime1_end" class="d_overtime1_end" value="{{ $today_overtime[0]['end'] ?? null }}">
                            <input type="hidden" name="d_overtime1_time" class="d_overtime1_time" value="{{ $today_overtime[0]['time'] ?? null }}">

                            <span class="overtime2">
                                @if(isset($today_overtime[1]))
                                    、{{ $today_overtime[1]['start'] }}～{{ $today_overtime[1]['end'] }}({{ $today_overtime[1]['time'] }})
                                @endif
                            </span>
                            <input type="hidden" name="d_overtime2_start" class="d_overtime2_start" value="{{ $today_overtime[1]['start'] ?? null }}">
                            <input type="hidden" name="d_overtime2_end" class="d_overtime2_end" value="{{ $today_overtime[1]['end'] ?? null }}">
                            <input type="hidden" name="d_overtime2_time" class="d_overtime2_time" value="{{ $today_overtime[1]['time'] ?? null }}">
                        </div>
                    </div>
                </div>

                <div class="card border text-center my-3 pt-2">
                    <div class="container">
                        <ul class="row ps-0 mb-2">
                            <li class="col-6 col-md py-2">
                                <p class="fw-bold">勤務時間</p>
                                <span id="d_working_time">{{ $timecard->timecard_calc['working_time'] ?? '0時間0分' }}</span>
                                <input type="hidden" name="d_working_time" value="{{ $timecard->working_time ?? null }}">
                                <input type="hidden" name="d_rest_time" value="60">
                            </li>
                            <li class="vr d-none d-md-block p-0"></li>
                            <li class="col-6 col-md py-2">
                                <p class="fw-bold">残業時間</p>
                                <span id="d_overtime_time">{{ $timecard->timecard_calc['overtime_total'] ?? '' }}</span>
                                <input type="hidden" name="d_overtime_time" value="{{ $timecard->overtime_total ?? null }}">
                            </li>
                            <li class="vr d-none d-md-block p-0"></li>
                            @if ($user->working_system == 1)
                                <li class="col-6 col-md py-2">
                                    <p class="fw-bold">コアタイム</p>
                                    <span id="d_core_time">{{ $timecard->timecard_calc['core_time'] ?? '0時間0分' }}</span>
                                    <input type="hidden" name="d_core_time" value="{{ $timecard->core_time ?? null }}">
                                </li>
                                <li class="vr d-none d-md-block p-0"></li>
                                <li class="col-6 col-md py-2">
                                    <p class="fw-bold">フレキシブルタイム</p>
                                    <span id="d_flex_time">{{ $timecard->timecard_calc['flex_time'] ?? '0時間0分' }}</span>
                                    <input type="hidden" name="d_flex_time" value="{{ $timecard->flex_time ?? null }}">
                                </li>
                                <li class="vr d-none d-md-block p-0"></li>
                            @else
                                    <input type="hidden" name="d_core_time" value="{{ $timecard->core_time ?? null }}">
                                    <input type="hidden" name="d_flex_time" value="{{ $timecard->flex_time ?? null }}">
                            @endif
                            <input type="hidden" name="working_system" value="{{ $user->working_system }}">
                            <li class="col-6 col-md py-2">
                                <p class="fw-bold">外出業務</p>
                                <span id="d_outside_time">{{ $daily->worktime['outside'] ?? '0時間0分' }}</span>
                                <input type="hidden" name="d_outside_time" value="{{ $daily->outside_worktime ?? null }}">
                            </li>
                            <li class="vr d-none d-md-block p-0"></li>
                            <li class="col-6 col-md py-2">
                                <p class="fw-bold">内勤業務</p>
                                <span id="d_inside_time">{{ $daily->worktime['inside'] ?? '0時間0分' }}</span>
                                <input type="hidden" name="d_inside_time" value="{{ $daily->inside_worktime ?? null }}">
                            </li>
                        </ul> 
                    </div>
                </div>

                <div class="py-2 d-md-flex justify-content-between">
                    <p class="text-start mb-0 fw-bold flex-grow-1">業務報告</p>
                    <ul class="mb-0 ps-sm-0 d-sm-flex justify-content-end align-items-center">
                        <li class="pe-3">
                            <span class="pe-2 fw-bold">受注案件</span>
                            <span id="d_project_time">{{ $daily->worktime['project'] ?? '0時間00分' }}</span>
                        </li>
                        <li class="pe-3">
                            <span class="pe-2 fw-bold">顧客業務</span>
                            <span id="d_customer_time">{{ $daily->worktime['customer'] ?? '0時間00分' }}</span>
                        </li>
                        <li class="pe-3">
                            <span class="pe-2 fw-bold">社内業務</span>
                            <span id="d_internal_time">{{ $daily->worktime['internal'] ?? '0時間00分' }}</span>
                        </li>
                        <input type="hidden" name="d_project_time" value="{{ $daily->project_worktime ?? null }}">
                        <input type="hidden" name="d_customer_time" value="{{ $daily->customer_worktime ?? null }}">
                        <input type="hidden" name="d_internal_time" value="{{ $daily->internal_worktime ?? null }}">
                    </ul>
                </div>

                <div class="mx-md-3 mb-4">
                    <div id="daily-work">
                        @if($form_type == 'create')<!-- 日報作成 -->
                            <!-- 定期業務 -->
                            @if(isset($today_works) && $today_works != null)
                                @foreach($today_works as $key => $work)
                                    @include('pages.daily.copy_work_card')
                                @endforeach
                            @endif
                            <!-- 前日のコピー -->
                            @if(isset($last_daily_works) && $last_daily_works != null)
                                @foreach($last_daily_works as $key => $work)
                                    @include('pages.daily.copy_work_card')
                                @endforeach
                            @endif

                            @if($today_works == null && $last_daily_works == null)
                                <div class="card border mb-2" id="daily-work-message">
                                    <div class="card-body">業務内容を右下のボタンから選択して追加してください。</div>
                                </div>
                            @endif

                        @else<!-- 日報編集 -->
                            @if(isset($daily_works) && count($daily_works) > 0)
                                @foreach($daily_works as $key => $work)
                                    @include('pages.daily.copy_work_card')
                                @endforeach
                            @else
                                <div class="card border mb-2" id="daily-work-message">
                                    <div class="card-body">業務内容を右下のボタンから選択して追加してください。</div>
                                </div>
                            @endif
                        @endif
                    </div>
                    <input type="hidden" name="work_card_num" value="{{ isset($daily_works) ? count($daily_works) : null }}">
                    <div class="hstack gap-2 justify-content-end">
                        <button type="button" class="btn btn-primary btn-sm px-1 px-sm-3" id="d-order-card"><i class="bi bi-plus-lg me-1"></i>受注案件</button>
                        <button type="button" class="btn btn-primary btn-sm px-1 px-sm-3" id="d-customer-card"><i class="bi bi-plus-lg me-1"></i>顧客業務</button>
                        <button type="button" class="btn btn-primary btn-sm px-1 px-sm-3" id="d-internal-card"><i class="bi bi-plus-lg me-1"></i>社内業務</button>
                    </div>
                </div>

                <div class="py-2 d-flex justify-content-between">
                    <p class="text-start mb-0 fw-bold flex-grow-1">翌営業日予定</p>
                </div>
                <div class="mx-md-3 mb-4">
                    <textarea name="nextday_schedule" class="form-control" rows="4">{{ $form_type == 'create' ? $last_daily->nextday_schedule ?? null : $daily->nextday_schedule ?? null }}</textarea>
                </div>

                <div class="py-2 d-flex justify-content-between">
                    <p class="text-start mb-0 fw-bold flex-grow-1">納期一覧</p>
                </div>
                <div class="mx-md-3 mb-4 accordion" id="accordionExample">
                    @if(count($my_projects) > 0)
                        <div class="accordion-item">
                            <div class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne">
                                    納期一覧を表示
                                </button>
                            </div>
                            <div id="collapseOne" class="accordion-collapse collapse" data-bs-parent="#accordionExample">
                                <div class="accordion-body table-responsive">
                                    <div class="d-none d-lg-block">
                                        <table class="table text-wrap" style="table-layout: fixed;">
                                            <thead>
                                                <tr>
                                                    <th scope="col" class="w-40">案件名</th>
                                                    <th scope="col">顧客名</th>
                                                    <th scope="col">社内納期・ホウレンソウ担当</th>
                                                    <th scope="col">客先納期・ホウレンソウ担当</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @if(!isset($daily) || $daily->state == 0)
                                                    @foreach($my_projects as $project)
                                                    <tr>
                                                        <td>{{ $project->project_name }}</td>
                                                        <td>{{ $project->customer_name }}</td>
                                                        <td>
                                                            <div class="pe-3">{{ $project->own_deadline }}</div>
                                                            {{ $project->own_reporter_user->full_name ?? '' }}
                                                        </td>
                                                        <td>
                                                            <div class="pe-3">{{ $project->scheduled_delivery }}</div>
                                                            {{ $project->customer_reporter_user->full_name ?? '' }}
                                                        </td>
                                                    </tr>
                                                    @endforeach
                                                @else
                                                    @foreach($my_projects as $project)
                                                    <tr>
                                                        <td>{{ $project['project'] }}</td>
                                                        <td>{{ $project['customer'] }}</td>
                                                        <td>
                                                            <span class="pe-3">{{ $project['own_deadline'] }}</span>
                                                            {{ $project['own_reporter_name'] }}
                                                        </td>
                                                        <td>
                                                            <span class="pe-3">{{ $project['scheduled_delivery'] }}</span>
                                                            {{ $project['customer_reporter_name'] }}
                                                        </td>
                                                    </tr>
                                                    @endforeach
                                                @endif
                                            </tbody>
                                        </table>
                                    </div>

                                    <div class="d-lg-none">
                                        @if(!isset($daily) || $daily->state == 0)
                                            @foreach($my_projects as $project)
                                            <ul class="list-group list-group-flush mb-3">
                                                <li class="list-group-item">
                                                    <div class="fw-bold">案件名</div>
                                                    <div>{{ $project->project_name }}</div>
                                                </li>
                                                <li class="list-group-item">
                                                    <div class="fw-bold">顧客名</div>
                                                    <div>{{ $project->customer_name }}</div>
                                                </li>
                                                <li class="list-group-item">
                                                    <div class="fw-bold">社内納期・ホウレンソウ担当</div>
                                                    <div>
                                                        <span class="pe-3">{{ $project->own_deadline }}</span>
                                                        {{ $project->own_reporter_user->full_name ?? '' }}
                                                    </div>
                                                </li>
                                                <li class="list-group-item">
                                                    <div class="fw-bold">客先納期・ホウレンソウ担当</div>
                                                    <div>
                                                        <span class="pe-3">{{ $project['scheduled_delivery'] }}</span>
                                                        {{ $project['customer_reporter_name'] }}
                                                    </div>
                                                </li>
                                            </ul>
                                            @endforeach
                                        @else
                                            @foreach($my_projects as $project)
                                                <ul class="list-group list-group-flush mb-3">
                                                    <li class="list-group-item">
                                                        <div class="fw-bold">案件名</div>
                                                        <div>{{ $project['project'] }}</div>
                                                    </li>
                                                    <li class="list-group-item">
                                                        <div class="fw-bold">顧客名</div>
                                                        <div>{{ $project['customer'] }}</div>
                                                    </li>
                                                    <li class="list-group-item">
                                                        <div class="fw-bold">社内納期・ホウレンソウ担当</div>
                                                        <div>
                                                            <span class="pe-3">{{ $project['own_deadline'] }}</span>
                                                            {{ $project['own_reporter_name'] }}
                                                        </div>
                                                    </li>
                                                    <li class="list-group-item">
                                                        <div class="fw-bold">客先納期・ホウレンソウ担当</div>
                                                        <div>
                                                            <span class="pe-3">{{ $project['scheduled_delivery'] }}</span>
                                                            {{ $project['customer_reporter_name'] }}
                                                        </div>
                                                    </li>
                                                </ul>
                                            @endforeach
                                        @endif
                                    </div>

                                </div>
                            </div>
                        </div>
                        @if(!isset($daily) || $daily->state == 0)
                            @foreach($my_projects as $key => $project)
                            <input type="hidden" name="my_project{{ $key }}[id]" value="{{ $project->id }}">
                            <input type="hidden" name="my_project{{ $key }}[customer]" value="{{ $project->customer_name }}">
                            <input type="hidden" name="my_project{{ $key }}[project]" value="{{ $project->project_name }}">
                            <input type="hidden" name="my_project{{ $key }}[own_deadline]" value="{{ $project->own_deadline }}">
                            <input type="hidden" name="my_project{{ $key }}[own_reporter]" value="{{ $project->own_reporter }}">
                            <input type="hidden" name="my_project{{ $key }}[scheduled_delivery]" value="{{ $project->scheduled_delivery }}">
                            <input type="hidden" name="my_project{{ $key }}[customer_reporter]" value="{{ $project->customer_reporter }}">
                            @endforeach
                        @else
                            @foreach($my_projects as $key => $project)
                            <input type="hidden" name="my_project{{ $key }}[id]" value="{{ $project['id'] }}">
                            <input type="hidden" name="my_project{{ $key }}[customer]" value="{{ $project['customer'] }}">
                            <input type="hidden" name="my_project{{ $key }}[project]" value="{{ $project['project'] }}">
                            <input type="hidden" name="my_project{{ $key }}[own_deadline]" value="{{ $project['own_deadline'] }}">
                            <input type="hidden" name="my_project{{ $key }}[own_reporter]" value="{{ $project['own_reporter'] }}">
                            <input type="hidden" name="my_project{{ $key }}[scheduled_delivery]" value="{{ $project['scheduled_delivery'] }}">
                            <input type="hidden" name="my_project{{ $key }}[customer_reporter]" value="{{ $project['customer_reporter'] }}">
                            @endforeach
                        @endif
                    @else 
                        <div class="card card-body border">
                            現在担当案件はありません
                        </div>
                    @endif
                        <input type="hidden" name="project_num" value="{{ count($my_projects) }}">
                </div>

                <div class="py-2 d-flex justify-content-between">
                    <p class="text-start mb-0 fw-bold flex-grow-1">気がかり案件</p>
                </div>
                <div class="mx-md-3 mb-4">
                    <div id="daily-worry">
                        @if(count($worry_projects) > 0)
                            @if(!isset($daily) || $daily->state == 0)
                                @foreach($worry_projects as $key => $project)
                                <div class="card border mb-2 position-relative worry_project_card">
                                    <div class="card-body position-relative vstack gap-3">
                                        <div class="row me-2">
                                            <div class="col-auto">
                                                <span class="fw-bold">受注案件</span>
                                            </div>
                                            <div class="col">
                                                <div>{{ $project->project_name }}</div>
                                                <div>{{ $project->customer_name }}</div>
                                            </div>
                                        </div>
                                        <input type="hidden" name="worry_project{{ $key }}[id]" value="{{ $project->id }}">
                                        <input type="hidden" name="worry_project{{ $key }}[customer]" value="{{ $project->customer_name }}">
                                        <input type="hidden" name="worry_project{{ $key }}[project]" value="{{ $project->project_name }}">
                                        <input type="hidden" name="worry_project{{ $key }}[own_deadline]" value="{{ $project->own_deadline ?? null }}">
                                        <input type="hidden" name="worry_project{{ $key }}[scheduled_delivery]" value="{{ $project->scheduled_delivery ?? null }}">
                                        <div class="row me-2">
                                            <div class="col-auto"><span class="fw-bold">備考　　</span></div>
                                            <div class="col">
                                                <textarea name="worry_project{{ $key }}[note]" class="form-control">{{ $project->note ?? '' }}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="button" class="position-absolute top-2 end-1 d_close_btn"><i class="bi bi-x-circle-fill fs-5"></i></button>
                                </div>
                                @endforeach
                            @else
                                @foreach($worry_projects as $key => $project)
                                <div class="card border mb-2 position-relative worry_project_card">
                                    <div class="card-body position-relative vstack gap-3">
                                        <div class="row me-2">
                                            <div class="col-auto">
                                                <span class="fw-bold">受注案件</span>
                                            </div>
                                            <div class="col">
                                                <div>{{ $project['project'] }}</div>
                                                <div>{{ $project['customer'] }}</div>
                                            </div>
                                        </div>
                                        <input type="hidden" name="worry_project{{ $key }}[id]" value="{{ $project['id'] }}">
                                        <input type="hidden" name="worry_project{{ $key }}[customer]" value="{{ $project['customer'] }}">
                                        <input type="hidden" name="worry_project{{ $key }}[project]" value="{{ $project['project'] }}">
                                        <input type="hidden" name="worry_project{{ $key }}[own_deadline]" value="{{ $project['own_deadline'] ?? null }}">
                                        <input type="hidden" name="worry_project{{ $key }}[scheduled_delivery]" value="{{ $project['scheduled_delivery'] ?? null }}">
                                        <div class="row me-2">
                                            <div class="col-auto"><span class="fw-bold">備考　　</span></div>
                                            <div class="col">
                                                <textarea name="worry_project{{ $key }}[note]" class="form-control">{{ $project['note'] }}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="button" class="position-absolute top-2 end-1 d_close_btn"><i class="bi bi-x-circle-fill fs-5"></i></button>
                                </div>
                                @endforeach
                            @endif
                        @else
                            <div class="card border mb-2" id="daily-worry-message">
                                <div class="card-body">
                                    気がかり案件が設定されていません。追加する場合は「気がかり案件の追加」ボタンを押してください。<br>
                                    <span class="text-secondary" style="font-size: small;"><i class="bi bi-exclamation-circle me-1"></i>案件一覧＞担当リスト画面で設定すると、自動入力されます。</span>
                                </div>
                            </div>
                        @endif
                        <input type="hidden" name="worry_project_num" value="{{ count($worry_projects) }}">
                    </div>
                    <div class="text-end">
                        <button type="button" class="btn btn-primary btn-sm" id="d-worry-card"><i class="bi bi-plus-lg"></i>気がかり案件を追加</button>
                    </div>
                </div>

                <div class="py-2 d-flex justify-content-between">
                    <p class="text-start mb-0 fw-bold flex-grow-1">休暇取得予定日</p>
                </div>
                <div class="mx-md-3 mb-4">
                    <div class="card border card-body" id="leave_request">
                        @if(count($leave_requests) > 0)
                            @if(!isset($daily) || $daily->state == 0)
                                @foreach($leave_requests as $key => $leave)
                                <div>{{ $leave->leave_type->type }}：{{ $leave->leave_format['leave_date'] }}</div>
                                <input type="hidden" name="leave_schedule{{ $key }}[id]" value="{{ $leave->id }}">
                                <input type="hidden" name="leave_schedule{{ $key }}[leave_type]" value="{{ $leave->leave_type_id }}">
                                <input type="hidden" name="leave_schedule{{ $key }}[leave_date]" value="{{ $leave->leave_format['leave_date'] }}">
                                @endforeach
                            @else
                                @foreach($leave_requests as $key => $leave)
                                <div>{{ $leave['leave_type_name'] }}：{{ $leave['leave_date'] }}</div>
                                <input type="hidden" name="leave_schedule{{ $key }}[id]" value="{{ $leave['id'] }}">
                                <input type="hidden" name="leave_schedule{{ $key }}[leave_type]" value="{{ $leave['leave_type'] }}">
                                <input type="hidden" name="leave_schedule{{ $key }}[leave_date]" value="{{ $leave['leave_date'] }}">
                                @endforeach
                            @endif
                        @else
                            休暇取得予定はありません
                        @endif
                    </div>
                    <input type="hidden" name="leave_num" value="{{ count($leave_requests) }}">
                </div>

                <input type="hidden" name="form_type" value="{{ $form_type }}">

                <div class="hstack gap-4 justify-content-center mt-5 mb-4">
                    @if($form_type == 'create' || $daily->state == 0)
                    <button name="daily_btn" value="0" type="button" class="btn btn-secondary btn-lg mx-md-4 draft_button">下書き保存</button>
                    @endif
                    <button type="button" class="btn btn-primary btn-lg mx-md-4" id="d_confirm" data-bs-toggle="modal" data-bs-target="#dailyModal" data-confirm-url="{{ route('daily.confirm') }}">送信確認</button>
                </div>
            </div>            
        </form>
    </div>
</div>

@endsection
