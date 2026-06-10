<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // 管理者(user_type=0)だけが管理画面の一部に入れるようにする。
        if ($user && (int) $user->user_type === 0) {
            return $next($request);
        }

        abort(403);
    }
}
