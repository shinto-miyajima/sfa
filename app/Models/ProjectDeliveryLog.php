<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectDeliveryLog extends Model
{
    //
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'project_id',
        'old_assignee',
        'new_assignee',
        'old_scheduled_delivery',
        'new_scheduled_delivery',
        'old_project_name',
        'new_project_name',
        'old_estimate_money',
        'new_estimate_money',
        'old_own_deadline',
        'new_own_deadline',
        'old_sales_staff',
        'new_sales_staff',
        'old_accept',
        'new_accept',
        'old_is_worry',
        'new_is_worry',
        'changed_by',
        'changed_at',
    ];

    public $timestamps = false;

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function project_staffs()
    {
        return $this->hasMany(ProjectStaff::class, 'project_id', 'project_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
