<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class LeaveLog extends Model
{
    use BelongsToTenant;

    protected $guarded = [
        'created_at',
        'updated_at'
    ];

    public function leave_request()
    {
        return $this->belongsTo(LeaveRequest::class);
    }

    public function action_user()
    {
        return $this->belongsTo(User::class, 'action_user_id');
    }

    public function from_leave_type()
    {
        return $this->belongsTo(LeaveType::class, 'from_leave_type_id');
    }

    public function to_leave_type()
    {
        return $this->belongsTo(LeaveType::class, 'to_leave_type_id');
    }
}
