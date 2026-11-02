@props(['livewire' => false, 'title'])
<x-dashboard-layout :livewire="$livewire" :title="$title">
    @if(session('status'))<p role="status" class="notes-notice">{{ session('status') }}</p>@endif
    {{ $slot }}
</x-dashboard-layout>
