<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class DailyWorkContent extends Model
{
    use SoftDeletes, BelongsToTenant;

    protected $guarded = [
        'created_at',
        'updated_at',
        'deleted_at'
    ];

    protected $table = 'daily_work_contents';


    public function daily_works()
    {
        return $this->hasMany(DailyWork::class);
    }
}
