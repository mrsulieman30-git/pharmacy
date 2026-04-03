<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PermissionMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $permission)
    {
        if (!Auth::check()) {
            abort(403, 'Unauthorized access.');
        }

        if (!$request->user()->hasPermission($permission)) {
            abort(403, 'Unauthorized access: Missing permission [' . $permission . ']');
        }

        return $next($request);
    }
}
