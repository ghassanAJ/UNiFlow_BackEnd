<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureDashboardAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->isAdmin()) {
            $locale = $request->session()->get('locale', 'ar');
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->put('locale', $locale);

            return redirect()->route('dashboard.login')->withErrors([
                'email' => __('dashboard.admins_only'),
            ]);
        }

        return $next($request);
    }
}
