<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmployeeAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->has('login.id')) {
            $pending = User::query()->whereKey($request->session()->get('login.id'))->first();
            if (! $pending || ! $pending->is_active ||
                ! hash_equals($pending->session_version, (string) $request->session()->get('login.session_version'))) {
                return $this->endSession($request);
            }
        }

        if ($response = $this->checkAccount($request)) {
            return $response;
        }

        $response = $next($request);

        // Covers password, remembered-session and passkey authentication.
        return $this->checkAccount($request) ?? $response;
    }

    private function checkAccount(Request $request): ?Response
    {
        $user = $request->user();
        if (! $user) {
            return null;
        }

        if (! $user->fresh() || ! $user->refresh()->is_active ||
            ! hash_equals($user->session_version, (string) $request->session()->get('employee.session_version'))) {
            return $this->endSession($request);
        }

        if ($user->must_change_password && ! $request->routeIs('employee-password.edit', 'user-password.update', 'logout')) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'You must change your password before continuing.'], 403);
            }

            return redirect()->route('employee-password.edit');
        }

        return null;
    }

    private function endSession(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Your session is no longer valid. Please sign in again.'], 401);
        }

        return redirect()->route('login')->withErrors([
            'employee_number' => 'Your session is no longer valid. Please sign in again or contact your administrator.',
        ]);
    }
}
