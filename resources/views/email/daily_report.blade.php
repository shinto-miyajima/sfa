<body>
    <p>{{ $user->department->department }}<span style="margin-left: 1rem">{{ $user->full_name }}です。</span></p>
    <p>本日の業務報告をいたします。</p>
    <div>【勤務日付】{{ $timecard->timecard_format['work_date'] }}</div>
    <div>【勤務時刻】{{ $timecard->timecard_format['start_at'] }}～{{ $timecard->timecard_format['end_at'] }}（{{ $timecard->timecard_calc['working_time']}}）</div>
    <div>コアタイム<span style="margin-left: 1rem">{{ $timecard->timecard_calc['core_time']}}</span></div>
    <div>フレキシブルタイム<span style="margin-left: 1rem">{{ $timecard->timecard_calc['flex_time']}}</span></div>
    @if($timecard->leave1_start_at != null && $timecard->leave1_end_at != null)
        <div>
            {{ $timecard->leave1_paid_name }}
            <span style="margin-left: 1rem">
            {{ $timecard->timecard_format['leave1_start_at'] }}～{{ $timecard->timecard_format['leave1_end_at'] }}（{{ $timecard->timecard_calc['leave1_time'] }}）
            </span>
        </div>
    @endif
    @if($timecard->leave2_start_at != null && $timecard->leave2_end_at != null)
        <div>
            {{ $timecard->leave2_paid_name }}
            <span style="margin-left: 1rem">
            {{ $timecard->timecard_format['leave2_start_at'] }}～{{ $timecard->timecard_format['leave2_end_at'] }}（{{ $timecard->timecard_calc['leave2_time'] }}）
            </span>
        </div>
    @endif
    @if($timecard->overtime1_start_at != null && $timecard->overtime1_end_at != null)
        <div>残業時間
            <span style="margin-left: 1rem">{{ $timecard->timecard_format['overtime1_start_at'] }}～{{ $timecard->timecard_format['overtime1_end_at'] }}</span>
            @if($timecard->overtime2_start_at != null && $timecard->overtime2_end_at != null)
                <span style="margin-left: 1rem">{{ $timecard->timecard_format['overtime2_start_at'] }}～{{ $timecard->timecard_format['overtime2_end_at'] }}</span>
            @endif
            （{{ $timecard->timecard_calc['overtime_total']}}）
        </div>
    @endif
    
    <div>//////////////////////////////////////////////</div>
    <div>◎◎◎<span style="margin-left: 1rem">外出営業</span><span style="margin-left: 1rem">累計時間</span><span style="margin-left: 1rem">{{ $daily->worktime['outside'] }}</span></div>
    @if(!$daily_work_out->isEmpty())
        @foreach($daily_work_out as $work)
            <div>{{ $work->work_data['start'] }}～{{ $work->work_data['end'] }}　{{ $work->work_data['work_total'] }}</div>
            <div>
                業務：
                @if($work->project_id != null)
                {{ $work->project->customer_name }} / {{ $work->project->project_name }}
                @elseif($work->customer_name != null)
                {{ $work->customer_name }}&nbsp&nbsp
                @endif
                {{ $work->content->daily_work_content }}
            </div>
            @if($work->work_detail != null)
            <div>{!! nl2br(e($work->work_detail)) !!}</div>
            @endif
            <br>
        @endforeach
    @else
    <div>業務なし</div>
    @endif

    <div>//////////////////////////////////////////////</div>
    <div>◇◇◇<span style="margin-left: 1rem">内勤業務</span><span style="margin-left: 1rem">累計時間</span><span style="margin-left: 1rem">{{ $daily->worktime['inside'] }}</span></div>
    @if(!$daily_work_in->isEmpty())
        @foreach($daily_work_in as $work)
        <div>{{ $work->work_data['start'] }}～{{ $work->work_data['end'] }}<span style="margin-left: 1rem">{{ $work->work_data['work_total'] }}</span></div>
            <div>
                業務：
                @if($work->project_id != null)
                {{ $work->project->customer_name }} / {{ $work->project->project_name }}&nbsp&nbsp
                @elseif($work->customer_name != null)
                {{ $work->customer_name }}&nbsp&nbsp
                @endif
                {{ $work->content->daily_work_content }}
            </div>
            @if($work->work_detail != null)
            <div>{!! nl2br(e($work->work_detail)) !!}</div>
            @endif
            <br>
        @endforeach
    @else
    <div>業務無し</div>
    @endif

    <div>//////////////////////////////////////////////</div>
    <div>【翌営業日予定】</div>
    @if($daily->nextday_schedule)
    <div>{!! nl2br(e($daily->nextday_schedule)) !!}</div>
    @else
    <div>予定なし</div>
    @endif

    <div>//////////////////////////////////////////////</div>
    <div>【納期一覧】</div>
    @if($daily->deadline_list)
        @foreach($daily->deadline_list as $list)
        <div>業務：{{ $list['customer'] }} / {{ $list['project'] }}</div>
        <div><span style="margin-left: 1rem">社内納期：{{ $list['own_deadline'] }}</span><span style="margin-left: 1rem">客先納期：{{ $list['scheduled_delivery'] }}</span></div>
        <div><span style="margin-left: 1rem">社内納期ホウレンソウ担当者：{{ $list['own_reporter_name'] }}</span></div>
        <div><span style="margin-left: 1rem">客先納期ホウレンソウ営業担当者：{{ $list['customer_reporter_name'] }}</span></div>
        <br>
        @endforeach
    @else
    <div>特になし</div>
    @endif

    <div>//////////////////////////////////////////////</div>
    <div>【懸念案件】</div>
    @if($daily->worry_project)
        @foreach($daily->worry_project as $project)
        <div>業務：{{ $project['customer'] }} / {{ $project['project']}}</div>
        @if($project['note'])
        <div><span style="margin-left: 1rem">{!! nl2br(e($project['note'])) !!}</span></div>
        @endif
        <br>
        @endforeach
    @else
    <div>特になし</div>
    @endif

    <div>//////////////////////////////////////////////</div>
    <div>【休暇取得予定日】</div>
    @if($daily->leave_schedule)
        @foreach($daily->leave_schedule as $leave)
        <div>{{ $leave['leave_name']}}：{{ $leave['leave_date']}}</div>
        @endforeach
    @else
    <div>予定なし</div>
    @endif
    
</body>