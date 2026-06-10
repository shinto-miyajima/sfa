<?php

namespace App\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * BelongsToTenant を使うモデルへ自動付与されるグローバルスコープ。
 *
 * 現在テナントが確定している場合のみ where tenant_id = ? を付与する。
 * テナント未確定（CLI・ログイン前）では絞り込まない。
 */
class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $current = app(CurrentTenant::class);

        if ($current->check()) {
            $builder->where(
                $model->getTable().'.'.$model->getTenantColumn(),
                $current->id()
            );
        }
    }
}
