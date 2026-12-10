<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;

class AccountSecurityController extends Controller
{
    public function index(Request $request)
    {
        return response()->view('auth.security', ['ready' => Schema::hasColumn('users', 'two_factor_secret'), 'user' => $request->user()])->header('Cache-Control', 'no-store');
    }

    public function enable(Request $request, EnableTwoFactorAuthentication $enable)
    {
        $request->validate(['current_password' => 'required|current_password:web'], ['current_password.current_password' => 'Password tidak sesuai.']);
        abort_unless(Schema::hasColumn('users', 'two_factor_secret'), 503, 'Keamanan dua langkah menunggu penerapan migration.');
        $user = $request->user();
        abort_if($user->hasEnabledTwoFactorAuthentication(), 403, 'Autentikasi dua langkah sudah aktif.');
        $enable($user);
        $request->session()->put('security.setup_until', now()->addMinutes(10)->timestamp);

        return to_route('account.security.index')->with('status', 'Pindai QR dengan aplikasi autentikator, lalu masukkan kode konfirmasi.');
    }

    public function confirm(Request $request, ConfirmTwoFactorAuthentication $confirm)
    {
        $data = $request->validate(['code' => 'required|digits:6']);
        abort_unless($request->session()->get('security.setup_until', 0) > now()->timestamp, 403);
        $user = $request->user();
        $confirm($user, $data['code']);
        $request->session()->put('security.two_factor', hash('sha256', $user->two_factor_secret));
        $request->session()->regenerate();

        return to_route('account.security.index')->with('status', 'Autentikasi dua langkah aktif. Simpan kode pemulihan di tempat aman.');
    }

    public function recovery(Request $request)
    {
        $request->validate(['current_password' => 'required|current_password:web']);
        abort_unless($request->user()->hasEnabledTwoFactorAuthentication(), 404);
        abort_unless(hash_equals(hash('sha256', $request->user()->two_factor_secret), (string) $request->session()->get('security.two_factor', '')), 403);
        $request->session()->put('security.setup_until', now()->addMinutes(5)->timestamp);

        return to_route('account.security.index');
    }

    public function disable(Request $request, DisableTwoFactorAuthentication $disable)
    {
        $request->validate(['current_password' => 'required|current_password:web']);
        abort_if($request->user()->isAdmin() && config('security.require_admin_two_factor'), 403, 'Autentikasi dua langkah wajib bagi admin.');
        abort_unless(! $request->user()->hasEnabledTwoFactorAuthentication() || hash_equals(hash('sha256', $request->user()->two_factor_secret), (string) $request->session()->get('security.two_factor', '')), 403);
        $disable($request->user());
        $request->session()->forget(['security.two_factor', 'security.setup_until']);
        $request->session()->regenerate();

        return to_route('account.security.index')->with('status', 'Autentikasi dua langkah dinonaktifkan.');
    }

    public function challenge(Request $request)
    {
        abort_unless($request->user()->hasEnabledTwoFactorAuthentication(), 404);

        return response()->view('auth.two-factor')->header('Cache-Control', 'no-store');
    }

    public function verify(Request $request, TwoFactorAuthenticationProvider $provider)
    {
        $data = $request->validate(['code' => 'nullable|digits:6', 'recovery_code' => 'nullable|string|max:100']);
        $user = $request->user();
        $verifiedStamp = DB::transaction(function () use ($user, $data, $provider) {
            $user = $user->newQuery()->lockForUpdate()->findOrFail($user->id);
            abort_unless($user->hasEnabledTwoFactorAuthentication(), 404);
            if (filled($data['recovery_code'] ?? null)) {
                foreach ($user->recoveryCodes() as $code) {
                    if (hash_equals($code, $data['recovery_code'])) {
                        $user->replaceRecoveryCode($code);

                        return hash('sha256', $user->two_factor_secret);
                    }
                }

                return null;
            }

            return filled($data['code'] ?? null) && $provider->verify(Fortify::currentEncrypter()->decrypt($user->two_factor_secret), $data['code']) ? hash('sha256', $user->two_factor_secret) : null;
        });
        if (! $verifiedStamp) {
            throw ValidationException::withMessages(['code' => 'Kode autentikasi atau kode pemulihan tidak sesuai.']);
        }
        $request->session()->regenerate();
        $request->session()->put('security.two_factor', $verifiedStamp);

        return redirect()->intended(route($user->isAdmin() ? 'admin.dashboard' : 'dashboard'));
    }
}
