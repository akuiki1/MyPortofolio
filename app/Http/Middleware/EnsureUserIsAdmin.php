<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards every /admin route. Registered as the `admin` alias in bootstrap/app.php;
 * the matching `admin` Gate (AppServiceProvider) backs the `can:admin` syntax.
 */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isAdmin()) {
            abort(403, 'This area is restricted to the site owner.');
        }

        return $next($request);
    }
}
