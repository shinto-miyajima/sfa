<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class AllowanceMonthlySale extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'kubun',
        'amount_min',
        'amount_max',
        'achievement_rate',
        'payment',
    ];
}
