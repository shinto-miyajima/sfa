<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

class CheckIPaddress
{
    private function ipList(){
        return config('IpAddressList.IpList');
    }

    /**
    * Handle an incoming request.
    *
    * @param Request $request
    * @param Closure $next
    * @return mixed
    * @throws AuthorizationException
    */
    public function handle(Request $request, Closure $next): Response
    {
        if($this->isAllowedIp($request->ip())){
            return $next($request);
        }

        if (!is_array($this->ipList())) {
            \Log::error('Invalid IP list format', ['ipList' => $this->ipList()]);
            return false;
        }

        throw new \Symfony\Component\HttpKernel\Exception\HttpException(403, 'Access denied');
    }

    /**
    * @param string $ip
    * @return bool
    */
    private function isAllowedIp(string $ip): bool
    {
        if (app()->environment('local')) { // 開発環境では全て許可
            return true;
        }
        return IpUtils::checkIp($ip, config('IpAddressList.IpList'));
    }
}
