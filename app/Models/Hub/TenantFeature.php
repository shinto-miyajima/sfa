<?php

namespace App\Models\Hub;

use Illuminate\Database\Eloquent\Model;

/**
 * sysad_hub.tenant_features（テナント × 機能の ON/OFF）
 *
 * 中央ハブの参照専用モデル。SFA の機能制限判定に使う。
 */
class TenantFeature extends Model
{
    protected $connection = 'hub';
    protected $table = 'tenant_features';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
        ];
    }
}
