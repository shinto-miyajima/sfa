@extends('layouts.base')

@section('title', '日報詳細')

@section('content')
@include('modals.daily_delete_modal')
@include('modals.comment_delete_modal')

<div class="row mb-3">
    <div class="col-12 col-xxl-9">
        <div class="card py-3 px-4 shadow mb-3">
            <div class="px-2 pb-3 border-bottom d-md-flex justify-content-between">
                <div class="mb-2 mb-md-0 fw-bold d-lg-flex align-items-center">
                    <div class="fs-5 me-3">{{ $daily->user->full_name }}</div>
                    <div>{{ $daily->user->department->department ?? '未設定' }}</div>
                    <div class="daily_state d-flex align-items-center">
                        @include('pages.daily.detail_status')
                    </div>
                </div>
                <div class="d-flex flex-column flex-sm-row justify-content-between justify-content-md-start align-items-center">

                    <div>
                        作成日時：{{ $daily->created_at }}
                        <br>
                        更新日時：{{ $daily->updated_at }}
                    </div>
                    <div class="daily_approval d-flex align-items-center" data-approval-url="{{ route('daily.approval') }}" data-daily-id="{{ $daily->id }}" data-auth-type="{{ $login_user->daily_auth }}">
                        @if($login_user->daily_auth == 'labor' && $daily->state != 0)
                            @if($timecard->approval_labor_at == null)
                            <button type="button" class="btn btn-primary ms-sm-3 px-md-4 d_approval" id="d_approval" name="d_approval" value="1">
                                <span class="daily_approval_text">承認する</span>
                                <span class="daily_approval_spinner d-none">
                                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                    承認中...
                                </span>
                            </button>
                            @else
                            <button type="button" class="btn btn-secondary ms-sm-3 px-md-4 d_approval" id="d_approval" name="d_approval" value="0">
                                <span class="daily_approval_text">承認取消</span>
                                <span class="daily_approval_spinner d-none">
                                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                    通信中...
                                </span>
                            </button>
                            @endif
                        @elseif($login_user->daily_auth == 'manager' && $daily->user->department == $login_user->department && $login_user->id != $daily->user->id)
                            @if($timecard->approval_manager_at == null)
                            <button type="button" class="btn btn-primary ms-sm-3 px-md-4 d_approval" id="d_approval" name="d_approval" value="1">
                                <span class="daily_approval_text">承認する</span>
                                <span class="daily_approval_spinner d-none">
                                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                    承認中...
                                </span>
                            </button>
                            @else
                            <button type="button" class="btn btn-secondary ms-sm-3 px-md-4 d_approval" id="d_approval" name="d_approval" value="0">
                                <span class="daily_approval_text">承認取消</span>
                                <span class="daily_approval_spinner d-none">
                                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                    通信中...
                                </span>
                            </button>
                            @endif
                        @else
                            <!-- 一般権限には何も表示しない -->
                        @endif
                    </div>
                </div>
            </div>

            <div class="card card-body fw-bold">
                <div class="row">
                    <div class="col-6 col-md-3 mb-1 border border-3 border-top-0 border-end-0 border-bottom-0">
                        勤務日
                        <div class="fs-5">{{ $timecard->timecard_format['work_date'] }}</div>
                    </div>
                    <div class="col-6 col-md-3 mb-1 border border-3 border-top-0 border-end-0 border-bottom-0">
                        勤務時間
                        <div class="fs-5">
                            {{ $timecard->timecard_format['start_at'] }}～{{ $timecard->timecard_format['end_at'] }}
                        </div>
                    </div>
                    <div class="col-6 col-md-3 mb-1 border border-3 border-top-0 border-end-0 border-bottom-0">
                        打刻時間 <a class="text-secondary" data-bs-toggle="tooltip" title="打刻時間を修正する場合はCAOCAM-AIで申請してください"><i class="bi bi-question-circle"></i></a>
                        <div class="fs-5 text-secondary">
                        @if($caocam_timestamp)
                            {{ $caocam_timestamp && $caocam_timestamp->in_time ? \Carbon\Carbon::parse($caocam_timestamp->in_time)->format('H:i') . '～' : '' }}{{ $caocam_timestamp && $caocam_timestamp->out_time ? \Carbon\Carbon::parse($caocam_timestamp->out_time)->format('H:i') : '' }}
                        @else
                            なし
                        @endif
                        </div>
                    </div>
                    <div @class(['col-6 col-md-3 mb-1 border border-3 border-top-0 border-end-0 border-bottom-0',
                        'bg-warning' => $timecard->timecard_format['rest_start_at'] != '12:00' || $timecard->timecard_format['rest_end_at'] != '13:00',
                    ])>
                        休憩時間
                        <div class="fs-5">
                            @if($timecard->rest_start_at != null)
                                {{ $timecard->timecard_format['rest_start_at'] }}～{{ $timecard->timecard_format['rest_end_at'] }}
                            @else
                                なし
                            @endif    
                        </div> 
                    </div>
                </div>

                @if($timecard->leave1_start_at != null && $timecard->leave1_type != null)
                    @php
                        $type = $timecard->leave1_type;
                        if ($type->is_day == 0 && $type->is_paid == 0) {
                            $badgeClass = 'hourly_unpaid_color'; // 時間無給
                        } elseif ($type->is_day == 1 && $type->is_paid == 0) {
                            if ($type->id == 5) {
                                $badgeClass = 'bg-secondary';
                            } else {
                                $badgeClass = 'day_unpaid_color'; // 一日無給
                            }
                        } elseif ($type->is_day == 0 && $type->is_paid == 1) {
                            $badgeClass = 'hourly_leave_color'; // 時間有給
                        } else {
                            $badgeClass = 'day_leave_color'; // 一日有給
                        }
                    @endphp
                    <div class="d-lg-flex mt-2">
                        <span class="badge text-white {{ $badgeClass }} py-1 px-2 rounded-1">
                            {{ $timecard->leave1_paid_name }}
                        </span>
                        ：{{ $timecard->timecard_format['leave1_start_at'] }}～{{ $timecard->timecard_format['leave1_end_at'] }}（{{ $timecard->timecard_calc['leave1_time'] }}）
                    </div>
                @endif
                @if($timecard->leave2_start_at != null)
                    @php
                        $type = $timecard->leave2_type;
                        if ($type->is_day == 0 && $type->is_paid == 0) {
                            $badgeClass = 'hourly_unpaid_color';
                        } elseif ($type->is_day == 1 && $type->is_paid == 0) {
                            if ($type->id == 5) {
                                $badgeClass = 'bg-secondary';
                            } else {
                                $badgeClass = 'day_unpaid_color';
                            }
                        } elseif ($type->is_day == 0 && $type->is_paid == 1) {
                            $badgeClass = 'hourly_leave_color';
                        } else {
                            $badgeClass = 'day_leave_color';
                        }
                    @endphp
                    <div class="d-lg-flex mt-2">
                        <span class="badge text-white {{ $badgeClass }} py-1 px-2 rounded-1">
                            {{ $timecard->leave2_paid_name }}
                        </span>
                        ：{{ $timecard->timecard_format['leave2_start_at'] }}～{{ $timecard->timecard_format['leave2_end_at'] }}（{{ $timecard->timecard_calc['leave2_time'] }}）
                    </div>
                @endif
                @if($timecard->overtime_total != null)
                    <div class="d-lg-flex mt-2">
                        <span class="badge overtime_color pt-1 px-2 rounded-1">残業時間</span>：{{ $timecard->timecard_format['overtime1_start_at'] }}～{{ $timecard->timecard_format['overtime1_end_at'] }}
                        @if($timecard->overtime2_start_at != null && $timecard->overtime2_end_at != null)
                            、{{ $timecard->timecard_format['overtime2_start_at'] }}～{{ $timecard->timecard_format['overtime2_end_at'] }}
                        @endif
                    </div>
                @endif
            </div>

            <div class="card border text-center mb-3 pt-2">
                <div class="container">
                    <ul class="row ps-0 mb-2">
                        <li class="col-6 col-md py-2">
                            <p class="fw-bold">勤務時間</p>{{ $timecard->timecard_calc['working_time'] }}
                        </li>
                        <li class="vr d-none d-md-block p-0"></li>
                        <li class="col-6 col-md py-2">
                            <p class="fw-bold">残業時間</p>{{ $timecard->timecard_calc['overtime_total'] }}
                        </li>
                        <li class="vr d-none d-md-block p-0"></li>
                        @if ($daily->user->working_system == 1)
                            <li class="col-6 col-md py-2">
                                <p class="fw-bold">コアタイム</p>{{ $timecard->timecard_calc['core_time'] }}
                            </li>
                            <li class="vr d-none d-md-block p-0"></li>
                            <li class="col-6 col-md py-2">
                                <p class="fw-bold">フレキシブルタイム</p>{{ $timecard->timecard_calc['flex_time'] }}
                            </li>
                            <li class="vr d-none d-md-block p-0"></li>
                        @endif
                        <li class="col-6 col-md py-2">
                            <p class="fw-bold">外出業務</p>{{ $daily->worktime['outside'] }}
                        </li>
                        <li class="vr d-none d-md-block p-0"></li>
                        <li class="col-6 col-md py-2">
                            <p class="fw-bold">内勤業務</p>{{ $daily->worktime['inside'] }}
                        </li>
                    </ul> 
                </div>
            </div>

            <div class="py-2 d-md-flex justify-content-between">
                <p class="text-start mb-0 fw-bold flex-grow-1">業務報告</p>
                <ul class="mb-0 ps-sm-0 d-sm-flex justify-content-end align-items-center">
                    <li class="pe-3">
                        <span class="pe-2 fw-bold">受注案件</span>{{ $daily->worktime['project'] }}
                    </li>
                    <li class="pe-3">
                        <span class="pe-2 fw-bold">顧客業務</span>{{ $daily->worktime['customer'] }}
                    </li>
                    <li class="pe-3">
                        <span class="pe-2 fw-bold">社内業務</span>{{ $daily->worktime['internal'] }}
                    </li>
                </ul>
            </div>
            <div class="mb-4 mx-3">
                @if(count($daily_works) > 0)
                    @foreach($daily_works as $key => $work)
                    <div class="card border mb-2">
                        <div class="card-body vstack gap-2">
                            <div class="d-lg-flex align-items-lg-center">
                                <div class="hstack gap-3 col-auto">
                                    <div><span class="badge text-bg-info px-3 py-2">{{ $work->work_class_name }}</span></div>
                                    <div class="fw-bold">
                                        {{ $work->work_data['start'] }}～{{ $work->work_data['end'] }}（{{ $work->work_data['work_total'] }}）
                                    </div>
                                </div>
                                <div class="d-md-flex col">
                                    @if($work->project_id)
                                        <div class="ms-lg-3 fw-bold text-wrap">
                                        {{ $work->project->customer_name }} / {{ $work->project->project_name }}
                                        </div>
                                    @elseif($work->customer_name)
                                        <div class="ms-lg-3 fw-bold">
                                            {{ $work->customer_name }}
                                        </div>
                                    @endif
                                    @if($work->daily_work_content_id)
                                    <div class="ms-md-3 col-auto d-flex align-items-center">{{ $work->content->daily_work_content }}</div>
                                    @endif
                                </div>
                            </div>
                            @if($work->work_detail)
                            <div class="bg-light px-2">
                                {!! nl2br(e($work->work_detail)) !!}
                            </div>
                            @endif
                        </div>
                    </div>
                    @endforeach
                @else
                    <div class="card border card-body">
                        業務報告はありません
                    </div>
                @endif
            </div>

            <div class="py-2 d-flex justify-content-between">
                <p class="text-start mb-0 fw-bold flex-grow-1">翌営業日予定</p>
            </div>
            <div class="mx-3 mb-4">
                <div class="card border card-body">
                    {!! $daily->nextday_schedule != null ? nl2br(e($daily->nextday_schedule)) : '予定はありません' !!}
                </div>
            </div>

            <div class="py-2 d-flex justify-content-between">
                <p class="text-start mb-0 fw-bold flex-grow-1">納期一覧</p>
            </div>
            <div class="mx-3 mb-4 table-responsive">
                @if($my_project != null)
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
                            @foreach($my_project as $project)
                            <tr>
                                <td>{{ $project['project'] }}</th>
                                <td>{{ $project['customer'] }}</td>
                                <td>
                                    <div class="pe-3">{{ $project['own_deadline'] }}</div>
                                    {{ $project['own_reporter_name'] }}
                                </td>
                                <td>
                                    <div class="pe-3">{{ $project['scheduled_delivery'] }}</div>
                                    {{ $project['customer_reporter_name'] }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="card border card-body">
                        納期一覧はありません
                    </div>
                @endif
            </div>

            <div class="py-2 d-flex justify-content-between">
                <p class="text-start mb-0 fw-bold flex-grow-1">懸念案件</p>
            </div>
            <div class="mx-3 mb-4">
                @if($worry_project != null)
                    @foreach($worry_project as $project)
                    <div class="card border mb-2">
                        <div class="card-body vstack gap-2">
                            <div class="fw-bold">{{ $project['customer'] }} / {{ $project['project'] }}</div>
                            <div class="row me-2">
                                <div class="col-auto">備考</div>
                                <div class="col bg-light">
                                    <div>{!! nl2br(e($project['note'])) !!}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                @else
                    <div class="card border card-body">
                        懸念案件はありません
                    </div>
                @endif
            </div>

            <div class="py-2 d-flex justify-content-between">
                <p class="text-start mb-0 fw-bold flex-grow-1">休暇取得予定日</p>
            </div>
            <div class="mx-3 mb-4">
                @if($leave_schedule != null)
                    <div class="card border">
                        <div class="card-body">
                            @foreach($leave_schedule as $leave)
                            <div>
                                <span @class(['badge me-2',
                                    'day_leave_color' => $leave['is_day'] == 1,
                                    'hourly_leave_color' => $leave['is_day'] == 0,
                                    ])>
                                    {{ $leave['leave_name'] }}
                                </span>
                                <div class="d-md-inline">{{ $leave['leave_date'] }}</div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="card border card-body">
                        休暇予定はありません
                    </div>
                @endif
            </div>

            @if($login_user->id == $daily->user_id)
                <div class="hstack gap-4 justify-content-center mt-5 mb-4">
                    <form action="{{ route('daily.delete', $daily->id) }}" method="GET" id="daily_del">
                        <button type="button" class="btn btn-secondary btn-lg text-white mx-4 px-5" data-bs-toggle="modal" data-bs-target="#dailyDeleteModal">削除</button>
                    </form>
                    <a href="{{ route('daily.edit', $daily->id) }}" class="btn btn-primary btn-lg text-white mx-4 px-5">編集</a>
                </div>
            @endif
        </div>
    </div>

    @if($daily->state != 0 && ($daily->user_id == $login_user->id || $login_user->daily_auth == 'labor' || ($login_user->daily_auth == 'manager' && $daily->user->department == $login_user->department)))
    <div class="col col-xxl-3">
        <div class="card shadow mb-3">
            <div class="card-body comment_card">
                <h5 class="card-title fw-bold">コメント</h5>
                @if(count($comments) > 0)
                    @foreach($comments as $comment)
                    <div class="card border my-1">
                        <div class="card-header">
                            <div class="d-flex justify-content-between">
                                <div class="fw-bold">{{ $comment->user->full_name }}</div>
                                @if($login_user->id == $comment->user->id)
                                <form action="{{ route('daily.comment.del', $comment->id) }}" mehotd="GET" id="comment_del_{{ $comment->id }}">
                                    <button type="button" data-bs-toggle="modal" data-bs-target="#commentDeleteModal" data-comment-id="{{ $comment->id }}"><i class="bi bi-trash3-fill comment_del_btn"></i></button>
                                </form>
                                @endif
                            </div>
                            <div class="text-secondary">{{ $comment->created_at }}</div>
                        </div>

                        <div class="card-body">
                            <div>{!! nl2br(e($comment->comment)) !!}</div>
                            @if(count($comment->reply) > 0)
                                @foreach($comment->reply as $reply)
                                    @if($reply->reply_to_id == $comment->id)
                                        <div class="bg-light my-2 p-3 px-xxl-2 py-xxl-3">
                                            <div class="d-flex justify-content-between">
                                                <div class="fw-bold">{{ $reply->user->full_name }}</div>
                                                @if($login_user->id == $reply->user->id)
                                                <form action="{{ route('daily.comment.del', $reply->id) }}" mehotd="GET" id="reply_del_{{ $reply->id }}">
                                                    <button type="button" data-bs-toggle="modal" data-bs-target="#commentDeleteModal" data-reply-id="{{ $reply->id }}"><i class="bi bi-trash3-fill reply_del_btn"></i></button>
                                                </form>
                                                @endif
                                            </div>
                                            <div class="mb-2 text-secondary">{{ $reply->created_at }}</div>
                                            <span>{!! nl2br(e($reply->comment)) !!}</span>
                                        </div>
                                        @if($loop->last)
                                            <div class="text-end mt-3">
                                                <button class="reply_btn btn btn-outline-primary btn-sm" data-comment-id="{{ $comment->id }}" data-reply-to-user="{{ $reply->user_id }}"><i class="bi bi-arrow-return-left me-1 reply_btn"></i>返信</button>
                                            </div>
                                        @endif
                                    @endif
                                @endforeach
                            @else
                                <div class="text-end mt-3">
                                    <button class="reply_btn btn btn-outline-primary btn-sm" data-comment-id="{{ $comment->id }}" data-reply-to-user="{{ $comment->user_id }}"><i class="bi bi-arrow-return-left me-1 reply_btn"></i>返信</button>
                                </div>
                            @endif
                        </div>

                        <div class="d-none mx-3 mb-2">
                            <form method="POST" action="{{ route('daily.comment') }}" id="d_reply{{ $comment->id }}" class="reply_form">
                            @csrf
                                <textarea class="form-control reply_area" name="comment" placeholder="コメントを入力"></textarea>
                                <input type="hidden" name="daily_id" value="{{ $comment->daily_id }}">
                                <input type="hidden" name="reply_to_id" value="{{ $comment->id }}">
                                <input type="hidden" name="reply_to_user" value="">
                                <div class="reply_alert text-danger"></div>
                                <div class="text-end mt-3">
                                    <button type="button" class="btn btn-primary reply_submit_btn" data-comment-id="{{ $comment->id }}">送信</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    @endforeach
                @else
                <div>コメントはありません</div>
                @endif
            </div>
        </div>
        <div class="card shadow mb-3">
            <div class="card-body">
                <h5 class="card-title fw-bold">コメントを追加</h5>
                <form method="POST" action="{{ route('daily.comment') }}" id="d_comment">
                @csrf
                    <textarea class="form-control comment_area" name="comment" placeholder="コメントを入力"></textarea>
                    <input type="hidden" name="daily_id" value="{{ $daily->id }}">
                    <div class="comment_alert text-danger"></div>
                    <div class="text-end mt-3">
                        <button type="button" class="btn btn-primary comment_submit_btn">送信</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection