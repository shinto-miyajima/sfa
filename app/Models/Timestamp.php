<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Timestamp extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'user_id',
        'user_name',
        'date',
        'in_time',
        'out_time',
    ];
}
