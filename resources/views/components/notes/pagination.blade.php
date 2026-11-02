@props(['notes', 'livewire' => false])
@if($notes->hasPages())
    <nav class="notes-pagination" aria-label="Halaman catatan">
        @if($notes->onFirstPage())<span aria-disabled="true">Sebelumnya</span>@else<a href="{{ $notes->previousPageUrl() }}" rel="prev" @if($livewire) wire:click.prevent="previousPage" @endif>Sebelumnya</a>@endif
        <p>Halaman {{ $notes->currentPage() }} dari {{ $notes->lastPage() }}</p>
        @if($notes->hasMorePages())<a href="{{ $notes->nextPageUrl() }}" rel="next" @if($livewire) wire:click.prevent="nextPage" @endif>Berikutnya</a>@else<span aria-disabled="true">Berikutnya</span>@endif
    </nav>
@endif
