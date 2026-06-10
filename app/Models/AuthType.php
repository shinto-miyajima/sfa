<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuthType extends Model
{
    protected $guarded = [
        'auth',
        'created_at',
        'updated_at'
    ];

    public function users()
    {
        return $this->belongsToMany(User::class);
    }
    
}
