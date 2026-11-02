@props(['title', 'subtitle'])
<x-layout :title="$title" :editorial="true">
    <div class="auth-page">
        <header class="auth-site-header"><a href="{{ url('/') }}" class="auth-brand" aria-label="KampusKit — beranda"><span aria-hidden="true">K.</span>KampusKit</a><span class="auth-header-note">YOUR ACADEMIC WORKSPACE</span></header>
        <main class="auth-stage" id="auth-main">
            <aside class="auth-editorial" aria-label="Tentang KampusKit">
                <p class="auth-eyebrow">RUANG UNTUK LANGKAH BESARMU</p>
                <div class="auth-editorial-copy"><h2>Perjalanan kuliah,<br><em>lebih tertata.</em></h2><p>Simpan ide, susun prioritas, dan beri ruang untuk setiap langkah dalam perjalanan akademikmu.</p></div>
                <div class="auth-orbit" aria-hidden="true"><svg width="260" height="120" viewBox="0 0 260 120" fill="none"><path d="M15 105h230M130 105V15M70 105V65a60 60 0 0 1 120 0v40M95 105V65a35 35 0 0 1 70 0v40" stroke="currentColor" stroke-width="1" /><circle cx="130" cy="15" r="5" fill="currentColor" /></svg><span>A LITTLE STRUCTURE. A WORLD OF POSSIBILITY.</span></div>
                <p class="auth-editorial-footer">Satu tempat untuk tugas, catatan, dan rekam akademikmu.</p>
            </aside>
            <section class="auth-form-panel" aria-labelledby="auth-title">
                <p class="auth-eyebrow">SELAMAT DATANG DI KAMPUSKIT</p><h1 id="auth-title">{{ $title }}</h1><p class="auth-subtitle">{{ $subtitle }}</p>
                @if(session('status'))<div role="status" class="auth-notice">{{ session('status') }}</div>@endif
                @if($errors->any())<div role="alert" class="auth-error-summary"><p>Periksa kembali data yang kamu masukkan.</p><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
                {{ $slot }}
            </section>
        </main>
        <footer class="auth-page-footer"><span>&copy; {{ now('Asia/Jakarta')->year }} KampusKit</span><span>Teman perjalanan kuliahmu.</span></footer>
    </div>
</x-layout>
