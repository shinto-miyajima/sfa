<?php

namespace App\Tenancy;

use App\Models\Hub\TenantFeature;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * sysad_hub から SFA（app_code='sfa'）の有効機能を解決する。
 *
 * 毎リクエストでハブに問い合わせないよう短時間キャッシュする。
 */
class TenantFeatureResolver
{
    /** SFA の apps.app_code */
    private const APP_CODE = 'sfa';

    /** 機能集合のキャッシュ秒数 */
    private const CACHE_TTL = 300;

    /**
     * SFA の apps.id を解決（キャッシュ付き）。
     */
    public function appId(): ?int
    {
        return Cache::remember('hub:app_id:'.self::APP_CODE, self::CACHE_TTL, function () {
            $id = DB::connection('hub')->table('apps')
                ->where('app_code', self::APP_CODE)
                ->value('id');

            return $id !== null ? (int) $id : null;
        });
    }

    /**
     * テナントの有効な feature_key 一覧を返す。
     *
     * ハブ側のオン/オフ切替を即時反映するため、機能フラグはキャッシュせず毎回参照する
     * （tenant_features は (tenant_id, app_id) インデックス付きの軽量クエリ）。
     *
     * @return array<int,string>
     */
    public function enabledFeatures(int $tenantId): array
    {
        $appId = $this->appId();
        if ($appId === null) {
            return [];
        }

        return TenantFeature::query()
            ->where('tenant_id', $tenantId)
            ->where('app_id', $appId)
            ->where('enabled', 1)
            ->pluck('feature_key')
            ->all();
    }
}
