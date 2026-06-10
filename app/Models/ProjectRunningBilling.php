<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class ProjectRunningBilling extends Model
{
    use BelongsToTenant;

    protected $fillable = ['project_id', 'amount', 'billing_month'];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
