@props(['note'])
@php($date = $note->updated_at ?? $note->created_at)
<li {{ $attributes }} class="notes-card" data-note-id="{{ $note->id }}">
    <article>
        <div class="notes-card-top"><span class="notes-card-mark" aria-hidden="true"><x-icon name="book" size="22" /></span><x-notes.badge :visibility="$note->visibility" /></div>
        <p class="notes-card-course">{{ $note->course_name ?? 'Catatan umum' }}</p>
        <h2><a href="{{ route('notes.show', $note) }}">{{ $note->title }}</a></h2>
        <p class="notes-card-excerpt">{{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish($note->content), 220) }}</p>
        @if($note->visibility === 'public')
            <div class="notes-card-rating" aria-label="Statistik rating catatan publik"><x-icon name="star" size="15" />
                @if($note->total_ratings > 0)<span>{{ number_format($note->average_rating, 1, '.', '') }} / 5</span><span>{{ $note->total_ratings }} penilaian</span>@else<span>Belum ada penilaian</span>@endif
            </div>
        @endif
        <footer class="notes-card-footer"><span class="notes-author-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($note->user->name, 0, 1)) }}</span><div><p>{{ $note->user->name }}</p><span>@if($date)<time datetime="{{ $date->toIso8601String() }}">{{ $date->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y') }}</time>@else Tanpa tanggal @endif</span></div><a href="{{ route('notes.show', $note) }}" aria-label="Baca catatan {{ $note->title }}" class="notes-card-open"><x-icon name="arrow" size="18" /></a></footer>
    </article>
</li>
