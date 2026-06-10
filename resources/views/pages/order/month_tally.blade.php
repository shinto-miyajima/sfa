<table>
    <thead>
        <tr>
            <th rowspan="2">担当者</th>

            
            <th colspan="2">全体目標</th>
            <th colspan="2">個人目標</th>
            <th colspan="2">実績</th>
            <th colspan="8">成約状況</th>
        </tr>
        <tr>

            <th>件数</th>
            <th>金額</th>

            <th>件数</th>
            <th>金額</th>

            <th>案件数</th>
            <th>金額</th>

            <th colspan="2">継続</th>
            <th colspan="2">成約</th>
            <th colspan="2">失注</th>
            <th colspan="2">予算</th>
        </tr>

    </thead>

    <tbody>
        @foreach ($sales_staffs as $s)
            @php
                $user_project = $month_tally->where('assignee', $s->id);

                // 実績
                $count  = $user_project->count();
                $amount = $user_project->sum('estimate_money');

                // 目標
                $total_target_count  = $s->total_target_count;      // 全体目標
                $total_target_amount = $s->total_target_amount;

                $personal_target_count  = $s->personal_target_count; // 個人目標
                $personal_target_amount = $s->personal_target_amount;

                // 赤判定（実績 vs 個人目標）
                $countStyle  = $count  < $personal_target_count  ? 'color:red;font-weight:bold;' : '';
                $amountStyle = $amount < $personal_target_amount ? 'color:red;font-weight:bold;' : '';
            @endphp

            <tr>
                <td>{{ $s->last_name }}</td>

                {{-- 全体目標 --}}
                <td>{{ $total_target_count }}</td>
                <td>{{ number_format($total_target_amount) }}</td>

                {{-- 個人目標 --}}
                <td>{{ $personal_target_count }}</td>
                <td>{{ number_format($personal_target_amount) }}</td>

                {{-- 実績 --}}
                <td style="{{ $countStyle }}">{{ $count }}</td>
                <td style="{{ $amountStyle }}">{{ number_format($amount) }}</td>

                {{-- 継続 --}}
                <td>{{ $user_project->whereNotNull('accept')->where('accept', 0)->count() }}</td>
                <td>{{ number_format($user_project->whereNotNull('accept')->where('accept', 0)->sum('estimate_money')) }}</td>

                {{-- 成約 --}}
                <td>{{ $user_project->whereNotNull('accept')->where('accept', 1)->count() }}</td>
                <td>{{ number_format($user_project->whereNotNull('accept')->where('accept', 1)->sum('estimate_money')) }}</td>

                {{-- 失注 --}}
                <td>{{ $user_project->whereNotNull('accept')->where('accept', 2)->count() }}</td>
                <td>{{ number_format($user_project->whereNotNull('accept')->where('accept', 2)->sum('estimate_money')) }}</td>

                {{-- 予算 --}}
                <td>{{ $user_project->whereNotNull('accept')->where('accept', 3)->count() }}</td>
                <td>{{ number_format($user_project->whereNotNull('accept')->where('accept', 3)->sum('estimate_money')) }}</td>
            </tr>

        @endforeach
    </tbody>

    <tfoot>
        @php
            // 目標合計
            $sum_total_target_count  = $sales_staffs->sum('total_target_count');
            $sum_total_target_amount = $sales_staffs->sum('total_target_amount');

            $sum_personal_target_count  = $sales_staffs->sum('personal_target_count');
            $sum_personal_target_amount = $sales_staffs->sum('personal_target_amount');

            // 実績合計
            $sum_actual_count  = $month_tally->count();
            $sum_actual_amount = $month_tally->sum('estimate_money');

            // 赤判定
            $sumCountStyle  = $sum_actual_count  < $sum_personal_target_count  ? 'color:red;font-weight:bold;' : '';
            $sumAmountStyle = $sum_actual_amount < $sum_personal_target_amount ? 'color:red;font-weight:bold;' : '';
        @endphp
        <tr>
            <td>合計</td>


            {{-- 全体目標 --}}
            <td>{{ $sum_total_target_count }}</td>
            <td>{{ number_format($sum_total_target_amount) }}</td>

            {{-- 個人目標 --}}
            <td>{{ $sum_personal_target_count }}</td>
            <td>{{ number_format($sum_personal_target_amount) }}</td>

            {{-- 実績 --}}
            <td style="{{ $sumCountStyle }}">{{ $sum_actual_count }}</td>
            <td style="{{ $sumAmountStyle }}">{{ number_format($sum_actual_amount) }}</td>

            {{-- 継続 --}}
            <td>{{ $month_tally->whereNotNull('accept')->where('accept', 0)->count() }}</td>
            <td>{{ number_format($month_tally->whereNotNull('accept')->where('accept', 0)->sum('estimate_money')) }}</td>

            {{-- 成約 --}}
            <td>{{ $month_tally->whereNotNull('accept')->where('accept', 1)->count() }}</td>
            <td>{{ number_format($month_tally->whereNotNull('accept')->where('accept', 1)->sum('estimate_money')) }}</td>

            {{-- 失注 --}}
            <td>{{ $month_tally->whereNotNull('accept')->where('accept', 2)->count() }}</td>
            <td>{{ number_format($month_tally->whereNotNull('accept')->where('accept', 2)->sum('estimate_money')) }}</td>

            {{-- 予算 --}}
            <td>{{ $month_tally->whereNotNull('accept')->where('accept', 3)->count() }}</td>
            <td>{{ number_format($month_tally->whereNotNull('accept')->where('accept', 3)->sum('estimate_money')) }}</td>
        </tr>

    </tfoot>
</table>
