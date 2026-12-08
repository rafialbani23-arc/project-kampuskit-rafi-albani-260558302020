<x-dashboard-layout :title="$definition[3]" :livewire="true">
    <x-workspace.page-heading section="Edit" :title="$definition[3]" description="Perbarui informasi, lalu simpan perubahanmu.">
        <x-slot:actions><a class="academic-secondary-button" href="{{ route($definition[4]) }}">Kembali ke daftar</a></x-slot:actions>
    </x-workspace.page-heading>
    <livewire:dynamic-component :is="$definition[2]" :record-id="$recordId" />
</x-dashboard-layout>
