<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Refuse a deactivated account even when it still holds a session or an
     * API token, so deactivating a member of staff takes effect immediately
     * instead of when the token expires.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->is_active) {
            abort(403, __('app.auth.inactive'));
        }

        return $next($request);
    }
}
