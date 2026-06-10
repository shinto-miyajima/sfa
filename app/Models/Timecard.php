<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;
use App\Helpers\Helper;

class Timecard extends Model
{
    use HasFactory, BelongsToTenant;
    
    protected $guarded = [
        'approval_labor_by',
        'approval_labor_at',
        'approval_manager_by',
        'approval_manager_at',
        'created_at',
        'updated_at',
        'deleted_at'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function daily() 
    {
        return $this->hasOne(Daily::class);
    }

    public function laborApprover()
    {
        return $this->belongsTo(User::class, 'approval_labor_by'); // 外部キーを指定
    }

    public function managerApprover()
    {
        return $this->belongsTo(User::class, 'approval_manager_by'); // 外部キー 'approval_manager_by' を指定
    }

    public function getTimecardFormatAttribute()
    {
        $timecard_date = $this->work_date;
        $work_date = $timecard_date ? Carbon::parse($timecard_date)->isoFormat('YYYY年M月D日(ddd)') : null;

        $timecatd_start = $this->start_at;
        $start_at = $timecatd_start ? date('H:i', strtotime($timecatd_start)) : null;
        $timecatd_end = $this->end_at;
        $end_at = $timecatd_end ? date('H:i', strtotime($timecatd_end)) : null;

        $tc_rest_start = $this->rest_start_at;
        $rest_start_at = $tc_rest_start ? date('H:i', strtotime($tc_rest_start)) : null;
        $tc_rest_end = $this->rest_end_at;
        $rest_end_at = $tc_rest_end ? date('H:i', strtotime($tc_rest_end)) : null;

        $tc_overtime1_start = $this->overtime1_start_at;
        $overtime1_start_at = $tc_overtime1_start ? date('H:i', strtotime($tc_overtime1_start)) : null;
        $tc_overtime1_end = $this->overtime1_end_at;
        $overtime1_end_at = $tc_overtime1_end ? date('H:i', strtotime($tc_overtime1_end)) : null;

        $tc_overtime2_start = $this->overtime2_start_at;
        $overtime2_start_at = $tc_overtime2_start ? date('H:i', strtotime($tc_overtime2_start)) : null;
        $tc_overtime2_end = $this->overtime2_end_at;
        $overtime2_end_at = $tc_overtime2_end ? date('H:i', strtotime($tc_overtime2_end)) : null;

        $tc_leave1_start = $this->leave1_start_at;
        $leave1_start_at = $tc_leave1_start ? date('H:i', strtotime($tc_leave1_start)) : null;
        $tc_leave1_end = $this->leave1_end_at;
        $leave1_end_at = $tc_leave1_end ? date('H:i', strtotime($tc_leave1_end)) : null;

        $tc_leave2_start = $this->leave2_start_at;
        $leave2_start_at = $tc_leave2_start ? date('H:i', strtotime($tc_leave2_start)) : null;
        $tc_leave2_end = $this->leave2_end_at;
        $leave2_end_at = $tc_leave2_end ? date('H:i', strtotime($tc_leave2_end)) : null;

        $array = [
            'work_date' => $work_date,
            'start_at' => $start_at,
            'end_at' => $end_at,
            'rest_start_at' => $rest_start_at,
            'rest_end_at' => $rest_end_at,
            'overtime1_start_at' => $overtime1_start_at,
            'overtime1_end_at' => $overtime1_end_at,
            'overtime2_start_at' => $overtime2_start_at,
            'overtime2_end_at' => $overtime2_end_at,
            'leave1_start_at' => $leave1_start_at,
            'leave1_end_at' => $leave1_end_at,
            'leave2_start_at' => $leave2_start_at,
            'leave2_end_at' => $leave2_end_at,
        ];

        return $array;
    }

    public function getTimecardCalcAttribute()
    {
        $working_time = Helper::convertMinutesToTimeFormat($this->working_time);
        $rest_time = Helper::convertMinutesToTimeFormat($this->rest_time);

        $overtime_total = Helper::convertMinutesToTimeFormat($this->overtime_total);
        $overtime1_start = new Carbon($this->overtime1_start_at);
        $overtime1_end = new Carbon($this->overtime1_end_at);
        $overtime2_start = new Carbon($this->overtime2_start_at);
        $overtime2_end = new Carbon($this->overtime2_end_at);
        $overtime1 = intVal($overtime1_start->diffInMinutes($overtime1_end));
        $overtime1 = Helper::convertMinutesToTimeFormat($overtime1);
        $overtime2 = intVal($overtime2_start->diffInMinutes($overtime2_end));
        $overtime2 = Helper::convertMinutesToTimeFormat($overtime2);

        $leave1_time = Helper::convertMinutesToTimeFormat($this->leave1_time);
        $leave2_time = Helper::convertMinutesToTimeFormat($this->leave2_time);
        $core_time = Helper::convertMinutesToTimeFormat($this->core_time);
        $flex_time = Helper::convertMinutesToTimeFormat($this->flex_time);
        $night_work = Helper::convertMinutesToTimeFormat($this->night_work);
        $night_overtime = Helper::convertMinutesToTimeFormat($this->night_overtime);
        $holiday_work = Helper::convertMinutesToTimeFormat($this->holiday_work);
        $holiday_overtime = Helper::convertMinutesToTimeFormat($this->holiday_overtime);
        $statutory_holidays_work = Helper::convertMinutesToTimeFormat($this->statutory_holidays_work);
        $statutory_holidays_overtime = Helper::convertMinutesToTimeFormat($this->statutory_holidays_overtime);

        $array = [
            'working_time' => $working_time,
            'rest_time' => $rest_time,
            'leave1_time' => $leave1_time,
            'leave2_time' => $leave2_time,
            'overtime_total' => $overtime_total,
            'overtime1' => $overtime1,
            'overtime2' => $overtime2,
            'core_time' => $core_time,
            'flex_time' => $flex_time,
            'night_work' => $night_work,
            'night_overtime' => $night_overtime,
            'holiday_work' => $holiday_work,
            'holiday_overtime' => $holiday_overtime,
            'statutory_holidays_work' => $statutory_holidays_work,
            'statutory_holidays_overtime' => $statutory_holidays_overtime,
        ];

        return $array;
    }

    public function getLeave1PaidNameAttribute() {
        if($this->leave1_paid != null) {
            $leave1_type = LeaveType::find($this->leave1_paid);
            $leave1_paid = $leave1_type->type ?? '';
    
            return $leave1_paid;
        }

        return null;
    }

    public function getLeave2PaidNameAttribute() {
        if($this->leave2_paid != null) {
            $leave2_type = LeaveType::find($this->leave2_paid);
            $leave2_paid = $leave2_type->type ?? "";
    
            return $leave2_paid;
        }

        return null;
    }

    public function leave1_type()
    {
        return $this->belongsTo(LeaveType::class, 'leave1_paid');
    }

    public function leave2_type()
    {
        return $this->belongsTo(LeaveType::class, 'leave2_paid');
    }

}
