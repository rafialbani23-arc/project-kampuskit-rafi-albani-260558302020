<x-auth-layout title="Selamat Datang Kembali" subtitle="Masuk dan lanjutkan perjalanan akademikmu, satu langkah pada satu waktu.">
    <form method="POST" action="{{ route('login') }}" class="auth-form" x-data="authSubmit" @submit="submit($event)" @pageshow.window="reset()" @pagehide.window="reset()" :aria-busy="submitting.toString()">
        @csrf
        <x-form-field name="email" label="Email" type="email" autocomplete="username" placeholder="nama@kampus.ac.id" maxlength="255" autofocus />
        <x-form-field name="password" label="Password" type="password" autocomplete="current-password" placeholder="Masukkan password" />
        <x-auth-submit label="Masuk ke KampusKit" pending="Sedang masuk…" />
    </form>
    <p class="auth-switch">Belum punya akun? <a href="{{ route('register') }}">Daftar sekarang</a></p>
</x-auth-layout>
