<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Helpers\Helper;

class Daily extends Model
{
    use HasFactory, SoftDeletes, BelongsToTenant;

    protected $guarded = [
        'created_at',
        'updated_at',
        'deleted_at'
    ];

    protected $casts = [
        'deadline_list'	=> 'json',
        'worry_project'	=> 'json',
        'leave_schedule' => 'json',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function timecard()
    {
        return $this->belongsTo(Timecard::class, 'timecard_id');
    }

    // DailyWork.php
    public function daily()
    {
        return $this->belongsTo(Daily::class, 'daily_id');
    }

    public function daily_works()
    {
        return $this->hasMany(DailyWork::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function unread_comment()
    {
        $user_id = Auth::id();
        return $this->hasMany(Comment::class)
            ->where('user_id', '!=', $user_id)
            ->whereNull('reply_to_id')
            ->whereNull('read');
    }

    public function unread_reply()
    {
        $user_id = Auth::id();
        return $this->hasMany(Comment::class)
            ->where('user_id', '!=', $user_id)
            ->where('reply_to_user', $user_id)
            ->whereNull('read');
    }

    public function getStateNameAttribute()
    {
        $state_type = $this->state;

        if($state_type == 0 ){
            $state = '下書き';

        } else if($state_type == 1) {
            $state = '承認待ち';

        } else if($state_type == 2) {
            $state = '承認済み';

        } else {
            $state = '修正承認待ち';
        }

        return $state;
    }

    public function getWorktimeAttribute()
    {
        $outside = Helper::convertMinutesToTimeFormat($this->outside_worktime);
        $inside = Helper::convertMinutesToTimeFormat($this->inside_worktime);
        $project = Helper::convertMinutesToTimeFormat($this->project_worktime);
        $customer = Helper::convertMinutesToTimeFormat($this->customer_worktime);
        $internal = Helper::convertMinutesToTimeFormat($this->internal_worktime);

        $array = [
            'outside' => $outside,
            'inside' => $inside,
            'project' => $project,
            'customer' => $customer,
            'internal' => $internal,
        ];

        return $array;
    }

    public function scopeFilter($query, $filters, $user = null)
    {
        $query
            ->when($filters['date'] ?? null, function ($query, $date) {
                $query->whereHas('timecard', function ($query) use ($date) {
                    $query->where('work_date', $date);
                });
            })
            ->when($filters['range'] ?? null, function ($query, $range) {
                $query->wherehas('timecard', function ($query) use ($range) {
                  $query->whereBetween('work_date', $range);
                });
            })
            ->when(isset($filters['state']), function ($query) use ($filters, $user) {
                if($filters['state'] == 4) {
                    if($user->daily_auth == 'labor') {
                        $query->whereIn('state', [1,3])
                            ->wherehas('timecard', function ($query) {
                                $query->where('approval_labor_at', null);
                            });
                    } else if($user->daily_auth == 'manager') {
                        $query->whereIn('state', [1,3])
                            ->whereHas('user', function ($query) use ($user) {
                                $query->where('id', '!=', $user->id)
                                    ->where('department_id', $user->department_id);
                            })
                            ->whereHas('timecard', function ($query) {
                                $query->where('approval_manager_at', null);
                            });
                    }
                } else {
                    $query->where('state', $filters['state']);
                }
            })
            ->when($filters['comment'] ?? null, function ($query) use ($filters) {
                if($filters['comment'] == 1) {
                    $query->has('comments');
                } else {
                    $query->doesntHave('comments');
                }
            })
            ->when($filters['department'] ?? null, function ($query, $department) {
                $query->whereHas('user', function ($query) use ($department) {
                    $query->where('department_id', $department);
                });
            })
            ->when($filters['user_id'] ?? null, function ($query, $user_id) {
                $query->where('user_id', $user_id);
            });
    }

}
