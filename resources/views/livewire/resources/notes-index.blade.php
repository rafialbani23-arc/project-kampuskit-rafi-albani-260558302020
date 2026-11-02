
    <header class="notes-page-heading"><div><p class="workspace-eyebrow">THE KNOWLEDGE COLLECTION</p><h1>Catatan kecil,<br><em>pengetahuan yang tumbuh.</em></h1><p>Ruang untuk menyimpan pemahaman, menemukan perspektif.</p></div><a href="{{ route('notes.create') }}" class="notes-primary-button"><x-icon name="plus" size="17" />Tambah catatan</a></header>
    <div class="notes-library-navigation">
        <nav aria-label="Filter kepemilikan catatan" class="notes-library-tabs">
            <a wire:click.prevent="chooseTab('mine')" href="{{ route('notes.index', array_merge($filters, ['tab' => 'mine'])) }}" @if($tab === 'mine') aria-current="page" @endif>Catatan Saya</a>
            <a wire:click.prevent="chooseTab('public')" href="{{ route('notes.index', array_merge(\Illuminate\Support\Arr::except($filters, ['visibility']), ['tab' => 'public'])) }}" @if($tab === 'public') aria-current="page" @endif>Catatan Publik</a>
        </nav>
        <span>{{ $sortOptions[$sort] }}</span>
    </div>
    <p class="notes-library-description">{{ $tab === 'mine' ? 'Koleksi pribadimu. Kamu menentukan apa yang ingin dibagikan.' : 'Perspektif dari mahasiswa lain. Catatan publik tersedia untuk dibaca pengguna yang login.' }}</p>
    <form method="GET" action="{{ route('notes.index') }}" class="notes-library-filters" wire:submit="$refresh" role="search">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div class="notes-library-search"><label for="notes-query">Cari catatan</label><div><x-icon name="search" size="16" /><input id="notes-query" type="search" name="q" wire:model.live.debounce.350ms="filters.q" value="{{ $filters['q'] ?? '' }}" maxlength="255" placeholder="Judul, isi, atau mata kuliah..."></div></div>
        <div><label for="notes-course">Mata kuliah</label><select id="notes-course" name="course_name" wire:model.live="filters.course_name"><option value="">Semua mata kuliah</option>
            @if(filled($filters['course_name'] ?? null) && !$courses->contains($filters['course_name']))<option value="{{ $filters['course_name'] }}" selected>{{ $filters['course_name'] }}</option>@endif
            @foreach($courses as $course)<option value="{{ $course }}" @selected(($filters['course_name'] ?? '') === $course)>{{ $course }}</option>@endforeach
        </select></div>
        @if($tab === 'mine')<div><label for="notes-visibility">Privasi</label><select id="notes-visibility" name="visibility" wire:model.live="filters.visibility"><option value="">Semua visibility</option><option value="private" @selected(($filters['visibility'] ?? '') === 'private')>Private — hanya kamu</option><option value="public" @selected(($filters['visibility'] ?? '') === 'public')>Public — pengguna login</option></select></div>@endif
        <div><label for="notes-sort">Urutkan Berdasarkan</label><select id="notes-sort" name="sort" wire:model.live="filters.sort">@foreach($sortOptions as $value => $label)<option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>@endforeach</select></div>
        <div><label for="notes-min-rating">Minimal Rating</label><select id="notes-min-rating" name="min_rating" wire:model.live="filters.min_rating"><option value="">Semua Rating</option>@foreach([3 => '3 Bintang ke Atas', 4 => '4 Bintang ke Atas', 5 => '5 Bintang'] as $value => $label)<option value="{{ $value }}" @selected((string)($filters['min_rating'] ?? '') === (string)$value)>{{ $label }}</option>@endforeach</select></div>
        <button type="submit" class="notes-filter-button">Terapkan</button><a href="{{ route('notes.index', ['tab' => $tab]) }}" class="notes-reset" wire:click.prevent="resetFilters">Reset filter</a>
    </form>
    @if($hasActiveFilters || $sort !== 'newest')<p class="notes-active-filters" role="status">Filter aktif · {{ $sortOptions[$sort] }}@if(filled($filters['min_rating'] ?? null)) · Minimal {{ $filters['min_rating'] }} bintang
        @endif</p>@endif
    <div class="notes-results-heading"><p role="status"><strong>{{ $notes->total() }}</strong> catatan ditemukan</p><span>{{ $tab === 'mine' ? 'Koleksi milikmu' : 'Koleksi publik mahasiswa' }}</span></div>
    @if($notes->isEmpty())
        <section class="notes-library-empty" aria-label="Tidak ada hasil"><span class="notes-empty-art" aria-hidden="true"><x-icon name="book" size="34" /></span><p class="workspace-eyebrow">A LITTLE ROOM FOR IDEAS</p><h2>{{ $hasActiveFilters ? 'Tidak ada catatan yang cocok dengan filter ini.' : ($tab === 'mine' ? 'Koleksimu dimulai dari satu ide.' : 'Perspektif baru akan hadir di sini.') }}</h2><p>{{ $tab === 'mine' ? 'Buat catatan pertamamu atau ubah filter untuk melihat koleksi lainnya.' : 'Belum ada catatan publik yang sesuai. Coba pencarian lain atau kembali nanti.' }}</p><a href="{{ $hasActiveFilters ? route('notes.index', ['tab' => $tab]) : ($tab === 'mine' ? route('notes.create') : route('notes.index', ['tab' => 'public'])) }}">{{ $hasActiveFilters ? 'Reset filter' : ($tab === 'mine' ? 'Tulis catatan pertama' : 'Reset pencarian') }} &rarr;</a></section>
    @else
        <ul class="notes-library-grid" aria-label="Daftar catatan">@foreach($notes as $note)<x-notes.card :wire:key="'note-'.$note->id" :note="$note" />@endforeach</ul>
    @endif
    <x-notes.pagination :livewire="true" :notes="$notes" />
