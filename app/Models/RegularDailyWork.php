<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use carbon\Carbon;
use App\Helpers\Helper;

class RegularDailyWork extends Model
{
    use SoftDeletes, BelongsToTenant;
    
    public function daily_work_content()
    {
        return $this->belongsTo(DailyWorkContent::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class);
    }

    public function getRegularWorkAttribute()
    {
        $start = Carbon::parse($this->start_at)->isoFormat('H:mm');
        $end = Carbon::parse($this->end_at)->isoFormat('H:mm');

        $time = Helper::convertMinutesToTimeFormat($this->work_total);

        $array = [
            'start' => $start,
            'end' => $end,
            'time' => $time,
        ];

        return $array;
    }
}
