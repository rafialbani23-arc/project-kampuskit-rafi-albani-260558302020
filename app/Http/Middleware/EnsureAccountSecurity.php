<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureAccountSecurity
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && $request->session()->has('security.account_stamp') && ! hash_equals((string) $request->session()->get('security.account_stamp'), hash('sha256', $user->password.'|'.$user->email.'|'.$user->role))) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson() ? response()->json(['message' => 'Akses akun berubah. Silakan masuk kembali.'], 401) : redirect()->route('login');
        }
        if (! $user || $request->routeIs('logout', 'verification.*', 'account.security.*', 'two-factor.*')) {
            return $next($request);
        }
        if (config('security.require_verified_email') && ! $user->hasVerifiedEmail()) {
            return $request->expectsJson() ? response()->json(['message' => 'Verifikasi email diperlukan.', 'redirect' => route('verification.notice')], 403) : redirect()->route('verification.notice');
        }
        // Enrolled accounts always need a second factor, including direct Livewire update requests.
        if ($user->hasEnabledTwoFactorAuthentication() && ! hash_equals(hash('sha256', $user->two_factor_secret), (string) $request->session()->get('security.two_factor', ''))) {
            return $request->expectsJson() ? response()->json(['message' => 'Verifikasi dua langkah diperlukan.', 'redirect' => route('two-factor.challenge')], 403) : redirect()->route('two-factor.challenge');
        }
        if ($user->isAdmin() && config('security.require_admin_two_factor') && ! $user->hasEnabledTwoFactorAuthentication()) {
            return $request->expectsJson() ? response()->json(['message' => 'Aktifkan autentikasi dua langkah admin.', 'redirect' => route('account.security.index')], 403) : redirect()->route('account.security.index');
        }

        return $next($request);
    }
}
