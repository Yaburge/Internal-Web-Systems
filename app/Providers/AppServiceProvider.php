<?php

namespace App\Providers;

use App\Models\Event;
use App\Policies\EventPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // ── Policies ──────────────────────────────────────────────────
        Gate::policy(Event::class, EventPolicy::class);

        // ── Blade directive: @cspNonce ─────────────────────────────────
        // Usage in views: <script nonce="@cspNonce"> or nonce="{{ cspNonce() }}"
        Blade::directive('cspNonce', function () {
            return "<?php echo e(app('csp-nonce')); ?>";
        });

        // ── Rate Limiters ─────────────────────────────────────────────

        RateLimiter::for('login', function (Request $request) {
            $key = strtolower($request->input('username', ''))
                   . '|' . $request->ip();

            return Limit::perMinute(5)->by($key)->response(function () {
                return back()->withErrors([
                    'username' => 'Too many login attempts. Please try again in 60 seconds.',
                ])->withInput();
            });
        });

        RateLimiter::for('password-reset', function (Request $request) {
            return Limit::perMinute(3)->by($request->ip());
        });

        // Profile password changes: 5 per 15 minutes per user
        RateLimiter::for('profile-password', function (Request $request) {
            return Limit::perMinutes(15, 5)->by($request->user()?->id ?: $request->ip());
        });

        // Avatar uploads: 10 per hour per user
        RateLimiter::for('avatar-upload', function (Request $request) {
            return Limit::perHour(10)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
    }
}
