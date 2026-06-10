<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Yasumi\Yasumi;
use App\Models\Holiday;
use App\Models\Timecard;

class Helper
{
    /**
     * 現在ログイン中テナントの ID。
     *
     * DB::table() などの生クエリでテナント絞り込みに使う:
     *   DB::table('projects')->where('tenant_id', Helper::tenantId())->...
     *
     * テナント未確定（CLI 等）の場合は null。
     */
    public static function tenantId(): ?int
    {
        return app(\App\Tenancy\CurrentTenant::class)->id();
    }

    public static function convertMinutesToTimeFormat($minutes)
    {
        $hours = floor($minutes / 60);
        $minutes = $minutes % 60;
        $format = sprintf('%01d時間%02d分', $hours, $minutes);
        return $format;
    }

    public static function mergeInputTimeToDatetime($date, $time)
    {
        if($time == null) {
            return null;
        }

        $datetime = new Carbon($date . $time);
        return $datetime;
    }

    public static function adjustStartEnd($start, $end)
    {
        if($start != null && $end != null && $start > $end){
            $end->addDay();
        }
        return $end;
    }

    public static function workTimeCalculation($date, $end, $time, $overtime1_end = null, $overtime2_end = null, $overtime = null)
    {
        $date = new CarbonImmutable($date);

        // 深夜出勤（22時以降）
        $night_base_time = $date->setTime(22, 0, 0);
        if($end > $night_base_time) {
            $night_work = $night_base_time->diffInMinutes($end);
        } else {
            $night_work = 0;
        }
        // 深夜残業
        if($overtime1_end > $night_base_time) {
            $night_overtime = $night_base_time->diffInMinutes($overtime1_end);
        } else {
            $night_overtime = 0;
        }
        if($overtime2_end > $night_base_time) {
            $night_overtime += $night_base_time->diffInMinutes($overtime2_end);
        }

        // 休日（法定休日外）出勤・残業（所定労働時間内の土、祝、会社指定休日の勤務時間）
        $holidays = Yasumi::create('Japan', $date->year, 'ja_JP');

        $company_holidays = Holiday::all();
        $is_holiday = false;
        if(count($company_holidays) > 0) {
            foreach($company_holidays as $holiday) {
                if($holiday->start_date <= $date && $holiday->end_date >= $date) {
                    $is_holiday = true;
                    $compnay_holiday = true;
                }
            }
        }

        if($date->dayOfWeekIso == 6 || $holidays->isHoliday($date) || $is_holiday) {
            $holiday_work = $time;
            $holiday_overtime = $overtime;
        } else {
            $holiday_work = 0;
            $holiday_overtime = 0;
        }

        // 法定休日出勤・残業（日曜の勤務時間）
        if($date->dayOfWeekIso == 7) {
            $statutory_holidays_work = $time;
            $statutory_holidays_overtime = $overtime;
        } else {
            $statutory_holidays_work = 0;
            $statutory_holidays_overtime = 0;
        }


        $result = [
            'night_work' => $night_work,
            'night_overtime' => $night_overtime,
            'holiday_work' => $holiday_work,
            'holiday_overtime' => $holiday_overtime,
            'company_holiday' => $compnay_holiday ?? null,
            'statutory_holidays_work' => $statutory_holidays_work,
            'statutory_holidays_overtime' => $statutory_holidays_overtime,
        ];

        return $result;
    }

}
