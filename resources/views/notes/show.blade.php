<x-notes.layout :livewire="true" title="Detail catatan">
    <a href="{{ route('notes.index', ['tab' => $note->user_id === auth()->id() ? 'mine' : 'public']) }}" class="notes-back-link">&larr; Kembali ke library</a>
    <article class="notes-reading" data-note-id="{{ $note->id }}">
        <header class="notes-reading-header"><div class="notes-reading-kicker"><p class="workspace-eyebrow">{{ $note->course_name ?? 'CATATAN UMUM' }}</p><x-notes.badge :visibility="$note->visibility" /></div><h1>{{ $note->title }}</h1><div class="notes-reading-metadata"><span>Ditulis oleh {{ $note->user->name }}</span>@if($note->created_at)<span>Dibuat <time datetime="{{ $note->created_at->toIso8601String() }}">{{ $note->created_at->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y') }}</time></span>@endif @if($note->updated_at)<span>Diperbarui <time datetime="{{ $note->updated_at->toIso8601String() }}">{{ $note->updated_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</time></span>@endif</div></header>
        <div class="notes-reading-content">{{ $note->content }}</div>
        <footer class="notes-reading-footer">
            @can('update', $note)
                <a href="{{ route('notes.edit', $note) }}" class="academic-secondary-button"><x-icon name="book" size="16" />Edit catatan</a>
                <livewire:delete-record resource="notes" :record-id="$note->id" label="Hapus catatan" />
            @else<p>Catatan publik ini hanya dapat kamu baca. Perubahan hanya dapat dilakukan oleh pemilik.</p>@endcan
        </footer>
    </article>
    <livewire:note-study-assistant :note-id="$note->id" />
    @if($note->visibility === 'public')<x-notes.rating-panel :note="$note" :user-rating="$userRating" />@endif
@if($note->visibility === 'public' && $note->user_id !== auth()->id())<x-review-link type="notes" :record="$note->id" />@endif
</x-notes.layout>
