<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveType extends Model
{
    use HasFactory;
    
    protected $guarded = [
        'created_at',
        'updated_at',
    ];

    public function leave_requests()
    {
        return $this->hasMany(LeaveRequest::class);
    }
}
