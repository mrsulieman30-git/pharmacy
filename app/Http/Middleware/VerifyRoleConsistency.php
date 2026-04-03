<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class VerifyRoleConsistency
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();
            $sessionRole = $request->session()->get('active_user_role');

            // 1. Detect Role Mismatch (Force Logout)
            if ($sessionRole && $sessionRole !== $user->role) {
                Auth::guard('web')->logout();

                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->with('error', 'Your role has been updated. Please login again for security.');
            }

            // 2. Initialize or Update Session Role Tracking
            if (!$sessionRole || $sessionRole !== $user->role) {
                $request->session()->put('active_user_role', $user->role);
            }
        }

        return $next($request);
    }
}
