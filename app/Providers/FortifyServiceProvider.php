<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;
use Laravel\Fortify\Fortify;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\Passkeys;

class FortifyServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Passkeys::authorizeLoginUsing(
            fn (Request $request, PasskeyUser $user): bool => $user instanceof User && $user->is_active,
        );

        Fortify::authenticateUsing(function (Request $request): ?User {
            $number = $request->input('employee_number');
            if (! is_string($number) || ! preg_match('/\A[0-9]+\z/', $number) || strlen($number) > 255) {
                return null;
            }

            $user = User::where('employee_number', $number)->first();
            if (! $user || ! Hash::check($request->input('password'), $user->password) || ! $user->is_active) {
                return null;
            }

            if (Hash::needsRehash($user->password)) {
                $user->forceFill(['password' => Hash::make($request->input('password'))])->save();
            }

            $request->session()->put('login.session_version', $user->session_version);

            return $user;
        });

        Fortify::loginView(fn (Request $request) => Inertia::render('auth/login', [
            'status' => $request->session()->get('status'),
        ]));
        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/two-factor-challenge'));
        Fortify::confirmPasswordView(fn () => Inertia::render('auth/confirm-password'));

        RateLimiter::for('login', function (Request $request) {
            $number = $request->input('employee_number');

            return Limit::perMinute(5)->by((is_string($number) ? $number : '').'|'.$request->ip());
        });
        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute(5)->by($request->session()->get('login.id')));
        RateLimiter::for('passkeys', fn (Request $request) => Limit::perMinute(10)->by(
            ($request->input('credential.id') ?: $request->session()->getId()).'|'.$request->ip(),
        ));
    }
}
