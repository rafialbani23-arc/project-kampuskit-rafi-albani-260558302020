@props(['title', 'subtitle'])
<x-layout :title="$title" :editorial="true">
    <div class="auth-page">
        <header class="auth-site-header"><a href="{{ url('/') }}" class="auth-brand" aria-label="KampusKit — beranda"><span aria-hidden="true">K.</span>KampusKit</a><span class="auth-header-note">RUANG MAHASISWA</span></header>
        <main class="auth-stage" id="auth-main">
            <aside class="auth-editorial" aria-label="Tentang KampusKit">
                <p class="auth-eyebrow">KAMPUSKIT</p>
                <div class="auth-editorial-copy"><h2>Tugas, catatan,<br><em>dan rencana kuliah.</em></h2><p>Buka kembali pekerjaan yang kamu simpan. Lanjutkan dari yang paling penting.</p></div>
                <x-workspace.sky class="workspace-sky--auth" />
                <p class="auth-editorial-footer">Satu tempat untuk tugas, catatan, dan rekam akademikmu.</p>
            </aside>
            <section class="auth-form-panel" aria-labelledby="auth-title">
                <p class="auth-eyebrow">SELAMAT DATANG DI KAMPUSKIT</p><h1 id="auth-title">{{ $title }}</h1><p class="auth-subtitle">{{ $subtitle }}</p>
                @if(session('status'))<div role="status" class="auth-notice">{{ session('status') }}</div>@endif
                @if($errors->any())<div role="alert" class="auth-error-summary"><p>Periksa kembali data yang kamu masukkan.</p><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
                {{ $slot }}
            </section>
        </main>
        <footer class="auth-page-footer"><span>&copy; {{ now('Asia/Jakarta')->year }} KampusKit</span><span>Ruang mahasiswa.</span></footer>
    </div>
</x-layout>
