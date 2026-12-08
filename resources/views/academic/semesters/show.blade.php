<x-academic.layout :livewire="true" :title="$semester->name" :description="'Tahun akademik '.$semester->academic_year.' · Semester '.$semester->semester_number">

    <x-slot:actions>@can('update', $semester)<a class="notes-primary-button kk-add-button" href="{{ route('academic.semesters.courses.create', $semester) }}">Tambah mata kuliah</a><a class="academic-secondary-button" href="{{ route('academic.semesters.edit', $semester) }}">Edit semester</a>@endcan<a class="academic-secondary-button" href="{{ route('academic.simulator', ['semester' => $semester->id]) }}">Simulasi target semester</a></x-slot:actions>
@php(\App\Support\Livewire\PageSeed::put('courses'.$semester->id, get_defined_vars()))
<livewire:workspace-index resource="courses" :parent-id="$semester->id" />
@if(auth()->user()->role === \App\Models\User::ROLE_USER && $semester->user_id === auth()->id())<p class="notes-meta">Rekam akademik resmi dikelola admin.</p><x-review-link kind="academic_correction" type="semester" :record="$semester->id" label="Ajukan koreksi semester" />@endif
</x-academic.layout>
