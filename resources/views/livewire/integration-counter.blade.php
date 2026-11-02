<section class="academic-form" aria-label="Counter percobaan Livewire">
    <p class="workspace-eyebrow">LIVEWIRE COUNTER</p>
    <p class="academic-footnote">Nilai hanya berada pada state komponen. Refresh memulai kembali dari nol.</p>
    <output class="block my-6 text-4xl" aria-live="polite" aria-atomic="true">{{ $count }}</output>
    <button type="button" class="notes-primary-button" wire:click="increment" wire:loading.attr="disabled" wire:target="increment">Tambah angka</button>
    <p class="academic-footnote" role="status" wire:loading wire:target="increment">Memperbarui counter…</p>
    <p class="academic-footnote" role="alert" wire:offline>Koneksi terputus. Periksa koneksi sebelum mencoba lagi.</p>
</section>
