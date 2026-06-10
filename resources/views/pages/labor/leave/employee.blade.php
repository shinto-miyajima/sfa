@php
    use \Carbon\Carbon;
@endphp

        <!-- 社員一覧表 -->
        @if($login_user->user_type == 0 || $login_user->auth_labor == 1)
            <div class="retention_pane tab-pane fade {{ $activeTab == 'employee' ? 'show active' : '' }}" id="employee" role="tabpanel" aria-labelledby="monthly-tab">
                <div class="card-body">
                    <div class="d-md-flex mb-2">
                        <div class="fs-4 fw-bolder text-center flex-grow-1">
                            {{$display_selectedYear}}年 有給休暇実績リスト
                        </div>
                        <form method="GET" action="{{ route('labor.leave') }}"class='d-flex'>
                            <span for="year" class="form-control" style='width: 60px;'>年度</span>
                            <select name="year" onchange="this.form.submit()" class='form-control' style='width: 100px;'>
                                @foreach ($availableYears as $year)
                                    <option value="{{ $year }}" {{ $year == $display_selectedYear ? 'selected' : '' }}>
                                        {{ $year }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    </div>
                    <div class="table_responsive_custom">
                        <table class="table table-bordered mb-0 text-center  overflow-scroll">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th style="width:13%;">名前</th>
                                    <th style="width:10%;">入社日</th>
                                    <th style="width:8%;">勤続年数</th>
                                    <th style="width:8%;">前年度<br>繰越日数</th>
                                    <th style="width:8%;">付与日数</th>
                                    <th style="width:8%;">今年度<br>合計日数</th>
                                    <th style="width:8%;">消化日数</th>
                                    <th class="d-none" style="width:8%;">消化時間</th><!--//時間有給廃止に伴い、消化時間の非表示2026.04 d-noneで対応-->
                                    <th style="width:8%;">残日数</th>
                                    <th class="d-none" style="width:8%;">残時間</th><!--//時間有給廃止に伴い、残時間の非表示2026.04 d-noneで対応-->
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($leaveInfos as $info)
                                    <tr>
                                        <td class="{{ $loop->even ? 'leave_info_color' : '' }}">{{ $info->user->full_name }}</td> <!-- ユーザー名 -->
                                        <td class="{{ $loop->even ? 'leave_info_color' : '' }}">{{   Carbon::parse($info->user->joining_date)->format('Y/m/d ') }}</td> <!-- 基準日 -->
                                        @php
                                            // 入社年月日をCarbonインスタンスに変換
                                            $joiningDate = Carbon::parse( $info->user->joining_date);
                                            $currentDate = Carbon::now();

                                            // 入社日から現在日までの経過月数を計算
                                            $monthsDiff = $joiningDate->diffInMonths($currentDate);

                                            // 経過月数を半年（6ヶ月）単位に変換
                                            $yearsOfService = floor($monthsDiff / 6) * 0.5;

                                            $workingHourSeconds = strtotime($info->user->working_hour) - strtotime('00:00:00'); // 秒で取得
                                            $workingHourInHours = $workingHourSeconds / 3600; // 時間に変換（例：6時間）

                                            // 最大の時間有給（例：40時間）
                                            $maxLeaveHours = $workingHourInHours * 5;
                                            $remainingDays = $info->total_leaves - $info->total_token ;
                                            $remainingHours = $maxLeaveHours - $info->hourly_leaves_taken ;

                                            // 残日数が5日以下かつ、現在の残時間が上限より多い場合に再制限
                                            if ($remainingDays <= 5) {
                                                $limitedMaxHour = $workingHourInHours * $remainingDays;
                                                if ($remainingHours > $limitedMaxHour) {
                                                    $remainingHours = $limitedMaxHour;

                                                    // 剰余を取得し、それを残時間に加算（必要なら条件を調整）
                                                    $mod = fmod($info->hourly_leaves_taken, $workingHourInHours);
                                                    $remainder = $mod == 0 ? 0 : $workingHourInHours - $mod;
                                                    $remainingHours += $remainder;
                                                }
                                            }
                                        @endphp <!--金属年数 -->
                                        <td class="{{ $loop->even ? 'leave_info_color' : '' }}">{{ $yearsOfService }} 年</td>
                                        <td class="{{ $loop->even ? 'leave_info_color' : '' }}">{{ $info->carried_leaves }}</td> <!-- 繰越日数 -->
                                        <td class="{{ $loop->even ? 'leave_info_color' : '' }}">{{ $info->added_leaves }}</td> <!-- 付与日数 -->
                                        <td class="{{ $loop->even ? 'leave_info_color' : '' }}">{{ $info->total_leaves }}</td> <!-- 合計日数 -->
                                        <td class="{{ $loop->even ? 'leave_info_color' : '' }}">{{ $info->daily_leaves_taken }}</td> <!-- 消化日数 -->
                                        <td class="{{ $loop->even ? 'leave_info_color' : '' }} d-none">{{ $info->hourly_leaves_taken }}</td> <!-- 消化時間  //時間有給廃止に伴い、消化時間の非表示2026.04 d-noneで対応-->
                                        {{-- 残日数 --}}
                                        <td class="{{ $loop->even ? 'leave_info_color' : '' }}">
                                            {{ $remainingDays >= 0
                                                ? $remainingDays
                                                : 'エラー'
                                            }}
                                        </td>

                                        {{-- 残時間 --}}
                                        <td  class="{{ $loop->even ? 'leave_info_color' : '' }} d-none"><!-- 残時間  //時間有給廃止に伴い、消化時間の非表示2026.04 d-noneで対応-->
                                            {{ $remainingHours >= 0
                                                ? $remainingHours
                                                : 'エラー'
                                            }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="text-center">データがありません</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
