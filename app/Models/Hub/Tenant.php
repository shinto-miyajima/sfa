<?php

namespace App\Models\Hub;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

/**
 * sysad_hub.tenants（契約企業）
 *
 * 中央ハブの参照専用モデル。SFA からはテナント情報・契約状態の確認に使う。
 */
class Tenant extends Model
{
    use SoftDeletes;

    protected $connection = 'hub';
    protected $table = 'tenants';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'contract_status' => 'integer',
            'user_limit' => 'integer',
        ];
    }

    /** 契約状態 0:有効/1:停止中/2:解約済み */
    public const STATUS_ACTIVE = 0;
    public const STATUS_SUSPENDED = 1;
    public const STATUS_CANCELED = 2;

    public function isActive(): bool
    {
        return (int) $this->contract_status === self::STATUS_ACTIVE;
    }

    public function tenantFeatures()
    {
        return $this->hasMany(TenantFeature::class, 'tenant_id');
    }

    /**
     * 指定アプリにおける実効ユーザー上限を返す。
     * tenant_apps.user_limit を優先し、無ければテナント全体の user_limit。
     * どちらも NULL なら無制限（null を返す）。
     */
    public function effectiveUserLimit(int $appId): ?int
    {
        $appLimit = DB::connection('hub')->table('tenant_apps')
            ->where('tenant_id', $this->id)
            ->where('app_id', $appId)
            ->value('user_limit');

        if ($appLimit !== null) {
            return (int) $appLimit;
        }

        return $this->user_limit !== null ? (int) $this->user_limit : null;
    }
}
