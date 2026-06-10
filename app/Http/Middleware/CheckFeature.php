<?php

namespace App\Http\Middleware;

use App\Tenancy\CurrentTenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * ルートに付与してテナントの機能制限を判定する。
 *
 *   Route::middleware('feature:schedule')->...
 *
 * 無効な機能へのアクセスは 403。
 */
class CheckFeature
{
    public function __construct(private CurrentTenant $current) {}

    public function handle(Request $request, Closure $next, string $featureKey): Response
    {
        if (! $this->current->hasFeature($featureKey)) {
            abort(403, 'この機能はご契約に含まれていません。');
        }

        return $next($request);
    }
}
