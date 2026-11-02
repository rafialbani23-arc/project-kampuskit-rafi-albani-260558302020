<x-editor.layout :livewire="true" title="Tambah Jadwal Kuliah" description="Susun ritme kuliahmu dengan hari dan waktu yang tertata." :back="route('schedules.index')" section="Jadwal Kuliah" eyebrow="A THOUGHTFUL WEEK">
    <livewire:resource-form resource="schedules" :record-id="$schedule->exists ? $schedule->id : null" />
</x-editor.layout>
