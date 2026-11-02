@props(['note', 'userRating' => null])
@php(\App\Support\Livewire\PageSeed::put('rating'.$note->id, ['note' => $note]))
<livewire:note-rating :note-id="$note->id" />
