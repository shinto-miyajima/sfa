<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
use App\Helpers\Helper;

class LeaveRequest extends Model
{
    use HasFactory, SoftDeletes, BelongsToTenant;

    protected $table = 'leave_requests';
    
    protected $fillable = [
        'user_id',
        'leave_type_id',
        'leave_start_at',
        'leave_end_at',
        'note',
        'state',
        'confirmed1_by',
        'confirmed1_at',
        'confirmed2_by',
        'confirmed2_at',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function leave_type()
    {
        return $this->belongsTo(LeaveType::class, 'leave_type_id');
    }
    
    public function confirmed1User()
    {
        return $this->belongsTo(User::class, 'confirmed1_by');
    }

    public function confirmed2User()
    {
        return $this->belongsTo(User::class, 'confirmed2_by');
    }

    public function getLeaveFormatAttribute()
    {
        $is_day = $this->leave_type->is_day;
        $start_at = new Carbon($this->leave_start_at);
        $end_at = new Carbon($this->leave_end_at);
        $leave_time = null;

        if($is_day){ // 一日休暇
            $start_at->setTime(0, 0, 0);
            $end_at->setTime(0, 0, 0);
    
            if($start_at->eq($end_at)){ 
                $leave_date = Carbon::parse($start_at)->isoFormat('YYYY年M月D日(ddd)');
                
            } else {
                $leave_start = Carbon::parse($start_at)->isoFormat('YYYY年M月D日(ddd)');
                $leave_end = Carbon::parse($end_at)->isoFormat('YYYY年M月D日(ddd)');
                $leave_date = $leave_start . "～" . $leave_end;
            }

            $array = [
                'leave_date' => $leave_date,
                'leave_time' => $leave_time,
            ];
    
            return $array;

        } else { //　時間休暇
            $minutes = (int)$start_at->diffInMinutes($end_at);
            if($start_at->hour < 12 && $end_at->hour > 13){
                $minutes = $minutes - 60;
            }
            $hours = floor($minutes / 60);
            $leave_time = Helper::convertMinutesToTimeFormat($minutes);

            $leave_start = Carbon::parse($start_at)->isoFormat('YYYY年M月D日(ddd) HH:mm');
            $leave_end = Carbon::parse($end_at)->isoFormat('H:mm');
            $leave_date = $leave_start . "～" . $leave_end . "(" . $leave_time . ")";

            $start = Carbon::parse($start_at)->isoFormat('H:mm');
            $end = $leave_end;

            $array = [
                'leave_date' => $leave_date,
                'leave_time' => $leave_time,
                'hours' => $hours,
                'minutes' => $minutes, 
                'start' => $start,
                'end' => $end,
            ];
    
            return $array;
        }
    }

    public function getLeaveNameAttribute()
    {
        $leave_name = $this->leave_type->type;

        $start_at = new Carbon($this->leave_start_at);
        $end_at = new Carbon($this->leave_end_at);

        if($this->leave_type->is_day == 0) {
            $leave_start = Carbon::parse($start_at)->isoFormat('H:mm');
            $leave_end = Carbon::parse($end_at)->isoFormat('H:mm');
            
            $leave_time = $leave_start . "～" . $leave_end;
        }

        $array = [
            'name' => $leave_name,
            'time' => $leave_time ?? null,
        ];

        return $array;
    }
}
