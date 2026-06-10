<?php

namespace App\Tenancy;

/**
 * 現在リクエストのテナントコンテキストを保持するシングルトン。
 *
 * ResolveTenant ミドルウェアがログインユーザーの tenant_id とその有効機能集合をセットし、
 * TenantScope / 機能制限判定 / Blade ディレクティブから参照する。
 */
class CurrentTenant
{
    private ?int $tenantId = null;

    /** @var array<string,bool> 有効な feature_key の集合（key => true） */
    private array $features = [];

    private bool $featuresLoaded = false;

    public function setId(?int $tenantId): void
    {
        $this->tenantId = $tenantId;
    }

    public function id(): ?int
    {
        return $this->tenantId;
    }

    public function check(): bool
    {
        return $this->tenantId !== null;
    }

    /**
     * @param array<int,string> $featureKeys 有効な feature_key の配列
     */
    public function setFeatures(array $featureKeys): void
    {
        $this->features = array_fill_keys($featureKeys, true);
        $this->featuresLoaded = true;
    }

    public function featuresLoaded(): bool
    {
        return $this->featuresLoaded;
    }

    public function hasFeature(string $featureKey): bool
    {
        // テナント未確定時は制限しない（CLI・未ログイン領域での誤判定を避ける）
        if (! $this->check()) {
            return true;
        }

        return isset($this->features[$featureKey]);
    }

    /** @return array<int,string> */
    public function features(): array
    {
        return array_keys($this->features);
    }

    public function reset(): void
    {
        $this->tenantId = null;
        $this->features = [];
        $this->featuresLoaded = false;
    }
}
