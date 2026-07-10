<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class CheckAuditRateLimit
{
    /**
     * 限制审核请求频率（每人每分钟最多30次）
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, int $maxAttempts = 30, int $decayMinutes = 1): Response
    {
        $key = 'audit_rate_limit:' . ($request->user()?->id ?? $request->ip());

        $attempts = Cache::get($key, 0);

        if ($attempts >= $maxAttempts) {
            abort(429, "审核请求过于频繁，请{$decayMinutes}分钟后再试");
        }

        Cache::put($key, $attempts + 1, now()->addMinutes($decayMinutes));

        return $next($request);
    }
}
