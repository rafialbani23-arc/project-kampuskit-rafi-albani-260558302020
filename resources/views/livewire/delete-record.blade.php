<form x-data="{ transportError: '' }" @workspace-request-state.window="if ($event.detail.id === $wire.$id) transportError = $event.detail.error" method="POST" action="{{ $action }}" wire:submit="delete" wire:confirm="{{ $confirmation }}">
    @csrf @method('DELETE')
    <button type="submit" class="task-detail-delete notes-delete-button" wire:loading.attr="disabled" wire:target="delete">{{ $label }}</button>
    <span role="status" aria-live="polite" wire:loading wire:target="delete">Menghapus…</span>
    <span wire:offline role="alert">Koneksi terputus. Silakan coba lagi.</span>
<p class="notes-field-error" x-show="transportError" x-text="transportError" role="alert" x-cloak></p>
</form>
