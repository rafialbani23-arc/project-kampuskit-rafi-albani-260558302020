<x-dashboard-layout :title="$definition[2]" :livewire="true">
    <x-workspace.page-heading section="Tambah data" :title="$definition[2]" description="Lengkapi informasi, lalu simpan untuk menambahkannya ke daftar.">
        <x-slot:actions><a class="academic-secondary-button" href="{{ route($definition[3]) }}">Kembali ke daftar</a></x-slot:actions>
    </x-workspace.page-heading>
    <livewire:dynamic-component :is="$definition[1]" />
</x-dashboard-layout>
