<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorryProject extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable =[
        'project_id',
        'user_id',
        'note',
        'is_active',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
