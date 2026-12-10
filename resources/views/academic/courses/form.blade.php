<x-academic.layout :livewire="true" :title="$course->exists ? 'Edit mata kuliah' : 'Tambah mata kuliah'">
    <p>{{ $semester->name }} · {{ $semester->academic_year }}</p>
    <livewire:resource-form resource="courses" :record-id="$course->exists ? $course->id : null" :parent-id="$semester->id" />
</x-academic.layout>
