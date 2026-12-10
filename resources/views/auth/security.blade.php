<x-dashboard-layout title="Keamanan akun">
<x-workspace.page-heading section="Akun" title="Keamanan akun" description="Lindungi akunmu dengan email terverifikasi dan aplikasi autentikator." />
@if(session('status'))<p class="notes-notice" role="status">{{ session('status') }}</p>@endif
<section class="campus-panel admin-workspace security-panel"><h2>Verifikasi email</h2><p>{{ $user->hasVerifiedEmail() ? 'Email sudah diverifikasi.' : 'Email belum diverifikasi.' }}</p><a class="academic-secondary-button" href="{{ route('verification.notice') }}">Kelola verifikasi email</a></section>
<section class="campus-panel admin-workspace security-panel"><h2>Autentikasi dua langkah</h2><x-editor.errors />
@if(!$ready)<p role="status">Fitur ini menunggu penerapan migration keamanan. Akun dan password tetap dapat digunakan.</p>
@else
<p>{{ $user->hasEnabledTwoFactorAuthentication() ? 'Aktif. Kode autentikator diperlukan setiap kali masuk.' : 'Tambahkan kode dari aplikasi autentikator setelah memasukkan password.' }}</p>
@if(!$user->hasEnabledTwoFactorAuthentication())
<form method="POST" action="{{ route('account.security.enable') }}" class="admin-form" x-data="authSubmit" @submit="submit($event)" @pageshow.window="reset()">@csrf<x-editor.field name="current_password" label="Password saat ini" type="password" required :old-input="false" autocomplete="current-password" /><button class="notes-primary-button" :disabled="submitting">Mulai pengaturan</button></form>
@if($user->two_factor_secret && session('security.setup_until', 0) > now()->timestamp)
<div class="security-qr" role="img" aria-label="QR pengaturan aplikasi autentikator"><img src="data:image/svg+xml;base64,{{ base64_encode($user->twoFactorQrCodeSvg()) }}" alt="QR pengaturan aplikasi autentikator" width="192" height="192"></div><p>Atau masukkan kunci berikut secara manual. Jangan bagikan kunci ini.</p><code class="security-secret">{{ \Laravel\Fortify\Fortify::currentEncrypter()->decrypt($user->two_factor_secret) }}</code>
<form method="POST" action="{{ route('account.security.confirm') }}" class="admin-form" x-data="authSubmit" @submit="submit($event)" @pageshow.window="reset()">@csrf<x-editor.field name="code" label="Kode autentikator 6 digit" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code" :old-input="false" /><button class="notes-primary-button" :disabled="submitting">Konfirmasi dan aktifkan</button></form>
@endif
@else
@if(session('security.setup_until', 0) > now()->timestamp && hash_equals(hash('sha256', $user->two_factor_secret), (string) session('security.two_factor', '')))
<h3>Kode pemulihan</h3><p>Simpan secara pribadi. Setiap kode hanya dapat digunakan sekali untuk menggantikan kode autentikator.</p><ul class="security-codes">@foreach($user->recoveryCodes() as $code)<li><code>{{ $code }}</code></li>@endforeach</ul>
@endif
<form method="POST" action="{{ route('account.security.recovery') }}" class="admin-form" x-data="authSubmit" @submit="submit($event)" @pageshow.window="reset()">@csrf<x-editor.field name="current_password" label="Password untuk melihat kode pemulihan" type="password" required :old-input="false" autocomplete="current-password" /><button class="academic-secondary-button" :disabled="submitting">Lihat kode pemulihan</button></form>
@if(!($user->isAdmin() && config('security.require_admin_two_factor')))
<form method="POST" action="{{ route('account.security.disable') }}" class="admin-form" x-data="authSubmit" @submit="if (confirm('Nonaktifkan autentikasi dua langkah?')) submit($event); else $event.preventDefault()" @pageshow.window="reset()">@csrf @method('DELETE')<label for="disable-password">Password untuk menonaktifkan</label><input id="disable-password" name="current_password" type="password" required autocomplete="current-password"><button class="academic-secondary-button" :disabled="submitting">Nonaktifkan dua langkah</button></form>
@endif
@endif
@endif
</section></x-dashboard-layout>
