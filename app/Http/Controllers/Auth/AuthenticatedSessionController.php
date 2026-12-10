<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();
        $request->session()->forget(['security.two_factor', 'security.setup_until']);
        $request->session()->put('security.account_stamp', hash('sha256', $request->user()->password.'|'.$request->user()->email.'|'.$request->user()->role));

        $intendedPath = parse_url($request->session()->get('url.intended', ''), PHP_URL_PATH) ?? '';
        if (! $request->user()->managesAcademics() && ($intendedPath === '/admin' || str_starts_with($intendedPath, '/admin/'))) {
            $request->session()->forget('url.intended');
        }

        if ($request->user()->hasEnabledTwoFactorAuthentication()) {
            return to_route('two-factor.challenge');
        }

        return redirect()->intended(route($request->user()->isAdmin() ? 'admin.dashboard' : 'dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login')->with('status', 'Kamu berhasil keluar. Sampai jumpa kembali!');
    }
}
