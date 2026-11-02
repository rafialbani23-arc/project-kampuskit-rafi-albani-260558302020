<x-notes.layout :livewire="true" title="Tambah catatan">
    <header class="notes-page-heading notes-editor-heading"><div><p class="workspace-eyebrow">A NEW PAGE</p><h1>Mulai dari <em>satu pemahaman.</em></h1><p>Simpan gagasan dengan bahasamu sendiri.</p></div></header>
    <livewire:resource-form resource="notes" :record-id="$note->exists ? $note->id : null" />
</x-notes.layout>
