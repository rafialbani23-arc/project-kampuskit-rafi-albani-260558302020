<form method="POST" action="{{ route($loginRoute) }}" class="auth-form" x-data="authSubmit" @submit="submit($event)" @pageshow.window="reset()" @pagehide.window="reset()" :aria-busy="submitting.toString()">
    @csrf
    <x-form-field name="email" label="Email" type="email" autocomplete="username" :placeholder="$emailPlaceholder" maxlength="255" autofocus />
    <x-form-field name="password" label="Password" type="password" autocomplete="current-password" placeholder="Masukkan password" />
    <a href="{{ route('password.request') }}" class="auth-recovery-link">Lupa password?</a>
    <x-auth-submit :label="$submitLabel" pending="Sedang masuk…" />
</form>
