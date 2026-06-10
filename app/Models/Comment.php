<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class Comment extends Model
{
    use SoftDeletes, BelongsToTenant;

    protected $guarded = [
        'created_at',
        'updated_at',
        'deleted_at'
    ];
    
    public function daily()
    {
        return $this->belongsTo(Daily::class);
    }
    
    // コメント送信者
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // コメント受信者
    public function receiver()
    {
        return $this->daily->user;
    }

    public function getReplyAttribute()
    {
        return Comment::where('reply_to_id', $this->id)->get();
    }

}
