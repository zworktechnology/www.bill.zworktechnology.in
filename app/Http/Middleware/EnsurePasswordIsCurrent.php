<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Users created with an admin-issued temporary password must set their own
 * before they can use the app.
 */
class EnsurePasswordIsCurrent
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->force_password_change
            && ! $request->routeIs('password.force', 'account.password.update', 'logout')) {
            return redirect()->route('password.force');
        }

        return $next($request);
    }
}
