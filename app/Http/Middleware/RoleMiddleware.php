<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, ...$roles)
    {
        if (!Auth::check()) {
            abort(403, 'Unauthorized access.');
        }

        $userRole = strtolower($request->user()->role);
        $roles = array_map('strtolower', $roles);

        $match = false;
        foreach ($roles as $role) {
            if (str_contains($userRole, $role) || str_contains($role, $userRole)) {
                $match = true;
                break;
            }
        }

        if (!$match) {
            abort(403, 'Unauthorized access.');
        }

        return $next($request);
    }
}
