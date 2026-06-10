<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\ProjectDeliveryLog;
use Illuminate\Support\Facades\Auth;


class Project extends Model
{
    use HasFactory, SoftDeletes, BelongsToTenant;

    protected $guarded = [
        'created_at',
        'updated_at',
        'deleted_at'
    ];

    public function users()
    {
        return $this->belongsToMany(User::class, 'project_staffs');
    }

    // 案件の担当者
    public function project_staffs()
    {
        //return $this->belongsToMany(User::class, 'project_staffs');
        return $this->hasMany(ProjectStaff::class);
    }

    // 社内納期ホウレンソウ担当者
    public function own_reporter_user()
    {
        return $this->belongsTo(User::class, 'own_reporter');
    }

    // 客先納期ホウレンソウ担当者
    public function customer_reporter_user()
    {
        return $this->belongsTo(User::class, 'customer_reporter');
    }

    public function daily_works()
    {
        return $this->hasMany(DailyWork::class);
    }

    // 懸念設定をしているユーザー
    public function worry_project_users()
    {
        return $this->belongsToMany(User::class, 'worry_projects');
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'category_project', 'project_id','category_id');
    }

    public function uploadedUser()
    {
        return $this->belongsTo(User::class, 'created_user_id'); // 外部キーのカラム名を適宜変更
    }
    
    public function runningBillings()
    {
        return $this->hasMany(ProjectRunningBilling::class, 'project_id');
    }
    
    public function assigneeUser()
    {
        // assigneeカラムはuser_idを保持していると想定
        return $this->belongsTo(User::class, 'assignee');
    }

    protected static function boot()
    {
        parent::boot();

        static::updating(function($project){
            if($project->isDirty('scheduled_delivery')){
                $log = new ProjectDeliveryLog();
                $log->project_id = $project->id;
                $log->old_scheduled_delivery = $project->getOriginal('scheduled_delivery');
                $log->new_scheduled_delivery = $project->scheduled_delivery;
                $log->changed_by = Auth::id();
                $log->changed_at = now();
                $log->save();
            }
            if($project->isDirty('project_name')){
                $log = new ProjectDeliveryLog();
                $log->project_id = $project->id;
                $log->old_project_name = $project->getOriginal('project_name');
                $log->new_project_name = $project->project_name;
                $log->changed_by = Auth::id();
                $log->changed_at = now();
                $log->save();
            }
            if($project->isDirty('estimate_money')){
                $log = new ProjectDeliveryLog();
                $log->project_id = $project->id;
                $log->old_estimate_money = $project->getOriginal('estimate_money');
                $log->new_estimate_money = $project->estimate_money;
                $log->changed_by = Auth::id();
                $log->changed_at = now();
                $log->save();
            }
            if($project->isDirty('own_deadline')){
                $log = new ProjectDeliveryLog();
                $log->project_id = $project->id;
                $log->old_own_deadline = $project->getOriginal('own_deadline');
                $log->new_own_deadline = $project->own_deadline;
                $log->changed_by = Auth::id();
                $log->changed_at = now();
                $log->save();
            }
            if($project->isDirty('accept')){
                $log = new ProjectDeliveryLog();
                $log->project_id = $project->id;
                $log->old_accept = $project->getOriginal('accept');
                $log->new_accept = $project->accept;
                $log->changed_by = Auth::id();
                $log->changed_at = now();
                $log->save();
            }
            if($project->isDirty('is_worry')){
                $log = new ProjectDeliveryLog();
                $log->project_id = $project->id;
                $log->old_is_worry = $project->getOriginal('is_worry');
                $log->new_is_worry = $project->is_worry;
                $log->changed_by = Auth::id();
                $log->changed_at = now();
                $log->save();
            }
            if($project->isDirty('assignee')){
                $log = new ProjectDeliveryLog();
                $log->project_id = $project->id;
                $log->old_assignee = $project->getOriginal('assignee');
                $log->new_assignee = $project->assignee;
                $log->changed_by = Auth::id();
                $log->changed_at = now();
                $log->save();
            }
        });
    }

}
