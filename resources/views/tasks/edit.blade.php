<x-editor.layout title="Edit Tugas" description="Perbarui detail dan lanjutkan langkah berikutnya." :back="route('tasks.index')" section="Manajemen Tugas" eyebrow="TUGAS" :livewire="true">
    <livewire:edit-task :task="$task" />
</x-editor.layout>
