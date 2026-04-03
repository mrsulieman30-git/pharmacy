<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TwoFactorVerification
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check()) {
            return $next($request);
        }

        // Check if 2FA is enabled in settings
        $is2FaEnabled = \App\Models\Setting::where('key', '2fa_enabled')->first()?->value === '1';
        if (!$is2FaEnabled) {
            if ($request->is('verify-2fa')) {
                return redirect()->route('dashboard');
            }
            return $next($request);
        }

        $user = Auth::user();

        // For this proof-of-concept/implementation, we enforce 2FA for 'Admin' and 'Doctor' roles.
        // In a full system, this would check $user->is_2fa_enabled.
        $needs2Fa = in_array(strtolower($user->role), ['admin', 'doctor']);

        if ($needs2Fa && !$request->session()->has('2fa_verified')) {
            
            // If the code is not generated yet, generate and store it
            if (!$request->session()->has('2fa_code')) {
                $code = rand(1000, 9999);
                $request->session()->put('2fa_code', $code);
                
                // --- EMAIL SENDING LOGIC ---
                // In production: Mail::to($user->email)->send(new TwoFactorCodeMail($code));
                // For demo/log:
                \Illuminate\Support\Facades\Log::info("2FA Code for {$user->email}: {$code}");
            }

            // Don't redirect if already on the 2FA page or logging out
            if ($request->is('verify-2fa') || $request->is('logout')) {
                return $next($request);
            }

            return redirect()->route('2fa.index');
        }

        return $next($request);
    }
}
