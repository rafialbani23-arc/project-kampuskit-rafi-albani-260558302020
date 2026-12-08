@php
    $presentation = [
        'campus.budget' => ['Keuangan', 'Catat pemasukan dan pengeluaran. Pantau sisa anggaran bulan ini.', 'Catat transaksi', 'budget-editor'],
        'campus.reminders' => ['Agenda', 'Pilih kapan pengingat kelas muncul di notifikasi.', null, null],
        'campus.opportunities' => ['Peluang', 'Temukan magang atau beasiswa, lalu catat perkembangan pendaftaranmu.', 'Bagikan peluang', 'discovery-editor'],
        'campus.events' => ['Kegiatan kampus', 'Simpan kegiatan yang menarik dan atur rencana mengikutinya.', 'Tambah kegiatan', 'discovery-editor'],
        'campus.marketplace' => ['Jual beli mahasiswa', 'Temukan kebutuhan kuliah dan kos. Jual barang yang masih layak.', 'Jual barang', 'marketplace-editor'],
        'campus.forum' => ['Komunitas', 'Ajukan pertanyaan atau lanjutkan diskusi bersama mahasiswa lain.', 'Buat topik', 'forum-editor'],
        'campus.hotline' => ['Kontak penting', 'Simpan kontak yang sudah kamu periksa agar mudah ditemukan.', 'Tambah kontak', 'hotline-editor'],
        'campus.settings' => ['Akun', 'Atur profil, tampilan, dan informasi yang kamu bagikan.', null, null],
    ][$definition[3]];
@endphp
<x-dashboard-layout :title="$definition[0]" :livewire="true">
    <x-workspace.page-heading :section="$presentation[0]" :title="$definition[0]" :description="$presentation[1]">
        <x-slot:actions>@if($presentation[2] && (!in_array($definition[3], ['campus.opportunities', 'campus.events', 'campus.hotline']) || auth()->user()->isAdmin()))<a class="notes-primary-button kk-add-button" href="{{ route($definition[3].'.create') }}">{{ $presentation[2] }}</a>@endif</x-slot:actions>
    </x-workspace.page-heading>
    @if(session('status'))<p class="notes-notice" role="status">{{ session('status') }}</p>@endif
    <livewire:dynamic-component :is="$definition[3]" />
</x-dashboard-layout>
