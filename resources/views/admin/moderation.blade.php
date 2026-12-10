<x-dashboard-layout title="Moderasi konten">
    <x-workspace.page-heading section="Administrasi" title="Moderasi konten" description="Periksa konten yang dibagikan di KampusKit. Catatan pribadi tidak ditampilkan di sini.">
        <x-slot:actions><a href="{{ route('admin.reviews.index') }}" class="academic-secondary-button">Laporan dan koreksi</a></x-slot:actions>
    </x-workspace.page-heading>

    @if(session('status'))<p role="status" class="notes-notice">{{ session('status') }}</p>@endif

    <section class="campus-panel moderation-panel" aria-labelledby="moderation-filter-heading">
        <div class="moderation-section-heading">
            <div><h2 id="moderation-filter-heading">Pilih konten yang ingin diperiksa</h2><p>Filter langsung diterapkan saat dipilih. Tekan Enter untuk mencari.</p></div>
        </div>
        @if($errors->any())
            <div role="alert" class="editor-error-summary"><p>Filter belum diterapkan. Periksa pilihan berikut.</p><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>
        @endif
        <form method="GET" action="{{ route('admin.moderation.index') }}" class="moderation-filters" role="search" aria-label="Filter moderasi konten" x-data="authSubmit" @submit="submit($event)" @pageshow.window="reset()">
            <div class="moderation-field moderation-query">
                <label for="moderation-q">Cari konten</label>
                <input id="moderation-q" type="search" name="q" value="{{ $search }}" maxlength="120" placeholder="Judul konten atau isi balasan…">
            </div>
            <div class="moderation-field">
                <label for="moderation-type">Jenis konten</label>
                <select id="moderation-type" name="type" @change="$el.form.requestSubmit()">
                    @foreach(\App\Http\Controllers\Admin\ModerationController::TYPES as $key => $label)<option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="moderation-field">
                <label for="moderation-state">Status konten</label>
                <select id="moderation-state" name="state" @change="$el.form.requestSubmit()" aria-describedby="moderation-availability">
                    <option value="visible" @selected($state === 'visible')>Ditampilkan</option>
                    <option value="hidden" @selected($state === 'hidden') @disabled(!$ready)>Disembunyikan{{ !$ready ? ' — belum aktif' : '' }}</option>
                </select>
            </div>
            <div class="moderation-field">
                <label for="moderation-sort">Urutkan</label>
                <select id="moderation-sort" name="sort" @change="$el.form.requestSubmit()">
                    <option value="newest" @selected($sort === 'newest')>Terbaru</option>
                    <option value="oldest" @selected($sort === 'oldest')>Terlama</option>
                </select>
            </div>
            <div class="moderation-filter-actions">
                <button type="submit" class="notes-primary-button" :disabled="submitting"><span x-show="!submitting">Tampilkan</span><span x-cloak x-show="submitting">Memuat…</span></button>
                <a class="academic-secondary-button" href="{{ route('admin.moderation.index', ['type' => $type]) }}">Reset filter</a>
            </div>
        </form>
        <p id="moderation-availability" class="moderation-availability" role="status">
            @if(!$ready)Konten tetap bisa dilihat dan dicari. Fitur sembunyikan dan pulihkan belum aktif karena migration pendukung belum diterapkan.
            @else Konten yang disembunyikan tetap tersimpan dan dapat dipulihkan. Setiap tindakan memerlukan alasan dan dicatat di riwayat administrasi.@endif
        </p>
    </section>

    <section class="campus-panel moderation-panel" aria-labelledby="moderation-results-heading">
        <div class="moderation-section-heading">
            <div><h2 id="moderation-results-heading">{{ \App\Http\Controllers\Admin\ModerationController::TYPES[$type] }}</h2><p>{{ $state === 'hidden' ? 'Disembunyikan' : 'Ditampilkan' }} · {{ $sort === 'oldest' ? 'Terlama lebih dahulu' : 'Terbaru lebih dahulu' }}@if($search !== '') · Pencarian: “{{ $search }}”@endif</p></div>
            <p class="moderation-result-count" role="status">{{ $rows->total() }} konten ditemukan</p>
        </div>
        <div class="moderation-records">
            @forelse($rows as $row)
                <article class="moderation-record">
                    <div class="moderation-record-copy">
                        <span class="moderation-badge">{{ $state === 'hidden' ? 'Disembunyikan' : 'Ditampilkan' }}</span>
                        <h3>{{ \Illuminate\Support\Str::limit($row->getAttribute($column), 180) }}</h3>
                        <p>Konten #{{ $row->id }} · Pembuat #{{ $row->user_id }} · <time datetime="{{ $row->created_at->toIso8601String() }}">{{ $row->created_at->timezone('Asia/Jakarta')->format('d/m/Y') }}</time></p>
                    </div>
                    @if($ready)
                        <details class="moderation-action">
                            <summary>{{ $state === 'hidden' ? 'Pulihkan konten' : 'Sembunyikan konten' }}</summary>
                            <form method="POST" action="{{ $state === 'hidden' ? route('admin.moderation.restore', [$type, $row->id]) : route('admin.moderation.destroy', [$type, $row->id]) }}" class="admin-form" x-data="authSubmit" @submit="if (confirm('Lanjutkan tindakan moderasi ini?')) submit($event); else $event.preventDefault()" @pageshow.window="reset()">
                                @csrf @method($state === 'hidden' ? 'PUT' : 'DELETE')
                                <div class="moderation-field"><label for="reason-{{ $row->id }}">Alasan moderasi</label><textarea id="reason-{{ $row->id }}" name="reason" required minlength="3" maxlength="2000" rows="3"></textarea></div>
                                <button class="academic-secondary-button" :disabled="submitting">{{ $state === 'hidden' ? 'Pulihkan' : 'Sembunyikan' }}</button>
                            </form>
                        </details>
                    @endif
                </article>
            @empty
                <div class="moderation-empty">
                    <h3>@if(!$ready && $state === 'hidden')Penyembunyian konten belum aktif.@elseif($search !== '')Tidak ada konten yang cocok.@else Belum ada {{ \Illuminate\Support\Str::lower(\App\Http\Controllers\Admin\ModerationController::TYPES[$type]) }}{{ $state === 'hidden' ? ' yang disembunyikan' : '' }}.@endif</h3>
                    <p>@if(!$ready && $state === 'hidden')Pilih status Ditampilkan untuk memeriksa konten yang tersedia.@elseif($search !== '')Coba kata kunci lain atau reset filter pencarian.@else Pilih jenis konten lain untuk memeriksa publikasi yang tersedia. Catatan pribadi tidak masuk daftar moderasi.@endif</p>
                    <a class="academic-secondary-button" href="{{ route('admin.moderation.index', ['type' => $type]) }}">Reset filter</a>
                </div>
            @endforelse
        </div>
        @if($rows->hasPages())<div class="moderation-pagination">{{ $rows->links('pagination::tailwind') }}</div>@endif
    </section>
</x-dashboard-layout>
