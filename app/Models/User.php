<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, SoftDeletes, BelongsToTenant;

    protected $guarded = [
        'created_at',
        'updated_at',
        'deleted_at'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'auth_labor' => 'boolean',
            'auth_project' => 'boolean',
            'trial_period' => 'boolean',
            'is_active' => 'boolean'
        ];
    }

    public function workplace()
    {
        return $this->belongsTo(Workplace::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
        return $this->belongsTo(\App\Models\Department::class, 'department_id');
    }

    public function auth_types()
    {
        return $this->belongsToMany(AuthType::class);
    }

    public function dailies()
    {
        return $this->hasMany(Daily::class);
    }

    public function regular_daily_works()
    {
        return $this->belongsToMany(RegularDailyWork::class);
    }

        // 担当案件の取得
public function my_Projects()
{
    $staffProjects = Project::whereHas('project_staffs', function ($query) {
        $query->where('user_id', $this->id);
    })
    ->where('accept', 1)
    ->where('state', '!=', 3)
    ->get();

    $assigneeProjects = Project::where('assignee', $this->id)
        ->where('accept', 1)
        ->where('state', '!=', 3)
        ->get();

    return $staffProjects->merge($assigneeProjects)->unique('id')->values();
}


    // 個人の懸念案件の取得
    public function worry_projects()
    {
        return $this->belongsToMany(Project::class, 'worry_projects')
            // 気がかり案件の備考は中間テーブル側にあるため、明示的に取得する。
            ->withPivot(['note', 'is_active'])
            ->where('state', '!=', 3)
            ->wherePivot('is_active', 1);
    }

    public function timecards()
    {
        return $this->hasMany(Timecard::class);
    }

    public function overtime_requests()
    {
        return $this->hasMany(OvertimeRequest::class);
    }

    public function leave_requests()
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function leave_infos()
    {
        return $this->hasMany(LeaveInfo::class);
    }

    public function monthly_work_infos()
    {
        return $this->hasMany(MonthlyWorkInfo::class);
    }
    
    public function position()
    {
        return $this->belongsTo(Position::class, 'position_id');
    }

    public function getFullNameAttribute()
    {
        return "{$this->last_name} {$this->first_name}";
    }

    public function getDailyAuthAttribute()
    {
        $daily_auth = null;

        $user_auth = $this->auth_types;
        if($user_auth) {
            $daily_auth = $user_auth->contains('id', 5) ? 'labor' : ($user_auth->contains('id', 6) ? 'manager' : '');
        }

        if(($this->user_type == 0 && $daily_auth != 'manager') || $this->auth_labor == 1){ // 管理者 または　労務権限者であれば総務承認権限
            $daily_auth = 'labor';
        }

        return $daily_auth;
    }

    public function projects()
    {
        return $this->belongsToMany(Project::class, 'project_staffs');
    }

    public function schedules()
    {
        return $this->hasMany(\App\Models\Schedule::class, 'registrant');
    }
}
