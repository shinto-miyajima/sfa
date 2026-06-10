<?php

namespace App\Tenancy;

/**
 * テナント所有モデルに付与するトレイト。
 *
 * - SELECT 時に TenantScope で tenant_id を自動絞り込み
 * - creating 時に現在テナントの tenant_id を自動セット
 *
 * tenant_id 以外のカラム名を使う場合はモデルで $tenantColumn を上書きする。
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope());

        static::creating(function ($model) {
            $current = app(CurrentTenant::class);
            $column = $model->getTenantColumn();

            if ($current->check() && empty($model->{$column})) {
                $model->{$column} = $current->id();
            }
        });
    }

    public function getTenantColumn(): string
    {
        return property_exists($this, 'tenantColumn') ? $this->tenantColumn : 'tenant_id';
    }

    /**
     * テナントスコープを外したクエリ（横断集計・管理用途）。
     */
    public static function withoutTenant()
    {
        return static::withoutGlobalScope(TenantScope::class);
    }
}
