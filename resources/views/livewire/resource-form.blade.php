<div x-data="{ transportError: '' }" @workspace-request-state.window="if ($event.detail.id === $wire.$id) transportError = $event.detail.error">
    <p wire:loading wire:target="save" role="status" aria-live="polite">Menyimpan perubahan…</p>
    <p wire:offline role="alert">Koneksi terputus. Muat ulang untuk memastikan data terbaru sebelum mencoba kembali.</p>
    <x-editor.errors subject="Data" />
    @include('livewire.resources.'.$resource.'-form')
<p class="notes-field-error" x-show="transportError" x-text="transportError" role="alert" x-cloak></p>
</div>
