<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProjectStaff extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [
        'created_at',
        'updated_at',
        'deleted_at'
    ];
    protected $table = 'project_staffs';
    
    public function user()
    {
        return $this->belongsTo(User::class,'user_id');
    }
    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id', 'id');
    }

    protected static function boot()
    {
        parent::boot();

        static::updating(function($project_staff){
            if($project_staff->isDirty('user_id')){
                $log = new ProjectDeliveryLog();
                $log->project_id = $project_staff->project_id;
                $log->old_sales_staff = $project_staff->getOriginal('user_id');
                $log->new_sales_staff = $project_staff->user_id;
                $log->changed_by = Auth::id();
                $log->changed_at = now();
                $log->save();
            }
        });
    }
}
