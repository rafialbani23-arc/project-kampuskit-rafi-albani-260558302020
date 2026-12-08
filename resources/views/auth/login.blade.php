<x-auth-layout title="Selamat Datang Kembali" subtitle="Masuk untuk membuka tugas, jadwal, dan catatanmu.">
    @include('auth._login-form', ['loginRoute' => 'login', 'submitLabel' => 'Masuk ke KampusKit', 'emailPlaceholder' => 'nama@kampus.ac.id'])
    <p class="auth-switch">Belum punya akun? <a href="{{ route('register') }}">Daftar sekarang</a></p>
</x-auth-layout>
