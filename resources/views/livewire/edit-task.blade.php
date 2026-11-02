<form wire:submit="save" method="POST" action="{{ route('tasks.update', $task) }}" class="editor-card">
    @csrf
    @method('PUT')
    <fieldset class="editor-livewire-fields" wire:loading.attr="disabled" wire:target="save">
        @include('tasks._form', ['submitLabel' => 'Update Tugas', 'livewireEdit' => true])
    </fieldset>
    <p class="editor-save-status" role="status" aria-live="polite" wire:loading wire:target="save">Menyimpan perubahan tugas…</p>
    <p class="editor-save-status" role="alert" wire:offline>Koneksi terputus. Perubahan belum dikonfirmasi; periksa koneksi sebelum mencoba lagi.</p>
    <noscript><p class="editor-save-status">JavaScript tidak aktif. Form tetap dapat dikirim melalui mekanisme PUT yang tersedia.</p></noscript>
</form>
