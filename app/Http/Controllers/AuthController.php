<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\Log;
use App\Models\User;
use App\Services\PwnedPasswordService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(LoginRequest $request)
    {
        $validated = $request->validated();
        $throttleKey = strtolower($validated['username']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'username' => "Too many attempts. Try again in {$seconds} seconds.",
            ])->withInput(['username' => $validated['username']]);
        }

        /** @var \App\Models\User|null $user */
        $user = User::where('username', $validated['username'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            return back()->withErrors([
                'username' => 'Invalid username or password.',
            ])->withInput(['username' => $validated['username']]);
        }

        if ($user->isBlocked()) {
            return back()->withErrors([
                'username' => 'Account is blocked. Contact your administrator.',
            ])->withInput(['username' => $validated['username']]);
        }

        if ($user->status === 2) {
            return back()->withErrors([
                'username' => 'Account has been archived.',
            ])->withInput(['username' => $validated['username']]);
        }

        RateLimiter::clear($throttleKey);

        $request->session()->invalidate();

        Auth::login($user, $request->boolean('remember'));

        $request->session()->regenerate();

        Log::record('[AUTH] Logged in');

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            Log::record('[AUTH] Logged out');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function emergencyReset(Request $request)
    {
        $throttleKey = 'emergency-reset|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withErrors(['pin' => "Too many attempts. Try again in {$seconds} seconds."])->withInput($request->only('username'));
        }

        $request->validate([
            'username'     => 'required|string',
            'pin'          => ['required', 'digits:6'],
            'new_password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
        ], [
            'pin.required'          => 'Please enter your 6-digit PIN.',
            'pin.digits'            => 'PIN must be exactly 6 digits.',
            'new_password.required' => 'Please enter a new password.',
            'new_password.confirmed'=> 'Password confirmation does not match.',
        ]);

        $user = User::where('username', $request->username)
                    ->where('usertype_id', User::ROLE_SUPER_ADMIN)
                    ->first();

        if (!$user || !$user->emergency_pin || !Hash::check($request->pin, $user->emergency_pin)) {
            RateLimiter::hit($throttleKey, 60);
            return back()->withErrors(['pin' => 'Invalid username or PIN.'])->withInput($request->only('username'));
        }

        if (PwnedPasswordService::isPwned($request->new_password)) {
            return back()->withErrors(['new_password' => 'This password has appeared in a known data breach. Please choose a different password.'])->withInput($request->only('username'));
        }

        RateLimiter::clear($throttleKey);

        $user->update(['password' => Hash::make($request->new_password)]);

        Log::record('[AUTH] SuperAdmin emergency password reset via PIN');

        return redirect()->route('login')->with('success', 'Password reset successfully. Please log in.');
    }

    public function forgotPassword(Request $request)
    {
        $request->validate([
            'identity' => 'required|string|max:255',
        ]);

        // Password reset via email is not configured.
        // Direct users to contact an administrator.
        return back()->withErrors([
            'identity' => 'Automated password reset is unavailable. Please contact your system administrator to reset your password.',
        ]);
    }
}