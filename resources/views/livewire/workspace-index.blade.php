<div x-data="{ transportError: '' }" @workspace-request-state.window="if ($event.detail.id === $wire.$id) transportError = $event.detail.error">
    <div role="status" aria-live="polite"><span wire:loading>Memperbarui tampilan…</span>@if($feedback)<p class="notes-notice">{{ $feedback }}</p>@endif</div>
    <p wire:offline role="alert">Koneksi terputus. Coba lagi setelah tersambung.</p>
    @if($errors->any())<div role="alert" class="notes-form-error-summary">@foreach($errors->all() as $message)<p>{{ $message }}</p>@endforeach</div>@endif
    @include('livewire.resources.'.$resource.'-index')
<p class="notes-field-error" x-show="transportError" x-text="transportError" role="alert" x-cloak></p>
</div>
