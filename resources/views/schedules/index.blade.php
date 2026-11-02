<x-dashboard-layout :livewire="true" title="Jadwal kuliah">

@php(\App\Support\Livewire\PageSeed::put('schedules', get_defined_vars()))
<livewire:workspace-index resource="schedules" />
</x-dashboard-layout>
