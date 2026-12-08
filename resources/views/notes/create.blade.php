<x-notes.layout :livewire="true" title="Tambah catatan">
    <header class="notes-page-heading notes-editor-heading"><div><p class="workspace-eyebrow">CATATAN BARU</p><h1>Tambah catatan</h1><p>Tulis materi dan pilih siapa yang dapat membacanya.</p></div></header>
    <livewire:resource-form resource="notes" :record-id="$note->exists ? $note->id : null" />
</x-notes.layout>
