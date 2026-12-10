<x-dashboard-layout :livewire="true" title="Notifikasi">
@php(\App\Support\Livewire\PageSeed::put('notifications', get_defined_vars()))
<livewire:notification-center />
</x-dashboard-layout>
