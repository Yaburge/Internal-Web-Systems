<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureProfileComplete
{
    /**
     * Redirect users to profile page if their profile is incomplete.
     * Allows access to: profile page itself, logout, and password change.
     */
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            $user    = Auth::user();
            $profile = $user->profile;

            // Allow access to profile routes, logout, and assets
            $allowed = [
                'profile.index',
                'profile.update',
                'profile.password',
                'logout',
            ];

            if ($request->routeIs(...$allowed)) {
                return $next($request);
            }

            // If profile doesn't exist or is incomplete, redirect to profile
            if (!$profile || !$profile->isComplete()) {
                return redirect()->route('profile.index')
                    ->with('warning', 'Please complete your profile information before continuing.');
            }
        }

        return $next($request);
    }
}