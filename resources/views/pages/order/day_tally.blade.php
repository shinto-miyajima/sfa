@php
    use Carbon\Carbon;

    // 日付一覧を生成
    $dates = [];
    $period = Carbon::parse($day_tally_start)
            ->toPeriod(Carbon::parse($day_tally_end));
    foreach ($period as $d) {
        $dates[] = $d->copy();
    }

    // 7日単位の週に分割
    $weeks = array_chunk($dates, 7);
@endphp



{{-- ============================================
    目標・実績（右側に固定表示するエリア）
============================================ --}}
<table cellspacing="0" cellpadding="5" style="float:right; margin-left:20px;">
    <thead>
        <tr>
            <th colspan="3">
                対象期間：{{ Carbon::parse($day_tally_start)->format('Y/m/d') }}
                〜 
                {{ Carbon::parse($day_tally_end)->format('Y/m/d') }}
            </th>
            <th colspan="2">日ごとの集計表</th>
        </tr>
        <tr>
            <th></th>
            <th colspan="2">1か月全体目標</th>
            <th colspan="2">1か月個人目標</th>
            <th colspan="2">実績</th>
        </tr>
        <tr>
            <th>ユーザー</th>
            <th>見積作成数</th>
            <th>見積金額</th>
            <th>見積作成数</th>
            <th>見積金額</th>
            <th>見積作成数</th>
            <th>見積金額</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($sales_staffs as $s)
            @php
                $user_projects = $day_tally->where('assignee', $s->id);

                $total_count  = $user_projects->count();
                $total_amount = $user_projects->sum('estimate_money');

                // 個人目標と比較
                $count_ng  = $total_count < $s->personal_target_count;
                $amount_ng = $total_amount < $s->personal_target_amount;
            @endphp
            <tr>
                <td>{{ $s->last_name }}</td>

                {{-- 全体目標 --}}
                <td>{{ $s->total_target_count }}</td>
                <td>{{ number_format($s->total_target_amount) }}</td>

                {{-- 個人目標 --}}
                <td>{{ $s->personal_target_count }}</td>
                <td>{{ number_format($s->personal_target_amount) }}</td>

                {{-- 実績（件数） --}}
                <td style="{{ $count_ng ? 'color:red; font-weight:bold;' : '' }}">
                    {{ $total_count }}
                </td>

                {{-- 実績（金額） --}}
                <td style="{{ $amount_ng ? 'color:red; font-weight:bold;' : '' }}">
                    {{ number_format($total_amount) }}
                </td>
            </tr>
        @endforeach


        @php
            // 全体目標（按分）の合計
            $sum_total_target_count  = $sales_staffs->sum('total_target_count');
            $sum_total_target_amount = $sales_staffs->sum('total_target_amount');

            // 個人目標の合計
            $sum_personal_target_count  = $sales_staffs->sum('personal_target_count');
            $sum_personal_target_amount = $sales_staffs->sum('personal_target_amount');

            // 実績合計
            $sum_actual_count  = $day_tally->count();
            $sum_actual_amount = $day_tally->sum('estimate_money');

            // 赤判定（実績 < 個人目標）
            $sum_count_ng  = $sum_actual_count  < $sum_personal_target_count;
            $sum_amount_ng = $sum_actual_amount < $sum_personal_target_amount;
        @endphp


        <tr>
            <td>合計</td>

            {{-- 全体目標 --}}
            <th>{{ $sum_total_target_count }}</th>
            <th>{{ number_format($sum_total_target_amount) }}</th>

            {{-- 個人目標 --}}
            <th>{{ $sum_personal_target_count }}</th>
            <th>{{ number_format($sum_personal_target_amount) }}</th>

            {{-- 実績（件数） --}}
            <th style="{{ $sum_count_ng ? 'color:red; font-weight:bold;' : '' }}">
                {{ $sum_actual_count }}
            </th>

            {{-- 実績（金額） --}}
            <th style="{{ $sum_amount_ng ? 'color:red; font-weight:bold;' : '' }}">
                {{ number_format($sum_actual_amount) }}
            </th>
        </tr>
    </tbody>
</table>




{{-- ============================================
    週ごとに小テーブルを出力
============================================ --}}
@foreach ($weeks as $week)
    <table border="1" cellspacing="0" cellpadding="5" style="margin-bottom:30px; clear:both;">

        {{-- ===== ヘッダー（日付） ===== --}}
        <thead>
            <tr>
                <th></th>
                @foreach ($week as $d)
                    <th>{{ $d->format('n月j日') }}</th>
                @endforeach
            </tr>
        </thead>

        <tbody>

            {{-- ===== ユーザーごとの日別件数 ===== --}}
            @foreach ($sales_staffs as $s)
                <tr>
                    <td>{{ $s->last_name }}</td>

                    @foreach ($week as $d)
                        @php
                            $count_day = $day_tally
                                ->where('assignee', $s->id)
                                ->where('estimate_create_date', $d->format('Y-m-d'))
                                ->count();
                        @endphp
                        <td>{{ $count_day }}</td>
                    @endforeach
                </tr>
            @endforeach

            {{-- ===== 合計行 ===== --}}
            <tr>
                <th>合計</th>
                @foreach ($week as $d)
                    @php
                        $sum_day = $day_tally
                            ->where('estimate_create_date', $d->format('Y-m-d'))
                            ->count();
                    @endphp
                    <th>{{ $sum_day }}</th>
                @endforeach
            </tr>

        </tbody>
    </table>
@endforeach
