<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScheduleUsers extends Model
{
    use HasFactory;

    protected $table = 'schedule_users';

    protected $fillable = [
        'schedule_id',
        'user_id',
    ];
}
