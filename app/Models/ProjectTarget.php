<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProjectTarget extends Model
{
    use HasFactory, SoftDeletes, BelongsToTenant;

    protected $table = 'project_target';

    /**
     * 一括代入を許可するカラム
     */
    protected $fillable = [
        'user_id',
        'target_type',
        'target_date',
        'target_count',
        'target_amount',
    ];

    /**
     * 日付として扱うカラム
     */
    protected $casts = [
        'target_date' => 'date',
    ];

    /**
     * 種別定数
     */
    public const TYPE_OVERALL = 1; // 全体
    public const TYPE_PERSONAL = 2; // 個人

    /**
     * ユーザーとのリレーション
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
