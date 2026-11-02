<x-notes.layout :livewire="true" title="Edit catatan">
    <header class="notes-page-heading notes-editor-heading"><div><p class="workspace-eyebrow">REFINE YOUR THINKING</p><h1>Ide yang baik <em>terus bertumbuh.</em></h1><p>Perbarui catatan dan pilih siapa yang dapat membacanya.</p></div></header>
    <livewire:resource-form resource="notes" :record-id="$note->exists ? $note->id : null" />
</x-notes.layout>
