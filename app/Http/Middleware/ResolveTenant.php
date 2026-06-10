<?php

namespace App\Http\Middleware;

use App\Models\Hub\Tenant;
use App\Tenancy\CurrentTenant;
use App\Tenancy\TenantFeatureResolver;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * 認証済みユーザーの tenant_id から現在テナントを確定し、
 * 有効機能集合をロードする。auth ミドルウェアの後段で動かす。
 *
 * - テナントが停止中/解約済みならログアウトしてログイン画面へ。
 */
class ResolveTenant
{
    public function __construct(
        private CurrentTenant $current,
        private TenantFeatureResolver $features,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user && ! empty($user->tenant_id)) {
            $tenantId = (int) $user->tenant_id;

            // 契約状態を確認（停止中/解約済みは利用不可）
            $tenant = Tenant::find($tenantId);
            if (! $tenant || ! $tenant->isActive()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')
                    ->withErrors(['email' => 'ご利用の契約は現在ご利用いただけません。管理者にお問い合わせください。']);
            }

            $this->current->setId($tenantId);
            $this->current->setFeatures($this->features->enabledFeatures($tenantId));
        }

        return $next($request);
    }
}
