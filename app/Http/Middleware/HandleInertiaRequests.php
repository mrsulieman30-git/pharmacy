<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Tighten\Ziggy\Ziggy;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): string|null
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            // --- UPDATED AUTH SECTION ---
            'auth' => [
                'user' => $request->user() ? [
                    'id' => $request->user()->id,
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                    // Explicitly pass these so the frontend knows your permissions
                    'role' => $request->user()->role,
                    'department' => $request->user()->department,
                ] : null,
            ],

            'ziggy' => fn () => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],

            // Add this for i18n
            'locale' => function () {
                return app()->getLocale();
            },
            'language' => function () {
                if (file_exists(resource_path('lang/'. app()->getLocale() .'.json'))) {
                    return json_decode(file_get_contents(resource_path('lang/'. app()->getLocale() .'.json')), true);
                }
                return [];
            },

            // Add this to handle flash messages
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'), // Added warning support
                'info' => fn () => $request->session()->get('info'),       // Added info support
            ],

            'hospital_name' => fn () => Setting::where('key', 'hospital_name')->first()->value ?? 'My Hospital',
            'hospital_logo' => function () {
                $logo = Setting::where('key', 'hospital_logo')->first()->value ?? null;
                return $logo ? asset('storage/' . $logo) : null;
            },
            'hospital_address' => fn () => Setting::where('key', 'hospital_address')->first()->value ?? '',
            'hospital_phone' => fn () => Setting::where('key', 'hospital_phone')->first()->value ?? '',
            'hospital_slogan' => fn () => Setting::where('key', 'hospital_slogan')->first()->value ?? '',
        ]);
    }
}
