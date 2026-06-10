<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
use App\Helpers\Helper;


class DailyWork extends Model
{
    use HasFactory, SoftDeletes, BelongsToTenant;

    protected $guarded = [
        'created_at',
        'updated_at',
        'deleted_at'
    ];

    public function daily()
    {
        return $this->belongsTo(Daily::class);
    }

    public function content()
    {
        return $this->belongsTo(DailyWorkContent::class, 'daily_work_content_id');
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function is_outside()
    {
        return $this->content->is_outside;
    }

    public function getWorkClassNameAttribute()
    {
        $work_class = $this->work_class;

        if($work_class == 0) {
            $name = '受注案件';

        } else if($work_class == 1) {
            $name = '社内業務';

        } else {
            $name = '顧客業務';
        }

        return $name;
    }

    public function getWorkDataAttribute()
    {
        $work_start = $this->start_at;
        $start = $work_start ? date('H:i', strtotime($work_start)) : null;
        $work_end = $this->end_at;
        $end = $work_end ? date('H:i', strtotime($work_end)) : null;
        $work_date = $work_start ? Carbon::parse($work_start)->isoFormat('YYYY年M月D日(ddd)') : null;

        $work_total = Helper::convertMinutesToTimeFormat($this->work_total);

        $array = [
            'start' => $start,
            'end' => $end,
            'work_total' => $work_total,
            'work_date' => $work_date,
        ];

        return $array;
    }
}
