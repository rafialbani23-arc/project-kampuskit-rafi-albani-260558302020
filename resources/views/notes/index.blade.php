<x-notes.layout :livewire="true" title="Digital Notes Library">

@php(\App\Support\Livewire\PageSeed::put('notes', get_defined_vars()))
<livewire:workspace-index resource="notes" />
</x-notes.layout>
