<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\CheckIPaddress;
use App\Http\Middleware\EnsureAdminUser;
use App\Http\Middleware\ResolveTenant;
use App\Http\Middleware\CheckFeature;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // ログインユーザーの tenant_id から現在テナントを解決（session 利用後に実行）
        $middleware->web(append: [
            ResolveTenant::class,
        ]);

        $middleware->alias([
            'Ip.check' => CheckIPaddress::class,
            'admin.only' => EnsureAdminUser::class,
            'feature' => CheckFeature::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
