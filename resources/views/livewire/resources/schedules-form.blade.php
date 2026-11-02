    <form wire:loading.attr="inert" wire:target="save" method="POST" action="{{ $schedule->exists ? route('schedules.update', $schedule) : route('schedules.store') }}" class="editor-card" wire:submit="save">
@csrf @if($schedule->exists) @method('PUT') @endif
@include('schedules._form', ['submitLabel' => $schedule->exists ? 'Update Jadwal' : 'Simpan Jadwal', 'livewireForm' => true])
</form>
