<x-auth-layout title="Mulai Cerita Akademikmu" subtitle="Buat akun dan temukan ruang untuk kuliah yang lebih terarah.">
    <form method="POST" action="{{ route('register') }}" class="auth-form" x-data="authSubmit" @submit="submit($event)" @pageshow.window="reset()" @pagehide.window="reset()" :aria-busy="submitting.toString()">
        @csrf
        <x-form-field name="name" label="Nama lengkap" autocomplete="name" placeholder="Nama lengkapmu" maxlength="255" autofocus />
        <x-form-field name="email" label="Email" type="email" autocomplete="username" placeholder="nama@kampus.ac.id" maxlength="255" />
        <x-form-field name="password" label="Password" type="password" autocomplete="new-password" placeholder="Buat password" hint="Gunakan minimal 8 karakter." minlength="8" />
        <x-form-field name="password_confirmation" label="Konfirmasi password" type="password" autocomplete="new-password" placeholder="Ulangi password" minlength="8" />
        <x-auth-submit label="Buat akun" pending="Membuat akun…" />
    </form>
    <p class="auth-switch">Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a></p>
</x-auth-layout>
