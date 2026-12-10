<x-editor.layout :livewire="true" title="Edit Jadwal Kuliah" description="Perbarui detail dan lanjutkan langkah berikutnya." :back="route('schedules.index')" section="Jadwal Kuliah" eyebrow="JADWAL">
    <livewire:resource-form resource="schedules" :record-id="$schedule->exists ? $schedule->id : null" />
</x-editor.layout>
