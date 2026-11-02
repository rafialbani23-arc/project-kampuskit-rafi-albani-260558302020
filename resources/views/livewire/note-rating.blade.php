<section class="note-rating" data-rating-panel x-data="{ preview: 0, selected: $wire.entangle('rating'), transportError: '' }" aria-labelledby="rating-heading" @workspace-request-state.window="if ($event.detail.id === $wire.$id) transportError = $event.detail.error">
    @if($visible)
    <header><p class="notes-eyebrow">DARI KOMUNITAS</p><h2 id="rating-heading">Berbagi ilmu, memberi apresiasi.</h2><p>Penilaian membantu mahasiswa menemukan catatan yang bermanfaat.</p></header>
    <div class="note-rating-summary"><x-icon name="star" :size="22" /><strong>{{ $note->total_ratings ? number_format($note->average_rating, 1, '.', '').' / 5' : 'Belum ada penilaian' }}</strong><span>{{ $note->total_ratings }} penilaian</span></div>
    @if($canRate)
        <form data-rating-form wire:submit="save" wire:loading.attr="inert" wire:target="save,remove">
            <fieldset wire:loading.attr="disabled" wire:target="save,remove"><legend>Penilaianmu</legend><p id="rating-help">Gunakan tombol panah untuk memilih bintang, lalu simpan pilihanmu.</p>
                <div class="rating-stars" @mouseleave="preview = 0">
                @foreach(range(1,5) as $score)<div><input class="sr-only rating-input" type="radio" name="rating" id="rating-{{ $note->id }}-{{ $score }}" value="{{ $score }}" wire:model.number="rating" @focus="preview = {{ $score }}" @blur="preview = 0" aria-describedby="rating-help" @checked($note->current_user_rating === $score)><label class="rating-star" for="rating-{{ $note->id }}-{{ $score }}" :class="{ 'is-highlighted': (preview || Number(selected)) >= {{ $score }} }" @mouseenter="preview = {{ $score }}" aria-label="{{ $score }} dari 5 bintang"><x-icon name="star" :size="26" /><span>{{ $score }}</span></label></div>@endforeach
                </div>
                <p class="rating-choice" x-text="selected ? 'Pilihanmu: ' + selected + ' / 5.' : 'Pilih 1–5 bintang.'">Pilih 1–5 bintang.</p>
            </fieldset>
            <p class="rating-saved">{{ $note->current_user_rating ? 'Ratingmu tersimpan: '.$note->current_user_rating.' / 5.' : 'Kamu belum memberi rating.' }}</p>
            <div class="rating-actions"><button class="rating-save" type="submit" wire:loading.attr="disabled" wire:target="save,remove">{{ $note->current_user_rating ? 'Perbarui rating' : 'Simpan rating' }}</button>@if($note->current_user_rating)<button class="rating-delete" type="button" wire:click="remove" wire:confirm="Hapus penilaianmu?" wire:loading.attr="disabled" wire:target="save,remove">Hapus rating</button>@endif</div>
        </form>
        <noscript><p>Aktifkan JavaScript untuk memberikan atau mengubah rating.</p></noscript>
    @else<p class="rating-saved">Ini catatanmu. Kamu dapat melihat penilaian, tetapi tidak dapat menilai catatan sendiri.</p>@endif
    @else<p>Statistik tidak tersedia. Catatan tidak lagi dapat diakses.</p>@endif
    <p class="rating-status" role="status" aria-live="polite" aria-atomic="true">{{ $message }}<span wire:loading wire:target="save,remove">Memproses…</span></p>
    @error('rating')<p class="rating-error" role="alert">{{ $message }}</p>@enderror
    <p class="rating-error" wire:offline role="alert">Koneksi terputus. Muat ulang untuk memastikan rating terbaru sebelum mencoba kembali.</p>
<p class="notes-field-error" x-show="transportError" x-text="transportError" role="alert" x-cloak></p>
</section>
