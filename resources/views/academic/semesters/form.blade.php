<x-academic.layout :livewire="true" :title="$semester->exists ? 'Edit semester' : 'Tambah semester'">
    <livewire:resource-form resource="semesters" :record-id="$semester->exists ? $semester->id : null" />
</x-academic.layout>
