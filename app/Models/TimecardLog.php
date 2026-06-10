<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class TimecardLog extends Model
{
    use BelongsToTenant;

    protected $guarded = [
        'created_at',
        'updated_at'
    ];

    public function timecard()
    {
        return $this->belongsTo(Timecard::class);
    }

    public function action_user()
    {
        return $this->belongsTo(User::class, 'action_user_id');
    }
}
