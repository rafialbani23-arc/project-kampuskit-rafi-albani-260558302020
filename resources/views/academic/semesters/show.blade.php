<x-academic.layout :livewire="true" :title="$semester->name" :description="'Tahun akademik '.$semester->academic_year.' · Semester '.$semester->semester_number">

    <x-slot:actions><a class="notes-primary-button" href="{{ route('academic.semesters.courses.create', $semester) }}"><x-icon name="plus" size="17" />Tambah mata kuliah</a><a class="academic-secondary-button" href="{{ route('academic.semesters.edit', $semester) }}">Edit semester</a><a class="academic-secondary-button" href="{{ route('academic.simulator', ['semester' => $semester->id]) }}">Simulasi target semester</a></x-slot:actions>
@php(\App\Support\Livewire\PageSeed::put('courses'.$semester->id, get_defined_vars()))
<livewire:workspace-index resource="courses" :parent-id="$semester->id" />
</x-academic.layout>
