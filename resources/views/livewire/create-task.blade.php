<form wire:submit="save" method="POST" action="{{ route('tasks.store') }}" class="editor-card">
    @csrf
    <fieldset class="editor-livewire-fields" wire:loading.attr="disabled" wire:target="save">
        @include('tasks._form', ['submitLabel' => 'Simpan Tugas', 'livewireForm' => true])
    </fieldset>
    <p class="editor-save-status" role="status" aria-live="polite" wire:loading wire:target="save">Menyimpan tugas…</p>
    <p class="editor-save-status" role="alert" wire:offline>Koneksi terputus. Penyimpanan belum dikonfirmasi; periksa daftar tugas sebelum mencoba kembali.</p>
    <noscript><p class="editor-save-status">JavaScript tidak aktif. Form tetap dapat dikirim melalui POST yang tersedia.</p></noscript>
</form>
