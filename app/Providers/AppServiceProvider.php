<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Blade;
use App\Tenancy\CurrentTenant;

// use App\Models\Project;
// use App\Observers\ProjectObserver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // 現在テナントのコンテキストはリクエスト中で共有する
        $this->app->singleton(CurrentTenant::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFour();

        // 本番環境（APP_ENV=production）の場合、HTTPS を強制
        if (env('APP_ENV') === 'production') {
            URL::forceScheme('https');
        }

        $this->registerTenantBladeDirectives();

        // Project::observe(ProjectObserver::class);
    }

    /**
     * テナント機能制限用の Blade ディレクティブを登録。
     *
     *   @feature('schedule') ... @endfeature
     *   @unlessfeature('schedule') ... @endunlessfeature
     */
    private function registerTenantBladeDirectives(): void
    {
        Blade::if('feature', function (string $featureKey) {
            return app(CurrentTenant::class)->hasFeature($featureKey);
        });
    }
}
