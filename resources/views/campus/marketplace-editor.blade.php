<x-dashboard-layout :title="$listingId ? 'Edit barang' : 'Jual barang'" :livewire="true">
    <x-workspace.page-heading section="Marketplace" :title="$listingId ? 'Edit barang' : 'Jual barang'" description="Lengkapi informasi barang dan kontak yang ingin kamu bagikan.">
        <x-slot:actions><a class="academic-secondary-button" href="{{ route('campus.marketplace') }}">Kembali ke marketplace</a></x-slot:actions>
    </x-workspace.page-heading>
    <livewire:campus.marketplace-form :listing-id="$listingId" />
</x-dashboard-layout>
