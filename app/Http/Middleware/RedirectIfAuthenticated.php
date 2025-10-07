<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;
class RedirectIfAuthenticated
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$guards): Response
    {
        foreach ($guards as $guard) {
            if (Auth::guard($guard)->check()) {
                // Redirect based on guard
                return match ($guard) {
                    'admin' => redirect('/admin/dashboard'),
                    // 'reseller' => redirect('/reseller/dashboard'),
                    // 'customer' => redirect('/customer/dashboard'),
                    default => redirect('/'),
                };
            }
        }

        return $next($request);
    }
}
