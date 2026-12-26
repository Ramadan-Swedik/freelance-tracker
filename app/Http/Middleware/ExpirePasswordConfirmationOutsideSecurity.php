<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ExpirePasswordConfirmationOutsideSecurity
{
    /**
     * Route names where password confirmation should remain active.
     *
     * @var list<string>
     */
    private const ALLOWED_ROUTES = [
        'security.edit',
        'user-password.update',
        'password.confirm',
        'password.confirm.store',
        'password.confirmation',
        'two-factor.enable',
        'two-factor.disable',
        'two-factor.confirm',
        'two-factor.qr-code',
        'two-factor.secret-key',
        'two-factor.recovery-codes',
        'two-factor.regenerate-recovery-codes',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (
            $request->user() !== null
            && $request->hasSession()
            && $request->session()->has('auth.password_confirmed_at')
            && ! $request->routeIs(...self::ALLOWED_ROUTES)
        ) {
            $request->session()->forget('auth.password_confirmed_at');
        }

        return $next($request);
    }
}
