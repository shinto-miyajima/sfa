@php
    use \Carbon\Carbon;

    $calendarBaseDateEnds = collect($calendarBaseDateEnds ?? []);
@endphp

        <!-- カレンダー -->
        <div class="retention_pane tab-pane fade {{ $activeTab == 'calendar' ? 'show active' : '' }}" id="calendar" role="tabpanel" aria-labelledby="calendar-tab">
            <div class="card-body">
                <div class="d-md-flex justify-content-md-between align-items-end mb-3">
                    <div class="text-center flex-grow-1">
                        <div class="fs-4 fw-bolder">{{ $currentMonth->format('Y年m月') }}</div>
                    </div>
                    <form method="GET" action="{{ route('labor.leave') }}">
                        <input type="hidden" name="active_tab" value="{{  request('active_tab', 'calendar') }}">
                        <label class="date-edit">
                            <input 
                                type="text" 
                                name="month" 
                                class="form-control form-control-sm f-month " 
                                onchange="this.form.submit()" 
                                placeholder="{{ date('Y年n月') }}" 
                                value="{{ $selectedMonthRaw }}">
                        </label>
                    </form>
                </div>
                <div class="overflow-auto  overflow-xxl-visible text-nowrap" style="height: 630px;">
                    <div class="calendar_scroll">
                        
                        <div class="calendar">
                            <table class="table table-bordered  ">
                                <thead>
                                    <tr class="text-center">
                                        <th class="text-center" style="width: 14.28%;">日曜日</th>
                                        <th class="text-center" style="width: 14.28%;">月曜日</th>
                                        <th class="text-center" style="width: 14.28%;">火曜日</th>
                                        <th class="text-center" style="width: 14.28%;">水曜日</th>
                                        <th class="text-center" style="width: 14.28%;">木曜日</th>
                                        <th class="text-center" style="width: 14.28%;">金曜日</th>
                                        <th class="text-center" style="width: 14.28%;">土曜日</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php

                                    // 月の日付を収集
                                        $daysInMonth = collect();

                                        for ($day = 1; $day <= $currentMonth->daysInMonth; $day++) {
                                            $daysInMonth->push($currentMonth->copy()->day($day)); // copy()を使用
                                        }

                                        $dayOfWeek = $daysInMonth[0]->dayOfWeek; // 月初の曜日を取得
                                        $daysInMonthCount = $daysInMonth->count(); // 正確な日数を取得
                                        $rows = ceil(($daysInMonthCount + $dayOfWeek) / 7); // 必要な行数を計算
                                        $counter = 0; // 日付のカウンターを初期化
                                    @endphp
                                    @for ($i = 0; $i < $rows; $i++)
                                        <tr class="border border-dark">
                                            @for ($j = 0; $j < 7; $j++)
                                                @if (($i === 0 && $j >= $dayOfWeek) || ($i > 0 && $counter < $daysInMonthCount))
                                                    @php

                                                        $currentDate = $daysInMonth[$counter];
                                                        $leaveInfo = $leaveRequestCalendars->filter(function ($leave) use ($currentDate) {
                                                            return $currentDate->isSameDay(Carbon::parse($leave->date));
                                                        });
                                                            $dateStr = $currentDate->toDateString();
                                                        $isSunday = $currentDate->dayOfWeek === \Carbon\CarbonInterface::SUNDAY;
                                                        $isSaturday = $currentDate->dayOfWeek === \Carbon\CarbonInterface::SATURDAY;
                                                        $isHoliday = in_array($dateStr, $holidays);
                                                        $isCompanyHoliday = $companyHolidayDates->contains($dateStr);
                                                        $baseDateEndItemsForDate = $calendarBaseDateEnds->where('base_date_end_key', $dateStr);

                                                        $bgClass = '';
                                                        if ($isSunday) {
                                                            $bgClass = 'bg-danger-subtle';
                                                        } elseif ($isSaturday || $isHoliday || $isCompanyHoliday) {
                                                            $bgClass = 'bg-info-subtle';
                                                        }
                                                        $sortedLeaveInfo = $leaveInfo->sortBy(function ($leave) {
                                                            $isPaid = $leave->leave_type->is_paid;
                                                            $isDay  = $leave->leave_type->is_day;
                                                            $start  = $leave->leave_start_at;

                                                            // 優先度を設定
                                                            $priority = 999; // デフォルト: その他

                                                            if ($isPaid == 1 && $isDay == 0) {
                                                                $priority = 1; // 時間有給
                                                            } elseif ($isPaid == 1 && $isDay == 1) {
                                                                $priority = 2; // 一日有給
                                                            } elseif ($isPaid == 0 && $isDay == 0) {
                                                                $priority = 3; // 時間欠勤
                                                            } elseif ($isPaid == 0 && $isDay == 1) {
                                                                $priority = 4; // 一日欠勤
                                                            }

                                                            // 優先度 + 時間（早い順）
                                                            return sprintf('%03d-%s', $priority, $start);
                                                        });


                                                    @endphp
                                                    <td class="{{ $bgClass }} border border-dark">
                                                        <div  style="min-height: 100px; position: relative;">
                                                            <p class="fw-bold position-absolute top-0 start-0">{{ $currentDate->day }}</p>
                                                            @if ($baseDateEndItemsForDate->isNotEmpty())
                                                                <div class="ms-4 me-2 mb-1">
                                                                    @if ($baseDateEndItemsForDate->count() >= 5)
                                                                        <div class="calendar-base-date-end-marker small border border-warning bg-warning-subtle px-1 mb-1">
                                                                            <span class="fw-bold">{{ $baseDateEndItemsForDate->pluck('name')->join('、') }}</span>：基準日終了日
                                                                        </div>
                                                                    @else
                                                                        @foreach ($baseDateEndItemsForDate as $baseDateEnd)
                                                                            <div class="calendar-base-date-end-marker small border border-warning bg-warning-subtle px-1 mb-1">
                                                                                <span class="fw-bold">{{ $baseDateEnd['name'] }}</span>：基準日終了日
                                                                            </div>
                                                                        @endforeach
                                                                    @endif
                                                                </div>
                                                            @endif
                                                            @if ($sortedLeaveInfo->isNotEmpty())
                                                                <div class="mw-100 h-100 ">
                                                                    @foreach ($sortedLeaveInfo as $leave)
                                                                        <div class="card shadow-sm border  d-flex flex-wrap ms-4 me-2 mb-2 px-1 small">
                                                                            @if ($leave->leave_type->is_day == 0)
                                                                                <span class="text-primary m-0 p-0">
                                                                                    {{ $leave->leave_start_at->format('H:i') }} - {{ $leave->leave_end_at->format('H:i') }}
                                                                                </span>
                                                                            @endif
                                                                            <div class="fw-bold m-0 p-0">
                                                                                <span>{{ $leave->user->full_name }} :</span><span class="text-primary"> {{ $leave->leave_type->type }}</span>
                                                                            </div>
                                                                        </div>
                                                                    @endforeach
                                                                </div>
                                                            @endif
                                                        </div>
                                                    </td>
                                                    @php $counter++; @endphp
                                                @else
                                                    <td class="border border-dark" style="width: 150px; height: 100px;"></td>
                                                @endif
                                            @endfor
                                        </tr>
                                    @endfor
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

<style>
    .calendar-base-date-end-marker {
        color: #664d03;
        white-space: normal;
    }
</style>
