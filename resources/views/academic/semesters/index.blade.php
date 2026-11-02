<x-academic.layout :livewire="true" title="Ruang akademik." description="Setiap mata kuliah adalah bagian dari perjalananmu. Simpan dan kelola rekam akademik dengan tenang.">

    <x-slot:actions><a class="notes-primary-button" href="{{ route('academic.semesters.create') }}"><x-icon name="plus" size="17" />Tambah semester</a><a class="academic-secondary-button" href="{{ route('academic.simulator') }}">Simulator Target IPK</a></x-slot:actions>
@php(\App\Support\Livewire\PageSeed::put('semesters', get_defined_vars()))
<livewire:workspace-index resource="semesters" />
</x-academic.layout>
