<x-academic.layout :livewire="true" title="Ruang akademik." description="Pantau semester, mata kuliah, dan nilai yang dicatat admin akademik.">

    <x-slot:actions><a class="academic-secondary-button" href="{{ route('academic.simulator') }}">Simulator Target IPK</a>@can('create', \App\Models\AcademicSemester::class)<a class="notes-primary-button kk-add-button" href="{{ route('academic.semesters.create') }}">Tambah semester</a>@endcan</x-slot:actions>
@php(\App\Support\Livewire\PageSeed::put('semesters', get_defined_vars()))
<livewire:workspace-index resource="semesters" />
</x-academic.layout>
