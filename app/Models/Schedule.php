<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    use HasFactory, BelongsToTenant;

    protected $table = 'schedules';

    protected $fillable = [
        'schedule_group',
        'registrant',
        'updater',
        'schedule_title',
        'schedule_content',
        'schedule_start_date',
        'schedule_start_time',
        'schedule_end_date',
        'schedule_end_time',
        'repeat_type',
        'repeat_weeks',
        'repeat_start_date',
        'repeat_start_time',
        'repeat_end_date',
        'repeat_end_time',
        'place',
        'view_restriction',
        'color_type',
    ];
}
